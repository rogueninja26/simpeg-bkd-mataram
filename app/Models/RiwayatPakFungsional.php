<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPakFungsional extends Model
{
    protected $table = 'riwayat_pak_fungsional';

    protected $fillable = [
        'riwayat_pangkat_id',
        'pegawai_id',
        'tahun_penilaian',
        'bulan_mulai',
        'bulan_selesai',
        'sumber_pak',
        'predikat_kinerja',
        'persentase_predikat',
        'koefisien_tahunan',
        'ak_diperoleh',
        'is_manual_override',
        'nomor_sk_pak',
        'tanggal_sk_pak',
        'keterangan',
        'created_by',
    ];

    protected $casts = [
        'tahun_penilaian'     => 'integer',
        'bulan_mulai'         => 'integer',
        'bulan_selesai'       => 'integer',
        'persentase_predikat' => 'decimal:2',
        'koefisien_tahunan'   => 'decimal:3',
        'ak_diperoleh'        => 'decimal:3',
        'is_manual_override'  => 'boolean',
        'tanggal_sk_pak'      => 'date',
    ];

    public function riwayatPangkat()
    {
        return $this->belongsTo(RiwayatPangkat::class, 'riwayat_pangkat_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getJumlahBulanAttribute(): int
    {
        return max(1, ($this->bulan_selesai - $this->bulan_mulai) + 1);
    }

    public function getLabelPeriodeAttribute(): string
    {
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $awal = $bulan[$this->bulan_mulai] ?? $this->bulan_mulai;
        $akhir = $bulan[$this->bulan_selesai] ?? $this->bulan_selesai;

        return "{$awal} – {$akhir} {$this->tahun_penilaian} ({$this->jumlah_bulan} bln)";
    }
}