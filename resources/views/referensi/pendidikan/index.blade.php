@extends('layouts.app')

@section('title', 'Master Referensi Pendidikan - SIMPEG BKD Kota Mataram')

@section('content')
@php
    $totalKampus = count($masterPendidikan['institusi'] ?? []);
    $totalJurusan = collect($masterPendidikan['jurusan'] ?? [])->flatten()->count();
@endphp

<div class="flex flex-col w-full space-y-space-lg">
    <!-- Header -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary font-label-sm text-[11px] uppercase tracking-wider font-bold">
                    Master Referensi BKN
                </span>
                <span class="text-xs text-on-surface-variant">Tersinkron Otomatis ke Autocomplete Data Induk &amp; Riwayat Pendidikan</span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Master Perguruan Tinggi &amp; Program Studi</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Pemeliharaan kamus referensi nama Universitas/Sekolah dan Jurusan/Program Studi per jenjang pendidikan untuk seluruh modul kepegawaian BKD Kota Mataram.
            </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <div class="px-4 py-2.5 rounded-xl bg-surface-container-low text-right">
                <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Total Kampus / Sekolah</span>
                <span class="font-headline-sm text-lg font-bold text-primary font-tabular-data">{{ $totalKampus }}</span>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-surface-container-low text-right">
                <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Total Program Studi</span>
                <span class="font-headline-sm text-lg font-bold text-secondary font-tabular-data">{{ $totalJurusan }}</span>
            </div>
        </div>
    </div>

    <!-- Grid 2 Kolom: Kampus & Jurusan -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
        <!-- Kolom Kiri: Master Perguruan Tinggi / Sekolah -->
        <div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-outline-variant/30 pb-3">
                <div>
                    <h3 class="font-headline-sm text-base font-bold text-primary">Daftar Perguruan Tinggi / Sekolah</h3>
                    <p class="text-xs text-on-surface-variant">Ditampilkan pada autocomplete form Data Induk Pegawai &amp; Riwayat Pendidikan.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary font-label-sm text-xs font-bold">
                    {{ $totalKampus }} Item
                </span>
            </div>

            <form action="{{ route('referensi.pendidikan.store') }}" method="POST" class="flex gap-2">
                @csrf
                <input type="hidden" name="tipe" value="institusi">
                <input type="text" name="nama" required placeholder="Tambah nama Universitas / Sekolah baru..."
                       class="flex-1 rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-label-md text-sm font-semibold hover:bg-primary-container shrink-0">
                    + Tambah
                </button>
            </form>

            <div class="max-h-[540px] overflow-y-auto divide-y divide-outline-variant/20 border border-outline-variant/30 rounded-xl">
                @forelse($masterPendidikan['institusi'] ?? [] as $kampus)
                    <div class="px-3.5 py-2.5 flex items-center justify-between hover:bg-surface-container-low/50 text-sm">
                        <span class="font-medium text-on-surface">{{ $kampus }}</span>
                        <form action="{{ route('referensi.pendidikan.destroy') }}" method="POST"
                              onsubmit="return confirm('Hapus {{ $kampus }} dari daftar referensi?')">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="tipe" value="institusi">
                            <input type="hidden" name="nama" value="{{ $kampus }}">
                            <button type="submit" title="Hapus" class="text-error hover:bg-error-container/50 p-1 rounded-lg">
                                <span class="material-symbols-outlined text-[16px]">close</span>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-on-surface-variant">Daftar kampus masih kosong.</div>
                @endforelse
            </div>
        </div>

        <!-- Kolom Kanan: Master Jurusan / Program Studi per Rumpun -->
        <div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-outline-variant/30 pb-3">
                <div>
                    <h3 class="font-headline-sm text-base font-bold text-primary">Daftar Jurusan / Program Studi</h3>
                    <p class="text-xs text-on-surface-variant">Dikelompokkan otomatis sesuai jenjang pendidikan yang dipilih pada form.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-xs font-bold">
                    {{ $totalJurusan }} Prodi
                </span>
            </div>

            <form action="{{ route('referensi.pendidikan.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                @csrf
                <input type="hidden" name="tipe" value="jurusan">
                <div class="sm:col-span-4">
                    <select name="kategori" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="SARJANA">Sarjana (S-1)</option>
                        <option value="PASCASARJANA">Pascasarjana (S-2/S-3)</option>
                        <option value="DIPLOMA">Diploma (D-I s.d D-IV)</option>
                        <option value="SMA/SMK">SMA / SMK</option>
                    </select>
                </div>
                <div class="sm:col-span-5">
                    <input type="text" name="nama" required placeholder="Nama Prodi / Jurusan..."
                           class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-secondary text-on-secondary font-label-md text-sm font-semibold hover:bg-secondary/90">
                        + Tambah
                    </button>
                </div>
            </form>

            <div class="max-h-[540px] overflow-y-auto space-y-3 pr-1">
                @foreach(['SARJANA' => 'Sarjana (S-1)', 'PASCASARJANA' => 'Pascasarjana (S-2 / S-3)', 'DIPLOMA' => 'Diploma (D-I s.d. D-IV)', 'SMA/SMK' => 'SMA / SMK'] as $kodeKat => $labelKat)
                    <div class="border border-outline-variant/30 rounded-xl overflow-hidden">
                        <div class="px-3.5 py-2 bg-surface-container-low font-label-sm text-xs font-bold text-primary flex justify-between">
                            <span>{{ $labelKat }}</span>
                            <span>{{ count($masterPendidikan['jurusan'][$kodeKat] ?? []) }} Prodi</span>
                        </div>
                        <div class="divide-y divide-outline-variant/20">
                            @forelse($masterPendidikan['jurusan'][$kodeKat] ?? [] as $prodi)
                                <div class="px-3.5 py-2 flex items-center justify-between hover:bg-surface-container-low/40 text-xs">
                                    <span>{{ $prodi }}</span>
                                    <form action="{{ route('referensi.pendidikan.destroy') }}" method="POST"
                                          onsubmit="return confirm('Hapus jurusan {{ $prodi }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tipe" value="jurusan">
                                        <input type="hidden" name="kategori" value="{{ $kodeKat }}">
                                        <input type="hidden" name="nama" value="{{ $prodi }}">
                                        <button type="submit" title="Hapus" class="text-error hover:bg-error-container/50 p-1 rounded">
                                            <span class="material-symbols-outlined text-[15px]">close</span>
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <div class="px-3.5 py-3 text-center text-xs text-on-surface-variant">Belum ada data prodi.</div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection