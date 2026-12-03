@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master TPP</span>
            <h1 class="text-2xl font-bold text-on-surface">Ketentuan Potongan TPP</h1>
            <p class="text-sm text-on-surface-variant mt-1">Aturan pengurangan persentase TPP akibat keterlambatan masuk kerja, pulang cepat, tanpa keterangan (alpa), maupun hukuman disiplin.</p>
        </div>
        <button type="button" onclick="openModalCreatePot()"
            class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
            + Tambah Ketentuan Potongan
        </button>
    </div>

    {{-- Filter Kategori Pelanggaran --}}
    <div class="flex flex-wrap gap-2">
        @foreach([
            '' => 'Semua Kategori',
            'Terlambat' => 'Terlambat Masuk',
            'Pulang_Cepat' => 'Pulang Cepat',
            'Alpa' => 'Tanpa Keterangan (Alpa)',
            'Hukuman_Disiplin' => 'Hukuman Disiplin',
        ] as $val => $lbl)
            <a href="{{ route('referensi.tpp.potongan.index', $val ? ['kategori' => $val] : []) }}"
               class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all {{ $kategori === $val ? 'bg-primary-container text-on-primary' : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-high' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left">Kategori</th>
                        <th class="px-4 py-3 text-left">Nama Aturan Pelanggaran</th>
                        <th class="px-4 py-3 text-center">Rentang Menit</th>
                        <th class="px-4 py-3 text-center">Potongan (%)</th>
                        <th class="px-4 py-3 text-left">Basis Pengurang</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($items as $item)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-error-container text-on-error-container">
                                    {{ str_replace('_', ' ', $item->kategori_pelanggaran) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-on-surface">{{ $item->nama_aturan }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs text-on-surface-variant">
                                @if(!is_null($item->batas_bawah_menit) || !is_null($item->batas_atas_menit))
                                    {{ $item->batas_bawah_menit ?? 0 }} – {{ $item->batas_atas_menit ?? '∞' }} menit
                                @else
                                    Per Kejadian / Hari
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-error">-{{ number_format($item->persentase_potongan, 2) }}%</td>
                            <td class="px-4 py-3 text-on-surface-variant text-xs">{{ str_replace('_', ' ', $item->basis_pengurang) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->is_aktif ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditPot(@json($item))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.tpp.potongan.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus ketentuan potongan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">Belum ada ketentuan potongan TPP terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Potongan --}}
<div id="modalPotongan" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalPotTitle" class="text-lg font-bold text-on-surface">Tambah Ketentuan Potongan</h3>
            <button type="button" onclick="document.getElementById('modalPotongan').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formPotongan" method="POST" action="{{ route('referensi.tpp.potongan.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="potMethod" value="POST">

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Kategori Pelanggaran *</label>
                <select name="kategori_pelanggaran" id="p_kategori_pelanggaran" required class="w-full rounded-xl border-outline-variant text-sm">
                    <option value="Terlambat">Terlambat Masuk Kerja</option>
                    <option value="Pulang_Cepat">Pulang Sebelum Waktunya</option>
                    <option value="Alpa">Tanpa Keterangan (Alpa)</option>
                    <option value="Hukuman_Disiplin">Hukuman Disiplin ASN</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Aturan *</label>
                <input type="text" name="nama_aturan" id="p_nama_aturan" required placeholder="Contoh: Terlambat 1 s.d. 30 menit" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Batas Bawah (Menit)</label>
                    <input type="number" name="batas_bawah_menit" id="p_batas_bawah_menit" min="0" placeholder="Opsional" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Batas Atas (Menit)</label>
                    <input type="number" name="batas_atas_menit" id="p_batas_atas_menit" min="0" placeholder="Opsional" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Potongan (%) *</label>
                    <input type="number" name="persentase_potongan" id="p_persentase_potongan" required min="0.01" max="100" step="0.01" placeholder="0.50" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Basis Pengurang *</label>
                    <select name="basis_pengurang" id="p_basis_pengurang" required class="w-full rounded-xl border-outline-variant text-sm">
                        <option value="Komponen_Disiplin">Komponen Disiplin</option>
                        <option value="Total_TPP">Total TPP Bulanan</option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" name="is_aktif" id="p_is_aktif" value="1" checked class="rounded text-primary">
                <span>Aturan Aktif</span>
            </label>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalPotongan').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreatePot() {
    const form = document.getElementById('formPotongan');
    form.reset();
    form.action = @json(route('referensi.tpp.potongan.store'));
    document.getElementById('potMethod').value = 'POST';
    document.getElementById('modalPotTitle').textContent = 'Tambah Ketentuan Potongan';
    document.getElementById('p_is_aktif').checked = true;
    document.getElementById('modalPotongan').classList.remove('hidden');
}

function openModalEditPot(item) {
    const form = document.getElementById('formPotongan');
    form.action = @json(url('referensi/tpp/potongan')) + '/' + item.id;
    document.getElementById('potMethod').value = 'PUT';
    document.getElementById('modalPotTitle').textContent = 'Edit Ketentuan Potongan';
    document.getElementById('p_kategori_pelanggaran').value = item.kategori_pelanggaran;
    document.getElementById('p_nama_aturan').value = item.nama_aturan;
    document.getElementById('p_batas_bawah_menit').value = item.batas_bawah_menit ?? '';
    document.getElementById('p_batas_atas_menit').value = item.batas_atas_menit ?? '';
    document.getElementById('p_persentase_potongan').value = parseFloat(item.persentase_potongan);
    document.getElementById('p_basis_pengurang').value = item.basis_pengurang;
    document.getElementById('p_is_aktif').checked = Boolean(item.is_aktif);
    document.getElementById('modalPotongan').classList.remove('hidden');
}
</script>
@endsection