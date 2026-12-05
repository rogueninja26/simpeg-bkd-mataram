<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\RiwayatPangkat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KenaikanPangkatService
{
    protected HariKerjaService $hariKerjaService;

    public function __construct(HariKerjaService $hariKerjaService)
    {
        $this->hariKerjaService = $hariKerjaService;
    }

    /**
     * Cek apakah pegawai sedang menjalani Tugas Belajar aktif (SE MenPANRB 28/2021)
     * untuk penandaan pada proyeksi Kenaikan Pangkat & PAK Fungsional.
     */
    public function getInfoTubelUntukKp(int $pegawaiId): ?array
    {
        if (!Schema::hasTable('riwayat_tugas_belajar')) {
            return null;
        }

        $tubel = DB::table('riwayat_tugas_belajar')
            ->where('pegawai_id', $pegawaiId)
            ->whereIn('status_tubel', ['DISETUJUI', 'AKTIF_KULIAH', 'LULUS_MENUNGGU_PG'])
            ->orderByDesc('tanggal_mulai')
            ->first();

        if (!$tubel) {
            return null;
        }

        $isDibebaskan = ($tubel->jenis_tubel === 'DIBEBASKAN');
        $estimasiSelesai = Carbon::parse($tubel->tanggal_selesai_rencana)->format('d/m/Y');

        return [
            'id'                => $tubel->id,
            'jenis_tubel'       => $tubel->jenis_tubel,
            'is_dibebaskan'     => $isDibebaskan,
            'status_tubel'      => $tubel->status_tubel,
            'jenjang'           => $tubel->jenjang_pendidikan,
            'program_studi'     => $tubel->program_studi,
            'is_linier'         => (bool) $tubel->is_linier_jabatan,
            'estimasi_selesai'  => $estimasiSelesai,
            'label_peringatan'  => $isDibebaskan
                ? "Sedang Tugas Belajar Dibebaskan dari Jabatan ({$tubel->jenjang_pendidikan} {$tubel->program_studi} s.d. {$estimasiSelesai}) — potensi KP Penyesuaian Ijazah / Klaim 25% AK setelah Pertek PG BKN."
                : "Sedang Tugas Belajar Tidak Dibebaskan ({$tubel->jenjang_pendidikan} {$tubel->program_studi} s.d. {$estimasiSelesai}).",
        ];
    }

    /**
     * Koefisien Tahunan & Target AK Kumulatif Kenaikan Pangkat (PermenPANRB No. 1 Tahun 2023)
     * Key disesuaikan dengan ENUM public.jenjang_fungsional_enum & master_golongan.kode_golongan
     */
    public function getAturanJenjangJf(?string $jenjangFungsional, ?string $kodeGolongan): array
    {
        $map = [
            // Kategori Keterampilan
            'Pemula|II/a'    => ['koefisien' => 3.750,  'target_ak' => 15.000,  'naik_jenjang' => true,  'jenjang_berikutnya' => 'Terampil'],
            'Terampil|II/b'  => ['koefisien' => 5.000,  'target_ak' => 20.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => 'Terampil'],
            'Terampil|II/c'  => ['koefisien' => 5.000,  'target_ak' => 20.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => 'Terampil'],
            'Terampil|II/d'  => ['koefisien' => 5.000,  'target_ak' => 20.000,  'naik_jenjang' => true,  'jenjang_berikutnya' => 'Mahir'],
            'Mahir|III/a'    => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => 'Mahir'],
            'Mahir|III/b'    => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => true,  'jenjang_berikutnya' => 'Penyelia'],
            'Penyelia|III/c' => ['koefisien' => 25.000, 'target_ak' => 100.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => 'Penyelia'],
            'Penyelia|III/d' => ['koefisien' => 25.000, 'target_ak' => 0.000,   'naik_jenjang' => false, 'jenjang_berikutnya' => null],

            // Kategori Keahlian
            'Ahli_Pertama|III/a' => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => 'Ahli_Pertama'],
            'Ahli_Pertama|III/b' => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => true,  'jenjang_berikutnya' => 'Ahli_Muda'],
            'Ahli_Muda|III/c'    => ['koefisien' => 25.000, 'target_ak' => 100.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => 'Ahli_Muda'],
            'Ahli_Muda|III/d'    => ['koefisien' => 25.000, 'target_ak' => 100.000, 'naik_jenjang' => true,  'jenjang_berikutnya' => 'Ahli_Madya'],
            'Ahli_Madya|IV/a'    => ['koefisien' => 37.500, 'target_ak' => 150.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => 'Ahli_Madya'],
            'Ahli_Madya|IV/b'    => ['koefisien' => 37.500, 'target_ak' => 150.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => 'Ahli_Madya'],
            'Ahli_Madya|IV/c'    => ['koefisien' => 37.500, 'target_ak' => 150.000, 'naik_jenjang' => true,  'jenjang_berikutnya' => 'Ahli_Utama'],
            'Ahli_Utama|IV/d'    => ['koefisien' => 50.000, 'target_ak' => 200.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => 'Ahli_Utama'],
            'Ahli_Utama|IV/e'    => ['koefisien' => 50.000, 'target_ak' => 0.000,   'naik_jenjang' => false, 'jenjang_berikutnya' => null],
        ];

        $key = "{$jenjangFungsional}|{$kodeGolongan}";
        if (isset($map[$key])) {
            return $map[$key];
        }

        $fallbackJenjang = [
            'Pemula'       => ['koefisien' => 3.750,  'target_ak' => 15.000,  'naik_jenjang' => true,  'jenjang_berikutnya' => 'Terampil'],
            'Terampil'     => ['koefisien' => 5.000,  'target_ak' => 20.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Mahir'        => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Penyelia'     => ['koefisien' => 25.000, 'target_ak' => 100.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Ahli_Pertama' => ['koefisien' => 12.500, 'target_ak' => 50.000,  'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Ahli_Muda'    => ['koefisien' => 25.000, 'target_ak' => 100.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Ahli_Madya'   => ['koefisien' => 37.500, 'target_ak' => 150.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => null],
            'Ahli_Utama'   => ['koefisien' => 50.000, 'target_ak' => 200.000, 'naik_jenjang' => false, 'jenjang_berikutnya' => null],
        ];

        return $fallbackJenjang[$jenjangFungsional] ?? [
            'koefisien'          => 12.500,
            'target_ak'          => 50.000,
            'naik_jenjang'       => false,
            'jenjang_berikutnya' => null,
        ];
    }

    /**
     * Persentase Konversi Predikat Kinerja SKP & Peningkatan Pendidikan (PermenPANRB 1/2023)
     */
    public function getPersentasePredikat(string $predikat): float
    {
        $rates = [
            'SANGAT_BAIK'            => 150.00,
            'BAIK'                   => 100.00,
            'BUTUH_PERBAIKAN'        => 75.00,
            'KURANG'                 => 50.00,
            'SANGAT_KURANG'          => 25.00,
            'IJAZAH_LINIER_25_PERSEN'=> 25.00,
        ];

        return $rates[strtoupper($predikat)] ?? 100.00;
    }

    /**
     * Rumus resmi e-Kinerja BKN: (Jumlah Bulan / 12) x Persentase Predikat x Koefisien Tahunan
     */
    public function hitungAkProporsional(
        int $bulanMulai,
        int $bulanSelesai,
        string $predikat,
        float $koefisienTahunan
    ): float {
        $jumlahBulan = max(1, min(12, ($bulanSelesai - $bulanMulai) + 1));
        $persentase = $this->getPersentasePredikat($predikat);

        $ak = ($jumlahBulan / 12) * ($persentase / 100) * $koefisienTahunan;

        return round($ak, 3);
    }

    /**
     * Deteksi otomatis jalur & parameter awal KP dari data Pegawai (master_jabatan & master_golongan)
     */
    public function deteksiParameterPegawai(Pegawai $pegawai, ?string $kodeGolongan = null): array
    {
        $jabatan = $pegawai->jabatanAktif ?? $pegawai->jabatan ?? null;
        $isFungsional = $jabatan && $jabatan->jenis_jabatan === 'Fungsional';
        $infoTubel = $this->getInfoTubelUntukKp($pegawai->id);

        if (!$isFungsional) {
            return [
                'jalur_kp'            => 'REGULER_STRUKTURAL',
                'jenjang_jf_saat_ini' => null,
                'koefisien_tahunan'   => null,
                'target_ak'           => null,
                'perlu_naik_jenjang'  => false,
                'jenjang_berikutnya'  => null,
                'info_tubel'          => $infoTubel,
            ];
        }

        $jenjang = $jabatan->jenjang_fungsional;
        $aturan = $this->getAturanJenjangJf($jenjang, $kodeGolongan);

        return [
            'jalur_kp'            => 'FUNGSIONAL',
            'jenjang_jf_saat_ini' => $jenjang,
            'koefisien_tahunan'   => $aturan['koefisien'],
            'target_ak'           => $aturan['target_ak'],
            'perlu_naik_jenjang'  => $aturan['naik_jenjang'],
            'jenjang_berikutnya'  => $aturan['jenjang_berikutnya'],
            'info_tubel'          => $infoTubel,
        ];
    }

    /**
     * Hitung Proyeksi Tanggal KP (Membedakan Jalur Reguler vs Fungsional 12 Periode BKN)
     */
    public function hitungProyeksiKp(
        string $jalurKp,
        $tmtPangkat,
        ?float $targetAk = null,
        ?float $akTerkumpul = 0,
        ?float $koefisienTahunan = null,
        ?Carbon $tanggalReferensi = null,
        ?int $pegawaiId = null
    ): array {
        $tmt = $tmtPangkat instanceof Carbon ? $tmtPangkat->copy() : Carbon::parse($tmtPangkat);
        $infoTubel = $pegawaiId ? $this->getInfoTubelUntukKp($pegawaiId) : null;
        $suffixTubel = $infoTubel ? ' [' . $infoTubel['label_peringatan'] . ']' : '';

        // 1. Jalur Reguler / Struktural / Pelaksana: tetap +4 tahun + geser hari kerja aktif
        if ($jalurKp !== 'FUNGSIONAL') {
            $hasil = $this->hariKerjaService->hitungProyeksiTanggal($tmt, 4);
            return [
                'tanggal_periode_bkn_murni' => $hasil['tanggal_dasar_plus_tahun'],
                'proyeksi_kp_berikutnya'    => $hasil['tanggal_hari_kerja'],
                'digeser'                   => $hasil['digeser'],
                'info_tubel'                => $infoTubel,
                'keterangan'                => 'Proyeksi Reguler (+4 Tahun dari TMT Pangkat)' . $suffixTubel,
            ];
        }

        // 2. Jalur Jabatan Fungsional:
        $minimalDuaTahun = $tmt->copy()->addYears(2);

        $baseEndOfMonth = ($tanggalReferensi ?? now())->copy()->endOfMonth();
        if ($baseEndOfMonth->lt($tmt)) {
            $baseEndOfMonth = $tmt->copy()->endOfMonth();
        }

        $target = (float) ($targetAk ?? 0);
        $terkumpul = (float) ($akTerkumpul ?? 0);
        $sisaAk = max(0, $target - $terkumpul);

        if ($sisaAk <= 0) {
            $kandidatTanggal = $baseEndOfMonth->gt($minimalDuaTahun) ? $baseEndOfMonth : $minimalDuaTahun;
        } else {
            $koef = (float) ($koefisienTahunan ?: 12.500);
            $akPerBulan = $koef / 12;
            $bulanDibutuhkan = (int) ceil($sisaAk / $akPerBulan);

            $estimasiSelesaiKumpul = $baseEndOfMonth->copy()->addMonthsNoOverflow($bulanDibutuhkan)->endOfMonth();
            $kandidatTanggal = $estimasiSelesaiKumpul->gt($minimalDuaTahun) ? $estimasiSelesaiKumpul : $minimalDuaTahun;
        }

        $periodeBknMurni = $this->snapKePeriodeKpBkn($kandidatTanggal);
        $periodeHariKerja = $this->hariKerjaService->geserKeHariKerjaBerikutnya($periodeBknMurni);

        $ketDasar = $sisaAk <= 0
            ? 'Target AK terpenuhi, dipetakan ke Periode KP BKN terdekat'
            : 'Estimasi AK penuh dalam ' . ceil($sisaAk / (($koefisienTahunan ?: 12.5) / 12)) . ' bulan (asumsi predikat Baik)';

        return [
            'tanggal_periode_bkn_murni' => $periodeBknMurni->toDateString(),
            'proyeksi_kp_berikutnya'    => $periodeHariKerja->toDateString(),
            'digeser'                   => !$periodeBknMurni->equalTo($periodeHariKerja),
            'info_tubel'                => $infoTubel,
            'keterangan'                => $ketDasar . $suffixTubel,
        ];
    }

    /**
     * Memetakan tanggal ke 12 periode KP BKN (tanggal 1 setiap bulan sesuai PerBKN No. 4 Tahun 2025)
     */
    public function snapKePeriodeKpBkn(Carbon $tanggal): Carbon
    {
        $tgl = $tanggal->copy()->startOfDay();

        if ($tgl->day === 1) {
            return $tgl;
        }

        return $tgl->addMonthNoOverflow()->startOfMonth();
    }

    /**
     * Hitung ulang total AK terkumpul & perbarui proyeksi tanggal pada record RiwayatPangkat
     */
    public function sinkronisasiAkDanProyeksi(RiwayatPangkat $riwayatPangkat): RiwayatPangkat
    {
        $totalPak = (float) $riwayatPangkat->riwayatPak()->sum('ak_diperoleh');
        $akTerkumpul = round((float) $riwayatPangkat->ak_dasar_awal + $totalPak, 3);

        $pakTerakhir = $riwayatPangkat->riwayatPak()->first();
        $tanggalPatokan = $pakTerakhir
            ? Carbon::create($pakTerakhir->tahun_penilaian, $pakTerakhir->bulan_selesai, 1)->endOfMonth()
            : now();

        $proyeksi = $this->hitungProyeksiKp(
            $riwayatPangkat->jalur_kp,
            $riwayatPangkat->tmt_pangkat,
            (float) $riwayatPangkat->target_ak,
            $akTerkumpul,
            (float) $riwayatPangkat->koefisien_tahunan,
            $tanggalPatokan,
            $riwayatPangkat->pegawai_id
        );

        $riwayatPangkat->update([
            'ak_terkumpul'              => $akTerkumpul,
            'tanggal_periode_bkn_murni' => $proyeksi['tanggal_periode_bkn_murni'],
            'proyeksi_kp_berikutnya'    => $proyeksi['proyeksi_kp_berikutnya'],
        ]);

        return $riwayatPangkat->fresh();
    }
}