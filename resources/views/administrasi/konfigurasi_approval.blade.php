@extends('layouts.app')

@section('title', 'Konfigurasi Hierarki Approval - SIMPEG BKD Kota Mataram')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="font-headline-sm text-2xl font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[28px]">account_tree</span>
                Konfigurasi Hierarki & Pejabat Approval
            </h1>
            <p class="font-body-sm text-sm text-on-surface-variant mt-1">
                Atur pejabat struktural penandatangan dokumen serta pemetaan atasan Eselon IV dan Eselon III per pegawai.
            </p>
        </div>
    </div>

    {{-- BAGIAN 1: PEJABAT STRUKTURAL KUNCI BKD --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 p-6 shadow-sm">
        <h2 class="font-label-lg text-base font-bold text-on-surface mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-[20px]">verified_user</span>
            1. Pejabat Struktural Penandatangan Utama (Lintas Bidang)
        </h2>

        <form action="{{ route('administrasi.konfigurasi-approval.pejabat') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($pejabatKunci as $idx => $pk)
                <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/40 space-y-3">
                    <input type="hidden" name="pejabat[{{ $idx }}][id]" value="{{ $pk->id }}">
                    <div class="text-xs font-bold uppercase tracking-wider text-primary">
                        {{ $pk->nama_posisi }}
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Pejabat Aktif</label>
                        <select name="pejabat[{{ $idx }}][pegawai_id]" class="w-full rounded-lg border border-outline-variant bg-surface text-sm py-2 px-3">
                            <option value="">-- Pilih Pejabat --</option>
                            @foreach($daftarPegawai as $p)
                                <option value="{{ $p->id }}" {{ $pk->pegawai_id == $p->id ? 'selected' : '' }}>
                                    {{ $p->nama_lengkap ?? $p->nama }} ({{ $p->nip }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-on-surface-variant mb-1">Nomenklatur Tanda Tangan</label>
                        <input type="text" name="pejabat[{{ $idx }}][nomenklatur_ttd]" value="{{ $pk->nomenklatur_ttd }}"
                               class="w-full rounded-lg border border-outline-variant bg-surface text-sm py-2 px-3" required>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-95 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    Simpan Pejabat Utama
                </button>
            </div>
        </form>
    </div>

    {{-- BAGIAN 2: PEMETAAN ATASAN ESELON IV & ESELON III PER PEGAWAI --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 p-6 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <h2 class="font-label-lg text-base font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">supervisor_account</span>
                2. Pemetaan Atasan Langsung (Eselon IV & Eselon III)
            </h2>

            <form method="GET" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau NIP..."
                       class="rounded-xl border border-outline-variant bg-surface text-sm py-2 px-3 w-64">
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary-container text-on-primary text-sm font-semibold">
                    Cari
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant/40 text-xs uppercase text-on-surface-variant bg-surface-container-low">
                        <th class="py-3 px-4">Pegawai</th>
                        <th class="py-3 px-4">Jalur Jabatan</th>
                        <th class="py-3 px-4">Atasan Eselon IV (Paraf 1)</th>
                        <th class="py-3 px-4">Atasan Eselon III (Paraf 2)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @foreach($pegawaiList as $peg)
                    @php
                        $h = $peg->hierarkiAtasan;
                        $kat = $h->kategori_jabatan ?? 'STRUKTURAL_PELAKSANA';
                    @endphp
                    <tr x-data="{ kategori: '{{ $kat }}' }" class="hover:bg-surface-container-high/40">
                        <form action="{{ route('administrasi.konfigurasi-approval.pegawai') }}" method="POST">
                            @csrf
                            <input type="hidden" name="pegawai_id" value="{{ $peg->id }}">
                            <td class="py-3 px-4">
                                <div class="font-semibold text-on-surface">{{ $peg->nama_lengkap ?? $peg->nama }}</div>
                                <div class="text-xs text-on-surface-variant font-tabular-data">NIP. {{ $peg->nip }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <select name="kategori_jabatan" x-model="kategori" class="rounded-lg border border-outline-variant bg-surface text-xs py-1.5 px-2.5">
                                    <option value="STRUKTURAL_PELAKSANA">Struktural / Pelaksana</option>
                                    <option value="FUNGSIONAL">Jabatan Fungsional (JF)</option>
                                </select>
                            </td>
                            <td class="py-3 px-4">
                                <select name="atasan_eselon_4_id" :disabled="kategori === 'FUNGSIONAL'"
                                        :class="kategori === 'FUNGSIONAL' ? 'opacity-40 cursor-not-allowed bg-surface-container' : 'bg-surface'"
                                        class="w-full rounded-lg border border-outline-variant text-xs py-1.5 px-2.5">
                                    <option value="">-- Tanpa Eselon IV --</option>
                                    @foreach($daftarPegawai as $opt)
                                        @if($opt->id !== $peg->id)
                                        <option value="{{ $opt->id }}" {{ optional($h)->atasan_eselon_4_id == $opt->id ? 'selected' : '' }}>
                                            {{ $opt->nama_lengkap ?? $opt->nama }}
                                        </option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-3 px-4">
                                <select name="atasan_eselon_3_id" class="w-full rounded-lg border border-outline-variant bg-surface text-xs py-1.5 px-2.5">
                                    <option value="">-- Pilih Kabid / Eselon III --</option>
                                    @foreach($daftarPegawai as $opt)
                                        @if($opt->id !== $peg->id)
                                        <option value="{{ $opt->id }}" {{ optional($h)->atasan_eselon_3_id == $opt->id ? 'selected' : '' }}>
                                            {{ $opt->nama_lengkap ?? $opt->nama }}
                                        </option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:opacity-90">
                                    <span class="material-symbols-outlined text-[15px]">check</span>
                                    Simpan
                                </button>
                            </td>
                        </form>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($pegawaiList->hasPages())
            <div class="pt-2">
                {{ $pegawaiList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection