<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterTppPotongan extends Model
{
    protected $table = 'master_tpp_potongan';
    public $timestamps = false;

    protected $fillable = [
        'kategori_pelanggaran', // Terlambat, Pulang_Cepat, Alpa, Hukuman_Disiplin
        'nama_aturan',
        'batas_bawah_menit',
        'batas_atas_menit',
        'persentase_potongan',
        'basis_pengurang', // Komponen_Disiplin atau Total_TPP
        'is_aktif',
    ];

    protected $casts = [
        'batas_bawah_menit'   => 'integer',
        'batas_atas_menit'    => 'integer',
        'persentase_potongan' => 'decimal:2',
        'is_aktif'            => 'boolean',
    ];
}