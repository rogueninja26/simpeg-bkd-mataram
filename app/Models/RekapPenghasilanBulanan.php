<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekapPenghasilanBulanan extends Model
{
    protected $table = 'rekap_penghasilan_bulanan';

    // Skema PostgreSQL tidak memiliki kolom created_at / updated_at
    public $timestamps = false;

    protected $fillable = [
        'pegawai_id',
        'bulan',
        'tahun',
        'jenis_pembayaran',
        'pagu_dasar',
        'skor_disiplin_persen',
        'skor_kinerja_persen',
        'potongan_absensi',
        'potongan_pajak_pph21',
        'nominal_bersih_cair',
        'status_pencairan',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'pagu_dasar' => 'decimal:2',
        'skor_disiplin_persen' => 'decimal:2',
        'skor_kinerja_persen' => 'decimal:2',
        'potongan_absensi' => 'decimal:2',
        'potongan_pajak_pph21' => 'decimal:2',
        'nominal_bersih_cair' => 'decimal:2',
    ];

    public const JENIS_PEMBAYARAN = [
        'TPP_PNS' => 'TPP PNS / CPNS',
        'TPP_PPPK_PENUH' => 'TPP PPPK Penuh Waktu',
        'PENGHASILAN_PPPK_PARUH' => 'Penghasilan PPPK Paruh Waktu',
        'HONOR_KONTRAK' => 'Honorarium Non-ASN / Kontrak',
    ];

    public const STATUS_PENCAIRAN = [
        'Draft' => 'Draft Perhitungan',
        'Diverifikasi_Kepegawaian' => 'Diverifikasi Kepegawaian',
        'Siap_Bayar_Bendahara' => 'Siap Bayar Bendahara',
        'Cair' => 'Sudah Cair',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getLabelJenisPembayaranAttribute(): string
    {
        return self::JENIS_PEMBAYARAN[$this->jenis_pembayaran] ?? $this->jenis_pembayaran;
    }

    public function getLabelStatusPencairanAttribute(): string
    {
        return self::STATUS_PENCAIRAN[$this->status_pencairan] ?? $this->status_pencairan;
    }
}