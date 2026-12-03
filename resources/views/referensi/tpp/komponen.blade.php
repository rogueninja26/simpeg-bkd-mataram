@extends('layouts.app')

@section('content')
@php
    $isValid100 = abs($totalBobotAktif - 100) < 0.01;
    $labelBasis = [
        'Presensi_Disiplin' => 'Disiplin Kerja (Rekap Presensi)',
        'SKP_Kinerja'       => 'Produktivitas Kerja (Penilaian SKP)',
        'Kombinasi'         => 'Kombinasi Presensi & SKP',
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master TPP</span>
            <h1 class="text-2xl font-bold text-on-surface">Komponen dan Persentase TPP</h1>
            <p class="text-sm text-on-surface-variant mt-1">Pembagian bobot persentase komponen TPP (misal: Beban Kerja 40% dan Prestasi Kerja 60%).</p>
        </div>
        <button type="button" onclick="openModalCreateKomp()"
            class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
            + Tambah Komponen TPP
        </button>
    </div>

    {{-- Indikator Validasi Total Bobot 100% --}}
    <div class="p-4 rounded-2xl border flex items-center justify-between {{ $isValid100 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
        <div>
            <p class="font-bold text-sm">
                Total Bobot Komponen Aktif Saat Ini: <span class="font-mono text-base">{{ number_format($totalBobotAktif, 2) }}%</span>
            </p>
            <p class="text-xs mt-0.5">
                {{ $isValid100 ? 'Komposisi persentase komponen sudah tepat 100% dan siap digunakan pada kalkulasi TPP bulanan.' : 'Perhatian: Total bobot komponen aktif harus tepat 100.00% agar perhitungan pencairan TPP akurat.' }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isValid100 ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }}">
            {{ $isValid100 ? 'VALID (100%)' : 'BELUM 100%' }}
        </span>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Komponen TPP</th>
                        <th class="px-4 py-3 text-center">Bobot (%)</th>
                        <th class="px-4 py-3 text-left">Basis Penilaian</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($items as $item)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-primary">{{ $item->kode_komponen }}</td>
                            <td class="px-4 py-3 font-semibold text-on-surface">{{ $item->nama_komponen }}</td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-on-surface">{{ number_format($item->persentase_bobot, 2) }}%</td>
                            <td class="px-4 py-3 text-on-surface-variant">{{ $labelBasis[$item->basis_penilaian] ?? $item->basis_penilaian }}</td>
                            <td class="px-4 py-3 text-on-surface-variant text-xs">{{ $item->keterangan ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->is_aktif ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditKomp(@json($item))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.tpp.komponen.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus komponen ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">Belum ada komponen TPP terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Komponen --}}
<div id="modalKomponen" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalKompTitle" class="text-lg font-bold text-on-surface">Tambah Komponen TPP</h3>
            <button type="button" onclick="document.getElementById('modalKomponen').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formKomponen" method="POST" action="{{ route('referensi.tpp.komponen.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="kompMethod" value="POST">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kode Komponen *</label>
                    <input type="text" name="kode_komponen" id="c_kode_komponen" required placeholder="BEBAN_KERJA" class="w-full rounded-xl border-outline-variant text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Persentase Bobot (%) *</label>
                    <input type="number" name="persentase_bobot" id="c_persentase_bobot" required min="0.01" max="100" step="0.01" placeholder="40" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Komponen *</label>
                <input type="text" name="nama_komponen" id="c_nama_komponen" required placeholder="Contoh: TPP Beban Kerja" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Basis Penilaian *</label>
                <select name="basis_penilaian" id="c_basis_penilaian" required class="w-full rounded-xl border-outline-variant text-sm">
                    <option value="Presensi_Disiplin">Disiplin Kerja (Rekap Presensi)</option>
                    <option value="SKP_Kinerja">Produktivitas Kerja (Penilaian SKP)</option>
                    <option value="Kombinasi">Kombinasi Presensi & SKP</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Keterangan</label>
                <textarea name="keterangan" id="c_keterangan" rows="2" class="w-full rounded-xl border-outline-variant text-sm"></textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" name="is_aktif" id="c_is_aktif" value="1" checked class="rounded text-primary">
                <span>Komponen Aktif</span>
            </label>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalKomponen').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreateKomp() {
    const form = document.getElementById('formKomponen');
    form.reset();
    form.action = @json(route('referensi.tpp.komponen.store'));
    document.getElementById('kompMethod').value = 'POST';
    document.getElementById('modalKompTitle').textContent = 'Tambah Komponen TPP';
    document.getElementById('c_is_aktif').checked = true;
    document.getElementById('modalKomponen').classList.remove('hidden');
}

function openModalEditKomp(item) {
    const form = document.getElementById('formKomponen');
    form.action = @json(url('referensi/tpp/komponen')) + '/' + item.id;
    document.getElementById('kompMethod').value = 'PUT';
    document.getElementById('modalKompTitle').textContent = 'Edit Komponen TPP';
    document.getElementById('c_kode_komponen').value = item.kode_komponen;
    document.getElementById('c_nama_komponen').value = item.nama_komponen;
    document.getElementById('c_persentase_bobot').value = parseFloat(item.persentase_bobot);
    document.getElementById('c_basis_penilaian').value = item.basis_penilaian;
    document.getElementById('c_keterangan').value = item.keterangan ?? '';
    document.getElementById('c_is_aktif').checked = Boolean(item.is_aktif);
    document.getElementById('modalKomponen').classList.remove('hidden');
}
</script>
@endsection