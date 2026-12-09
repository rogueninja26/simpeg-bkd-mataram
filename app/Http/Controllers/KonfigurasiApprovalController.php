<?php

namespace App\Http\Controllers;

use App\Models\MasterUnitKerja;
use App\Models\Pegawai;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\PejabatStrukturalBkd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonfigurasiApprovalController extends Controller
{
    private function defaultPosisiPejabatKunci(): array
    {
        return [
            'KEPALA_BADAN' => [
                'nama_posisi'     => 'Kepala Badan Keuangan Daerah',
                'nomenklatur_ttd' => 'Kepala Badan Keuangan Daerah Kota Mataram',
            ],
            'SEKRETARIS_BADAN' => [
                'nama_posisi'     => 'Sekretaris Badan Keuangan Daerah',
                'nomenklatur_ttd' => 'a.n. Kepala Badan Keuangan Daerah Kota Mataram / Sekretaris',
            ],
        ];
    }

    public function index(Request $request)
    {
        // Pastikan master posisi kunci tersedia di tabel pejabat_struktural_bkd
        foreach ($this->defaultPosisiPejabatKunci() as $kode => $meta) {
            PejabatStrukturalBkd::firstOrCreate(
                ['kode_posisi' => $kode],
                [
                    'nama_posisi'     => $meta['nama_posisi'],
                    'nomenklatur_ttd' => $meta['nomenklatur_ttd'],
                    'pegawai_id'      => null,
                ]
            );
        }

        $pejabatKunci = PejabatStrukturalBkd::all()->keyBy('kode_posisi');

        $daftarPegawaiAll = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $unitKerjaList = MasterUnitKerja::orderBy('nama_unit')->get();

        $unitFilter = $request->get('unit_kerja_id', '');
        $search = trim((string) $request->get('q', ''));

        $query = Pegawai::with(['jabatanAktif', 'unitKerjaAktif', 'hierarkiAtasan'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap');

        if ($unitFilter !== '') {
            $query->where('unit_kerja_aktif_id', (int) $unitFilter);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_lengkap', 'ilike', "%{$search}%")
                    ->orWhere('nomor_induk', 'ilike', "%{$search}%");
            });
        }

        $pegawaiList = $query->paginate(20)->withQueryString();

        return view('administrasi.konfigurasi_approval', compact(
            'pejabatKunci',
            'daftarPegawaiAll',
            'unitKerjaList',
            'pegawaiList',
            'unitFilter',
            'search'
        ));
    }

    /**
     * Simpan Pejabat Penandatangan Akhir ke tabel pejabat_struktural_bkd
     */
    public function updatePejabatKunci(Request $request)
    {
        $validated = $request->validate([
            'kepala_badan_pegawai_id' => 'nullable|exists:pegawai,id',
            'sekretaris_pegawai_id'   => 'nullable|exists:pegawai,id',
        ]);

        $defaults = $this->defaultPosisiPejabatKunci();

        DB::transaction(function () use ($validated, $defaults) {
            $mapping = [
                'KEPALA_BADAN'     => $validated['kepala_badan_pegawai_id'] ?? null,
                'SEKRETARIS_BADAN' => $validated['sekretaris_pegawai_id'] ?? null,
            ];

            foreach ($mapping as $kode => $pegawaiId) {
                $existing = PejabatStrukturalBkd::where('kode_posisi', $kode)->first();
                PejabatStrukturalBkd::updateOrCreate(
                    ['kode_posisi' => $kode],
                    [
                        'nama_posisi'     => $existing->nama_posisi ?? $defaults[$kode]['nama_posisi'],
                        'pegawai_id'      => !empty($pegawaiId) ? (int) $pegawaiId : null,
                        'nomenklatur_ttd' => $existing->nomenklatur_ttd ?? $defaults[$kode]['nomenklatur_ttd'],
                    ]
                );
            }
        });

        return back()->with('success', 'Konfigurasi Pejabat Penandatangan Akhir (Kepala Badan & Sekretaris) berhasil disimpan.');
    }

    /**
     * Simpan pemetaan atasan satuan ke tabel pegawai_hierarki_atasan
     */
    public function simpanHierarkiPegawai(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id'          => 'required|exists:pegawai,id',
            'atasan_eselon_4_id'  => 'nullable|exists:pegawai,id|different:pegawai_id',
            'atasan_eselon_3_id'  => 'nullable|exists:pegawai,id|different:pegawai_id',
        ]);

        $pegawai = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])->findOrFail($validated['pegawai_id']);
        $jenisJabatan = $pegawai->jabatanAktif->jenis_jabatan ?? 'Pelaksana';
        $kategori = $jenisJabatan === 'Fungsional' ? 'FUNGSIONAL' : 'STRUKTURAL_PELAKSANA';

        PegawaiHierarkiAtasan::updateOrCreate(
            ['pegawai_id' => $pegawai->id],
            [
                'kategori_jabatan'   => $kategori,
                'atasan_eselon_4_id' => !empty($validated['atasan_eselon_4_id']) ? (int) $validated['atasan_eselon_4_id'] : null,
                'atasan_eselon_3_id' => !empty($validated['atasan_eselon_3_id']) ? (int) $validated['atasan_eselon_3_id'] : null,
                'unit_bidang'        => $pegawai->unitKerjaAktif->nama_unit ?? null,
                'is_active'          => true,
                'updated_by'         => Auth::id(),
            ]
        );

        return back()->with('success', 'Hierarki atasan untuk ' . $pegawai->nama_lengkap . ' berhasil diperbarui.');
    }

    /**
     * Pemetaan atasan massal dengan dukungan filter jabatan & mode timpa
     */
    public function simpanHierarkiMassal(Request $request)
    {
        $validated = $request->validate([
            'unit_kerja_id'        => 'nullable|exists:master_unit_kerja,id',
            'filter_jenis_jabatan' => 'required|in:semua,Fungsional,Pelaksana_NonASN',
            'atasan_eselon_4_id'   => 'nullable|exists:pegawai,id',
            'atasan_eselon_3_id'   => 'nullable|exists:pegawai,id',
            'mode_timpa'           => 'required|in:semua_unit,hanya_kosong,terpilih',
            'pegawai_ids'          => 'nullable|array',
            'pegawai_ids.*'        => 'exists:pegawai,id',
        ]);

        if ($validated['mode_timpa'] === 'terpilih') {
            if (empty($validated['pegawai_ids'])) {
                return back()->with('error', 'Pilih/centang minimal satu pegawai di tabel terlebih dahulu untuk mode "Hanya Pegawai yang Dicentang".');
            }
            $targets = Pegawai::with(['jabatanAktif', 'unitKerjaAktif', 'hierarkiAtasan'])
                ->whereIn('id', $validated['pegawai_ids'])
                ->where('is_aktif', true)
                ->get();
        } else {
            if (empty($validated['unit_kerja_id'])) {
                return back()->with('error', 'Pilih Target Unit Kerja / Bidang terlebih dahulu.');
            }
            $query = Pegawai::with(['jabatanAktif', 'unitKerjaAktif', 'hierarkiAtasan'])
                ->where('unit_kerja_aktif_id', (int) $validated['unit_kerja_id'])
                ->where('is_aktif', true);

            if ($validated['filter_jenis_jabatan'] === 'Fungsional') {
                $query->whereHas('jabatanAktif', function ($q) {
                    $q->where('jenis_jabatan', 'Fungsional');
                });
            } elseif ($validated['filter_jenis_jabatan'] === 'Pelaksana_NonASN') {
                $query->whereHas('jabatanAktif', function ($q) {
                    $q->whereIn('jenis_jabatan', ['Pelaksana', 'Non_ASN']);
                });
            }

            $targets = $query->get();
        }

        $jumlahDiproses = 0;

        DB::transaction(function () use ($targets, $validated, &$jumlahDiproses) {
            foreach ($targets as $pegawai) {
                $existing = $pegawai->hierarkiAtasan;
                $jenisJabatan = $pegawai->jabatanAktif->jenis_jabatan ?? 'Pelaksana';
                $isFungsional = $jenisJabatan === 'Fungsional';

                if ($isFungsional) {
                    $es4Baru = null;
                } elseif ($validated['mode_timpa'] === 'hanya_kosong' && !empty($existing->atasan_eselon_4_id)) {
                    $es4Baru = $existing->atasan_eselon_4_id;
                } else {
                    $es4Baru = !empty($validated['atasan_eselon_4_id']) && (int) $validated['atasan_eselon_4_id'] !== (int) $pegawai->id
                        ? (int) $validated['atasan_eselon_4_id']
                        : null;
                }

                if ($validated['mode_timpa'] === 'hanya_kosong' && !empty($existing->atasan_eselon_3_id)) {
                    $es3Baru = $existing->atasan_eselon_3_id;
                } elseif (!empty($validated['atasan_eselon_3_id'])) {
                    $es3Baru = (int) $validated['atasan_eselon_3_id'] !== (int) $pegawai->id
                        ? (int) $validated['atasan_eselon_3_id']
                        : null;
                } else {
                    $es3Baru = $existing->atasan_eselon_3_id ?? null;
                }

                PegawaiHierarkiAtasan::updateOrCreate(
                    ['pegawai_id' => $pegawai->id],
                    [
                        'kategori_jabatan'   => $isFungsional ? 'FUNGSIONAL' : 'STRUKTURAL_PELAKSANA',
                        'atasan_eselon_4_id' => $es4Baru,
                        'atasan_eselon_3_id' => $es3Baru,
                        'unit_bidang'        => $pegawai->unitKerjaAktif->nama_unit ?? null,
                        'is_active'          => true,
                        'updated_by'         => Auth::id(),
                    ]
                );

                $jumlahDiproses++;
            }
        });

        return back()->with('success', "Pemetaan atasan massal berhasil diterapkan ke {$jumlahDiproses} pegawai.");
    }
}