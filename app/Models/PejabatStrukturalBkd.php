<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PejabatStrukturalBkd extends Model
{
    protected $table = 'pejabat_struktural_bkd';

    protected $fillable = [
        'kode_posisi',
        'nama_posisi',
        'pegawai_id',
        'nomenklatur_ttd',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public static function getByKode(string $kodePosisi): ?self
    {
        return static::with('pegawai')->where('kode_posisi', $kodePosisi)->first();
    }
}