@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master Organisasi</span>
            <h1 class="text-2xl font-bold text-on-surface">Master Golongan & Pangkat ASN</h1>
            <p class="text-sm text-on-surface-variant mt-1">Referensi golongan ruang kepangkatan BKN untuk PNS (I/a – IV/e) dan PPPK (I – XVII).</p>
        </div>
        <button type="button" onclick="openModalCreateGol()"
            class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
            + Tambah Golongan ASN
        </button>
    </div>

    {{-- Tab Filter PNS / PPPK --}}
    <div class="flex gap-2">
        @foreach(['' => 'Semua ASN', 'PNS' => 'Golongan PNS', 'PPPK' => 'Golongan PPPK'] as $val => $lbl)
            <a href="{{ route('referensi.organisasi.golongan.index', $val ? ['kategori' => $val] : []) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition-all {{ $kategori === $val ? 'bg-primary-container text-on-primary' : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-high' }}">
                {{ $lbl }}
            </a>
        @endforeach
    </div>

    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left w-14">No</th>
                        <th class="px-4 py-3 text-center w-32">Kategori ASN</th>
                        <th class="px-4 py-3 text-center w-36">Kode Golongan</th>
                        <th class="px-4 py-3 text-left">Nama Pangkat / Keterangan</th>
                        <th class="px-4 py-3 text-right w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($items as $i => $item)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3 text-on-surface-variant">{{ $i + 1 }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->kategori_asn === 'PNS' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                    {{ $item->kategori_asn }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-primary">{{ $item->kode_golongan }}</td>
                            <td class="px-4 py-3 font-medium text-on-surface">{{ $item->nama_pangkat }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditGol(@json($item))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.organisasi.golongan.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus golongan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-on-surface-variant">Belum ada data golongan ASN terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Golongan --}}
<div id="modalGolongan" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalGolTitle" class="text-lg font-bold text-on-surface">Tambah Golongan ASN</h3>
            <button type="button" onclick="document.getElementById('modalGolongan').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formGolongan" method="POST" action="{{ route('referensi.organisasi.golongan.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="golMethod" value="POST">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kategori ASN *</label>
                    <select name="kategori_asn" id="g_kategori_asn" required class="w-full rounded-xl border-outline-variant text-sm">
                        <option value="PNS">PNS</option>
                        <option value="PPPK">PPPK</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kode Golongan *</label>
                    <input type="text" name="kode_golongan" id="g_kode_golongan" required placeholder="III/a atau IX" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Nama Pangkat *</label>
                <input type="text" name="nama_pangkat" id="g_nama_pangkat" required placeholder="Contoh: Penata Muda / Golongan IX (S1)" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalGolongan').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreateGol() {
    const form = document.getElementById('formGolongan');
    form.reset();
    form.action = @json(route('referensi.organisasi.golongan.store'));
    document.getElementById('golMethod').value = 'POST';
    document.getElementById('modalGolTitle').textContent = 'Tambah Golongan ASN';
    document.getElementById('modalGolongan').classList.remove('hidden');
}

function openModalEditGol(item) {
    const form = document.getElementById('formGolongan');
    form.action = @json(url('referensi/organisasi/golongan')) + '/' + item.id;
    document.getElementById('golMethod').value = 'PUT';
    document.getElementById('modalGolTitle').textContent = 'Edit Golongan ASN';
    document.getElementById('g_kategori_asn').value = item.kategori_asn;
    document.getElementById('g_kode_golongan').value = item.kode_golongan;
    document.getElementById('g_nama_pangkat').value = item.nama_pangkat;
    document.getElementById('modalGolongan').classList.remove('hidden');
}
</script>
@endsection