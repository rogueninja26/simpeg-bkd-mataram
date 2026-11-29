<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SppdPeserta extends Model
{
    protected $table = 'sppd_peserta';
    public $timestamps = false;

    public const PERAN_PENANGGUNG_JAWAB = 'Penanggung_Jawab';
    public const PERAN_KETUA_TIM        = 'Ketua_Tim';
    public const PERAN_ANGGOTA          = 'Anggota';

    protected $fillable = [
        'sppd_id',
        'pegawai_id',
        'peran_tim',
    ];

    public function sppd()
    {
        return $this->belongsTo(SuratTugasSppd::class, 'sppd_id');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function getPeranLabelAttribute(): string
    {
        $map = [
            self::PERAN_PENANGGUNG_JAWAB => 'Penanggung Jawab',
            self::PERAN_KETUA_TIM        => 'Ketua Tim',
            self::PERAN_ANGGOTA          => 'Anggota',
        ];

        return $map[$this->peran_tim] ?? $this->peran_tim;
    }
}