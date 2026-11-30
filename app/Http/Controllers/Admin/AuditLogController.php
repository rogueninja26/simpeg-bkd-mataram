<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with(['user.pegawai'])->orderByDesc('created_at')->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('nama_tabel')) {
            $query->where('nama_tabel', $request->nama_tabel);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('created_at', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_selesai);
        }

        $logs = $query->paginate(20)->withQueryString();

        $users = User::with('pegawai:id,user_id,nama_lengkap')
            ->select('id', 'username_login')
            ->orderBy('username_login')
            ->get();
        $daftarAksi = AuditLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');
        $daftarTabel = AuditLog::select('nama_tabel')->distinct()->orderBy('nama_tabel')->pluck('nama_tabel');

        return view('admin.audit_logs.index', compact('logs', 'users', 'daftarAksi', 'daftarTabel'));
    }
}