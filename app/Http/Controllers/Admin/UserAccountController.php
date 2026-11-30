<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserAccountRequest;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\User;
use App\Traits\Auditable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserAccountController extends Controller
{
    use Auditable;

    public function index(Request $request)
    {
        $query = User::with(['role', 'pegawai'])->orderBy('id', 'asc');

        if ($request->filled('search')) {
            $s = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('username_login', 'ILIKE', $s)
                  ->orWhereHas('pegawai', function ($qp) use ($s) {
                      $qp->where('nama_lengkap', 'ILIKE', $s)
                         ->orWhere('nomor_induk', 'ILIKE', $s);
                  });
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === '1');
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::orderBy('id')->get();
        $pegawaiList = Pegawai::select('id', 'user_id', 'nomor_induk', 'nama_lengkap')
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.users.index', compact('users', 'roles', 'pegawaiList'));
    }

    public function store(UserAccountRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'username_login' => $validated['username_login'],
                'role_id'        => $validated['role_id'],
                'password'       => Hash::make($validated['password']),
                'is_active'      => $request->boolean('is_active', true),
            ]);

            if (!empty($validated['pegawai_id'])) {
                Pegawai::where('id', $validated['pegawai_id'])->update(['user_id' => $user->id]);
            }

            $logBaru = collect($user->toArray())->except(['password'])->toArray();
            $logBaru['linked_pegawai_id'] = $validated['pegawai_id'] ?? null;

            $this->catatAudit('CREATE', 'users', (int) $user->id, null, $logBaru);
        });

        return redirect()->route('admin.users.index')->with('success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function update(UserAccountRequest $request, User $user)
    {
        $validated = $request->validated();
        $pegawaiSebelum = $user->pegawai ? $user->pegawai->id : null;

        $dataLama = collect($user->toArray())->except(['password'])->toArray();
        $dataLama['linked_pegawai_id'] = $pegawaiSebelum;

        $updatePayload = [
            'username_login' => $validated['username_login'],
            'role_id'        => $validated['role_id'],
            'is_active'      => $request->boolean('is_active'),
        ];

        if (!empty($validated['password'])) {
            $updatePayload['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $updatePayload, $validated, $pegawaiSebelum, $dataLama) {
            $user->update($updatePayload);

            $pegawaiBaruId = $validated['pegawai_id'] ?? null;
            if ($pegawaiBaruId && (int) $pegawaiBaruId !== (int) $pegawaiSebelum) {
                Pegawai::where('id', $pegawaiBaruId)->update(['user_id' => $user->id]);
            }

            $dataBaru = collect($user->fresh()->toArray())->except(['password'])->toArray();
            $dataBaru['linked_pegawai_id'] = $user->fresh()->pegawai ? $user->fresh()->pegawai->id : null;

            $this->catatAudit('UPDATE', 'users', (int) $user->id, $dataLama, $dataBaru);
        });

        return redirect()->route('admin.users.index')->with('success', 'Data akun dan peran pengguna diperbarui.');
    }

    public function toggleActive(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun SuperAdmin yang sedang digunakan.');
        }

        $dataLama = ['is_active' => $user->is_active];
        $user->is_active = !$user->is_active;
        $user->save();

        $this->catatAudit('UPDATE_STATUS', 'users', (int) $user->id, $dataLama, ['is_active' => $user->is_active]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun {$user->username_login} berhasil {$statusLabel}.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = Hash::make($request->new_password);
        $user->save();

        $this->catatAudit(
            'RESET_PASSWORD',
            'users',
            (int) $user->id,
            ['username_login' => $user->username_login, 'password' => '[REDACTED]'],
            ['username_login' => $user->username_login, 'password' => '[RESET_BY_SUPERADMIN]']
        );

        return back()->with('success', "Password akun {$user->username_login} berhasil direset.");
    }
}