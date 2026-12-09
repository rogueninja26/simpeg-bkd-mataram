@extends('layouts.app')

@section('title', 'Riwayat Pendidikan Pegawai - SIMPEG BKD Kota Mataram')

@section('content')
<div x-data="{
        openTambah: false,
        openEdit: false,
        editData: {
            id: null,
            pegawai_nama: '',
            jenjang: 'S-1',
            jurusan_prodi: '',
            nama_institusi: '',
            tahun_lulus: '',
            nomor_ijazah: '',
            tanggal_ijazah: '',
            is_pendidikan_terakhir: false,
            ijazah_url: null
        },
        previewUrl: null,
        previewTitle: '',
        bukaEdit(item) {
            this.editData = { ...item };
            this.openEdit = true;
            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent('set-pendidikan-edit', {
                    detail: {
                        jenjang: item.jenjang || 'S-1',
                        jurusan_prodi: item.jurusan_prodi || '',
                        nama_institusi: item.nama_institusi || '',
                        ijazah_url: item.ijazah_url || null
                    }
                }));
            });
        },
        bukaPreview(title, url) {
            this.previewTitle = title;
            this.previewUrl = url;
        }
     }"
     class="flex flex-col w-full space-y-space-lg">

    <!-- Header & Action -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[11px] uppercase tracking-wider font-bold">
                    Kompetensi &amp; IP ASN
                </span>
                <span class="text-xs text-on-surface-variant">Dimensi Kualifikasi Pendidikan Formal</span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Riwayat Pendidikan Pegawai</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Pengelolaan riwayat ijazah formal aparatur (bisa ditambah berjenjang atau dikurangi jika salah input, tanpa wajib dari SD) yang otomatis tersinkron dengan profil induk pegawai.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openTambah = true"
                    class="flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-primary text-on-primary hover:bg-primary-container font-label-lg text-label-lg transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Tambah Riwayat Pendidikan</span>
            </button>
        </div>
    </div>

    <!-- 5 Kartu Statistik (Seragam dengan Tugas Belajar & PG) -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-space-sm">
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
            <span class="font-label-sm text-xs text-on-surface-variant">Total Record Ijazah</span>
            <div class="font-headline-lg text-2xl font-bold text-primary mt-1 font-tabular-data">{{ $statistik['total'] }}</div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
            <span class="font-label-sm text-xs text-on-surface-variant">Pascasarjana (S-2 / S-3)</span>
            <div class="font-headline-lg text-2xl font-bold text-secondary mt-1 font-tabular-data">{{ $statistik['pascasarjana'] }}</div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
            <span class="font-label-sm text-xs text-on-surface-variant">Sarjana / D-IV</span>
            <div class="font-headline-lg text-2xl font-bold text-primary mt-1 font-tabular-data">{{ $statistik['sarjana'] }}</div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
            <span class="font-label-sm text-xs text-on-surface-variant">Diploma (D-I s.d. D-III)</span>
            <div class="font-headline-lg text-2xl font-bold text-amber-600 mt-1 font-tabular-data">{{ $statistik['diploma'] }}</div>
        </div>
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm col-span-2 md:col-span-1">
            <span class="font-label-sm text-xs text-on-surface-variant">Scan Ijazah Terunggah</span>
            <div class="font-headline-lg text-2xl font-bold text-emerald-600 mt-1 font-tabular-data">{{ $statistik['berijazah'] }}</div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- DAFTAR RIWAYAT PENDIDIKAN PEGAWAI                                   -->
    <!-- =================================================================== -->
    <div class="space-y-space-md">
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('pengembangan.pendidikan.index') }}"
              class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-4 relative">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-on-surface-variant text-[20px]">search</span>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama, NIP, prodi, kampus..."
                       class="w-full pl-10 pr-3 py-2 rounded-xl bg-surface text-sm text-on-surface focus:outline-none">
            </div>

            <div class="md:col-span-3">
                <select name="jenjang" class="w-full px-3 py-2 rounded-xl bg-surface text-sm text-on-surface focus:outline-none">
                    <option value="">Semua Jenjang Pendidikan</option>
                    @foreach(['S-3', 'S-2', 'S-1', 'D-IV', 'D-III', 'D-II', 'D-I', 'SMA/SMK', 'SMP', 'SD'] as $j)
                        <option value="{{ $j }}" {{ request('jenjang') === $j ? 'selected' : '' }}>{{ $j }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <select name="kelengkapan_ijazah" class="w-full px-3 py-2 rounded-xl bg-surface text-sm text-on-surface focus:outline-none">
                    <option value="">Semua Kelengkapan Berkas</option>
                    <option value="ada" {{ request('kelengkapan_ijazah') === 'ada' ? 'selected' : '' }}>Sudah Unggah Scan Ijazah</option>
                    <option value="belum" {{ request('kelengkapan_ijazah') === 'belum' ? 'selected' : '' }}>Belum Unggah Scan Ijazah</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-primary text-on-primary font-label-md text-sm font-semibold hover:bg-primary-container transition-all">
                    Filter
                </button>
                <a href="{{ route('pengembangan.pendidikan.index') }}" class="py-2 px-3 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm hover:bg-surface-container-highest">
                    Reset
                </a>
            </div>
        </form>

        <!-- Tabel Data Riwayat Pendidikan -->
        <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant/30 bg-surface-container-low/60 text-[11px] font-label-sm uppercase tracking-wider text-on-surface-variant">
                            <th class="py-3.5 px-4">Pegawai &amp; Unit Kerja</th>
                            <th class="py-3.5 px-4">Jenjang</th>
                            <th class="py-3.5 px-4">Program Studi &amp; Institusi</th>
                            <th class="py-3.5 px-4">Tahun &amp; No. Ijazah</th>
                            <th class="py-3.5 px-4">Status / e-File</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/20 text-sm">
                        @forelse($riwayatList as $item)
                            @php
                                $tglIjazahFmt = !empty($item->tanggal_ijazah)
                                    ? \Carbon\Carbon::parse($item->tanggal_ijazah)->format('Y-m-d')
                                    : '';
                                $payloadEdit = [
                                    'id'                     => $item->id,
                                    'pegawai_nama'           => $item->nama_pegawai_gelar . ' (' . $item->nomor_induk . ')',
                                    'jenjang'                => $item->jenjang,
                                    'jurusan_prodi'          => $item->jurusan_prodi ?? '',
                                    'nama_institusi'         => $item->nama_institusi,
                                    'tahun_lulus'            => $item->tahun_lulus,
                                    'nomor_ijazah'           => $item->nomor_ijazah ?? '',
                                    'tanggal_ijazah'         => $tglIjazahFmt,
                                    'is_pendidikan_terakhir' => (bool) $item->is_pendidikan_terakhir,
                                    'ijazah_url'             => $item->ijazah_url,
                                ];
                            @endphp
                            <tr class="hover:bg-surface-container-low/40 transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-primary">{{ $item->nama_pegawai_gelar }}</div>
                                    <div class="font-tabular-data text-xs text-on-surface-variant">NIP/ID: {{ $item->nomor_induk }}</div>
                                    <div class="text-[11px] text-on-surface-variant truncate max-w-[230px]">{{ $item->nama_unit ?? '-' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-lg bg-primary-container text-on-primary font-label-sm text-xs font-bold">
                                        {{ $item->jenjang }}
                                    </span>
                                    @if($item->is_pendidikan_terakhir)
                                        <div class="mt-1">
                                            <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-bold">
                                                Diakui / Terakhir
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-on-surface">{{ $item->jurusan_prodi ?: '-' }}</div>
                                    <div class="text-xs text-on-surface-variant">{{ $item->nama_institusi }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-tabular-data font-bold text-on-surface">Lulus {{ $item->tahun_lulus }}</div>
                                    <div class="text-xs text-on-surface-variant font-mono">{{ $item->nomor_ijazah ?: 'No. Ijazah belum diisi' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($item->ijazah_url)
                                        <button type="button"
                                                @click='bukaPreview(@json("Ijazah " . $item->jenjang . " - " . $item->nama_pegawai_gelar), @json($item->ijazah_url))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 hover:bg-emerald-200 text-xs font-semibold transition-colors">
                                            <span class="material-symbols-outlined text-[15px]">picture_as_pdf</span>
                                            <span>Lihat PDF</span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 text-xs font-semibold">
                                            <span class="material-symbols-outlined text-[15px]">warning</span>
                                            <span>Belum Upload</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click='bukaEdit(@json($payloadEdit))'
                                                title="Edit Riwayat Pendidikan"
                                                class="p-2 rounded-lg bg-surface-container-high hover:bg-secondary hover:text-on-secondary text-on-surface transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>

                                        <form action="{{ route('pengembangan.pendidikan.destroy', $item->id) }}" method="POST"
                                              onsubmit="return confirm('Hapus riwayat pendidikan {{ $item->jenjang }} ({{ $item->nama_institusi }}) milik {{ $item->nama_lengkap }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Hapus Riwayat Pendidikan"
                                                    class="p-2 rounded-lg bg-error-container/50 hover:bg-error text-error hover:text-on-error transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-on-surface-variant text-sm">
                                    Belum ada data riwayat pendidikan yang tercatat. Klik <strong>Tambah Riwayat Pendidikan</strong> untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL TAMBAH RIWAYAT PENDIDIKAN                                     -->
    <!-- =================================================================== -->
    <div x-show="openTambah" x-cloak class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="openTambah = false" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center sticky top-0 bg-surface-container-lowest z-10">
                <h3 class="font-headline-sm text-lg font-bold text-primary">Tambah Riwayat Pendidikan</h3>
                <button type="button" @click="openTambah = false" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
            </div>
            <form action="{{ route('pengembangan.pendidikan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Pilih Pegawai <span class="text-error">*</span></label>
                        <select name="pegawai_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                            @if($isAdmin)
                                <option value="">-- Pilih Pegawai BKD Kota Mataram --</option>
                            @endif
                            @foreach($pegawaiOptions as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->nama_lengkap }} ({{ $peg->nomor_induk }})</option>
                            @endforeach
                        </select>
                    </div>

                    @include('data-pegawai.partials._form-pendidikan', ['mode' => 'create'])

                    <div class="md:col-span-2 flex items-center gap-2 pt-1">
                        <input type="checkbox" id="tambah_is_terakhir" name="is_pendidikan_terakhir" value="1" class="rounded border-outline-variant text-primary">
                        <label for="tambah_is_terakhir" class="text-xs text-on-surface">
                            Jadikan sebagai <strong>Pendidikan Terakhir / Ijazah Diakui</strong> pada profil utama (jika tidak dicentang, sistem otomatis memilih jenjang tertinggi).
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                    <button type="button" @click="openTambah = false" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-label-md text-sm">Simpan Riwayat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL EDIT RIWAYAT PENDIDIKAN                                       -->
    <!-- =================================================================== -->
    <div x-show="openEdit" x-cloak class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="openEdit = false" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center sticky top-0 bg-surface-container-lowest z-10">
                <div>
                    <h3 class="font-headline-sm text-lg font-bold text-primary">Edit Riwayat Pendidikan</h3>
                    <p class="text-xs text-on-surface-variant" x-text="editData.pegawai_nama"></p>
                </div>
                <button type="button" @click="openEdit = false" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
            </div>
            <form :action="'/pengembangan-kompetensi/riwayat-pendidikan/' + editData.id" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @include('data-pegawai.partials._form-pendidikan', ['mode' => 'edit'])

                    <div class="md:col-span-2 flex items-center gap-2 pt-1">
                        <input type="checkbox" id="edit_is_terakhir" name="is_pendidikan_terakhir" value="1"
                               x-model="editData.is_pendidikan_terakhir"
                               class="rounded border-outline-variant text-primary">
                        <label for="edit_is_terakhir" class="text-xs text-on-surface">
                            Tandai sebagai <strong>Pendidikan Terakhir / Ijazah Diakui</strong> pada profil utama.
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                    <button type="button" @click="openEdit = false" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-on-secondary font-label-md text-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL PRATINJAU SCAN IJAZAH PDF                                     -->
    <!-- =================================================================== -->
    <div x-show="previewUrl" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="previewUrl = null" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-4xl h-[88vh] flex flex-col overflow-hidden">
            <div class="px-6 py-3.5 border-b border-outline-variant/30 flex justify-between items-center">
                <h3 class="font-headline-sm text-base font-bold text-primary truncate" x-text="previewTitle"></h3>
                <div class="flex items-center gap-2">
                    <a :href="previewUrl" target="_blank" class="px-3 py-1.5 rounded-lg bg-surface-container-high text-xs font-semibold flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        <span>Tab Baru</span>
                    </a>
                    <button type="button" @click="previewUrl = null" class="text-2xl leading-none px-1">&times;</button>
                </div>
            </div>
            <div class="flex-1 bg-surface-container">
                <iframe :src="previewUrl" class="w-full h-full border-0"></iframe>
            </div>
        </div>
    </div>
</div>

{{-- Datalist Autocomplete Master Pendidikan --}}
<datalist id="list_institusi_pendidikan">
    @foreach($masterPendidikan['institusi'] ?? [] as $kampus)
        <option value="{{ $kampus }}">
    @endforeach
</datalist>
<datalist id="list_jurusan_sma">
    @foreach($masterPendidikan['jurusan']['SMA/SMK'] ?? [] as $j)
        <option value="{{ $j }}">
    @endforeach
</datalist>
<datalist id="list_jurusan_diploma">
    @foreach($masterPendidikan['jurusan']['DIPLOMA'] ?? [] as $j)
        <option value="{{ $j }}">
    @endforeach
</datalist>
<datalist id="list_jurusan_sarjana">
    @foreach($masterPendidikan['jurusan']['SARJANA'] ?? [] as $j)
        <option value="{{ $j }}">
    @endforeach
</datalist>
<datalist id="list_jurusan_pascasarjana">
    @foreach($masterPendidikan['jurusan']['PASCASARJANA'] ?? [] as $j)
        <option value="{{ $j }}">
    @endforeach
</datalist>
@endsection

@push('scripts')
<script>
    // Sinkronkan nilai input di dalam modal Edit saat event set-pendidikan-edit dipicu
    window.addEventListener('set-pendidikan-edit', (e) => {
        const comp = document.querySelector('[x-data*="openEdit"]')?.__x?.$data;
        if (!comp || !comp.editData) return;

        const d = comp.editData;
        if (document.getElementById('edit_jenjang'))        document.getElementById('edit_jenjang').value = d.jenjang || 'S-1';
        if (document.getElementById('edit_jurusan_prodi'))  document.getElementById('edit_jurusan_prodi').value = d.jurusan_prodi || '';
        if (document.getElementById('edit_nama_institusi')) document.getElementById('edit_nama_institusi').value = d.nama_institusi || '';
        if (document.getElementById('edit_tahun_lulus'))    document.getElementById('edit_tahun_lulus').value = d.tahun_lulus || '';
        if (document.getElementById('edit_nomor_ijazah'))   document.getElementById('edit_nomor_ijazah').value = d.nomor_ijazah || '';
        if (document.getElementById('edit_tanggal_ijazah')) document.getElementById('edit_tanggal_ijazah').value = d.tanggal_ijazah || '';
    });
</script>
@endpush