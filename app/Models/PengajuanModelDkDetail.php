<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanModelDkDetail extends Model
{
    protected $table = 'pengajuan_model_dk_detail';
    public $timestamps = false;

    protected $fillable = [
        'pengajuan_dk_id',
        'keluarga_id',
        'kategori_tabel',
        'hubungan',
        'nama',
        'nik',
        'nip_pasangan',
        'tempat_lahir',
        'tgl_lahir',
        'jenis_kelamin',
        'tgl_perkawinan',
        'tgl_cerai',
        'tgl_wafat',
        'ditanggung_oleh',
        'status_anak',
        'nama_sekolah_kuliah',
        'status_perkawinan_anak',
        'status_pekerjaan_anak',
        'keterangan',
    ];

    protected $casts = [
        'tgl_lahir'      => 'date',
        'tgl_perkawinan' => 'date',
        'tgl_cerai'      => 'date',
        'tgl_wafat'      => 'date',
    ];
}