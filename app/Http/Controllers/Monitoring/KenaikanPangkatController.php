<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\MasterGolongan;
use App\Models\Pegawai;
use App\Models\RiwayatPakFungsional;
use App\Models\RiwayatPangkat;
use App\Services\HariKerjaService;
use App\Services\KenaikanPangkatService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KenaikanPangkatController extends Controller
{
    protected HariKerjaService $hariKerjaService;
    protected KenaikanPangkatService $kpService;

    public function __construct(
        HariKerjaService $hariKerjaService,
        KenaikanPangkatService $kpService
    ) {
        $this->hariKerjaService = $hariKerjaService;
        $this->kpService = $kpService;
    }

    public function index(Request $request)
    {
        $query = RiwayatPangkat::with([
            'pegawai.jabatanAktif',
            'pegawai.unitKerjaAktif',
            'golongan',
            'riwayatPak',
        ]);

        // Pembatasan akses jika role Pegawai biasa
        if ((Auth::user()->role->nama_role ?? '') === 'Pegawai') {
            $query->where('pegawai_id', Auth::user()->pegawai->id ?? 0);
        }

        // Filter jalur KP (REGULER_STRUKTURAL | FUNGSIONAL)
        if ($request->filled('jalur') && in_array($request->jalur, ['REGULER_STRUKTURAL', 'FUNGSIONAL'])) {
            $query->where('jalur_kp', $request->jalur);
        }

        // Filter status proyeksi / kesiapan
        if ($request->get('filter') === 'proyeksi') {
            $query->mendekatiProyeksi(90);
        } elseif ($request->get('filter') === 'tertahan_jenjang') {
            $query->where('jalur_kp', 'FUNGSIONAL')
                  ->whereColumn('ak_terkumpul', '>=', 'target_ak')
                  ->where('perlu_naik_jenjang', true)
                  ->where(function ($q) {
                      $q->where('status_formasi_jabatan', false)
                        ->orWhere('status_ukom', false)
                        ->orWhere('status_sk_jenjang', false);
                  });
        } elseif ($request->get('filter') === 'siap_usul_jf') {
            $query->where('jalur_kp', 'FUNGSIONAL')
                  ->whereColumn('ak_terkumpul', '>=', 'target_ak')
                  ->where(function ($q) {
                      $q->where('perlu_naik_jenjang', false)
                        ->orWhere(function ($sub) {
                            $sub->where('status_formasi_jabatan', true)
                                ->where('status_ukom', true)
                                ->where('status_sk_jenjang', true);
                        });
                  });
        }

        $pangkatList = $query->orderBy('proyeksi_kp_berikutnya', 'asc')->paginate(15)->withQueryString();

        // Ambil daftar pegawai PNS beserta jabatan aktif untuk auto-deteksi jalur & koefisien di modal form
        $pegawaiList = Pegawai::with('jabatanAktif:id,nama_jabatan,jenis_jabatan,jenjang_fungsional')
            ->where('status_kepegawaian', 'PNS')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap', 'asc')
            ->get(['id', 'nomor_induk', 'nama_lengkap', 'jabatan_aktif_id']);

        // Map metadata JF per pegawai agar Alpine.js di Blade bisa mengisi koefisien & target AK secara instan
        $pegawaiJfMeta = $pegawaiList->mapWithKeys(function ($p) {
            $jabatan = $p->jabatanAktif;
            $isJf = $jabatan && $jabatan->jenis_jabatan === 'Fungsional';
            $aturan = $isJf ? $this->kpService->getAturanJenjangJf($jabatan->jenjang_fungsional, null) : null;

            return [
                $p->id => [
                    'is_fungsional'       => $isJf,
                    'nama_jabatan'        => $jabatan->nama_jabatan ?? '-',
                    'jenjang_fungsional'  => $jabatan->jenjang_fungsional ?? null,
                    'koefisien_tahunan'   => $aturan['koefisien'] ?? 12.500,
                    'target_ak'           => $aturan['target_ak'] ?? 50.000,
                    'perlu_naik_jenjang'  => $aturan['naik_jenjang'] ?? false,
                ],
            ];
        });

        // Urutkan Golongan berdasarkan hierarki resmi BKN (I/a -> IV/e untuk PNS, lalu Golongan PPPK I -> XVII)
        $golonganList = MasterGolongan::orderByRaw("
            CASE kode_golongan
                WHEN 'I/a'   THEN 1
                WHEN 'I/b'   THEN 2
                WHEN 'I/c'   THEN 3
                WHEN 'I/d'   THEN 4
                WHEN 'II/a'  THEN 5
                WHEN 'II/b'  THEN 6
                WHEN 'II/c'  THEN 7
                WHEN 'II/d'  THEN 8
                WHEN 'III/a' THEN 9
                WHEN 'III/b' THEN 10
                WHEN 'III/c' THEN 11
                WHEN 'III/d' THEN 12
                WHEN 'IV/a'  THEN 13
                WHEN 'IV/b'  THEN 14
                WHEN 'IV/c'  THEN 15
                WHEN 'IV/d'  THEN 16
                WHEN 'IV/e'  THEN 17
                WHEN 'I'     THEN 101
                WHEN 'II'    THEN 102
                WHEN 'III'   THEN 103
                WHEN 'IV'    THEN 104
                WHEN 'V'     THEN 105
                WHEN 'VI'    THEN 106
                WHEN 'VII'   THEN 107
                WHEN 'VIII'  THEN 108
                WHEN 'IX'    THEN 109
                WHEN 'X'     THEN 110
                WHEN 'XI'    THEN 111
                WHEN 'XII'   THEN 112
                WHEN 'XIII'  THEN 113
                WHEN 'XIV'   THEN 114
                WHEN 'XV'    THEN 115
                WHEN 'XVI'   THEN 116
                WHEN 'XVII'  THEN 117
                ELSE 999
            END ASC
        ")->orderBy('kode_golongan', 'asc')->get();

        $aturanJenjangMap = $this->getAllAturanJenjangMap();

        $tahunSekarang = now()->year;
        $daftarHariLibur = HariLibur::getDaftarTanggalAktif($tahunSekarang, $tahunSekarang + 6);

        // Ringkasan statistik untuk badge tab
        $statistik = [
            'total'       => RiwayatPangkat::where('is_aktif', true)->count(),
            'reguler'     => RiwayatPangkat::where('is_aktif', true)->where('jalur_kp', 'REGULER_STRUKTURAL')->count(),
            'fungsional'  => RiwayatPangkat::where('is_aktif', true)->where('jalur_kp', 'FUNGSIONAL')->count(),
            'mendekati'   => RiwayatPangkat::mendekatiProyeksi(90)->count(),
        ];

        return view('monitoring.kp.index', compact(
            'pangkatList',
            'pegawaiList',
            'pegawaiJfMeta',
            'golonganList',
            'aturanJenjangMap',
            'daftarHariLibur',
            'statistik'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => [
                'required',
                Rule::exists('pegawai', 'id')->where(function ($query) {
                    $query->where('status_kepegawaian', 'PNS')
                          ->whereNull('deleted_at');
                }),
            ],
            'golongan_id'            => 'required|exists:master_golongan,id',
            'jalur_kp'               => 'required|in:REGULER_STRUKTURAL,FUNGSIONAL',
            'nomor_sk'               => 'required|string|max:100',
            'tgl_sk'                 => 'required|date',
            'tmt_pangkat'            => 'required|date',
            'file_sk'                => 'nullable|file|mimes:pdf|max:5120',

            // Field khusus Jalur Fungsional
            'jenjang_jf_saat_ini'    => 'nullable|string|max:50',
            'koefisien_tahunan'      => 'nullable|numeric|min:0|max:200',
            'ak_dasar_awal'          => 'nullable|numeric|min:0|max:1000',
            'target_ak'              => 'nullable|numeric|min:0|max:1000',
            'perlu_naik_jenjang'     => 'nullable|boolean',
            'status_formasi_jabatan' => 'nullable|boolean',
            'status_ukom'            => 'nullable|boolean',
            'status_sk_jenjang'      => 'nullable|boolean',
            'nomor_sk_jenjang'       => 'nullable|string|max:100',
            'tanggal_sk_jenjang'     => 'nullable|date',
        ]);

        $pegawai = Pegawai::with('jabatanAktif')->findOrFail($validated['pegawai_id']);
        $golongan = MasterGolongan::findOrFail($validated['golongan_id']);

        if ($validated['jalur_kp'] === 'FUNGSIONAL') {
            $autoParam = $this->kpService->deteksiParameterPegawai($pegawai, $golongan->kode_golongan);

            $validated['jenjang_jf_saat_ini']    = $validated['jenjang_jf_saat_ini'] ?? $autoParam['jenjang_jf_saat_ini'];
            $validated['koefisien_tahunan']      = $validated['koefisien_tahunan'] ?? $autoParam['koefisien_tahunan'];
            $validated['ak_dasar_awal']          = (float) ($validated['ak_dasar_awal'] ?? 0);
            $validated['target_ak']              = $validated['target_ak'] ?? $autoParam['target_ak'];
            $validated['ak_terkumpul']           = $validated['ak_dasar_awal'];
            $validated['perlu_naik_jenjang']     = $request->boolean('perlu_naik_jenjang');
            $validated['status_formasi_jabatan'] = $request->boolean('status_formasi_jabatan');
            $validated['status_ukom']            = $request->boolean('status_ukom');
            $validated['status_sk_jenjang']      = $request->boolean('status_sk_jenjang');

            $proyeksi = $this->kpService->hitungProyeksiKp(
                'FUNGSIONAL',
                $validated['tmt_pangkat'],
                (float) $validated['target_ak'],
                (float) $validated['ak_terkumpul'],
                (float) $validated['koefisien_tahunan']
            );

            $validated['tanggal_periode_bkn_murni'] = $proyeksi['tanggal_periode_bkn_murni'];
            $validated['proyeksi_kp_berikutnya']    = $proyeksi['proyeksi_kp_berikutnya'];
        } else {
            // Jalur Reguler / Struktural / Pelaksana (+4 tahun + geser hari kerja aktif)
            $proyeksi = $this->kpService->hitungProyeksiKp('REGULER_STRUKTURAL', $validated['tmt_pangkat']);
            $validated['tanggal_periode_bkn_murni'] = $proyeksi['tanggal_periode_bkn_murni'] instanceof Carbon
                ? $proyeksi['tanggal_periode_bkn_murni']->format('Y-m-d')
                : $proyeksi['tanggal_periode_bkn_murni'];
            $validated['proyeksi_kp_berikutnya'] = $proyeksi['proyeksi_kp_berikutnya'] instanceof Carbon
                ? $proyeksi['proyeksi_kp_berikutnya']->format('Y-m-d')
                : $proyeksi['proyeksi_kp_berikutnya'];

            $validated['jenjang_jf_saat_ini']    = null;
            $validated['koefisien_tahunan']      = null;
            $validated['ak_dasar_awal']          = 0;
            $validated['target_ak']              = null;
            $validated['ak_terkumpul']           = 0;
            $validated['perlu_naik_jenjang']     = false;
            $validated['status_formasi_jabatan'] = false;
            $validated['status_ukom']            = false;
            $validated['status_sk_jenjang']      = false;
        }

        DB::transaction(function () use ($request, $validated) {
            if ($request->hasFile('file_sk')) {
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_pangkat', 'public');
            }

            RiwayatPangkat::where('pegawai_id', $validated['pegawai_id'])->update(['is_aktif' => false]);
            $validated['is_aktif'] = true;

            $record = RiwayatPangkat::create($validated);

            $this->logAudit('INSERT', 'riwayat_pangkat', $record->id, null, $record->toArray());
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $record = RiwayatPangkat::findOrFail($id);
        $oldData = $record->toArray();

        $validated = $request->validate([
            'golongan_id'            => 'required|exists:master_golongan,id',
            'jalur_kp'               => 'required|in:REGULER_STRUKTURAL,FUNGSIONAL',
            'nomor_sk'               => 'required|string|max:100',
            'tgl_sk'                 => 'required|date',
            'tmt_pangkat'            => 'required|date',
            'file_sk'                => 'nullable|file|mimes:pdf|max:5120',

            'jenjang_jf_saat_ini'    => 'nullable|string|max:50',
            'koefisien_tahunan'      => 'nullable|numeric|min:0|max:200',
            'ak_dasar_awal'          => 'nullable|numeric|min:0|max:1000',
            'target_ak'              => 'nullable|numeric|min:0|max:1000',
            'perlu_naik_jenjang'     => 'nullable|boolean',
            'status_formasi_jabatan' => 'nullable|boolean',
            'status_ukom'            => 'nullable|boolean',
            'status_sk_jenjang'      => 'nullable|boolean',
            'nomor_sk_jenjang'       => 'nullable|string|max:100',
            'tanggal_sk_jenjang'     => 'nullable|date',
        ]);

        if ($validated['jalur_kp'] === 'FUNGSIONAL') {
            $validated['ak_dasar_awal']          = (float) ($validated['ak_dasar_awal'] ?? 0);
            $validated['perlu_naik_jenjang']     = $request->boolean('perlu_naik_jenjang');
            $validated['status_formasi_jabatan'] = $request->boolean('status_formasi_jabatan');
            $validated['status_ukom']            = $request->boolean('status_ukom');
            $validated['status_sk_jenjang']      = $request->boolean('status_sk_jenjang');
        } else {
            $proyeksi = $this->kpService->hitungProyeksiKp('REGULER_STRUKTURAL', $validated['tmt_pangkat']);
            $validated['tanggal_periode_bkn_murni'] = $proyeksi['tanggal_periode_bkn_murni'] instanceof Carbon
                ? $proyeksi['tanggal_periode_bkn_murni']->format('Y-m-d')
                : $proyeksi['tanggal_periode_bkn_murni'];
            $validated['proyeksi_kp_berikutnya'] = $proyeksi['proyeksi_kp_berikutnya'] instanceof Carbon
                ? $proyeksi['proyeksi_kp_berikutnya']->format('Y-m-d')
                : $proyeksi['proyeksi_kp_berikutnya'];

            $validated['jenjang_jf_saat_ini']    = null;
            $validated['koefisien_tahunan']      = null;
            $validated['ak_dasar_awal']          = 0;
            $validated['target_ak']              = null;
            $validated['ak_terkumpul']           = 0;
            $validated['perlu_naik_jenjang']     = false;
            $validated['status_formasi_jabatan'] = false;
            $validated['status_ukom']            = false;
            $validated['status_sk_jenjang']      = false;
        }

        DB::transaction(function () use ($request, $record, $validated, $oldData) {
            if ($request->hasFile('file_sk')) {
                if ($record->file_sk_path) {
                    Storage::disk('public')->delete($record->file_sk_path);
                }
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_pangkat', 'public');
            }

            $record->update($validated);

            if ($record->jalur_kp === 'FUNGSIONAL') {
                $this->kpService->sinkronisasiAkDanProyeksi($record);
            }

            $this->logAudit('UPDATE', 'riwayat_pangkat', $record->id, $oldData, $record->fresh()->toArray());
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil diperbarui.');
    }

    public function storePak(Request $request, $id)
    {
        $riwayatPangkat = RiwayatPangkat::findOrFail($id);

        if ($riwayatPangkat->jalur_kp !== 'FUNGSIONAL') {
            return back()->withErrors(['pak' => 'Catatan PAK hanya berlaku untuk jalur Jabatan Fungsional.']);
        }

        $validated = $request->validate([
            'tahun_penilaian'    => 'required|integer|min:2020|max:2050',
            'bulan_mulai'        => 'required|integer|min:1|max:12',
            'bulan_selesai'      => 'required|integer|min:1|max:12|gte:bulan_mulai',
            'sumber_pak'         => 'required|in:KINERJA_KONVERSI,SIASN_INTEGRASI,PENYESUAIAN_IJAZAH',
            'predikat_kinerja'   => 'nullable|required_if:sumber_pak,KINERJA_KONVERSI|in:SANGAT_BAIK,BAIK,BUTUH_PERBAIKAN,KURANG,SANGAT_KURANG',
            'koefisien_tahunan'  => 'required|numeric|min:0|max:200',
            'ak_diperoleh'       => 'nullable|numeric|min:0|max:500',
            'is_manual_override' => 'nullable|boolean',
            'nomor_sk_pak'       => 'nullable|string|max:100',
            'tanggal_sk_pak'     => 'nullable|date',
            'keterangan'         => 'nullable|string|max:500',
        ]);

        $isManual = $request->boolean('is_manual_override') || $validated['sumber_pak'] !== 'KINERJA_KONVERSI';
        $persentase = $validated['predikat_kinerja']
            ? $this->kpService->getPersentasePredikat($validated['predikat_kinerja'])
            : 100.00;

        if ($isManual && isset($validated['ak_diperoleh'])) {
            $akDiperoleh = round((float) $validated['ak_diperoleh'], 3);
        } else {
            $akDiperoleh = $this->kpService->hitungAkProporsional(
                (int) $validated['bulan_mulai'],
                (int) $validated['bulan_selesai'],
                $validated['predikat_kinerja'] ?? 'BAIK',
                (float) $validated['koefisien_tahunan']
            );
        }

        DB::transaction(function () use ($riwayatPangkat, $validated, $persentase, $akDiperoleh, $isManual) {
            $pak = RiwayatPakFungsional::create([
                'riwayat_pangkat_id'  => $riwayatPangkat->id,
                'pegawai_id'          => $riwayatPangkat->pegawai_id,
                'tahun_penilaian'     => $validated['tahun_penilaian'],
                'bulan_mulai'         => $validated['bulan_mulai'],
                'bulan_selesai'       => $validated['bulan_selesai'],
                'sumber_pak'          => $validated['sumber_pak'],
                'predikat_kinerja'    => $validated['predikat_kinerja'] ?? null,
                'persentase_predikat' => $persentase,
                'koefisien_tahunan'   => $validated['koefisien_tahunan'],
                'ak_diperoleh'        => $akDiperoleh,
                'is_manual_override'  => $isManual,
                'nomor_sk_pak'        => $validated['nomor_sk_pak'] ?? null,
                'tanggal_sk_pak'      => $validated['tanggal_sk_pak'] ?? null,
                'keterangan'          => $validated['keterangan'] ?? null,
                'created_by'          => Auth::id(),
            ]);

            $this->kpService->sinkronisasiAkDanProyeksi($riwayatPangkat);
            $this->logAudit('INSERT', 'riwayat_pak_fungsional', $pak->id, null, $pak->toArray());
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Perolehan PAK berhasil ditambahkan dan proyeksi KP telah diperbarui.');
    }

    public function destroyPak($pakId)
    {
        $pak = RiwayatPakFungsional::findOrFail($pakId);
        $oldData = $pak->toArray();
        $riwayatPangkat = $pak->riwayatPangkat;

        DB::transaction(function () use ($pak, $oldData, $riwayatPangkat) {
            $pak->delete();

            if ($riwayatPangkat) {
                $this->kpService->sinkronisasiAkDanProyeksi($riwayatPangkat);
            }

            $this->logAudit('DELETE', 'riwayat_pak_fungsional', $oldData['id'], $oldData, null);
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Entri PAK berhasil dihapus dan akumulasi AK diperbarui.');
    }

    public function updateKesiapanJenjang(Request $request, $id)
    {
        $record = RiwayatPangkat::findOrFail($id);
        $oldData = $record->toArray();

        $validated = $request->validate([
            'perlu_naik_jenjang'     => 'nullable|boolean',
            'status_formasi_jabatan' => 'nullable|boolean',
            'status_ukom'            => 'nullable|boolean',
            'status_sk_jenjang'      => 'nullable|boolean',
            'nomor_sk_jenjang'       => 'nullable|string|max:100',
            'tanggal_sk_jenjang'     => 'nullable|date',
        ]);

        $record->update([
            'perlu_naik_jenjang'     => $request->boolean('perlu_naik_jenjang'),
            'status_formasi_jabatan' => $request->boolean('status_formasi_jabatan'),
            'status_ukom'            => $request->boolean('status_ukom'),
            'status_sk_jenjang'      => $request->boolean('status_sk_jenjang'),
            'nomor_sk_jenjang'       => $validated['nomor_sk_jenjang'] ?? null,
            'tanggal_sk_jenjang'     => $validated['tanggal_sk_jenjang'] ?? null,
        ]);

        $this->logAudit('UPDATE_KESIAPAN_JF', 'riwayat_pangkat', $record->id, $oldData, $record->fresh()->toArray());

        return redirect()->route('monitoring.kp.index')->with('success', 'Status kesiapan Rumah Jabatan & Jenjang JF berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $record = RiwayatPangkat::findOrFail($id);
        $oldData = $record->toArray();

        DB::transaction(function () use ($record, $oldData) {
            if ($record->file_sk_path) {
                Storage::disk('public')->delete($record->file_sk_path);
            }
            $record->delete();

            if ($oldData['is_aktif']) {
                $latest = RiwayatPangkat::where('pegawai_id', $oldData['pegawai_id'])
                    ->orderBy('tmt_pangkat', 'desc')
                    ->first();
                if ($latest) {
                    $latest->update(['is_aktif' => true]);
                }
            }

            $this->logAudit('DELETE', 'riwayat_pangkat', $oldData['id'], $oldData, null);
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil dihapus.');
    }

    private function getAllAturanJenjangMap(): array
    {
        $kombinasi = [
            'Pemula|II/a', 'Terampil|II/b', 'Terampil|II/c', 'Terampil|II/d',
            'Mahir|III/a', 'Mahir|III/b', 'Penyelia|III/c', 'Penyelia|III/d',
            'Ahli_Pertama|III/a', 'Ahli_Pertama|III/b', 'Ahli_Muda|III/c', 'Ahli_Muda|III/d',
            'Ahli_Madya|IV/a', 'Ahli_Madya|IV/b', 'Ahli_Madya|IV/c', 'Ahli_Utama|IV/d', 'Ahli_Utama|IV/e',
        ];

        $result = [];
        foreach ($kombinasi as $key) {
            [$jenjang, $gol] = explode('|', $key);
            $result[$key] = $this->kpService->getAturanJenjangJf($jenjang, $gol);
        }

        return $result;
    }

    private function logAudit(string $action, string $table, $recordId, ?array $old, ?array $new): void
    {
        DB::table('audit_logs')->insert([
            'user_id'        => Auth::id(),
            'aksi'           => $action,
            'nama_tabel'     => $table,
            'record_id'      => $recordId,
            'data_lama_json' => $old ? json_encode($old) : null,
            'data_baru_json' => $new ? json_encode($new) : null,
            'ip_address'     => request()->ip(),
            'created_at'     => now(),
        ]);
    }
}