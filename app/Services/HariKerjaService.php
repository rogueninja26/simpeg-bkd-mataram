<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class HariKerjaService
{
    /**
     * Prefix cache untuk daftar hari libur per tahun.
     */
    private const CACHE_PREFIX = 'simpeg_hari_libur_aktif_';

    /**
     * Mengecek apakah suatu tanggal merupakan hari kerja aktif.
     * Bukan Sabtu/Minggu dan tidak terdaftar pada tabel hari_libur (is_aktif = true).
     *
     * @param Carbon $tanggal
     * @param bool $enamHariKerja Opsional jika ada unit kerja pelayanan 6 hari (Minggu saja libur)
     * @return bool
     */
    public function isHariKerja(Carbon $tanggal, bool $enamHariKerja = false): bool
    {
        // 1. Cek akhir pekan
        if ($enamHariKerja) {
            if ($tanggal->isSunday()) {
                return false;
            }
        } else {
            if ($tanggal->isWeekend()) { // Sabtu & Minggu
                return false;
            }
        }

        // 2. Cek tanggal merah di PostgreSQL via Cache per tahun
        $daftarLibur = $this->getDaftarLiburCached((int) $tanggal->year);

        return !in_array($tanggal->toDateString(), $daftarLibur, true);
    }

    /**
     * Menggeser tanggal ke hari kerja aktif berikutnya (Hari H kerja)
     * apabila tanggal awal jatuh pada akhir pekan atau hari libur nasional/daerah.
     *
     * @param Carbon $tanggal
     * @param bool $enamHariKerja
     * @return Carbon
     */
    public function geserKeHariKerjaBerikutnya(Carbon $tanggal, bool $enamHariKerja = false): Carbon
    {
        // Gunakan copy() agar objek Carbon asli tidak ikut bermutasi
        $hasil = $tanggal->copy()->startOfDay();

        // Batas pengaman 60 hari untuk mencegah infinite loop jika terjadi kesalahan konfigurasi
        $iterasi = 0;
        while (!$this->isHariKerja($hasil, $enamHariKerja) && $iterasi < 60) {
            $hasil->addDay();
            $iterasi++;
        }

        return $hasil;
    }

    /**
     * Menghitung proyeksi tanggal (+2 tahun untuk KGB, +4 tahun untuk KP).
     * Mengembalikan TMT murni (aturan BKN) sekaligus tanggal hari kerja aktif terdekat.
     *
     * @param string|Carbon $tanggalDasar
     * @param int $tambahTahun
     * @param bool $enamHariKerja
     * @return array{
     *     tmt_murni: Carbon,
     *     tanggal_hari_kerja: Carbon,
     *     apakah_digeser: bool,
     *     selisih_hari: int
     * }
     */
    public function hitungProyeksiTanggal($tanggalDasar, int $tambahTahun, bool $enamHariKerja = false): array
    {
        $dasar = $tanggalDasar instanceof Carbon
            ? $tanggalDasar->copy()->startOfDay()
            : Carbon::parse($tanggalDasar)->startOfDay();

        // Carbon addYears() otomatis menangani tahun kabisat (29 Feb -> 28 Feb)
        $tmtMurni = $dasar->copy()->addYears($tambahTahun);
        $tanggalHariKerja = $this->geserKeHariKerjaBerikutnya($tmtMurni, $enamHariKerja);

        return [
            'tmt_murni'          => $tmtMurni,
            'tanggal_hari_kerja' => $tanggalHariKerja,
            'apakah_digeser'     => !$tmtMurni->equalTo($tanggalHariKerja),
            'selisih_hari'       => $tmtMurni->diffInDays($tanggalHariKerja),
        ];
    }

    /**
     * Sinkronisasi data hari libur nasional dari API publik ke tabel hari_libur lokal.
     * Hanya melakukan insert/update pada data bersumber SYNC_API agar override manual operator tetap aman.
     *
     * @param int $tahun
     * @return array{
     *     success: bool,
     *     message: string,
     *     total_diproses: int,
     *     total_dilewati_manual: int
     * }
     */
    public function syncLiburNasional(int $tahun): array
    {
        // Endpoint API Hari Libur Indonesia (format JSON: [{"date":"2026-01-01","localName":"...","name":"..."}])
        $url = "https://date.nager.at/api/v3/PublicHolidays/{$tahun}/ID";

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get($url);

            if (!$response->successful()) {
                return [
                    'success'               => false,
                    'message'               => "Gagal terhubung ke server referensi libur (HTTP {$response->status()}).",
                    'total_diproses'        => 0,
                    'total_dilewati_manual' => 0,
                ];
            }

            $items = $response->json();

            if (!is_array($items) || empty($items)) {
                return [
                    'success'               => false,
                    'message'               => "Data hari libur untuk tahun {$tahun} belum tersedia pada sumber eksternal.",
                    'total_diproses'        => 0,
                    'total_dilewati_manual' => 0,
                ];
            }

            $diproses = 0;
            $dilewatiManual = 0;

            foreach ($items as $item) {
                if (empty($item['date'])) {
                    continue;
                }

                $tanggalStr = Carbon::parse($item['date'])->toDateString();
                $keterangan = trim($item['localName'] ?? $item['name'] ?? 'Hari Libur Nasional');

                // Cek apakah tanggal ini sudah pernah diinput/diubah secara MANUAL oleh operator BKD
                $existing = HariLibur::where('tanggal', $tanggalStr)->first();

                if ($existing && $existing->sumber === HariLibur::SUMBER_MANUAL) {
                    $dilewatiManual++;
                    continue;
                }

                HariLibur::updateOrCreate(
                    ['tanggal' => $tanggalStr],
                    [
                        'keterangan' => $keterangan,
                        'jenis'      => HariLibur::JENIS_NASIONAL,
                        'sumber'     => HariLibur::SUMBER_SYNC_API,
                        'is_aktif'   => true,
                    ]
                );

                $diproses++;
            }

            // Bersihkan cache tahun terkait agar perubahan langsung aktif
            $this->clearCacheTahun($tahun);

            return [
                'success'               => true,
                'message'               => "Sinkronisasi tahun {$tahun} berhasil ({$diproses} data diperbarui, {$dilewatiManual} data manual dipertahankan).",
                'total_diproses'        => $diproses,
                'total_dilewati_manual' => $dilewatiManual,
            ];
        } catch (Throwable $e) {
            Log::warning("Gagal sync hari libur tahun {$tahun}: " . $e->getMessage());

            return [
                'success'               => false,
                'message'               => 'Koneksi ke sumber eksternal gagal atau timeout. Sistem tetap menggunakan data kalender lokal.',
                'total_diproses'        => 0,
                'total_dilewati_manual' => 0,
            ];
        }
    }

    /**
     * Mengambil daftar tanggal libur aktif untuk satu tahun dengan caching 24 jam.
     *
     * @param int $tahun
     * @return array<int, string>
     */
    public function getDaftarLiburCached(int $tahun): array
    {
        $cacheKey = self::CACHE_PREFIX . $tahun;

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($tahun) {
            return HariLibur::getDaftarTanggalAktif($tahun, $tahun);
        });
    }

    /**
     * Menghapus cache hari libur untuk tahun tertentu.
     * Wajib dipanggil setiap kali operator menambah/mengubah/menghapus hari libur di CRUD.
     *
     * @param int $tahun
     * @return void
     */
    public function clearCacheTahun(int $tahun): void
    {
        Cache::forget(self::CACHE_PREFIX . $tahun);
    }
}