<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPolaKerja extends Model
{
    protected $table = 'master_pola_kerja';
    public $timestamps = false;

    protected $fillable = [
        'nama_pola',
        'jam_masuk',
        'jam_pulang',
        'hari_kerja_json',
        'target_jam_mingguan',
    ];

    protected $casts = [
        'hari_kerja_json'     => 'array',
        'target_jam_mingguan' => 'integer',
    ];
}