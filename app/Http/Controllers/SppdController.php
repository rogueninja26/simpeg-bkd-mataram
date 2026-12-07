<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSppdRequest;
use App\Models\ApprovalDokumen;
use App\Models\Pegawai;
use App\Models\SuratTugasSppd;
use App\Services\ApprovalRoutingService;
use App\Services\SppdService;
use Illuminate\Http\Request;

class SppdController extends Controller
{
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

        if ($request->filled('bulan')) {
            $query->whereMonth('tgl_berangkat', (int) $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tgl_berangkat', (int) $request->tahun);
        }

        $sppdList = $query->paginate(12)->withQueryString();

        $baseStats = SuratTugasSppd::accessibleBy($user);
        $stats = [
            'total'       => (clone $baseStats)->count(),
            'luar_daerah' => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_LUAR_DAERAH)->count(),
            'dalam_kota'  => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_DALAM_KOTA)->count(),
            'sedang_jalan'=> (clone $baseStats)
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

        return view('sppd.create', compact('pegawaiList'));
    }

    public function store(StoreSppdRequest $request, ApprovalRoutingService $routingService)
    {
        $sppd = $this->sppdService->createSppd(
            $request->validated(),
            $request->input('peserta', []),
            $request->file('file_st'),
            auth()->id(),
            $request->ip()
        );

        $sppd->load('peserta.pegawai');

        // Tentukan pemohon utama dari peserta pertama (atau pegawai login operator jika kosong)
        $pesertaUtama = optional($sppd->peserta->first())->pegawai;
        $pemohonId = $pesertaUtama->id ?? (auth()->user()->pegawai_id ?? Pegawai::value('id'));

        $isLuarDaerah = ($sppd->kategori_tujuan === SuratTugasSppd::KATEGORI_LUAR_DAERAH);
        $modulApproval = $isLuarDaerah ? 'SPPD_LUAR' : 'SPPD_DALAM';
        $labelKategori = $isLuarDaerah ? 'SPPD Luar Daerah' : 'SPPD Dalam Daerah';
        $jumlahPeserta = $sppd->peserta->count();
        $namaUtama = $pesertaUtama->nama_lengkap ?? 'Tim BKD';

        $tiket = $routingService->initiateApproval([
            'modul'              => $modulApproval,
            'referensi_tabel'    => $sppd->getTable(),
            'referensi_id'       => $sppd->id,
            'judul_dokumen'      => "{$labelKategori} ke {$sppd->lokasi_tujuan} ({$sppd->nomor_st}) - {$namaUtama}" . ($jumlahPeserta > 1 ? " dkk ({$jumlahPeserta} Org)" : ''),
            'pemohon_pegawai_id' => $pemohonId,
            'tanggal_dokumen'    => $sppd->tgl_berangkat,
        ]);

        return redirect()
            ->route('sppd.show', $sppd->id)
            ->with('success', "Surat Tugas & SPPD berhasil disimpan dan diajukan ke Pusat Approval (Tiket: {$tiket->nomor_tiket}).");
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
        $this->sppdService->updateSppd(
            $sppd,
            $request->validated(),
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