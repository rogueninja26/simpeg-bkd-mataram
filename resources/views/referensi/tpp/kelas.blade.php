@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-primary">Master Referensi BKN / Master TPP</span>
            <h1 class="text-2xl font-bold text-on-surface">Pagu TPP per Kelas Jabatan</h1>
            <p class="text-sm text-on-surface-variant mt-1">Besaran pagu maksimal Tambahan Penghasilan Pegawai (TPP) berdasarkan kelas jabatan (1–15) dan kategori ASN.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="document.getElementById('modalSalinTahun').classList.remove('hidden')"
                class="px-4 py-2 bg-secondary-container text-on-secondary-container text-sm font-semibold rounded-xl hover:opacity-90">
                Salin Pagu Tahun Lalu
            </button>
            <button type="button" onclick="openModalCreateKelas()"
                class="px-4 py-2 bg-primary-container text-on-primary text-sm font-semibold rounded-xl shadow-sm hover:opacity-95">
                + Tambah Pagu Kelas
            </button>
        </div>
    </div>

    {{-- Filter Tahun & Kategori ASN --}}
    <form method="GET" class="bg-surface-container-lowest p-4 rounded-2xl shadow-sm flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Tahun Berlaku</label>
            <select name="tahun" onchange="this.form.submit()" class="rounded-xl border-outline-variant text-sm">
                @foreach($daftarTahun as $th)
                    <option value="{{ $th }}" {{ $tahunAktif == $th ? 'selected' : '' }}>Tahun {{ $th }}</option>
                @endforeach
                @if(!$daftarTahun->contains((int)date('Y') + 1))
                    <option value="{{ (int)date('Y') + 1 }}" {{ $tahunAktif == ((int)date('Y') + 1) ? 'selected' : '' }}>Tahun {{ (int)date('Y') + 1 }}</option>
                @endif
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kategori ASN</label>
            <select name="kategori" onchange="this.form.submit()" class="rounded-xl border-outline-variant text-sm">
                <option value="">Semua Kategori (PNS & PPPK)</option>
                <option value="PNS" {{ $kategoriFilter === 'PNS' ? 'selected' : '' }}>PNS</option>
                <option value="PPPK" {{ $kategoriFilter === 'PPPK' ? 'selected' : '' }}>PPPK</option>
            </select>
        </div>
    </form>

    {{-- Tabel Pagu TPP --}}
    <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant/30">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-outline-variant/30 text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-center w-24">Kelas Jabatan</th>
                        <th class="px-4 py-3 text-center w-28">Kategori</th>
                        <th class="px-4 py-3 text-right">Pagu TPP Maksimal</th>
                        <th class="px-4 py-3 text-left">Dasar Hukum (Perwal)</th>
                        <th class="px-4 py-3 text-center">Tahun</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20">
                    @forelse($items as $item)
                        <tr class="hover:bg-surface-container-high/40">
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-container/15 text-primary font-bold">
                                    {{ $item->kelas_jabatan }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->kategori_asn === 'PNS' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                                    {{ $item->kategori_asn }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-on-surface">
                                Rp {{ number_format($item->pagu_tpp_maksimal, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-on-surface-variant">{{ $item->dasar_hukum ?? '-' }}</td>
                            <td class="px-4 py-3 text-center font-mono">{{ $item->tahun_berlaku }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->is_aktif ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEditKelas(@json($item))' class="text-primary font-semibold text-xs hover:underline">Edit</button>
                                <form action="{{ route('referensi.tpp.kelas.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pagu kelas ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-error font-semibold text-xs hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">Belum ada data pagu TPP untuk tahun {{ $tahunAktif }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Pagu Kelas --}}
<div id="modalKelas" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 id="modalKelasTitle" class="text-lg font-bold text-on-surface">Tambah Pagu TPP Kelas</h3>
            <button type="button" onclick="document.getElementById('modalKelas').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form id="formKelas" method="POST" action="{{ route('referensi.tpp.kelas.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="kelasMethod" value="POST">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kelas Jabatan (1–15) *</label>
                    <input type="number" name="kelas_jabatan" id="k_kelas_jabatan" required min="1" max="15" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Kategori ASN *</label>
                    <select name="kategori_asn" id="k_kategori_asn" required class="w-full rounded-xl border-outline-variant text-sm">
                        <option value="PNS">PNS</option>
                        <option value="PPPK">PPPK</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Pagu TPP Maksimal (Rp) *</label>
                <input type="number" name="pagu_tpp_maksimal" id="k_pagu_tpp_maksimal" required min="0" step="1000" class="w-full rounded-xl border-outline-variant text-sm">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Tahun *</label>
                    <input type="number" name="tahun_berlaku" id="k_tahun_berlaku" required value="{{ $tahunAktif }}" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-semibold text-on-surface mb-1">Dasar Hukum</label>
                    <input type="text" name="dasar_hukum" id="k_dasar_hukum" placeholder="Perwal Mataram No. ..." class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" name="is_aktif" id="k_is_aktif" value="1" checked class="rounded text-primary">
                <span>Pagu Aktif Digunakan</span>
            </label>

            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalKelas').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Salin Tahun --}}
<div id="modalSalinTahun" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex justify-between items-center">
            <h3 class="text-lg font-bold text-on-surface">Salin Pagu TPP Antar Tahun</h3>
            <button type="button" onclick="document.getElementById('modalSalinTahun').classList.add('hidden')" class="text-on-surface-variant text-xl">&times;</button>
        </div>
        <form method="POST" action="{{ route('referensi.tpp.kelas.salin-tahun') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Dari Tahun Sumber *</label>
                    <input type="number" name="tahun_sumber" required value="{{ $tahunAktif }}" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">Ke Tahun Target *</label>
                    <input type="number" name="tahun_target" required value="{{ $tahunAktif + 1 }}" class="w-full rounded-xl border-outline-variant text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface mb-1">Dasar Hukum Baru (Opsional)</label>
                <input type="text" name="dasar_hukum" placeholder="Kosongkan jika sama dengan tahun sumber" class="w-full rounded-xl border-outline-variant text-sm">
            </div>
            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalSalinTahun').classList.add('hidden')" class="px-4 py-2 text-sm rounded-xl hover:bg-surface-container-high">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-primary-container text-on-primary font-semibold rounded-xl">Salin Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalCreateKelas() {
    const form = document.getElementById('formKelas');
    form.reset();
    form.action = @json(route('referensi.tpp.kelas.store'));
    document.getElementById('kelasMethod').value = 'POST';
    document.getElementById('modalKelasTitle').textContent = 'Tambah Pagu TPP Kelas';
    document.getElementById('k_is_aktif').checked = true;
    document.getElementById('modalKelas').classList.remove('hidden');
}

function openModalEditKelas(item) {
    const form = document.getElementById('formKelas');
    form.action = @json(url('referensi/tpp/pagu-kelas')) + '/' + item.id;
    document.getElementById('kelasMethod').value = 'PUT';
    document.getElementById('modalKelasTitle').textContent = 'Edit Pagu TPP Kelas ' + item.kelas_jabatan;
    document.getElementById('k_kelas_jabatan').value = item.kelas_jabatan;
    document.getElementById('k_kategori_asn').value = item.kategori_asn;
    document.getElementById('k_pagu_tpp_maksimal').value = parseFloat(item.pagu_tpp_maksimal);
    document.getElementById('k_tahun_berlaku').value = item.tahun_berlaku;
    document.getElementById('k_dasar_hukum').value = item.dasar_hukum ?? '';
    document.getElementById('k_is_aktif').checked = Boolean(item.is_aktif);
    document.getElementById('modalKelas').classList.remove('hidden');
}
</script>
@endsection