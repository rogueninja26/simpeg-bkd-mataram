<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanModelDk extends Model
{
    protected $table = 'pengajuan_model_dk';

    protected $fillable = [
        'pegawai_id',
        'tahun_berlaku',
        'nomor_dokumen',
        'tgl_pengajuan',
        'snapshot_pegawai_json',
        'status_approval',
        'paraf_eselon4_id',
        'paraf_eselon4_at',
        'catatan_eselon4',
        'approve_eselon3_id',
        'approve_eselon3_at',
        'catatan_eselon3',
        'catatan_penolakan',
        'file_bukti_path',
        'created_by',
    ];

    protected $casts = [
        'snapshot_pegawai_json' => 'array',
        'tgl_pengajuan'         => 'date',
        'paraf_eselon4_at'      => 'datetime',
        'approve_eselon3_at'    => 'datetime',
    ];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function details()
    {
        return $this->hasMany(PengajuanModelDkDetail::class, 'pengajuan_dk_id');
    }

    public function pemarafEselon4()
    {
        return $this->belongsTo(Pegawai::class, 'paraf_eselon4_id');
    }

    public function penyetujuEselon3()
    {
        return $this->belongsTo(Pegawai::class, 'approve_eselon3_id');
    }
    public function approvalDokumen()
    {
        return $this->hasOne(\App\Models\ApprovalDokumen::class, 'referensi_id')
            ->where('modul', 'MODEL_DK')
            ->latest();
    }
}