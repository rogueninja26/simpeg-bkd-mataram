<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterGolongan extends Model
{
    protected $table = 'master_golongan';
    public $timestamps = false;

    protected $fillable = [
        'kategori_asn', // PNS atau PPPK
        'kode_golongan',
        'nama_pangkat',
    ];
}