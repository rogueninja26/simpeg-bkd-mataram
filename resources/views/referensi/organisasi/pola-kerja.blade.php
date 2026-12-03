@extends('layouts.app')

@section('content')
@php
    $daftarHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
@endphp

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master Organisasi</span>
            <h1 class="text-2xl font-bold text-on-surface">Master Pola Kerja & Jam Presensi</h1>
            <p class="text-sm text-on-surface-variant mt-1">Pengaturan jadwal jam masuk, jam pulang, hari kerja efektif, dan beban jam kerja mingguan (Perpres 21/2023).</p>
        </div>
        <button type="button" onclick="openModalCreatePola()"
            class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
            + Tambah Pola Kerja
        </button>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left">Nama Pola Kerja</th>
                        <th class="px-4 py-3 text-center">Jam Masuk</th>
                        <th class="px-4 py-3 text-center">Jam Pulang</th>
                        <th class="px-4 py-3 text-left">Hari Kerja Aktif</th>
                        <th class="px-4 py-3 text-center">Target / Minggu</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($items as $item)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3 font-semibold text-on-surface">{{ $item->nama_pola }}</td>
                            <td class="px-4 py-3 text-center font-mono text-emerald-700 font-semibold">{{ substr($item->jam_masuk, 0, 5) }}</td>
                            <td class="px-4 py-3 text-center font-mono text-blue-700 font-semibold">{{ substr($item->jam_pulang, 0, 5) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach(($item->hari_kerja_json ?? []) as $hari)
                                        <span class="px-2 py-0.5 rounded bg-secondary-container text-on-secondary-container text-xs font-medium">{{ $hari }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-semibold">{{ $item->target_jam_mingguan }} Jam</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditPola(@json($item))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.organisasi.pola-kerja.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pola kerja ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-on-surface-variant">Belum ada data pola kerja terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Pola Kerja --}}
<div id="modalPola" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalPolaTitle" class="text-lg font-bold text-on-surface">Tambah Pola Kerja</h3>
            <button type="button" onclick="document.getElementById('modalPola').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formPola" method="POST" action="{{ route('referensi.organisasi.pola-kerja.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="polaMethod" value="POST">

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Pola Kerja *</label>
                <input type="text" name="nama_pola" id="pk_nama_pola" required placeholder="Contoh: Reguler 5 Hari Kerja (Senin - Jumat)" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Jam Masuk *</label>
                    <input type="time" name="jam_masuk" id="pk_jam_masuk" required value="07:30" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Jam Pulang *</label>
                    <input type="time" name="jam_pulang" id="pk_jam_pulang" required value="16:00" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Target Jam *</label>
                    <input type="number" name="target_jam_mingguan" id="pk_target_jam" required value="37" min="1" max="80" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-2">Hari Kerja Aktif *</label>
                <div class="grid grid-cols-4 gap-2">
                    @foreach($daftarHari as $hari)
                        <label class="flex items-center gap-1.5 text-xs text-on-surface bg-surface-container-low px-2.5 py-1.5 rounded-lg cursor-pointer">
                            <input type="checkbox" name="hari_kerja[]" value="{{ $hari }}" class="pk-hari-cb rounded text-primary"
                                {{ in_array($hari, ['Senin','Selasa','Rabu','Kamis','Jumat']) ? 'checked' : '' }}>
                            <span>{{ $hari }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalPola').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreatePola() {
    const form = document.getElementById('formPola');
    form.reset();
    form.action = @json(route('referensi.organisasi.pola-kerja.store'));
    document.getElementById('polaMethod').value = 'POST';
    document.getElementById('modalPolaTitle').textContent = 'Tambah Pola Kerja';
    document.querySelectorAll('.pk-hari-cb').forEach(cb => {
        cb.checked = ['Senin','Selasa','Rabu','Kamis','Jumat'].includes(cb.value);
    });
    document.getElementById('modalPola').classList.remove('hidden');
}

function openModalEditPola(item) {
    const form = document.getElementById('formPola');
    form.action = @json(url('referensi/organisasi/pola-kerja')) + '/' + item.id;
    document.getElementById('polaMethod').value = 'PUT';
    document.getElementById('modalPolaTitle').textContent = 'Edit Pola Kerja';
    document.getElementById('pk_nama_pola').value = item.nama_pola;
    document.getElementById('pk_jam_masuk').value = (item.jam_masuk || '').substring(0, 5);
    document.getElementById('pk_jam_pulang').value = (item.jam_pulang || '').substring(0, 5);
    document.getElementById('pk_target_jam').value = item.target_jam_mingguan;

    const aktifHari = Array.isArray(item.hari_kerja_json) ? item.hari_kerja_json : [];
    document.querySelectorAll('.pk-hari-cb').forEach(cb => {
        cb.checked = aktifHari.includes(cb.value);
    });

    document.getElementById('modalPola').classList.remove('hidden');
}
</script>
@endsection