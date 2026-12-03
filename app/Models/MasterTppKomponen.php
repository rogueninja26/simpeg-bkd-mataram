<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterTppKomponen extends Model
{
    protected $table = 'master_tpp_komponen';
    public $timestamps = false;

    protected $fillable = [
        'kode_komponen',
        'nama_komponen',
        'persentase_bobot',
        'basis_penilaian', // Presensi_Disiplin atau SKP_Kinerja
        'keterangan',
        'is_aktif',
    ];

    protected $casts = [
        'persentase_bobot' => 'decimal:2',
        'is_aktif'         => 'boolean',
    ];
}