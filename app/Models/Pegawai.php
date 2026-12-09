<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use SoftDeletes;

    protected $table = 'pegawai';
    protected $guarded = ['id'];
    public $timestamps = false;

    protected $casts = [
        'is_aktif'             => 'boolean',
        'deleted_at'           => 'datetime',
        'tgl_lahir'            => 'date',
        'tmt_awal_masuk'       => 'date',
        'tmt_pns'              => 'date',
        'tahun_lulus_terakhir' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function unitKerja()
    {
        return $this->belongsTo(MasterUnitKerja::class, 'unit_kerja_aktif_id');
    }

    public function jabatan()
    {
        return $this->belongsTo(MasterJabatan::class, 'jabatan_aktif_id');
    }

    public function polaKerja()
    {
        return $this->belongsTo(MasterPolaKerja::class, 'pola_kerja_id');
    }

    public function dokumenEfile()
    {
        return $this->hasMany(DokumenEfile::class, 'pegawai_id');
    }

    // === RELASI TAHAP 2 (KONTRAK, KGB & KP) ===

    public function kontrakKerja()
    {
        return $this->hasMany(RiwayatKontrakKerja::class, 'pegawai_id')
                    ->orderBy('tgl_mulai_kontrak', 'desc');
    }

    public function kontrakAktif()
    {
        return $this->hasOne(RiwayatKontrakKerja::class, 'pegawai_id')
                    ->where('is_aktif', true)
                    ->latest('tgl_akhir_kontrak');
    }

    public function riwayatKgb()
    {
        return $this->hasMany(RiwayatKgb::class, 'pegawai_id')
                    ->orderBy('tmt_kgb', 'desc');
    }

    public function kgbTerakhir()
    {
        return $this->hasOne(RiwayatKgb::class, 'pegawai_id')
                    ->where('is_aktif', true);
    }

    public function riwayatPangkat()
    {
        return $this->hasMany(RiwayatPangkat::class, 'pegawai_id')
                    ->orderBy('tmt_pangkat', 'desc');
    }

    public function pangkatTerakhir()
    {
        return $this->hasOne(RiwayatPangkat::class, 'pegawai_id')
                    ->where('is_aktif', true);
    }

    public function jabatanAktif()
    {
        return $this->belongsTo(MasterJabatan::class, 'jabatan_aktif_id');
    }

    public function unitKerjaAktif()
    {
        return $this->belongsTo(MasterUnitKerja::class, 'unit_kerja_aktif_id');
    }

    // === RELASI TAHAP 3 (KELUARGA & MODEL DK) ===

    public function keluarga()
    {
        return $this->hasMany(Keluarga::class, 'pegawai_id')
                    ->orderBy('id', 'asc');
    }

    public function pengajuanModelDk()
    {
        return $this->hasMany(PengajuanModelDk::class, 'pegawai_id')
                    ->orderBy('created_at', 'desc');
    }

    // === RELASI HIERARKI ATASAN (APPROVAL TERPADU) ===

    public function hierarkiAtasan()
    {
        return $this->hasOne(PegawaiHierarkiAtasan::class, 'pegawai_id');
    }

    // === RELASI & HELPER RIWAYAT PENDIDIKAN ===

    public function riwayatPendidikan()
    {
        return $this->hasMany(RiwayatPendidikan::class, 'pegawai_id')
                    ->orderByDesc('tahun_lulus');
    }

    public function pendidikanTerakhir()
    {
        return $this->hasOne(RiwayatPendidikan::class, 'pegawai_id')
                    ->where('is_pendidikan_terakhir', true)
                    ->where('status_verifikasi', 'Terverifikasi');
    }

    /**
     * Sinkronisasi ulang snapshot pendidikan terakhir di tabel pegawai
     * jika record utama dihapus atau status verifikasinya berubah.
     */
    public function syncPendidikanTerakhir()
    {
        $terakhir = $this->riwayatPendidikan()
            ->where('status_verifikasi', 'Terverifikasi')
            ->get()
            ->sortByDesc(function ($item) {
                $bobot = RiwayatPendidikan::BOBOT_JENJANG[$item->jenjang] ?? 0;
                return ($bobot * 10000) + (int) $item->tahun_lulus;
            })
            ->first();

        if ($terakhir) {
            $terakhir->update(['is_pendidikan_terakhir' => true]);
        } else {
            $this->update([
                'pendidikan_terakhir_jenjang'   => null,
                'pendidikan_terakhir_jurusan'   => null,
                'pendidikan_terakhir_institusi' => null,
                'tahun_lulus_terakhir'          => null,
            ]);
        }
    }
}