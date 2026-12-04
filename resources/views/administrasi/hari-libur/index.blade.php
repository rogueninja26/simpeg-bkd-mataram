@extends('layouts.app')

@section('title', 'Manajemen Hari Libur & Kalender Kerja')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    {{-- Header Halaman (Material Design 3 Surface) --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600 mb-1">
                <span>Administrasi Kepegawaian</span>
                <span>•</span>
                <span>Kalender Kerja BKD</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Hari Libur Nasional & Daerah</h1>
            <p class="text-sm text-slate-500 mt-1">
                Acuan otomatis pergeseran hari kerja aktif pada proyeksi KGB, Kenaikan Pangkat, dan perhitungan Cuti ASN.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            {{-- Form Sinkronisasi API --}}
            <form action="{{ route('administrasi.hari-libur.sync') }}" method="POST"
                  onsubmit="return confirm('Sinkronisasi data libur nasional tahun {{ $tahunAktif }} dari internet? Data yang sudah diubah manual oleh operator tidak akan tertimpa.')">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahunAktif }}">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Sync Libur {{ $tahunAktif }}</span>
                </button>
            </form>

            {{-- Tombol Tambah Manual --}}
            <button type="button" onclick="bukaModalTambah()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Hari Libur</span>
            </button>
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-start gap-3 text-emerald-800 text-sm">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 flex items-start gap-3 text-rose-800 text-sm">
            <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 text-sm">
            <p class="font-semibold mb-1">Terdapat kesalahan input:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter Tahun & Jenis --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4">
        <form method="GET" action="{{ route('administrasi.hari-libur.index') }}" class="flex flex-wrap items-end gap-4">
            <div>
                <label for="filter_tahun" class="block text-xs font-semibold text-slate-600 mb-1">Tahun Kalender</label>
                <select name="tahun" id="filter_tahun" onchange="this.form.submit()"
                        class="rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 min-w-[140px]">
                    @foreach ($pilihanTahun as $th)
                        <option value="{{ $th }}" {{ (int) $tahunAktif === (int) $th ? 'selected' : '' }}>
                            Tahun {{ $th }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter_jenis" class="block text-xs font-semibold text-slate-600 mb-1">Kategori Libur</label>
                <select name="jenis" id="filter_jenis" onchange="this.form.submit()"
                        class="rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 min-w-[200px]">
                    <option value="">Semua Kategori</option>
                    <option value="NASIONAL" {{ $jenisFilter === 'NASIONAL' ? 'selected' : '' }}>Libur Nasional</option>
                    <option value="CUTI_BERSAMA" {{ $jenisFilter === 'CUTI_BERSAMA' ? 'selected' : '' }}>Cuti Bersama (SKB)</option>
                    <option value="LOKAL_DAERAH" {{ $jenisFilter === 'LOKAL_DAERAH' ? 'selected' : '' }}>Libur Lokal Daerah</option>
                </select>
            </div>

            <div class="ml-auto text-xs text-slate-500 py-2">
                Total terdaftar: <span class="font-bold text-slate-800">{{ $daftarLibur->count() }}</span> hari
                (<span class="text-emerald-600 font-semibold">{{ $daftarLibur->where('is_aktif', true)->count() }} aktif</span>)
            </div>
        </form>
    </div>

    {{-- Tabel Data Hari Libur --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-slate-600 uppercase text-xs font-semibold tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 text-left w-12">No</th>
                        <th class="px-5 py-3.5 text-left">Tanggal & Hari</th>
                        <th class="px-5 py-3.5 text-left">Keterangan</th>
                        <th class="px-5 py-3.5 text-left">Kategori</th>
                        <th class="px-5 py-3.5 text-left">Sumber</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($daftarLibur as $index => $item)
                        @php
                            $isWeekend = $item->tanggal->isWeekend();
                            $namaHari = $item->tanggal->locale('id')->isoFormat('dddd');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition {{ !$item->is_aktif ? 'opacity-60 bg-slate-50/40' : '' }}">
                            <td class="px-5 py-3.5 text-slate-500">{{ $index + 1 }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">
                                    {{ $item->tanggal->locale('id')->isoFormat('D MMMM YYYY') }}
                                </div>
                                <div class="text-xs {{ $isWeekend ? 'text-amber-600 font-medium' : 'text-slate-500' }}">
                                    {{ $namaHari }} {{ $isWeekend ? '(Akhir Pekan)' : '' }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-800">
                                {{ $item->keterangan }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($item->jenis === 'NASIONAL')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        Libur Nasional
                                    </span>
                                @elseif ($item->jenis === 'CUTI_BERSAMA')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Cuti Bersama
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-sky-50 text-sky-700 border border-sky-200">
                                        Lokal Daerah
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                @if ($item->sumber === 'SYNC_API')
                                    <span class="inline-flex items-center gap-1 text-indigo-600 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        Sync API
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-slate-600 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Manual Operator
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                <form action="{{ route('administrasi.hari-libur.toggle', $item->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Klik untuk mengubah status aktif"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold transition {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick="bukaModalEdit({{ $item->id }}, '{{ $item->tanggal->format('Y-m-d') }}', @js($item->keterangan), '{{ $item->jenis }}', {{ $item->is_aktif ? 'true' : 'false' }})"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 border border-transparent hover:border-indigo-200 transition">
                                        Edit
                                    </button>
                                    <form action="{{ route('administrasi.hari-libur.destroy', $item->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Hapus permanen hari libur {{ $item->keterangan }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-medium text-slate-700">Belum ada data hari libur untuk tahun {{ $tahunAktif }}.</p>
                                <p class="text-xs mt-1">Klik tombol <strong>Sync Libur {{ $tahunAktif }}</strong> di pojok kanan atas atau tambahkan secara manual.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Edit Hari Libur (Vanilla JS) --}}
<div id="modalHariLibur" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modalTitle" class="text-lg font-bold text-slate-900">Tambah Hari Libur</h3>
            <button type="button" onclick="tutupModal()" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
        </div>

        <form id="formHariLibur" method="POST" action="{{ route('administrasi.hari-libur.store') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            <div>
                <label for="input_tanggal" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                <input type="date" name="tanggal" id="input_tanggal" required
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="input_keterangan" class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Nama Hari Libur <span class="text-rose-500">*</span></label>
                <input type="text" name="keterangan" id="input_keterangan" required placeholder="Contoh: Cuti Bersama Idul Fitri 1447 H"
                       class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="input_jenis" class="block text-xs font-semibold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                <select name="jenis" id="input_jenis" required
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="NASIONAL">Libur Nasional</option>
                    <option value="CUTI_BERSAMA">Cuti Bersama (SKB 3 Menteri)</option>
                    <option value="LOKAL_DAERAH">Libur Lokal Daerah / Dispensasi</option>
                </select>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_aktif" id="input_is_aktif" value="1" checked
                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <label for="input_is_aktif" class="text-sm text-slate-700">Aktif digunakan dalam perhitungan hari kerja</label>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="tutupModal()"
                        class="px-4 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl text-sm font-medium bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm transition">
                    Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('modalHariLibur');
    const form = document.getElementById('formHariLibur');
    const modalTitle = document.getElementById('modalTitle');
    const formMethod = document.getElementById('formMethod');

    const inputTanggal = document.getElementById('input_tanggal');
    const inputKeterangan = document.getElementById('input_keterangan');
    const inputJenis = document.getElementById('input_jenis');
    const inputIsAktif = document.getElementById('input_is_aktif');

    function bukaModalTambah() {
        modalTitle.textContent = 'Tambah Hari Libur Baru';
        form.action = "{{ route('administrasi.hari-libur.store') }}";
        formMethod.value = 'POST';

        inputTanggal.value = '';
        inputKeterangan.value = '';
        inputJenis.value = 'CUTI_BERSAMA';
        inputIsAktif.checked = true;

        modal.classList.remove('hidden');
    }

    function bukaModalEdit(id, tanggal, keterangan, jenis, isAktif) {
        modalTitle.textContent = 'Edit Hari Libur';
        form.action = "{{ url('administrasi/hari-libur') }}/" + id;
        formMethod.value = 'PUT';

        inputTanggal.value = tanggal;
        inputKeterangan.value = keterangan;
        inputJenis.value = jenis;
        inputIsAktif.checked = Boolean(isAktif);

        modal.classList.remove('hidden');
    }

    function tutupModal() {
        modal.classList.add('hidden');
    }

    // Tutup modal jika klik di area backdrop luar
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            tutupModal();
        }
    });
</script>
@endsection