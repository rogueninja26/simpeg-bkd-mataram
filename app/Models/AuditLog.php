<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    public $timestamps = true;
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'aksi',
        'nama_tabel',
        'record_id',
        'data_lama_json',
        'data_baru_json',
        'ip_address',
    ];

    protected $casts = [
        'record_id'      => 'integer',
        'data_lama_json' => 'array',
        'data_baru_json' => 'array',
        'created_at'     => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}