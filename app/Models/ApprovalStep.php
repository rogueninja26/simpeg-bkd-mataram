<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalStep extends Model
{
    protected $table = 'approval_steps';

    protected $fillable = [
        'approval_dokumen_id',
        'step_order',
        'tipe_aksi',
        'peran_label',
        'approver_pegawai_id',
        'status',
        'alasan_skip',
        'password_verified_hash',
        'step_signature_hash',
        'ip_address',
        'catatan',
        'acted_at',
    ];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    public function dokumen()
    {
        return $this->belongsTo(ApprovalDokumen::class, 'approval_dokumen_id');
    }

    public function approver()
    {
        return $this->belongsTo(Pegawai::class, 'approver_pegawai_id');
    }
}