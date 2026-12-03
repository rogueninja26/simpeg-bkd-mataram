<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keluarga extends Model
{
    protected $table = 'keluarga';

    // Tabel public.keluarga di skema PostgreSQL Anda tidak memiliki kolom created_at / updated_at
    public $timestamps = false;

    protected $fillable = [
        // Kolom bawaan tabel public.keluarga
        'pegawai_id',
        'hubungan',
        'nama',
        'nik',
        'tgl_lahir',
        'pekerjaan',
        'masuk_tunjangan',

        // Kolom tambahan khusus Model DK
        'tempat_lahir',
        'jenis_kelamin',
        'nip_pasangan',
        'tgl_perkawinan',
        'tgl_cerai',
        'tgl_wafat',
        'status_anak',
        'nama_sekolah_kuliah',
        'status_perkawinan_anak',
        'status_pekerjaan_anak',
        'ditanggung_oleh',
        'keterangan',
    ];

    protected $casts = [
        'tgl_lahir'       => 'date',
        'tgl_perkawinan'  => 'date',
        'tgl_cerai'       => 'date',
        'tgl_wafat'       => 'date',
        'masuk_tunjangan' => 'boolean',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}