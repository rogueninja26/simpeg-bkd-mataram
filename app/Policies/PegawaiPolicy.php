<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Pegawai;

class PegawaiPolicy
{
    // Bisa dilakukan oleh SuperAdmin, Operator_Kepegawaian, dan Pimpinan
    public function softDelete(User $user, Pegawai $targetPegawai): bool
    {
        // Cegah menghapus/mengarsipkan akun diri sendiri
        if ($user->id === $targetPegawai->user_id) {
            return false;
        }

        $role = strtolower($user->role->nama_role ?? '');
        $targetRole = strtolower($targetPegawai->user->role->nama_role ?? '');

        // Operator_Kepegawaian tidak boleh menonaktifkan akun SuperAdmin atau Pimpinan
        if ($role === 'operator_kepegawaian' && in_array($targetRole, ['superadmin', 'pimpinan'])) {
            return false;
        }

        return in_array($role, ['superadmin', 'operator_kepegawaian', 'pimpinan']);
    }

    // Pemulihan data arsip (SuperAdmin & Pimpinan)
    public function restore(User $user, Pegawai $targetPegawai): bool
    {
        $role = strtolower($user->role->nama_role ?? '');
        return in_array($role, ['superadmin', 'pimpinan']);
    }

    // Hapus permanen HANYA untuk SuperAdmin
    public function forceDelete(User $user, Pegawai $targetPegawai): bool
    {
        if ($user->id === $targetPegawai->user_id) {
            return false;
        }

        $role = strtolower($user->role->nama_role ?? '');
        return $role === 'superadmin';
    }
}