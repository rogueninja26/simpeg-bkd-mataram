<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterUnitKerja extends Model
{
    protected $table = 'master_unit_kerja';
    public $timestamps = false;

    protected $fillable = [
        'parent_id',
        'kode_unit',
        'nama_unit',
        'level', // Badan, Secretariat, Bidang, Subbag_Subbid
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}