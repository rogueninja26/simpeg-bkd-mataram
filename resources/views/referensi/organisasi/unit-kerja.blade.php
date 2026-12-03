@extends('layouts.app')

@section('content')
@php
    $badgeLevel = [
        'Badan'         => 'bg-primary-container text-on-primary',
        'Sekretariat'   => 'bg-secondary-container text-on-secondary-container',
        'Bidang'        => 'bg-sky-100 text-sky-800',
        'Subbag_Subbid' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master Organisasi</span>
            <h1 class="text-2xl font-bold text-on-surface">Master Unit Kerja (SOTK)</h1>
            <p class="text-sm text-on-surface-variant mt-1">Struktur organisasi berjenjang Badan Keuangan Daerah Kota Mataram.</p>
        </div>
        <button type="button" onclick="openModalCreateUnit()"
            class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
            + Tambah Unit Kerja
        </button>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left w-36">Kode Unit</th>
                        <th class="px-4 py-3 text-left">Nama Unit Kerja (Hierarki)</th>
                        <th class="px-4 py-3 text-center w-36">Level</th>
                        <th class="px-4 py-3 text-left">Induk Unit</th>
                        <th class="px-4 py-3 text-right w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($units as $unit)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-primary">{{ $unit->kode_unit }}</td>
                            <td class="px-4 py-3 font-medium text-on-surface">
                                <div class="flex items-center" style="padding-left: {{ $unit->depth * 24 }}px;">
                                    @if($unit->depth > 0)
                                        <span class="text-on-surface-variant mr-2">└─</span>
                                    @endif
                                    <span class="{{ $unit->depth === 0 ? 'font-bold text-primary' : '' }}">{{ $unit->nama_unit }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeLevel[$unit->level] ?? 'bg-slate-100' }}">
                                    {{ str_replace('_', ' / ', $unit->level) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-on-surface-variant">{{ $unit->parent->nama_unit ?? 'Pucuk Pimpinan (Root)' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditUnit(@json($unit))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.organisasi.unit-kerja.destroy', $unit->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus unit kerja ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-on-surface-variant">Belum ada data unit kerja terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Unit Kerja --}}
<div id="modalUnit" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalUnitTitle" class="text-lg font-bold text-on-surface">Tambah Unit Kerja</h3>
            <button type="button" onclick="document.getElementById('modalUnit').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formUnit" method="POST" action="{{ route('referensi.organisasi.unit-kerja.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="unitMethod" value="POST">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kode Unit *</label>
                    <input type="text" name="kode_unit" id="u_kode_unit" required placeholder="BKD-01.01" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Level Unit *</label>
                    <select name="level" id="u_level" required class="w-full rounded-xl border-outline-variant text-sm">
                        <option value="Badan">Badan</option>
                        <option value="Sekretariat">Sekretariat</option>
                        <option value="Bidang">Bidang</option>
                        <option value="Subbag_Subbid">Subbag / Subbid</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Unit Kerja *</label>
                <input type="text" name="nama_unit" id="u_nama_unit" required placeholder="Contoh: Bidang Penagihan dan Keberatan" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Unit Induk (Atasan Langsung)</label>
                <select name="parent_id" id="u_parent_id" class="w-full rounded-xl border-outline-variant text-sm">
                    <option value="">-- Tidak Ada (Unit Puncak / Badan) --</option>
                    @foreach($allUnits as $opt)
                        <option value="{{ $opt->id }}">[{{ $opt->kode_unit }}] {{ $opt->nama_unit }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalUnit').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreateUnit() {
    const form = document.getElementById('formUnit');
    form.reset();
    form.action = @json(route('referensi.organisasi.unit-kerja.store'));
    document.getElementById('unitMethod').value = 'POST';
    document.getElementById('modalUnitTitle').textContent = 'Tambah Unit Kerja';
    document.getElementById('modalUnit').classList.remove('hidden');
}

function openModalEditUnit(unit) {
    const form = document.getElementById('formUnit');
    form.action = @json(url('referensi/organisasi/unit-kerja')) + '/' + unit.id;
    document.getElementById('unitMethod').value = 'PUT';
    document.getElementById('modalUnitTitle').textContent = 'Edit Unit Kerja';
    document.getElementById('u_kode_unit').value = unit.kode_unit;
    document.getElementById('u_level').value = unit.level;
    document.getElementById('u_nama_unit').value = unit.nama_unit;
    document.getElementById('u_parent_id').value = unit.parent_id ?? '';
    document.getElementById('modalUnit').classList.remove('hidden');
}
</script>
@endsection