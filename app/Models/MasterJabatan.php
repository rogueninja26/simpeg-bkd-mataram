<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJabatan extends Model
{
    protected $table = 'master_jabatan';
    public $timestamps = false;

    protected $fillable = [
        'nama_jabatan',
        'jenis_jabatan', // Struktural, Fungsional, Pelaksana, Non_ASN
        'eselon',
        'kelas_jabatan',
        'pagu_tpp_dasar',
    ];

    protected $casts = [
        'kelas_jabatan'  => 'integer',
        'pagu_tpp_dasar' => 'decimal:2',
    ];
}