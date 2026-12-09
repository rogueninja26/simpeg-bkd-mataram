<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class MasterPendidikanSeeder extends Seeder
{
    public function run(): void
    {
        $path = public_path('data/pendidikan.json');

        $existing = [
            'institusi' => [],
            'jurusan'   => [
                'SMA/SMK'      => [],
                'DIPLOMA'      => [],
                'SARJANA'      => [],
                'PASCASARJANA' => [],
            ],
        ];

        if (File::exists($path)) {
            $decoded = json_decode(File::get($path), true);
            if (is_array($decoded)) {
                $existing = array_merge($existing, $decoded);
            }
        }

        $seedInstitusi = [
            'Institut Pemerintahan Dalam Negeri (IPDN)',
            'Institut Pertanian Bogor (IPB)',
            'Institut Teknologi Bandung (ITB)',
            'Institut Teknologi Sepuluh Nopember (ITS)',
            'Politeknik Keuangan Negara STAN (PKN STAN)',
            'Politeknik Negeri Bali',
            'Politeknik Negeri Malang',
            'Politeknik Pariwisata Lombok',
            'Sekolah Tinggi Ilmu Ekonomi (STIE) AMM Mataram',
            'Sekolah Tinggi Ilmu Sosial dan Ilmu Politik (STISIP) Mbojo Bima',
            'SMA Negeri 1 Mataram',
            'SMA Negeri 2 Mataram',
            'SMA Negeri 3 Mataram',
            'SMA Negeri 5 Mataram',
            'SMK Negeri 1 Mataram',
            'SMK Negeri 2 Mataram',
            'SMK Negeri 3 Mataram',
            'Universitas 45 Mataram',
            'Universitas Airlangga (UNAIR)',
            'Universitas Brawijaya (UB)',
            'Universitas Bumigora',
            'Universitas Diponegoro (UNDIP)',
            'Universitas Gadjah Mada (UGM)',
            'Universitas Gunung Rinjani',
            'Universitas Hasanuddin (UNHAS)',
            'Universitas Indonesia (UI)',
            'Universitas Islam Al-Azhar Mataram (UNIZAR)',
            'Universitas Islam Negeri (UIN) Mataram',
            'Universitas Lambung Mangkurat',
            'Universitas Mahasaraswati Mataram',
            'Universitas Mataram (UNRAM)',
            'Universitas Muhammadiyah Mataram (UMMAT)',
            'Universitas Nahdlatul Ulama (UNU) NTB',
            'Universitas Nahdlatul Wathan (UNW) Mataram',
            'Universitas Padjadjaran (UNPAD)',
            'Universitas Pendidikan Mandalika (UNDIKMA)',
            'Universitas Pendidikan Ganesha (UNDIKSHA)',
            'Universitas Sebelas Maret (UNS)',
            'Universitas Teknologi Mataram (UTM)',
            'Universitas Teknologi Sumbawa (UTS)',
            'Universitas Terbuka (UT)',
            'Universitas Udayana (UNUD)',
        ];

        $seedJurusan = [
            'SMA/SMK' => [
                'Administrasi Perkantoran',
                'Akuntansi dan Keuangan Lembaga',
                'Ilmu Pengetahuan Alam (IPA)',
                'Ilmu Pengetahuan Sosial (IPS)',
                'Multimedia / Desain Komunikasi Visual',
                'Otomatisasi dan Tata Kelola Perkantoran',
                'Rekayasa Perangkat Lunak (RPL)',
                'Teknik Komputer dan Jaringan (TKJ)',
            ],
            'DIPLOMA' => [
                'D-I Kebendaharaan Negara',
                'D-I Pajak',
                'D-III Administrasi Bisnis',
                'D-III Administrasi Perkantoran',
                'D-III Akuntansi',
                'D-III Kearsipan',
                'D-III Keuangan dan Perbankan',
                'D-III Manajemen Informatika',
                'D-III Perpajakan',
                'D-III Sistem Informasi',
                'D-III Teknik Komputer',
                'D-IV Akuntansi Sektor Publik',
                'D-IV Keuangan Publik',
                'D-IV Manajemen Keuangan Negara',
                'D-IV Studi Kebijakan Publik',
            ],
            'SARJANA' => [
                'Administrasi Negara / Publik',
                'Akuntansi',
                'Akuntansi Sektor Publik',
                'Desain Komunikasi Visual',
                'Ekonomi Pembangunan',
                'Ekonomi Syariah',
                'Ilmu Administrasi Bisnis',
                'Ilmu Ekonomi',
                'Ilmu Hukum',
                'Ilmu Komunikasi',
                'Ilmu Komputer',
                'Ilmu Pemerintahan',
                'Manajemen',
                'Manajemen Keuangan',
                'Manajemen Sumber Daya Manusia',
                'Perbankan Syariah',
                'Perpajakan',
                'Rekayasa Perangkat Lunak',
                'Sistem Informasi',
                'Statistika',
                'Teknik Informatika',
                'Teknik Sipil',
            ],
            'PASCASARJANA' => [
                'Magister Administrasi Publik (MAP)',
                'Magister Akuntansi (M.Ak)',
                'Magister Ekonomi Pembangunan',
                'Magister Ilmu Ekonomi',
                'Magister Ilmu Hukum (MH)',
                'Magister Ilmu Komputer (M.Kom)',
                'Magister Ilmu Pemerintahan',
                'Magister Keuangan Daerah',
                'Magister Manajemen (MM)',
                'Magister Manajemen Keuangan',
                'Magister Manajemen Sumber Daya Manusia',
                'Magister Sistem Informasi',
                'Magister Teknologi Informasi',
                'Doktor Ilmu Ekonomi',
                'Doktor Ilmu Hukum',
                'Doktor Ilmu Manajemen',
            ],
        ];

        $mergedInstitusi = array_values(array_unique(array_merge($existing['institusi'], $seedInstitusi)));
        sort($mergedInstitusi, SORT_NATURAL | SORT_FLAG_CASE);
        $existing['institusi'] = $mergedInstitusi;

        foreach ($seedJurusan as $kategori => $list) {
            $current = $existing['jurusan'][$kategori] ?? [];
            $merged  = array_values(array_unique(array_merge($current, $list)));
            sort($merged, SORT_NATURAL | SORT_FLAG_CASE);
            $existing['jurusan'][$kategori] = $merged;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}