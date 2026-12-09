<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJabatan extends Model
{
    protected $table = 'master_jabatan';
    public $timestamps = false;

    protected $fillable = [
        'kode_jabatan_bkn',
        'nama_jabatan',
        'jenis_jabatan', // Struktural, Fungsional, Pelaksana, Non_ASN
        'eselon',
        'rumpun_jabatan',
        'instansi_pembina',
        'jenjang_fungsional',
        'kelompok_pelaksana',
        'kualifikasi_pendidikan_min',
        'kelas_jabatan',
        'pagu_tpp_dasar',
        'kebutuhan_abk',
        'is_aktif',
    ];

    protected $casts = [
        'kelas_jabatan'  => 'integer',
        'pagu_tpp_dasar' => 'decimal:2',
        'kebutuhan_abk'  => 'integer',
        'is_aktif'       => 'boolean',
    ];

    // Relasi ke pegawai yang sedang aktif menduduki jabatan ini
    public function pegawaiAktif()
    {
        return $this->hasMany(Pegawai::class, 'jabatan_aktif_id');
    }

    // Relasi ke riwayat jabatan pegawai
    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'jabatan_id');
    }
}