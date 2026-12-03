<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalDokumen extends Model
{
    protected $table = 'approval_dokumen';

    protected $fillable = [
        'nomor_tiket',
        'modul',
        'referensi_tabel',
        'referensi_id',
        'judul_dokumen',
        'pemohon_pegawai_id',
        'diajukan_oleh_user_id',
        'current_step_order',
        'current_approver_pegawai_id',
        'status',
        'qr_token',
        'signature_hash',
        'prefix_atas_nama',
        'final_signer_pegawai_id',
        'final_signed_at',
        'catatan_penolakan',
    ];

    protected $casts = [
        'final_signed_at' => 'datetime',
    ];

    public function pemohon()
    {
        return $this->belongsTo(Pegawai::class, 'pemohon_pegawai_id');
    }

    public function finalSigner()
    {
        return $this->belongsTo(Pegawai::class, 'final_signer_pegawai_id');
    }

    public function steps()
    {
        return $this->hasMany(ApprovalStep::class, 'approval_dokumen_id')->orderBy('step_order');
    }
}