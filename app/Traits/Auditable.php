<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait Auditable
{
    public function catatAudit(string $aksi, string $namaTabel, int$recordId, ?array $dataLama = null, ?array $dataBaru = null): void
    {
        AuditLog::create([
            'user_id'        => Auth::id(),
            'aksi'           => $aksi,
            'nama_tabel'     => $namaTabel,
            'record_id'      => $recordId,
            'data_lama_json' => $dataLama,
            'data_baru_json' => $dataBaru,
            'ip_address'     => Request::ip(),
        ]);
    }
}