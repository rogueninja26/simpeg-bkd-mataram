@extends('layouts.app')

@section('title', 'Audit Logs Global - SIMPEG BKD Kota Mataram')

@section('content')
<div x-data="auditDiffViewer()" class="space-y-6">
    <div class="bg-surface-container-lowest p-6 rounded-2xl border border-outline-variant/40 shadow-sm">
        <div class="flex items-center gap-2 text-primary text-xs font-semibold uppercase tracking-wider mb-1">
            <span class="material-symbols-outlined text-[18px]">security</span>
            <span>Jejak Audit & Keamanan Data PostgreSQL JSONB</span>
        </div>
        <h1 class="text-2xl font-bold text-on-surface">Peninjau Audit Logs Global</h1>
        <p class="text-sm text-on-surface-variant mt-1">Pemantauan seluruh aktivitas perubahan data lintas modul beserta komparasi atribut sebelum dan sesudah perubahan.</p>
    </div>

    <form method="GET" action="{{ route('admin.audit-logs.index') }}"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant/40">
        <div>
            <label class="block text-[11px] font-semibold text-on-surface-variant mb-1">Pengguna</label>
            <select name="user_id" class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-xs text-on-surface">
                <option value="">Semua User</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                        {{ $u->username_login }}{{ $u->pegawai ? ' — '.$u->pegawai->nama_lengkap : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-on-surface-variant mb-1">Aksi</label>
            <select name="aksi" class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-xs text-on-surface">
                <option value="">Semua Aksi</option>
                @foreach($daftarAksi as $aksi)
                    <option value="{{ $aksi }}" {{ request('aksi') === $aksi ? 'selected' : '' }}>{{ $aksi }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-on-surface-variant mb-1">Nama Tabel</label>
            <select name="nama_tabel" class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-xs text-on-surface">
                <option value="">Semua Tabel</option>
                @foreach($daftarTabel as $tbl)
                    <option value="{{ $tbl }}" {{ request('nama_tabel') === $tbl ? 'selected' : '' }}>{{ $tbl }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-on-surface-variant mb-1">Dari Tanggal</label>
            <input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-xs text-on-surface">
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-on-surface-variant mb-1">Sampai Tanggal</label>
            <input type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}"
                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-xs text-on-surface">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-primary text-on-primary text-xs font-semibold">
                Filter
            </button>
            <a href="{{ route('admin.audit-logs.index') }}" class="py-2 px-3 rounded-xl border border-outline-variant text-xs font-medium text-on-surface">
                Reset
            </a>
        </div>
    </form>

    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">Waktu (WITA)</th>
                        <th class="py-3.5 px-space-md">Pelaku (User)</th>
                        <th class="py-3.5 px-space-md">Aksi</th>
                        <th class="py-3.5 px-space-md">Tabel & Record ID</th>
                        <th class="py-3.5 px-space-md">IP Address</th>
                        <th class="py-3.5 px-space-md text-right">Inspeksi JSONB</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @forelse($logs as $log)
                        <tr class="hover:bg-surface-container-low/60 transition">
                            <td class="py-3 px-space-md whitespace-nowrap font-mono text-xs">
                                {{ optional($log->created_at)->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="py-3 px-space-md">
                                <div class="font-mono font-semibold">{{ $log->user->username_login ?? 'System / Seeder' }}</div>
                                @if($log->user && $log->user->pegawai)
                                    <div class="text-xs text-on-surface-variant">{{ $log->user->pegawai->nama_lengkap }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-space-md">
                                @php
                                    $aksiClass = str_contains($log->aksi, 'DELETE')
                                        ? 'bg-rose-100 text-rose-800'
                                        : (str_contains($log->aksi, 'CREATE')
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-amber-100 text-amber-800');
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-semibold {{ $aksiClass }}">
                                    {{ $log->aksi }}
                                </span>
                            </td>
                            <td class="py-3 px-space-md font-mono text-xs">
                                <span class="font-semibold text-primary">{{ $log->nama_tabel }}</span>
                                <span class="text-on-surface-variant">#{{ $log->record_id }}</span>
                            </td>
                            <td class="py-3 px-space-md font-mono text-xs text-on-surface-variant">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                            <td class="py-3 px-space-md text-right">
                                <button type="button"
                                        @click='openDiff(@json($log))'
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-primary-container text-on-primary text-xs font-semibold hover:opacity-90 transition">
                                    <span class="material-symbols-outlined text-[16px]">difference</span>
                                    <span>Lihat Diff</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-on-surface-variant">Belum ada rekaman audit log sesuai kriteria filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-outline-variant/30">
            {{ $logs->links() }}
        </div>
    </div>

    <!-- Modal Perbandingan Diff JSONB -->
    <div x-show="showDiffModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div @click.away="showDiffModal = false" class="bg-surface-container-lowest w-full max-w-4xl max-h-[90vh] flex flex-col rounded-2xl border border-outline-variant shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-outline-variant/40 bg-surface-container-low">
                <div>
                    <h3 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">compare_arrows</span>
                        <span>Komparasi Perubahan Data (JSONB Diff)</span>
                    </h3>
                    <p class="text-xs text-on-surface-variant font-mono mt-0.5">
                        Tabel: <strong x-text="selectedLog.nama_tabel"></strong> |
                        Record ID: <strong x-text="selectedLog.record_id"></strong> |
                        Aksi: <strong x-text="selectedLog.aksi"></strong>
                    </p>
                </div>
                <button @click="showDiffModal = false" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="p-6 overflow-y-auto space-y-6">
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-2">Ringkasan Perubahan Per Kolom</h4>
                    <div class="border border-outline-variant/50 rounded-xl overflow-hidden">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-surface-container text-on-surface-variant border-b border-outline-variant/40">
                                    <th class="py-2.5 px-3 w-1/4">Atribut / Kolom</th>
                                    <th class="py-2.5 px-3 w-[37.5%] bg-rose-50/60 text-rose-900">Data Lama (Before)</th>
                                    <th class="py-2.5 px-3 w-[37.5%] bg-emerald-50/60 text-emerald-900">Data Baru (After)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30 font-mono">
                                <template x-for="row in diffRows" :key="row.key">
                                    <tr :class="row.changed ? 'bg-amber-50/40' : ''">
                                        <td class="py-2 px-3 font-semibold text-on-surface" x-text="row.key"></td>
                                        <td class="py-2 px-3 break-all"
                                            :class="row.changed ? 'bg-rose-50 text-rose-800 font-semibold' : 'text-on-surface-variant'"
                                            x-text="row.oldVal"></td>
                                        <td class="py-2 px-3 break-all"
                                            :class="row.changed ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-on-surface-variant'"
                                            x-text="row.newVal"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <span class="block text-xs font-semibold text-rose-800 mb-1">Raw data_lama_json</span>
                        <pre class="p-3 rounded-xl bg-surface-container text-[11px] font-mono overflow-x-auto border border-outline-variant/40"
                             x-text="formatJson(selectedLog.data_lama_json)"></pre>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-emerald-800 mb-1">Raw data_baru_json</span>
                        <pre class="p-3 rounded-xl bg-surface-container text-[11px] font-mono overflow-x-auto border border-outline-variant/40"
                             x-text="formatJson(selectedLog.data_baru_json)"></pre>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3 border-t border-outline-variant/40 bg-surface-container-low flex justify-between items-center text-xs text-on-surface-variant">
                <span class="font-mono" x-text="'IP Pelaku: ' + (selectedLog.ip_address || '-')"></span>
                <button @click="showDiffModal = false" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-semibold">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function auditDiffViewer() {
    return {
        showDiffModal: false,
        selectedLog: {},
        diffRows: [],
        openDiff(log) {
            this.selectedLog = log;
            const oldObj = log.data_lama_json || {};
            const newObj = log.data_baru_json || {};
            const allKeys = Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));

            this.diffRows = allKeys.map(key => {
                const rawOld = oldObj[key] !== undefined ? JSON.stringify(oldObj[key]) : 'null';
                const rawNew = newObj[key] !== undefined ? JSON.stringify(newObj[key]) : 'null';
                return {
                    key: key,
                    oldVal: rawOld,
                    newVal: rawNew,
                    changed: rawOld !== rawNew
                };
            });
            this.showDiffModal = true;
        },
        formatJson(val) {
            return val ? JSON.stringify(val, null, 2) : 'null (Tidak ada data)';
        }
    }
}
</script>
@endpush
@endsection