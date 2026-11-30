@extends('layouts.app')

@section('title', 'Manajemen Akun & Peran - SIMPEG BKD Kota Mataram')

@section('content')
<div x-data="userAccountManager()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-surface-container-lowest p-6 rounded-2xl border border-outline-variant/40 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-primary text-xs font-semibold uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                <span>Administrasi Sistem (SuperAdmin)</span>
            </div>
            <h1 class="text-2xl font-bold text-on-surface">Manajemen Akun & Peran Pengguna</h1>
            <p class="text-sm text-on-surface-variant mt-1">Kelola username login, hak akses RBAC, penautan ke tabel pegawai, dan status keaktifan akun.</p>
        </div>
        <button @click="openCreateModal()" type="button"
                class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-95 transition shadow-sm">
            <span class="material-symbols-outlined text-[20px]">person_add</span>
            <span>Tambah Akun Baru</span>
        </button>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}"
          class="grid grid-cols-1 md:grid-cols-4 gap-4 bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant/40">
        <div class="md:col-span-2 relative">
            <span class="material-symbols-outlined absolute left-3 top-2.5 text-on-surface-variant text-[20px]">search</span>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari username login, nama pegawai, atau NIP/Nomor Induk..."
                   class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface focus:outline-none focus:border-primary">
        </div>
        <div>
            <select name="role_id" class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                <option value="">-- Semua Peran (RBAC) --</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>
                        {{ $role->nama_role }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <select name="status" class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                <option value="">Semua Status</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-container text-on-primary text-sm font-semibold">
                Filter
            </button>
        </div>
    </form>

    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">Username Login</th>
                        <th class="py-3.5 px-space-md">Peran (Role)</th>
                        <th class="py-3.5 px-space-md">Profil Pegawai Tertaut</th>
                        <th class="py-3.5 px-space-md">Login Terakhir</th>
                        <th class="py-3.5 px-space-md text-center">Status</th>
                        <th class="py-3.5 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @forelse($users as $u)
                        <tr class="hover:bg-surface-container-low/60 transition">
                            <td class="py-3.5 px-space-md">
                                <div class="font-mono font-bold text-on-surface">{{ $u->username_login }}</div>
                                <div class="text-xs text-on-surface-variant">ID Akun: #{{ $u->id }}</div>
                            </td>
                            <td class="py-3.5 px-space-md">
                                @php
                                    $badgeColor = [
                                        'SuperAdmin'           => 'bg-error-container text-on-error-container',
                                        'Operator_Kepegawaian' => 'bg-primary-container text-on-primary',
                                        'Pimpinan'             => 'bg-tertiary-container text-on-tertiary-container',
                                        'Pegawai'              => 'bg-secondary-container text-on-secondary-container',
                                    ][$u->role->nama_role ?? ''] ?? 'bg-surface-container text-on-surface';
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $badgeColor }}">
                                    {{ $u->role->nama_role ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-space-md">
                                @if($u->pegawai)
                                    <div class="font-semibold text-on-surface">
                                        {{ trim(($u->pegawai->gelar_depan ? $u->pegawai->gelar_depan.' ' : '') . $u->pegawai->nama_lengkap . ($u->pegawai->gelar_belakang ? ', '.$u->pegawai->gelar_belakang : '')) }}
                                    </div>
                                    <div class="text-xs text-on-surface-variant font-mono">Nomor Induk: {{ $u->pegawai->nomor_induk }}</div>
                                @else
                                    <span class="text-xs italic text-on-surface-variant">Akun Sistem (Belum Tertaut Pegawai)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-space-md font-mono text-xs text-on-surface-variant">
                                {{ $u->last_login ? \Carbon\Carbon::parse($u->last_login)->format('d/m/Y H:i') : 'Belum pernah' }}
                            </td>
                            <td class="py-3.5 px-space-md text-center">
                                <form method="POST" action="{{ route('admin.users.toggle-active', $u->id) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Klik untuk ubah status aktif"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold transition
                                            {{ $u->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200' }}">
                                        <span class="w-2 h-2 rounded-full {{ $u->is_active ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-space-md text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='openEditModal(@json($u))'
                                            class="p-2 rounded-lg text-primary hover:bg-primary-container/20 transition" title="Edit Akun & Peran">
                                        <span class="material-symbols-outlined text-[19px]">edit</span>
                                    </button>
                                    <button type="button"
                                            @click='openResetModal({{ $u->id }}, "{{ $u->username_login }}")'
                                            class="p-2 rounded-lg text-amber-700 hover:bg-amber-100 transition" title="Reset Password">
                                        <span class="material-symbols-outlined text-[19px]">key</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-on-surface-variant">Tidak ada data akun ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-outline-variant/30">
            {{ $users->links() }}
        </div>
    </div>

    <!-- Modal Tambah / Edit Akun -->
    <div x-show="showFormModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showFormModal = false" class="bg-surface-container-lowest w-full max-w-lg rounded-2xl border border-outline-variant p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <h3 class="text-lg font-bold text-on-surface" x-text="isEdit ? 'Ubah Akun & Peran Pengguna' : 'Tambah Akun Pengguna Baru'"></h3>
                <button @click="showFormModal = false" class="text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form :action="formAction" method="POST" class="mt-4 space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Username Login (Maks. 30) *</label>
                        <input type="text" name="username_login" x-model="form.username_login" maxlength="30" required
                               class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Peran RBAC *</label>
                        <select name="role_id" x-model="form.role_id" required
                                class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                            <option value="">-- Pilih Peran --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Tautkan ke Data Pegawai (Opsional)</label>
                    <select name="pegawai_id" x-model="form.pegawai_id"
                            class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                        <option value="">-- Tidak Ditautkan / Akun Khusus Sistem --</option>
                        @foreach($pegawaiList as $peg)
                            <option value="{{ $peg->id }}">{{ $peg->nomor_induk }} - {{ $peg->nama_lengkap }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-on-surface-variant mt-1">Mengubah tautan akan memperbarui <code>pegawai.user_id</code> ke akun ini.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">
                            <span x-text="isEdit ? 'Password Baru (Opsional)' : 'Password *'"></span>
                        </label>
                        <input type="password" name="password" :required="!isEdit" minlength="8"
                               class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" :required="!isEdit" minlength="8"
                               class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" id="is_active_chk" name="is_active" value="1" x-model="form.is_active"
                           class="rounded border-outline-variant text-primary focus:ring-primary">
                    <label for="is_active_chk" class="text-sm text-on-surface">Akun dalam status aktif (dapat login)</label>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-outline-variant/40">
                    <button type="button" @click="showFormModal = false"
                            class="px-4 py-2 rounded-xl border border-outline-variant text-sm font-medium text-on-surface">Batal</button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Reset Password -->
    <div x-show="showResetModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showResetModal = false" class="bg-surface-container-lowest w-full max-w-md rounded-2xl border border-outline-variant p-6 shadow-xl">
            <h3 class="text-lg font-bold text-on-surface">Reset Password Pengguna</h3>
            <p class="text-xs text-on-surface-variant mt-1">Atur ulang kata sandi untuk akun <strong x-text="resetTarget.username"></strong>.</p>

            <form :action="resetTarget.action" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Password Baru (Min. 8 karakter) *</label>
                    <input type="password" name="new_password" required minlength="8"
                           class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Ulangi Password Baru *</label>
                    <input type="password" name="new_password_confirmation" required minlength="8"
                           class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm text-on-surface">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-outline-variant/40">
                    <button type="button" @click="showResetModal = false"
                            class="px-4 py-2 rounded-xl border border-outline-variant text-sm font-medium">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-amber-600 text-white text-sm font-semibold">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function userAccountManager() {
    return {
        showFormModal: false,
        showResetModal: false,
        isEdit: false,
        formAction: '{{ route("admin.users.store") }}',
        form: {
            username_login: '',
            role_id: '',
            pegawai_id: '',
            is_active: true
        },
        resetTarget: { username: '', action: '' },
        openCreateModal() {
            this.isEdit = false;
            this.formAction = '{{ route("admin.users.store") }}';
            this.form = { username_login: '', role_id: '', pegawai_id: '', is_active: true };
            this.showFormModal = true;
        },
        openEditModal(user) {
            this.isEdit = true;
            this.formAction = `/admin-sistem/users/${user.id}`;
            this.form = {
                username_login: user.username_login,
                role_id: user.role_id,
                pegawai_id: user.pegawai ? user.pegawai.id : '',
                is_active: Boolean(user.is_active)
            };
            this.showFormModal = true;
        },
        openResetModal(id, username) {
            this.resetTarget = {
                username: username,
                action: `/admin-sistem/users/${id}/reset-password`
            };
            this.showResetModal = true;
        }
    }
}
</script>
@endpush
@endsection