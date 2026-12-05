<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\RiwayatTugasBelajar;
use App\Models\RiwayatPakFungsional;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Exception;

class TugasBelajarService
{
    protected $kpService;
    protected $approvalService;

    public function __construct(KenaikanPangkatService $kpService, ApprovalRoutingService $approvalService)
    {
        $this->kpService = $kpService;
        $this->approvalService = $approvalService;
    }

    /**
     * Deteksi otomatis skema studi yang diizinkan berdasarkan status kepegawaian
     */
    public function deteksiKelayakanPegawai(Pegawai $pegawai): array
    {
        $statusKepegawaian = strtoupper($pegawai->status_kepegawaian ?? $pegawai->jenis_pegawai ?? 'PNS');
        $isPppk = str_contains($statusKepegawaian, 'PPPK');
        $pangkatAktif = $pegawai->riwayatPangkat()->where('is_aktif', true)->first();

        $isJf = $pangkatAktif && $pangkatAktif->jalur_kp === 'FUNGSIONAL';
        $targetAkKp = $pangkatAktif ? (float) $pangkatAktif->target_ak : 0;
        $estimasiAk25Persen = ($isJf && !$isPppk && $targetAkKp > 0)
            ? round($targetAkKp * 0.25, 2)
            : 0;

        return [
            'is_pppk'              => $isPppk,
            'status_kepegawaian'   => $statusKepegawaian,
            'is_jf'                => $isJf,
            'riwayat_pangkat_id'   => $pangkatAktif ? $pangkatAktif->id : null,
            'pangkat_label'        => $pangkatAktif ? ($pangkatAktif->pangkat_golongan ?? '-') : '-',
            'target_ak_kp'         => $targetAkKp,
            'estimasi_ak_25'       => $estimasiAk25Persen,
            'opsi_jenis_tubel'     => $isPppk
                ? ['IZIN_KULIAH_MANDIRI' => 'Izin Kuliah Biaya Mandiri di Luar Jam Dinas (Khusus PPPK)']
                : [
                    'TIDAK_DIBEBASKAN' => 'Tugas Belajar Tidak Dibebaskan dari Jabatan (Biaya Mandiri / Luar Jam Kerja)',
                    'DIBEBASKAN'       => 'Tugas Belajar Dibebaskan dari Tugas Jabatan (Beasiswa / Biaya Instansi)',
                ],
        ];
    }

    /**
     * Hitung otomatis kewajiban ikatan dinas (dalam bulan) sesuai SE MenPANRB 28/2021
     */
    public function hitungMasaIkatanDinas(string $jenisTubel, Carbon $mulai, Carbon $selesai): int
    {
        $durasiBulan = max(1, $mulai->diffInMonths($selesai));

        if ($jenisTubel === 'DIBEBASKAN') {
            return $durasiBulan * 2; // 2N
        }

        if ($jenisTubel === 'TIDAK_DIBEBASKAN') {
            return $durasiBulan * 1; // 1N
        }

        return 0; // PPPK non-ikatan dinas tubel
    }

    /**
     * Simpan pengajuan baru Tugas Belajar / Izin Kuliah Mandiri & kirim tiket ke Pusat Approval
     */
    public function ajukanTugasBelajar(array $data, int $userId): RiwayatTugasBelajar
    {
        return DB::transaction(function () use ($data, $userId) {
            $pegawai = Pegawai::with(['jabatanAktif', 'riwayatPangkat'])->findOrFail($data['pegawai_id']);
            $kelayakan = $this->deteksiKelayakanPegawai($pegawai);

            // Guard regulasi: PPPK tidak boleh mengambil skema Tugas Belajar PNS
            if ($kelayakan['is_pppk'] && $data['jenis_tubel'] !== 'IZIN_KULIAH_MANDIRI') {
                throw new Exception('Pegawai berstatus PPPK hanya dapat mengajukan Izin Kuliah Mandiri di luar jam dinas.');
            }

            $mulai = Carbon::parse($data['tanggal_mulai']);
            $selesai = Carbon::parse($data['tanggal_selesai_rencana']);
            $ikatanDinas = $this->hitungMasaIkatanDinas($data['jenis_tubel'], $mulai, $selesai);
            $hasSkAwal = !empty($data['nomor_sk_tubel']);

            $tubel = RiwayatTugasBelajar::create([
                'pegawai_id'              => $pegawai->id,
                'riwayat_pangkat_id'      => $kelayakan['riwayat_pangkat_id'],
                'jenis_tubel'             => $data['jenis_tubel'],
                'sumber_biaya'            => $kelayakan['is_pppk'] ? 'MANDIRI' : $data['sumber_biaya'],
                'nama_sponsor_beasiswa'   => $data['nama_sponsor_beasiswa'] ?? null,
                'jenjang_pendidikan'      => $data['jenjang_pendidikan'],
                'program_studi'           => $data['program_studi'],
                'institusi_pendidikan'    => $data['institusi_pendidikan'],
                'akreditasi_prodi'        => $data['akreditasi_prodi'],
                'nomor_sk_akreditasi'     => $data['nomor_sk_akreditasi'] ?? null,
                'is_linier_jabatan'       => (bool) ($data['is_linier_jabatan'] ?? false),
                'tanggal_mulai'           => $mulai,
                'tanggal_selesai_rencana' => $selesai,
                'masa_ikatan_dinas_bulan' => $ikatanDinas,
                'nomor_sk_tubel'          => $data['nomor_sk_tubel'] ?? null,
                'tanggal_sk_tubel'        => $data['tanggal_sk_tubel'] ?? null,
                'status_tubel'            => $hasSkAwal ? 'AKTIF_KULIAH' : 'DIAJUKAN',
                'keterangan'              => $data['keterangan'] ?? null,
                'created_by'              => $userId,
            ]);

            // Otomatis kirim ke antrean Paraf & TTE Kepala Badan (Pusat Approval)
            if (!$hasSkAwal && Schema::hasTable('approval_dokumen')) {
                $namaPegawai = $pegawai->nama_lengkap ?? $pegawai->nama ?? 'Pegawai ASN';
                $skemaLabel = $data['jenis_tubel'] === 'IZIN_KULIAH_MANDIRI'
                    ? 'Izin Kuliah Mandiri'
                    : 'Tugas Belajar';

                $this->approvalService->initiateApproval([
                    'modul'              => 'TUGAS_BELAJAR',
                    'referensi_tabel'    => 'riwayat_tugas_belajar',
                    'referensi_id'       => $tubel->id,
                    'judul_dokumen'      => "Pengajuan {$skemaLabel} ({$data['jenjang_pendidikan']} {$data['program_studi']}) - {$namaPegawai}",
                    'pemohon_pegawai_id' => $pegawai->id,
                    'tanggal_dokumen'    => now()->toDateString(),
                ]);
            }

            return $tubel;
        });
    }

    /**
     * Selesaikan studi, catat Pertek Pencantuman Gelar BKN, perbarui gelar pegawai,
     * dan otomatis suntikkan 25% AK Peningkatan Pendidikan jika Pegawai JF & Ijazah Linier.
     */
    public function prosesLulusDanPencantumanGelar(RiwayatTugasBelajar $tubel, array $payload): RiwayatTugasBelajar
    {
        return DB::transaction(function () use ($tubel, $payload) {
            $pegawai = $tubel->pegawai;
            $statusBaru = !empty($payload['nomor_pertek_pg_bkn']) ? 'SELESAI_PG' : 'LULUS_MENUNGGU_PG';

            $tubel->update([
                'tanggal_lulus_aktual'  => $payload['tanggal_lulus_aktual'],
                'nomor_ijazah'          => $payload['nomor_ijazah'],
                'tanggal_ijazah'        => $payload['tanggal_ijazah'],
                'nomor_pertek_pg_bkn'   => $payload['nomor_pertek_pg_bkn'] ?? null,
                'tanggal_pertek_pg_bkn' => $payload['tanggal_pertek_pg_bkn'] ?? null,
                'gelar_depan_baru'      => $payload['gelar_depan_baru'] ?? null,
                'gelar_belakang_baru'   => $payload['gelar_belakang_baru'] ?? null,
                'status_tubel'          => $statusBaru,
            ]);

            // Jika Pertek PG BKN terbit, perbarui gelar pada master Pegawai
            if ($statusBaru === 'SELESAI_PG') {
                $updatePegawai = [];
                if (!empty($payload['gelar_depan_baru'])) {
                    $updatePegawai['gelar_depan'] = $payload['gelar_depan_baru'];
                }
                if (!empty($payload['gelar_belakang_baru'])) {
                    $updatePegawai['gelar_belakang'] = $payload['gelar_belakang_baru'];
                }
                if (!empty($updatePegawai)) {
                    $pegawai->update($updatePegawai);
                }
            }

            // Klaim Otomatis 25% AK Peningkatan Pendidikan untuk Jabatan Fungsional (PermenPANRB 1/2023)
            $klaimAk = (bool) ($payload['klaim_ak_25_jf'] ?? false);
            if ($klaimAk && !$tubel->is_klaim_ak_jf && $tubel->is_linier_jabatan && $tubel->jenis_tubel !== 'IZIN_KULIAH_MANDIRI') {
                $pangkatAktif = $pegawai->riwayatPangkat()->where('is_aktif', true)->first();

                if ($pangkatAktif && $pangkatAktif->jalur_kp === 'FUNGSIONAL' && (float) $pangkatAktif->target_ak > 0) {
                    $akTambahan = round((float) $pangkatAktif->target_ak * 0.25, 2);
                    $tglIjazah = Carbon::parse($payload['tanggal_ijazah']);

                    $pakEntry = RiwayatPakFungsional::create([
                        'riwayat_pangkat_id'  => $pangkatAktif->id,
                        'pegawai_id'          => $pegawai->id,
                        'tahun_penilaian'     => $tglIjazah->year,
                        'bulan_mulai'         => $tglIjazah->month,
                        'bulan_selesai'       => $tglIjazah->month,
                        'sumber_pak'          => 'PENINGKATAN_PENDIDIKAN',
                        'predikat_kinerja'    => 'IJAZAH_LINIER_25_PERSEN',
                        'persentase_predikat' => 25.00,
                        'koefisien_tahunan'   => $pangkatAktif->koefisien_tahunan,
                        'ak_diperoleh'        => $akTambahan,
                        'is_manual_override'  => true,
                        'nomor_sk_pak'        => $payload['nomor_pertek_pg_bkn'] ?? $payload['nomor_ijazah'],
                        'tanggal_sk_pak'      => $payload['tanggal_pertek_pg_bkn'] ?? $payload['tanggal_ijazah'],
                    ]);

                    $tubel->update([
                        'is_klaim_ak_jf'            => true,
                        'besaran_ak_diklaim'        => $akTambahan,
                        'riwayat_pak_fungsional_id' => $pakEntry->id,
                    ]);

                    // Sinkronisasi ulang proyeksi Kenaikan Pangkat BKN
                    $this->kpService->sinkronisasiAkDanProyeksi($pangkatAktif);
                }
            }

            return $tubel->fresh();
        });
    }
}