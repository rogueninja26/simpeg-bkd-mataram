<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class SuratTugasSppd extends Model
{
    protected $table = 'surat_tugas_sppd';
    public $timestamps = true;

    public const KATEGORI_DALAM_KOTA        = 'Dalam_Kota';
    public const KATEGORI_LUAR_DAERAH       = 'Luar_Daerah';
    public const KATEGORI_ANGGARAN_OPD_LAIN = 'Anggaran_OPD_Lain';

    protected $fillable = [
        'kode_klasifikasi',
        'nomor_st',
        'nomor_sppd',
        'maksud_perjalanan',
        'kategori_tujuan',
        'lokasi_tujuan',
        'tgl_berangkat',
        'tgl_kembali',
        'sumber_anggaran',
        'instansi_pemberi_anggaran',
        'dasar_surat_opd_lain',
        'file_st_path',
        'file_sppd_path',
    ];

    protected $casts = [
        'tgl_berangkat' => 'date:Y-m-d',
        'tgl_kembali'   => 'date:Y-m-d',
    ];

    public function peserta()
    {
        return $this->hasMany(SppdPeserta::class, 'sppd_id');
    }

    public function pegawais()
    {
        return $this->belongsToMany(Pegawai::class, 'sppd_peserta', 'sppd_id', 'pegawai_id')
            ->withPivot(['id', 'peran_tim']);
    }

    /**
     * Scope RBAC: Pegawai biasa hanya melihat SPPD di mana dirinya tercatat sebagai peserta.
     */
    public function scopeAccessibleBy(Builder $query, $user): Builder
    {
        $roleName = optional($user->role)->nama_role;

        if (in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan'], true)) {
            return $query;
        }

        $pegawaiId = optional($user->pegawai)->id;

        return $query->whereHas('peserta', function (Builder $q) use ($pegawaiId) {
            $q->where('pegawai_id', $pegawaiId ?? 0);
        });
    }

    public function getDurasiHariAttribute(): int
    {
        if (!$this->tgl_berangkat || !$this->tgl_kembali) {
            return 0;
        }
        return $this->tgl_berangkat->diffInDays($this->tgl_kembali) + 1;
    }

    public function getKategoriLabelAttribute(): string
    {
        if ($this->kategori_tujuan === self::KATEGORI_LUAR_DAERAH) {
            return 'Luar Daerah';
        }
        if ($this->kategori_tujuan === self::KATEGORI_ANGGARAN_OPD_LAIN) {
            return 'Anggaran OPD Lain';
        }
        return 'Dalam Kota';
    }

    public function approvalDokumen()
    {
        return $this->hasOne(ApprovalDokumen::class, 'referensi_id')
            ->whereIn('modul', ['SPPD_DALAM', 'SPPD_LUAR'])
            ->latest();
    }
}