@extends('layouts.app')

@section('content')
@php
    $fields = $config['fields'];
    $hasField = function ($name) use ($fields) {
        return in_array($name, $fields, true);
    };
    $labelJenjang = [
        'Pemula' => 'Pemula', 'Terampil' => 'Terampil', 'Mahir' => 'Mahir', 'Penyelia' => 'Penyelia',
        'Ahli_Pertama' => 'Ahli Pertama', 'Ahli_Muda' => 'Ahli Muda', 'Ahli_Madya' => 'Ahli Madya', 'Ahli_Utama' => 'Ahli Utama',
    ];
    $labelPendidikan = [
        'SD' => 'SD', 'SMP' => 'SMP', 'SMA_SMK' => 'SMA / SMK',
        'D3' => 'D-III', 'D4_S1' => 'D-IV / S1', 'S2' => 'S2', 'S3' => 'S3',
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    {{-- Header & Sub-Menu Tab Navigasi --}}
    <div class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-blue-600">Master Referensi BKN / Master Jabatan</span>
                <h1 class="text-2xl font-bold text-slate-800">{{ $config['judul'] }}</h1>
                <p class="text-sm text-slate-500 mt-1">{{ $config['subjudul'] }}</p>
            </div>
            <button type="button" onclick="openModalCreate()"
                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm">
                + Tambah {{ $config['judul'] }}
            </button>
        </div>

        {{-- Tab Switcher 4 Jenis Jabatan --}}
        <div class="mt-5 border-b border-slate-200 flex space-x-6 overflow-x-auto">
            @foreach([
                'struktural' => 'Jabatan Struktural',
                'fungsional' => 'Jabatan Fungsional',
                'pelaksana'  => 'Jabatan Pelaksana',
                'non-asn'    => 'Jabatan Non-ASN',
            ] as $tabSlug => $tabLabel)
                <a href="{{ route('referensi.jabatan.index', $tabSlug) }}"
                   class="py-3 px-1 border-b-2 text-sm font-medium whitespace-nowrap {{ $slug === $tabSlug ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm">{{ session('warning') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    {{-- Pencarian Cepat --}}
    <form method="GET" class="mb-4 flex gap-2 max-w-md">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama jabatan{{ $slug === 'fungsional' ? ', rumpun, instansi pembina' : '' }}..."
            class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500">
        <button type="submit" class="px-4 py-2 bg-slate-800 text-white text-sm rounded-lg hover:bg-slate-700">Cari</button>
        @if(request('q'))
            <a href="{{ route('referensi.jabatan.index', $slug) }}" class="px-3 py-2 bg-slate-100 text-slate-600 text-sm rounded-lg">Reset</a>
        @endif
    </form>

    {{-- Tabel Data Dinamis per Jenis Jabatan --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 text-left w-12">No</th>
                        @if($hasField('kode_jabatan_bkn'))
                            <th class="px-4 py-3 text-left">Kode BKN</th>
                        @endif
                        <th class="px-4 py-3 text-left">{{ $slug === 'non-asn' ? 'Nama Posisi / Tugas' : 'Nama Jabatan' }}</th>
                        @if($hasField('eselon'))
                            <th class="px-4 py-3 text-center">Eselon</th>
                        @endif
                        @if($hasField('rumpun_jabatan'))
                            <th class="px-4 py-3 text-left">Rumpun Jabatan</th>
                        @endif
                        @if($hasField('instansi_pembina'))
                            <th class="px-4 py-3 text-left">Instansi Pembina</th>
                        @endif
                        @if($hasField('jenjang_fungsional'))
                            <th class="px-4 py-3 text-left">Jenjang</th>
                        @endif
                        @if($hasField('kelompok_pelaksana'))
                            <th class="px-4 py-3 text-left">Kelompok</th>
                        @endif
                        @if($hasField('kualifikasi_pendidikan_min'))
                            <th class="px-4 py-3 text-center">Min. Pendidikan</th>
                        @endif
                        @if($hasField('kelas_jabatan'))
                            <th class="px-4 py-3 text-center">Kelas</th>
                        @endif
                        @if($hasField('pagu_tpp_dasar'))
                            <th class="px-4 py-3 text-right">Standar Honor / Bulan</th>
                        @endif
                        @if($hasField('kebutuhan_abk'))
                            <th class="px-4 py-3 text-center">Kebutuhan ABK</th>
                        @endif
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $index => $item)
                        <tr class="hover:bg-slate-50 {{ !$item->is_aktif ? 'opacity-60 bg-slate-50/60' : '' }}">
                            <td class="px-4 py-3 text-slate-500">{{ $index + 1 }}</td>
                            @if($hasField('kode_jabatan_bkn'))
                                <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $item->kode_jabatan_bkn ?? '-' }}</td>
                            @endif
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $item->nama_jabatan }}</td>
                            @if($hasField('eselon'))
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-xs">{{ $item->eselon }}</span>
                                </td>
                            @endif
                            @if($hasField('rumpun_jabatan'))
                                <td class="px-4 py-3 text-slate-600">{{ $item->rumpun_jabatan ?? '-' }}</td>
                            @endif
                            @if($hasField('instansi_pembina'))
                                <td class="px-4 py-3 text-slate-600">{{ $item->instansi_pembina ?? '-' }}</td>
                            @endif
                            @if($hasField('jenjang_fungsional'))
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 text-xs font-medium">
                                        {{ $labelJenjang[$item->jenjang_fungsional] ?? $item->jenjang_fungsional }}
                                    </span>
                                </td>
                            @endif
                            @if($hasField('kelompok_pelaksana'))
                                <td class="px-4 py-3 text-slate-600">{{ $item->kelompok_pelaksana ?? '-' }}</td>
                            @endif
                            @if($hasField('kualifikasi_pendidikan_min'))
                                <td class="px-4 py-3 text-center text-slate-600">
                                    {{ $labelPendidikan[$item->kualifikasi_pendidikan_min] ?? '-' }}
                                </td>
                            @endif
                            @if($hasField('kelas_jabatan'))
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-slate-800 font-bold text-xs">
                                        {{ $item->kelas_jabatan }}
                                    </span>
                                </td>
                            @endif
                            @if($hasField('pagu_tpp_dasar'))
                                <td class="px-4 py-3 text-right font-mono text-slate-800">
                                    Rp {{ number_format($item->pagu_tpp_dasar, 0, ',', '.') }}
                                </td>
                            @endif
                            @if($hasField('kebutuhan_abk'))
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold text-xs">
                                        {{ (int) ($item->kebutuhan_abk ?? 0) }}
                                    </span>
                                </td>
                            @endif
                            <td class="px-4 py-3 text-center">
                                @if($item->is_aktif)
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700 font-medium">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-slate-200 text-slate-600 font-medium">Non-Aktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick='openModalEdit(@json($item))'
                                    class="text-blue-600 hover:text-blue-800 font-medium text-xs">Edit</button>
                                <form action="{{ route('referensi.jabatan.destroy', [$slug, $item->id]) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus jabatan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="px-4 py-8 text-center text-slate-400">Belum ada data {{ $config['judul'] }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit (Field Otomatis Sesuai Jenis Jabatan) --}}
<div id="modalJabatan" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-lg w-full shadow-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h3 id="modalTitle" class="text-lg font-bold text-slate-800">Tambah {{ $config['judul'] }}</h3>
            <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>

        <form id="formJabatan" method="POST" action="{{ route('referensi.jabatan.store', $slug) }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            @if($hasField('kode_jabatan_bkn'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kode Jabatan BKN <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="kode_jabatan_bkn" id="f_kode_jabatan_bkn" placeholder="Contoh: 1020304"
                        class="w-full rounded-lg border-slate-300 text-sm">
                </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">
                    {{ $slug === 'non-asn' ? 'Nama Posisi / Tugas' : 'Nama Jabatan' }} <span class="text-red-500">*</span>
                </label>
                <input type="text" name="nama_jabatan" id="f_nama_jabatan" required
                    placeholder="{{ $slug === 'fungsional' ? 'Contoh: Analis Keuangan Pusat dan Daerah (tanpa jenjang)' : '' }}"
                    class="w-full rounded-lg border-slate-300 text-sm">
            </div>

            @if($hasField('eselon'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Eselon <span class="text-red-500">*</span></label>
                    <select name="eselon" id="f_eselon" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">-- Pilih Eselon --</option>
                        @foreach(['II.a', 'II.b', 'III.a', 'III.b', 'IV.a', 'IV.b'] as $es)
                            <option value="{{ $es }}">{{ $es }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($hasField('rumpun_jabatan'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Rumpun Jabatan <span class="text-red-500">*</span></label>
                    <input type="text" name="rumpun_jabatan" id="f_rumpun_jabatan" required
                        list="list_rumpun" placeholder="Contoh: Keuangan, Manajemen, Komputer"
                        class="w-full rounded-lg border-slate-300 text-sm">
                    <datalist id="list_rumpun">
                        <option value="Keuangan">
                        <option value="Manajemen">
                        <option value="Kekomputeran">
                        <option value="Hukum dan Peradilan">
                        <option value="Arsiparis dan Pustakawan">
                    </datalist>
                </div>
            @endif

            @if($hasField('instansi_pembina'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Instansi Pembina <span class="text-red-500">*</span></label>
                    <input type="text" name="instansi_pembina" id="f_instansi_pembina" required
                        list="list_instansi_pembina" placeholder="Contoh: Kementerian Keuangan"
                        class="w-full rounded-lg border-slate-300 text-sm">
                    <datalist id="list_instansi_pembina">
                        <option value="Kementerian Keuangan">
                        <option value="Badan Kepegawaian Negara (BKN)">
                        <option value="Kementerian Dalam Negeri">
                        <option value="Kementerian PAN-RB">
                        <option value="Arsip Nasional Republik Indonesia (ANRI)">
                        <option value="Badan Pusat Statistik (BPS)">
                        <option value="Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah (LKPP)">
                    </datalist>
                </div>
            @endif

            @if($hasField('jenjang_fungsional'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jenjang Fungsional <span class="text-red-500">*</span></label>
                    <select name="jenjang_fungsional" id="f_jenjang_fungsional" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">-- Pilih Jenjang --</option>
                        <optgroup label="Kategori Keterampilan">
                            <option value="Pemula">Pemula</option>
                            <option value="Terampil">Terampil</option>
                            <option value="Mahir">Mahir</option>
                            <option value="Penyelia">Penyelia</option>
                        </optgroup>
                        <optgroup label="Kategori Keahlian">
                            <option value="Ahli_Pertama">Ahli Pertama</option>
                            <option value="Ahli_Muda">Ahli Muda</option>
                            <option value="Ahli_Madya">Ahli Madya</option>
                            <option value="Ahli_Utama">Ahli Utama</option>
                        </optgroup>
                    </select>
                </div>
            @endif

            @if($hasField('kelompok_pelaksana'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kelompok Pelaksana <span class="text-red-500">*</span></label>
                    <select name="kelompok_pelaksana" id="f_kelompok_pelaksana" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">-- Pilih Kelompok (PermenPANRB 45/2022) --</option>
                        <option value="Klerek">Klerek (Administrasi / Pelayanan)</option>
                        <option value="Operator">Operator (Pengoperasian Alat / Sistem)</option>
                        <option value="Teknisi">Teknisi (Pemeliharaan / Teknis Lapangan)</option>
                    </select>
                </div>
            @endif

            @if($hasField('kualifikasi_pendidikan_min'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kualifikasi Pendidikan Minimal <span class="text-red-500">*</span></label>
                    <select name="kualifikasi_pendidikan_min" id="f_kualifikasi_pendidikan_min" required class="w-full rounded-lg border-slate-300 text-sm">
                        <option value="">-- Pilih Pendidikan Minimal --</option>
                        @foreach($labelPendidikan as $kPend => $vPend)
                            <option value="{{ $kPend }}">{{ $vPend }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($hasField('kelas_jabatan'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kelas Jabatan <span class="text-red-500">*</span></label>
                    <input type="number" name="kelas_jabatan" id="f_kelas_jabatan" required min="1" max="15"
                        placeholder="Angka 1 - 15" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
            @endif

            @if($hasField('pagu_tpp_dasar'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Standar Honorarium Bulanan (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="pagu_tpp_dasar" id="f_pagu_tpp_dasar" required min="0" step="1000"
                        placeholder="Contoh: 2000000" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
            @endif

            @if($hasField('kebutuhan_abk'))
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kebutuhan ABK (Formasi) <span class="text-red-500">*</span></label>
                    <input type="number" name="kebutuhan_abk" id="f_kebutuhan_abk" required min="0" max="9999" value="0"
                        placeholder="Contoh: 2" class="w-full rounded-lg border-slate-300 text-sm">
                </div>
            @endif

            <div class="flex items-center pt-1">
                <input type="checkbox" name="is_aktif" id="f_is_aktif" value="1" checked
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <label for="f_is_aktif" class="ml-2 text-sm text-slate-700">Jabatan Aktif digunakan</label>
            </div>

            <div class="pt-4 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeModal()" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
const storeUrl = @json(route('referensi.jabatan.store', $slug));
const baseUpdateUrl = @json(url("referensi/jabatan/{$slug}"));
const judulJabatan = @json($config['judul']);

function openModalCreate() {
    const form = document.getElementById('formJabatan');
    form.reset();
    form.action = storeUrl;
    document.getElementById('formMethod').value = 'POST';
    document.getElementById('modalTitle').textContent = 'Tambah ' + judulJabatan;
    const abkEl = document.getElementById('f_kebutuhan_abk');
    if (abkEl) abkEl.value = 0;
    document.getElementById('f_is_aktif').checked = true;
    document.getElementById('modalJabatan').classList.remove('hidden');
}

function openModalEdit(item) {
    const form = document.getElementById('formJabatan');
    form.reset();
    form.action = `${baseUpdateUrl}/${item.id}`;
    document.getElementById('formMethod').value = 'PUT';
    document.getElementById('modalTitle').textContent = 'Edit ' + judulJabatan;

    const mapFields = [
        'kode_jabatan_bkn', 'nama_jabatan', 'eselon', 'rumpun_jabatan',
        'instansi_pembina', 'jenjang_fungsional', 'kelompok_pelaksana',
        'kualifikasi_pendidikan_min', 'kelas_jabatan', 'pagu_tpp_dasar', 'kebutuhan_abk'
    ];

    mapFields.forEach(field => {
        const el = document.getElementById('f_' + field);
        if (el) {
            if (field === 'kebutuhan_abk') {
                el.value = item[field] ?? 0;
            } else {
                el.value = item[field] ?? '';
            }
        }
    });

    document.getElementById('f_is_aktif').checked = Boolean(item.is_aktif);
    document.getElementById('modalJabatan').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('modalJabatan').classList.add('hidden');
}
</script>
@endsection