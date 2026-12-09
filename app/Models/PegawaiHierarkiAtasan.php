<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PegawaiHierarkiAtasan extends Model
{
    protected $table = 'pegawai_hierarki_atasan';

    protected $fillable = [
        'pegawai_id',
        'kategori_jabatan',
        'atasan_eselon_4_id',
        'atasan_eselon_3_id',
        'unit_bidang',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function atasanEselon4()
    {
        return $this->belongsTo(Pegawai::class, 'atasan_eselon_4_id');
    }

    public function atasanEselon3()
    {
        return $this->belongsTo(Pegawai::class, 'atasan_eselon_3_id');
    }
}