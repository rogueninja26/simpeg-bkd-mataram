@extends('layouts.app')

@section('title', 'Konfigurasi Hierarki & Pejabat Approval - SIMPEG BKD Kota Mataram')

@section('content')
@php
    // Helper format NIP dinamis (mendukung nomor_induk, nip_baru, nip, atau nip_lama)
    $getNip = function ($p) {
        if (!$p) return '-';
        return $p->nomor_induk
            ?? $p->nip_baru
            ?? $p->nip
            ?? $p->nip_lama
            ?? '-';
    };

    $kabanId = optional($pejabatKunci->get('KEPALA_BADAN'))->pegawai_id;
    $sekbanId = optional($pejabatKunci->get('SEKRETARIS_BADAN'))->pegawai_id;
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-700 mb-1">
            <span class="material-symbols-outlined text-base">account_tree</span>
            <span>Administrasi Otorisasi &amp; TTE Berjenjang</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Konfigurasi Pejabat Kunci &amp; Hierarki Atasan</h1>
        <p class="text-sm text-slate-500 mt-1">
            Atur pejabat penandatangan akhir (Kepala Badan &amp; Sekretaris) serta pemetaan Atasan Langsung (Eselon IV) dan Atasan Lanjutan (Eselon III) secara satuan maupun massal per Bidang/Unit Kerja.
        </p>
    </div>

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- BAGIAN 1: KONFIGURASI PEJABAT KUNCI GLOBAL (pejabat_struktural_bkd) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-1">1. Pejabat Penandatangan Akhir (Kepala Badan &amp; Sekretaris BKD)</h2>
        <p class="text-xs text-slate-500 mb-4">
            Menentukan penerima tanda tangan elektronik final untuk Cuti, SPPD Luar Daerah, Tugas Belajar (Kepala Badan), SPPD Dalam Daerah, dan Rekap TPP (a.n. Kepala Badan / Sekretaris).
        </p>

        <form action="{{ route('administrasi.konfigurasi-approval.pejabat') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kepala Badan Keuangan Daerah</label>
                <select name="kepala_badan_pegawai_id" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="">-- Pilih Pejabat Kepala Badan --</option>
                    @foreach($daftarPegawaiAll as $p)
                        <option value="{{ $p->id }}" {{ (string)$kabanId === (string)$p->id ? 'selected' : '' }}>
                            {{ $p->nama_lengkap }} (NIP. {{ $getNip($p) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Sekretaris Badan Keuangan Daerah</label>
                <select name="sekretaris_pegawai_id" class="w-full rounded-xl border-slate-300 text-sm">
                    <option value="">-- Pilih Pejabat Sekretaris --</option>
                    @foreach($daftarPegawaiAll as $p)
                        <option value="{{ $p->id }}" {{ (string)$sekbanId === (string)$p->id ? 'selected' : '' }}>
                            {{ $p->nama_lengkap }} (NIP. {{ $getNip($p) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <button type="submit" class="w-full md:w-auto px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl transition">
                    Simpan Pejabat Kunci
                </button>
            </div>
        </form>
    </div>

    {{-- BAGIAN 2: SET ATASAN MASSAL PER UNIT KERJA / BIDANG --}}
    <div class="bg-indigo-50/60 rounded-2xl border border-indigo-200 p-6 shadow-sm">
        <div class="flex items-start gap-3 mb-4">
            <span class="material-symbols-outlined text-indigo-700 bg-indigo-100 p-2 rounded-xl">groups</span>
            <div>
                <h2 class="text-base font-bold text-slate-900">2. Set Atasan Massal per Unit Kerja / Bidang</h2>
                <p class="text-xs text-slate-600 mt-0.5">
                    Terapkan Atasan Langsung (Kasubag / Eselon IV) dan Atasan Lanjutan (Kepala Bidang / Eselon III) sekaligus ke seluruh staf atau khusus kelompok jabatan Fungsional dalam satu unit kerja.
                </p>
            </div>
        </div>

        <form id="formHierarkiMassal" action="{{ route('administrasi.konfigurasi-approval.massal') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Unit Kerja / Bidang</label>
                <select name="unit_kerja_id" class="w-full rounded-xl border-slate-300 text-xs py-2.5 bg-white">
                    <option value="">-- Pilih Unit Kerja --</option>
                    @foreach($unitKerjaList as $unit)
                        <option value="{{ $unit->id }}" {{ (string)$unitFilter === (string)$unit->id ? 'selected' : '' }}>
                            {{ $unit->nama_unit }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kelompok Jabatan</label>
                <select name="filter_jenis_jabatan" id="filterJenisJabatan" class="w-full rounded-xl border-slate-300 text-xs py-2.5 bg-white">
                    <option value="semua">Semua Staf di Unit Kerja</option>
                    <option value="Fungsional">Khusus Jabatan Fungsional (Langsung Eselon III)</option>
                    <option value="Pelaksana_NonASN">Khusus Pelaksana &amp; Non-ASN</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Atasan Langsung (Eselon IV / Kasubag)</label>
                <select name="atasan_eselon_4_id" id="massalEselon4Select" class="w-full rounded-xl border-slate-300 text-xs py-2.5 bg-white disabled:bg-slate-100 disabled:text-slate-400">
                    <option value="">-- Tidak Ada / Langsung Eselon III --</option>
                    @foreach($daftarPegawaiAll as $p)
                        <option value="{{ $p->id }}">
                            {{ $p->nama_lengkap }} ({{ $getNip($p) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Atasan Lanjutan (Eselon III / Kabid)</label>
                <select name="atasan_eselon_3_id" class="w-full rounded-xl border-slate-300 text-xs py-2.5 bg-white">
                    <option value="">-- Tidak Diubah / Kosong --</option>
                    @foreach($daftarPegawaiAll as $p)
                        <option value="{{ $p->id }}">
                            {{ $p->nama_lengkap }} ({{ $getNip($p) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan Penerapan</label>
                <select name="mode_timpa" id="modeTimpaSelect" class="w-full rounded-xl border-slate-300 text-xs py-2.5 bg-white">
                    <option value="semua_unit">Semua Staf Sesuai Filter</option>
                    <option value="hanya_kosong">Hanya Staf yang Atasannya Kosong</option>
                    <option value="terpilih">Hanya Pegawai yang Dicentang di Tabel</option>
                </select>
            </div>

            <div>
                <button type="submit"
                        onclick="return confirm('Terapkan konfigurasi atasan massal pada unit kerja terpilih?')"
                        class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                    Terapkan Massal
                </button>
            </div>
        </form>
    </div>

    {{-- BAGIAN 3: TABEL PEMETAAN HIERARKI PER PEGAWAI & FILTER --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b border-slate-200 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">3. Daftar Pemetaan Hierarki Atasan Pegawai</h2>
                <p class="text-xs text-slate-500">Gunakan filter unit kerja atau pencarian nama/NIP untuk melihat dan menyesuaikan hierarki atasan.</p>
            </div>

            <form method="GET" action="{{ route('administrasi.konfigurasi-approval.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="unit_kerja_id" class="rounded-xl border-slate-300 text-xs py-2 px-3">
                    <option value="">Semua Unit Kerja</option>
                    @foreach($unitKerjaList as $unit)
                        <option value="{{ $unit->id }}" {{ (string)$unitFilter === (string)$unit->id ? 'selected' : '' }}>
                            {{ $unit->nama_unit }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau NIP..." class="rounded-xl border-slate-300 text-xs py-2 px-3">

                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl">
                    Filter
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">
                            <input type="checkbox" id="checkAllPegawai" class="rounded border-slate-300 text-indigo-600" title="Pilih semua di halaman ini">
                        </th>
                        <th class="px-3 py-3 text-left font-semibold">Pegawai &amp; Jabatan</th>
                        <th class="px-3 py-3 text-left font-semibold">NIP / Nomor Induk</th>
                        <th class="px-3 py-3 text-left font-semibold">Unit Kerja</th>
                        <th class="px-3 py-3 text-left font-semibold">Atasan Langsung (Eselon IV)</th>
                        <th class="px-3 py-3 text-left font-semibold">Atasan Lanjutan (Eselon III)</th>
                        <th class="px-3 py-3 text-right font-semibold">Aksi Satuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawaiList as $peg)
                        @php
                            $formRowId = 'form-row-' . $peg->id;
                            $es4Id = optional($peg->hierarkiAtasan)->atasan_eselon_4_id;
                            $es3Id = optional($peg->hierarkiAtasan)->atasan_eselon_3_id;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-3 py-3 text-center">
                                <input type="checkbox"
                                       name="pegawai_ids[]"
                                       value="{{ $peg->id }}"
                                       form="formHierarkiMassal"
                                       class="row-pegawai-checkbox rounded border-slate-300 text-indigo-600">
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-bold text-slate-900 text-sm">{{ $peg->nama_lengkap }}</div>
                                <div class="text-slate-500">{{ optional($peg->jabatanAktif)->nama_jabatan ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-3 font-mono text-slate-700 font-semibold whitespace-nowrap">
                                {{ $getNip($peg) }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ optional($peg->unitKerjaAktif)->nama_unit ?? '-' }}
                            </td>
                            <td class="px-3 py-3">
                                <select name="atasan_eselon_4_id" form="{{ $formRowId }}" class="w-full min-w-[200px] rounded-lg border-slate-300 text-xs py-1.5">
                                    <option value="">-- Tidak Ada / Langsung Eselon III --</option>
                                    @foreach($daftarPegawaiAll as $cand)
                                        @if($cand->id !== $peg->id)
                                            <option value="{{ $cand->id }}" {{ (string)$es4Id === (string)$cand->id ? 'selected' : '' }}>
                                                {{ $cand->nama_lengkap }} ({{ $getNip($cand) }})
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-3">
                                <select name="atasan_eselon_3_id" form="{{ $formRowId }}" class="w-full min-w-[200px] rounded-lg border-slate-300 text-xs py-1.5">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach($daftarPegawaiAll as $cand)
                                        @if($cand->id !== $peg->id)
                                            <option value="{{ $cand->id }}" {{ (string)$es3Id === (string)$cand->id ? 'selected' : '' }}>
                                                {{ $cand->nama_lengkap }} ({{ $getNip($cand) }})
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <form id="{{ $formRowId }}" action="{{ route('administrasi.konfigurasi-approval.pegawai') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="pegawai_id" value="{{ $peg->id }}">
                                    <button type="submit" class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg transition">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                Tidak ada data pegawai yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pegawaiList->hasPages())
            <div class="pt-3 border-t border-slate-200">
                {{ $pegawaiList->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkAll = document.getElementById('checkAllPegawai');
        const rowCheckboxes = document.querySelectorAll('.row-pegawai-checkbox');
        const modeSelect = document.getElementById('modeTimpaSelect');
        const filterJabatanSelect = document.getElementById('filterJenisJabatan');
        const eselon4Select = document.getElementById('massalEselon4Select');

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                rowCheckboxes.forEach(cb => cb.checked = checkAll.checked);
                if (checkAll.checked && modeSelect) {
                    modeSelect.value = 'terpilih';
                }
            });
        }

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', function () {
                if (this.checked && modeSelect) {
                    modeSelect.value = 'terpilih';
                }
            });
        });

        if (filterJabatanSelect && eselon4Select) {
            filterJabatanSelect.addEventListener('change', function () {
                if (this.value === 'Fungsional') {
                    eselon4Select.value = '';
                    eselon4Select.disabled = true;
                } else {
                    eselon4Select.disabled = false;
                }
            });
        }
    });
</script>
@endsection