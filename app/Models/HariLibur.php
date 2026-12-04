<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    use HasFactory;

    protected $table = 'hari_libur';

    // Konstanta untuk konsistensi nilai di seluruh aplikasi
    public const JENIS_NASIONAL = 'NASIONAL';
    public const JENIS_CUTI_BERSAMA = 'CUTI_BERSAMA';
    public const JENIS_LOKAL_DAERAH = 'LOKAL_DAERAH';

    public const SUMBER_SYNC_API = 'SYNC_API';
    public const SUMBER_MANUAL = 'MANUAL';

    protected $fillable = [
        'tanggal',
        'keterangan',
        'jenis',
        'sumber',
        'is_aktif',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'is_aktif' => 'boolean',
    ];

    /**
     * Scope untuk mengambil hanya hari libur yang statusnya aktif.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    /**
     * Scope untuk memfilter hari libur berdasarkan rentang tahun.
     * Menggunakan whereBetween pada kolom tanggal (bukan whereYear)
     * agar PostgreSQL tetap memanfaatkan B-Tree Index secara optimal.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $tahunMulai
     * @param int|null $tahunAkhir
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRentangTahun($query, int $tahunMulai, ?int $tahunAkhir = null)
    {
        $tahunAkhir = $tahunAkhir ?? $tahunMulai;

        $tanggalAwal = sprintf('%04d-01-01', $tahunMulai);
        $tanggalAkhir = sprintf('%04d-12-31', $tahunAkhir);

        return $query->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir]);
    }

    /**
     * Helper statis untuk mengambil daftar tanggal merah aktif dalam format array string ['Y-m-d', ...].
     * Sangat ringan untuk dikirim ke JavaScript (@json) atau di-cache.
     *
     * @param int $tahunMulai
     * @param int|null $tahunAkhir
     * @return array
     */
    public static function getDaftarTanggalAktif(int $tahunMulai, ?int $tahunAkhir = null): array
    {
        return self::aktif()
            ->rentangTahun($tahunMulai, $tahunAkhir)
            ->orderBy('tanggal', 'asc')
            ->pluck('tanggal')
            ->map(function ($tanggal) {
                return $tanggal->format('Y-m-d');
            })
            ->values()
            ->toArray();
    }
}