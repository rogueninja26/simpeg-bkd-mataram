<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSppdRequest;
use App\Models\ApprovalDokumen;
use App\Models\Pegawai;
use App\Models\SuratTugasSppd;
use App\Services\ApprovalRoutingService;
use App\Services\SppdService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SppdController extends Controller
{
    public const JENIS_HANYA_ST        = 'HANYA_ST';
    public const JENIS_ST_DAN_SPPD_BKD = 'ST_DAN_SPPD_BKD';
    public const JENIS_ST_BIAYA_LUAR   = 'ST_BIAYA_LUAR';

    protected SppdService $sppdService;

    public function __construct(SppdService $sppdService)
    {
        $this->sppdService = $sppdService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        $query = SuratTugasSppd::with([
            'peserta.pegawai.jabatanAktif',
            'peserta.pegawai.unitKerjaAktif',
            'approvalDokumen.finalSigner',
        ])
            ->accessibleBy($user)
            ->orderByDesc('tgl_berangkat')
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_st', 'ILIKE', "%{$q}%")
                    ->orWhere('nomor_sppd', 'ILIKE', "%{$q}%")
                    ->orWhere('lokasi_tujuan', 'ILIKE', "%{$q}%")
                    ->orWhere('maksud_perjalanan', 'ILIKE', "%{$q}%")
                    ->orWhereHas('pegawais', function ($pq) use ($q) {
                        $pq->where('nama_lengkap', 'ILIKE', "%{$q}%")
                           ->orWhere('nomor_induk', 'ILIKE', "%{$q}%");
                    });
            });
        }

        if ($request->filled('kategori_tujuan')) {
            $query->where('kategori_tujuan', $request->kategori_tujuan);
        }

        if ($request->filled('jenis_dokumen')) {
            $jd = $request->jenis_dokumen;
            if ($jd === self::JENIS_ST_DAN_SPPD_BKD) {
                $query->whereNotNull('nomor_sppd')->where('nomor_sppd', '!=', '');
            } elseif ($jd === self::JENIS_ST_BIAYA_LUAR) {
                $query->where(function ($sub) {
                    $sub->whereNull('nomor_sppd')->orWhere('nomor_sppd', '');
                })->where('sumber_anggaran', 'ILIKE', '%Luar%');
            } elseif ($jd === self::JENIS_HANYA_ST) {
                $query->where(function ($sub) {
                    $sub->whereNull('nomor_sppd')->orWhere('nomor_sppd', '');
                })->where(function ($sub) {
                    $sub->whereNull('sumber_anggaran')->orWhere('sumber_anggaran', 'NOT ILIKE', '%Luar%');
                });
            }
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tgl_berangkat', (int) $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tgl_berangkat', (int) $request->tahun);
        }

        $sppdList = $query->paginate(12)->withQueryString();

        $baseStats = SuratTugasSppd::accessibleBy($user);
        $stats = [
            'total'        => (clone $baseStats)->count(),
            'luar_daerah'  => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_LUAR_DAERAH)->count(),
            'dalam_kota'   => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_DALAM_KOTA)->count(),
            'sedang_jalan' => (clone $baseStats)
                ->whereDate('tgl_berangkat', '<=', now()->toDateString())
                ->whereDate('tgl_kembali', '>=', now()->toDateString())
                ->count(),
        ];

        return view('sppd.index', compact('sppdList', 'stats'));
    }

    public function create()
    {
        $this->authorizeOperator();

        $pegawaiList = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $tahun = (int) now()->year;
        $previewNomorSt   = $this->generateNextNomorSt($tahun);
        $previewNomorSppd = $this->generateNextNomorSppd($tahun);

        return view('sppd.create', compact('pegawaiList', 'previewNomorSt', 'previewNomorSppd'));
    }

    public function store(StoreSppdRequest $request, ApprovalRoutingService $routingService)
    {
        $validated    = $request->validated();
        $jenisDokumen = $request->input('jenis_dokumen', self::JENIS_ST_DAN_SPPD_BKD);
        $tahun        = $this->resolveTahunDokumen($validated['tgl_berangkat'] ?? null);

        $kodeKlasifikasi = $this->resolveKodeKlasifikasiSppd();
        $validated['kode_klasifikasi'] = $kodeKlasifikasi;
        $validated['nomor_st']         = $this->generateNextNomorSt($tahun);

        if ($jenisDokumen === self::JENIS_ST_DAN_SPPD_BKD) {
            $validated['nomor_sppd'] = $this->generateNextNomorSppd($tahun);
            if (empty($validated['sumber_anggaran'])) {
                $validated['sumber_anggaran'] = 'DPA BKD Kota Mataram';
            }
            if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                $validated['instansi_pemberi_anggaran'] = null;
            }
            if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                $validated['dasar_surat_opd_lain'] = null;
            }
        } else {
            $validated['nomor_sppd'] = null;
            if ($jenisDokumen === self::JENIS_ST_BIAYA_LUAR) {
                $instansiLuar = trim((string) $request->input('instansi_anggaran_luar', ''));
                $dasarSurat   = trim((string) $request->input('dasar_surat_opd_lain', ''));

                $validated['sumber_anggaran'] = $instansiLuar !== ''
                    ? "Anggaran Luar OPD ({$instansiLuar})"
                    : 'Anggaran Luar OPD / Penyelenggara';

                if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                    $validated['instansi_pemberi_anggaran'] = $instansiLuar !== '' ? $instansiLuar : null;
                }
                if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                    $validated['dasar_surat_opd_lain'] = $dasarSurat !== '' ? $dasarSurat : null;
                }
            } else {
                $validated['sumber_anggaran'] = 'Tanpa Biaya SPPD (Hanya Surat Tugas)';
                if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                    $validated['instansi_pemberi_anggaran'] = null;
                }
                if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                    $validated['dasar_surat_opd_lain'] = null;
                }
            }
        }

        $sppd = $this->sppdService->createSppd(
            $validated,
            $request->input('peserta', []),
            $request->file('file_st'),
            auth()->id(),
            $request->ip()
        );

        $sppd->load('peserta.pegawai');

        $pesertaUtama = optional($sppd->peserta->first())->pegawai;
        $pemohonId    = $pesertaUtama->id ?? (auth()->user()->pegawai_id ?? Pegawai::value('id'));

        $isLuarDaerah  = ($sppd->kategori_tujuan === SuratTugasSppd::KATEGORI_LUAR_DAERAH);
        $modulApproval = $isLuarDaerah ? 'SPPD_LUAR' : 'SPPD_DALAM';
        $labelJenis    = $jenisDokumen === self::JENIS_ST_DAN_SPPD_BKD
            ? ($isLuarDaerah ? 'ST & SPPD Luar Daerah' : 'ST & SPPD Dalam Daerah')
            : ($jenisDokumen === self::JENIS_ST_BIAYA_LUAR ? 'Surat Tugas (Anggaran OPD Lain)' : 'Surat Tugas (ST)');
        $jumlahPeserta = $sppd->peserta->count();
        $namaUtama     = $pesertaUtama->nama_lengkap ?? 'Tim BKD';

        $tiket = $routingService->initiateApproval([
            'modul'              => $modulApproval,
            'referensi_tabel'    => $sppd->getTable(),
            'referensi_id'       => $sppd->id,
            'judul_dokumen'      => "{$labelJenis} ke {$sppd->lokasi_tujuan} ({$sppd->nomor_st}) - {$namaUtama}" . ($jumlahPeserta > 1 ? " dkk ({$jumlahPeserta} Org)" : ''),
            'pemohon_pegawai_id' => $pemohonId,
            'tanggal_dokumen'    => $sppd->tgl_berangkat,
        ]);

        $pesanSukses = $jenisDokumen === self::JENIS_ST_DAN_SPPD_BKD
            ? "Surat Tugas ({$sppd->nomor_st}) & SPPD ({$sppd->nomor_sppd}) berhasil diterbitkan dan diajukan ke Pusat Approval (Tiket: {$tiket->nomor_tiket})."
            : "Surat Tugas ({$sppd->nomor_st}) berhasil diterbitkan dan diajukan ke Pusat Approval (Tiket: {$tiket->nomor_tiket}).";

        return redirect()
            ->route('sppd.show', $sppd->id)
            ->with('success', $pesanSukses);
    }

    public function show(SuratTugasSppd $sppd)
    {
        $this->authorizeView($sppd);
        $sppd->load([
            'peserta.pegawai.jabatanAktif',
            'peserta.pegawai.unitKerjaAktif',
            'approvalDokumen.finalSigner',
            'approvalDokumen.steps.approver',
        ]);

        return view('sppd.show', compact('sppd'));
    }

    public function edit(SuratTugasSppd $sppd)
    {
        $this->authorizeOperator();
        $sppd->load('peserta');

        $pegawaiList = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('sppd.edit', compact('sppd', 'pegawaiList'));
    }

    public function update(StoreSppdRequest $request, SuratTugasSppd $sppd)
    {
        $validated    = $request->validated();
        $jenisDokumen = $request->input('jenis_dokumen');
        $tahun        = $this->resolveTahunDokumen($validated['tgl_berangkat'] ?? $sppd->tgl_berangkat);

        if ($jenisDokumen === self::JENIS_ST_DAN_SPPD_BKD) {
            if (empty($sppd->nomor_sppd)) {
                $validated['nomor_sppd'] = $this->generateNextNomorSppd($tahun);
            }
            if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                $validated['instansi_pemberi_anggaran'] = null;
            }
            if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                $validated['dasar_surat_opd_lain'] = null;
            }
        } elseif ($jenisDokumen !== null) {
            $validated['nomor_sppd'] = null;
            if ($jenisDokumen === self::JENIS_ST_BIAYA_LUAR) {
                $instansiLuar = trim((string) $request->input('instansi_anggaran_luar', ''));
                $dasarSurat   = trim((string) $request->input('dasar_surat_opd_lain', ''));

                $validated['sumber_anggaran'] = $instansiLuar !== ''
                    ? "Anggaran Luar OPD ({$instansiLuar})"
                    : 'Anggaran Luar OPD / Penyelenggara';

                if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                    $validated['instansi_pemberi_anggaran'] = $instansiLuar !== '' ? $instansiLuar : null;
                }
                if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                    $validated['dasar_surat_opd_lain'] = $dasarSurat !== '' ? $dasarSurat : null;
                }
            } elseif ($jenisDokumen === self::JENIS_HANYA_ST) {
                $validated['sumber_anggaran'] = 'Tanpa Biaya SPPD (Hanya Surat Tugas)';
                if (Schema::hasColumn('surat_tugas_sppd', 'instansi_pemberi_anggaran')) {
                    $validated['instansi_pemberi_anggaran'] = null;
                }
                if (Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                    $validated['dasar_surat_opd_lain'] = null;
                }
            }
        } else {
            // Jika form edit tidak mengirim radio jenis_dokumen, tetap perbarui dasar_surat_opd_lain bila ada inputnya
            if ($request->has('dasar_surat_opd_lain') && Schema::hasColumn('surat_tugas_sppd', 'dasar_surat_opd_lain')) {
                $dasarSurat = trim((string) $request->input('dasar_surat_opd_lain', ''));
                $validated['dasar_surat_opd_lain'] = $dasarSurat !== '' ? $dasarSurat : null;
            }
        }

        $this->sppdService->updateSppd(
            $sppd,
            $validated,
            $request->input('peserta', []),
            $request->file('file_st'),
            auth()->id(),
            $request->ip()
        );

        return redirect()
            ->route('sppd.show', $sppd->id)
            ->with('success', 'Data Surat Tugas & SPPD berhasil diperbarui.');
    }

    public function destroy(Request $request, SuratTugasSppd $sppd)
    {
        $user = auth()->user();
        $role = optional($user->role)->nama_role;

        abort_unless(in_array($role, ['SuperAdmin', 'Operator_Kepegawaian', 'Pegawai'], true), 403);

        if ($role === 'Pegawai') {
            $this->authorizeView($sppd);

            $statusApproval = optional($sppd->approvalDokumen)->status;
            if ($statusApproval === 'DISETUJUI') {
                return back()->with('error', 'SPT/SPPD yang sudah disetujui TTE tidak dapat dihapus oleh Pegawai.');
            }
        }

        $sppdId = $sppd->id;

        $this->sppdService->deleteSppd($sppd, auth()->id(), $request->ip());

        ApprovalDokumen::whereIn('modul', ['SPPD', 'SPPD_LUAR', 'SPPD_DALAM'])
            ->where('referensi_id', $sppdId)
            ->delete();

        return redirect()
            ->route('sppd.index')
            ->with('success', 'Data Surat Tugas & SPPD berhasil dihapus.');
    }

    public function cetakSpt(SuratTugasSppd $sppd)
    {
        $this->authorizeView($sppd);
        $sppd->load([
            'peserta.pegawai.jabatanAktif',
            'peserta.pegawai.unitKerjaAktif',
            'approvalDokumen.finalSigner',
        ]);

        return view('sppd.cetak-spt', compact('sppd'));
    }

    private function resolveTahunDokumen(?string $tglBerangkat): int
    {
        if (!empty($tglBerangkat)) {
            try {
                return (int) Carbon::parse($tglBerangkat)->year;
            } catch (\Throwable $e) {
                // fallback ke tahun berjalan
            }
        }
        return (int) now()->year;
    }

    /**
     * Ambil kode klasifikasi Perjalanan Dinas Pegawai sesuai Perwal 47/2022 (000.1.2.3)
     */
    private function resolveKodeKlasifikasiSppd(): string
    {
        if (Schema::hasTable('master_klasifikasi_surat')) {
            $kode = DB::table('master_klasifikasi_surat')
                ->where('modul_terkait', 'ST_SPPD')
                ->where('sub_jenis', 'PERJALANAN_DINAS')
                ->where('is_aktif', true)
                ->value('kode_klasifikasi');

            if (!empty($kode)) {
                return $kode;
            }
        }

        return '000.1.2.3';
    }

    private function generateNextNomorSt(int $tahun): string
    {
        $kodeKlasifikasi = $this->resolveKodeKlasifikasiSppd();

        $existingNumbers = SuratTugasSppd::whereYear('tgl_berangkat', $tahun)
            ->whereNotNull('nomor_st')
            ->pluck('nomor_st');

        $maxUrut = 0;
        foreach ($existingNumbers as $num) {
            if (preg_match('/^(?:000\.1\.2\.3|090)\/(\d+)\//', (string) $num, $m)) {
                $maxUrut = max($maxUrut, (int) $m[1]);
            }
        }

        $nextUrut = str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
        return "{$kodeKlasifikasi}/{$nextUrut}/BKD/{$tahun}";
    }

    private function generateNextNomorSppd(int $tahun): string
    {
        $kodeKlasifikasi = $this->resolveKodeKlasifikasiSppd();

        $existingNumbers = SuratTugasSppd::whereYear('tgl_berangkat', $tahun)
            ->whereNotNull('nomor_sppd')
            ->where('nomor_sppd', '!=', '')
            ->pluck('nomor_sppd');

        $maxUrut = 0;
        foreach ($existingNumbers as $num) {
            if (preg_match('/^(?:000\.1\.2\.3|094)\/(\d+)\//', (string) $num, $m)) {
                $maxUrut = max($maxUrut, (int) $m[1]);
            }
        }

        $nextUrut = str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
        return "{$kodeKlasifikasi}/{$nextUrut}/SPPD-BKD/{$tahun}";
    }

    protected function authorizeOperator(): void
    {
        $role = optional(auth()->user()->role)->nama_role;
        abort_unless(in_array($role, ['SuperAdmin', 'Operator_Kepegawaian'], true), 403);
    }

    protected function authorizeView(SuratTugasSppd $sppd): void
    {
        $exists = SuratTugasSppd::accessibleBy(auth()->user())
            ->where('id', $sppd->id)
            ->exists();
        abort_unless($exists, 403);
    }
}