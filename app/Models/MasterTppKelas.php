<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterTppKelas extends Model
{
    protected $table = 'master_tpp_kelas';
    public $timestamps = false;

    protected $fillable = [
        'kelas_jabatan',
        'kategori_asn', // PNS atau PPPK
        'pagu_tpp_maksimal',
        'dasar_hukum',
        'tahun_berlaku',
        'is_aktif',
    ];

    protected $casts = [
        'kelas_jabatan'     => 'integer',
        'pagu_tpp_maksimal' => 'decimal:2',
        'tahun_berlaku'     => 'integer',
        'is_aktif'          => 'boolean',
    ];
}