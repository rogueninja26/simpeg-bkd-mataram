<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MasterKlasifikasiSuratSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        $data = [
            // ==========================================
            // 1. PERJALANAN DINAS & SURAT TUGAS
            // ==========================================
            [
                'kode_klasifikasi'   => '000.1.2.3',
                'nama_klasifikasi'   => 'Perjalanan Dinas Pegawai (Dalam Negeri)',
                'modul_terkait'      => 'ST_SPPD',
                'sub_jenis'          => 'PERJALANAN_DINAS',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '000.1.3.3',
                'nama_klasifikasi'   => 'Perjalanan Dinas Pegawai (Luar Negeri)',
                'modul_terkait'      => 'ST_SPPD',
                'sub_jenis'          => 'PERJALANAN_DINAS_LN',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.1',
                'nama_klasifikasi'   => 'Surat Perintah Dinas / Surat Tugas (Non-SPPD)',
                'modul_terkait'      => 'ST_NON_SPPD',
                'sub_jenis'          => 'SURAT_TUGAS_UMUM',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],

            // ==========================================
            // 2. CUTI PEGAWAI (SESUAI ENUM jenis_cuti_enum)
            // ==========================================
            [
                'kode_klasifikasi'   => '800.1.11.2',
                'nama_klasifikasi'   => 'Cuti Sakit',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_Sakit',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.3',
                'nama_klasifikasi'   => 'Cuti Bersalin / Melahirkan',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_Melahirkan',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.4',
                'nama_klasifikasi'   => 'Cuti Tahunan',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_Tahunan',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.5',
                'nama_klasifikasi'   => 'Cuti Alasan Penting',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_Alasan_Penting',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.6',
                'nama_klasifikasi'   => 'Cuti Besar',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_Besar',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.7',
                'nama_klasifikasi'   => 'Cuti Di Luar Tanggungan Negara',
                'modul_terkait'      => 'CUTI',
                'sub_jenis'          => 'Cuti_CLTN',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],

            // ==========================================
            // 3. ADMINISTRASI KEPEGAWAIAN LAINNYA (OPSIONAL OUTPUT SIMPEG)
            // ==========================================
            [
                'kode_klasifikasi'   => '800.1.11.13',
                'nama_klasifikasi'   => 'Pengurusan Kenaikan Gaji Berkala (KGB), Mutasi Gaji / Tunjangan',
                'modul_terkait'      => 'KGB',
                'sub_jenis'          => 'KGB',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'kode_klasifikasi'   => '800.1.11.11',
                'nama_klasifikasi'   => 'Keterangan Penerimaan Pembayaran Penghasilan Pegawai (KP4 / Model DK)',
                'modul_terkait'      => 'MODEL_DK',
                'sub_jenis'          => 'MODEL_DK',
                'format_nomor_surat' => '{kode}/{urut}/BKD/{tahun}',
                'is_aktif'           => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ];

        foreach ($data as $row) {
            DB::table('master_klasifikasi_surat')->updateOrInsert(
                ['kode_klasifikasi' => $row['kode_klasifikasi']],
                $row
            );
        }
    }
}