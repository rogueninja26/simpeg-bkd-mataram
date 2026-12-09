@extends('layouts.app')

@section('title', 'Data Induk Pegawai & e-File - SIMPEG BKD Kota Mataram')

@section('content')
@php
    $userRole = Auth::user()->role->nama_role ?? '';
    $firstPeg = $pegawaiList->first() ?? ($arsipPegawaiList->first() ?? null);
    $firstNama = $firstPeg ? trim(($firstPeg->gelar_depan ? $firstPeg->gelar_depan . ' ' : '') . $firstPeg->nama_lengkap . ($firstPeg->gelar_belakang ? ', ' . $firstPeg->gelar_belakang : '')) : 'Belum Ada Data Pegawai';
    $firstPendObj = $firstPeg ? ($pendidikanTerakhirMap[$firstPeg->id] ?? null) : null;
    $firstPendJenjang = $firstPendObj->jenjang ?? ($firstPeg->pendidikan_terakhir_jenjang ?? '');
    $firstPendJurusan = $firstPendObj->jurusan_prodi ?? ($firstPeg->pendidikan_terakhir_jurusan ?? '');
    $firstPendInstitusi = $firstPendObj->nama_institusi ?? ($firstPeg->pendidikan_terakhir_institusi ?? '');
    $firstPendTahun = $firstPendObj->tahun_lulus ?? ($firstPeg->tahun_lulus_terakhir ?? '');
    $firstJabatanTampil = $firstPeg
        ? ($firstPeg->nama_jabatan ?: (($firstPeg->status_teks ?? '') === 'KONTRAK'
            ? 'TPK / PJLP — Kategori ' . ($firstPeg->kategori_non_asn ?? 'Teknis')
            : '-'))
        : '-';
@endphp

<div class="flex flex-col w-full pb-space-2xl space-y-space-lg">
    <!-- Top Action & Context Banner -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md">
        <div class="space-y-1">
            <div class="flex items-center gap-space-sm">
                <span class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container font-label-sm text-[11px] uppercase tracking-wider font-semibold">Modul Master Record</span>
                <span class="flex items-center gap-1 font-label-sm text-secondary font-semibold text-[11px]">
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                    Data Real-time PostgreSQL
                </span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Data Induk Pegawai &amp; e-File Adaptif Multi-Status</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-4xl">
                Master record aparatur BKD Kota Mataram dengan skema atribut data dinamis sesuai regulasi status kepegawaian (PNS, PPPK Penuh Waktu, PPPK Paruh Waktu, dan Tenaga Kontrak Daerah).
            </p>
        </div>

        @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
        <div class="flex flex-wrap items-center gap-space-sm w-full lg:w-auto">
            <a href="{{ route('pegawai.export-rekap-master') }}"
               class="flex items-center gap-space-xs px-space-md py-2.5 rounded-xl bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-label-lg text-label-lg transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[18px]">file_download</span>
                <span>Ekspor Rekap Master</span>
            </a>

            @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']))
            <button onclick="openModalTambah()" class="flex items-center gap-space-xs px-space-md py-2.5 rounded-xl bg-primary text-on-primary hover:bg-primary-container font-label-lg text-label-lg transition-all shadow-sm" type="button">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
                <span>Tambah Pegawai Baru</span>
            </button>
            @endif
        </div>
        @endif
    </div>

    <!-- Operational Filter & Multi-Status Tabs -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-md shadow-sm space-y-space-md">
        <div class="flex flex-wrap items-center gap-space-xs overflow-x-auto pb-1 scrollbar-none">
            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-primary-container text-on-primary font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('all', this)" type="button">
                <span>Semua Status</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-lowest/20 font-label-sm text-xs">{{ $statistik['total'] ?? 0 }}</span>
            </button>
            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-surface-container text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('pns', this)" type="button">
                <span>PNS / CPNS</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-high font-label-sm text-xs">{{ $statistik['pns'] ?? 0 }}</span>
            </button>
            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-surface-container text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('pppk-penuh', this)" type="button">
                <span>PPPK Penuh Waktu</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-high font-label-sm text-xs">{{ $statistik['pppk_penuh'] ?? 0 }}</span>
            </button>
            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-surface-container text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('pppk-paruh', this)" type="button">
                <span>PPPK Paruh Waktu</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-high font-label-sm text-xs">{{ $statistik['pppk_paruh'] ?? 0 }}</span>
            </button>
            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-surface-container text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('kontrak', this)" type="button">
                <span>Tenaga Kontrak / PJLP</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-high font-label-sm text-xs">{{ $statistik['kontrak'] ?? 0 }}</span>
            </button>

            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100 font-label-lg text-label-lg transition-all shrink-0 ml-auto" onclick="filterStatus('pensiun', this)" type="button">
                <span class="material-symbols-outlined text-[18px]">event_busy</span>
                <span>Akan Pensiun (BUP)</span>
                <span class="px-2 py-0.5 rounded-full bg-rose-200/80 text-rose-900 font-label-sm text-xs">{{ $statistik['akan_pensiun'] ?? 0 }}</span>
            </button>

            <button class="status-tab-btn flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 font-label-lg text-label-lg transition-all shrink-0" onclick="filterStatus('arsip', this)" type="button">
                <span class="material-symbols-outlined text-[18px]">inventory_2</span>
                <span>Arsip / Non-Aktif</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-900 font-label-sm text-xs">{{ $statistik['arsip'] ?? 0 }}</span>
            </button>
        </div>

        <!-- Search & Filter Controls -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-space-sm pt-space-xs">
            <div class="md:col-span-6 relative">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-on-surface-variant text-[20px]">search</span>
                <input class="w-full pl-10 pr-4 py-2 bg-surface rounded-xl text-on-surface font-body-md text-body-md placeholder-on-surface-variant/60 focus:bg-surface-container-lowest focus:outline-none transition-all" id="pegawaiSearch" onkeyup="searchPegawai()" placeholder="Cari NIP, NIK, NI PPPK, atau Nama Pegawai..." type="text"/>
            </div>
            <div class="md:col-span-3">
                <select class="w-full px-3 py-2 bg-surface rounded-xl text-on-surface font-label-md text-label-md focus:bg-surface-container-lowest focus:outline-none transition-all">
                    <option value="">Semua Bidang / Subbag BKD</option>
                    @foreach($unitKerjaList ?? [] as $uk)
                        <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3 flex items-center gap-space-xs">
                <select class="w-full px-3 py-2 bg-surface rounded-xl text-on-surface font-label-md text-label-md focus:bg-surface-container-lowest focus:outline-none transition-all">
                    <option value="">Status Kelengkapan e-File</option>
                    <option value="lengkap">100% Lengkap (Terverifikasi)</option>
                    <option value="pending">Menunggu Verifikasi (Pending)</option>
                    <option value="kurang">Berkas Kurang (Missing)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Master Split View -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg items-start">
        <!-- LEFT: Dense Personnel List -->
        <div class="xl:col-span-4 bg-surface-container-lowest rounded-xl p-space-md shadow-sm space-y-space-sm">
            <div class="flex items-center justify-between pb-space-xs">
                <div class="flex items-center gap-space-xs">
                    <span class="font-label-lg text-label-lg text-primary font-bold" id="listHeaderTitle">Daftar Pegawai</span>
                    <span id="listCountBadge" class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[11px] font-bold">
                        {{ isset($pegawaiList) ? $pegawaiList->count() : 0 }} Record
                    </span>
                </div>
                <span class="font-body-sm text-[11px] text-on-surface-variant">Klik kartu untuk pratinjau</span>
            </div>

            <div class="space-y-space-xs max-h-[820px] overflow-y-auto pr-1" id="daftarPegawaiContainer">
                {{-- 1. DAFTAR PEGAWAI AKTIF --}}
                @forelse($pegawaiList as $index => $peg)
                    @php
                        $namaTampil = trim(($peg->gelar_depan ? $peg->gelar_depan . ' ' : '') . $peg->nama_lengkap . ($peg->gelar_belakang ? ', ' . $peg->gelar_belakang : ''));
                        $inisial = strtoupper(substr($peg->nama_lengkap, 0, 2));
                        $jumlahDok = $dokumenCounts[$peg->id] ?? 0;
                        $pendTerakhir = $pendidikanTerakhirMap[$peg->id] ?? null;
                        $tglIjazahFmt = ($pendTerakhir && !empty($pendTerakhir->tanggal_ijazah))
                            ? \Carbon\Carbon::parse($pendTerakhir->tanggal_ijazah)->format('Y-m-d')
                            : '';
                        $jabatanCard = $peg->nama_jabatan ?: (($peg->status_teks === 'KONTRAK')
                            ? 'TPK / PJLP — Kategori ' . ($peg->kategori_non_asn ?? 'Teknis') . ' (' . ($peg->sumber_pembiayaan ?? 'APBD') . ')'
                            : '-');
                        $pensiunInfo = $pensiunInfoMap[$peg->id] ?? [
                            'status_bup'      => 'normal',
                            'badge_label'     => null,
                            'usia_bup'        => null,
                            'tgl_bup_fmt'     => '-',
                            'kontrak_alert'   => false,
                            'kontrak_label'   => null,
                            'tgl_kontrak_fmt' => '-',
                        ];
                    @endphp
                    <div class="personnel-card active-employee-card p-space-sm rounded-xl {{ $index === 0 ? 'active-card bg-surface-container-high/80 shadow-sm' : 'bg-surface hover:bg-surface-container-low' }} text-on-surface cursor-pointer transition-all flex items-start gap-space-sm"
                         onclick="selectPersonnelFromDb(this)"
                         data-is-arsip="0"
                         data-id="{{ $peg->id }}"
                         data-nama="{{ $namaTampil }}"
                         data-nama-raw="{{ $peg->nama_lengkap }}"
                         data-gelar-depan="{{ $peg->gelar_depan ?? '' }}"
                         data-gelar-belakang="{{ $peg->gelar_belakang ?? '' }}"
                         data-gender="{{ $peg->gender_teks ?? 'L' }}"
                         data-status="{{ $peg->status_teks }}"
                         data-kategori-non-asn="{{ $peg->kategori_non_asn ?? 'Teknis' }}"
                         data-sumber-pembiayaan="{{ $peg->sumber_pembiayaan ?? 'APBD' }}"
                         data-nomor="{{ $peg->nomor_induk ?? '' }}"
                         data-unit="{{ $peg->nama_unit ?? 'Belum Ditempatkan' }}"
                         data-unit-id="{{ $peg->unit_kerja_aktif_id ?? '' }}"
                         data-jabatan="{{ $jabatanCard }}"
                         data-jabatan-id="{{ $peg->jabatan_aktif_id ?? '' }}"
                         data-pola="{{ $peg->nama_pola ?? 'Reguler' }}"
                         data-pola-id="{{ $peg->pola_kerja_id ?? '' }}"
                         data-nik="{{ $peg->nik ?? '-' }}"
                         data-npwp="{{ $peg->npwp ?? '-' }}"
                         data-tempat-lahir="{{ $peg->tempat_lahir ?? '' }}"
                         data-tgl-lahir="{{ $peg->tgl_lahir ?? '' }}"
                         data-tmt-masuk="{{ $peg->tmt_awal_masuk ?? '' }}"
                         data-ttl="{{ ($peg->tempat_lahir ?? '-') . ', ' . ($peg->tgl_lahir ?? '-') }}"
                         data-hp="{{ $peg->no_hp ?? '-' }}"
                         data-email="{{ $peg->email ?? '-' }}"
                         data-alamat="{{ $peg->alamat_domisili ?? '-' }}"
                         data-kelas="{{ $peg->kelas_jabatan ?? '-' }}"
                         data-tpp="{{ number_format($peg->pagu_tpp_dasar ?? 0, 0, ',', '.') }}"
                         data-pend-jenjang="{{ $pendTerakhir->jenjang ?? ($peg->pendidikan_terakhir_jenjang ?? 'S-1') }}"
                         data-pend-jurusan="{{ $pendTerakhir->jurusan_prodi ?? ($peg->pendidikan_terakhir_jurusan ?? '') }}"
                         data-pend-institusi="{{ $pendTerakhir->nama_institusi ?? ($peg->pendidikan_terakhir_institusi ?? '') }}"
                         data-pend-tahun="{{ $pendTerakhir->tahun_lulus ?? ($peg->tahun_lulus_terakhir ?? '') }}"
                         data-pend-no-ijazah="{{ $pendTerakhir->nomor_ijazah ?? '' }}"
                         data-pend-tgl-ijazah="{{ $tglIjazahFmt }}"
                         data-pend-ijazah-url="{{ $pendTerakhir->ijazah_url ?? '' }}"
                         data-status-bup="{{ $pensiunInfo['status_bup'] }}"
                         data-bup-label="{{ $pensiunInfo['badge_label'] ?? '' }}"
                         data-usia-bup="{{ $pensiunInfo['usia_bup'] ?? '' }}"
                         data-tgl-bup-fmt="{{ $pensiunInfo['tgl_bup_fmt'] ?? '-' }}"
                         data-kontrak-alert="{{ !empty($pensiunInfo['kontrak_alert']) ? '1' : '0' }}"
                         data-kontrak-label="{{ $pensiunInfo['kontrak_label'] ?? '' }}"
                         data-tgl-kontrak-fmt="{{ $pensiunInfo['tgl_kontrak_fmt'] ?? '-' }}"
                         data-alasan-nonaktif=""
                         data-deleted-at=""
                         data-diarsipkan-oleh="">
                        <div class="w-12 h-12 rounded-xl bg-primary-container text-on-primary flex items-center justify-center font-headline-sm shrink-0">
                            {{ $inisial }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-1">
                                <h4 class="font-headline-sm text-[14px] text-primary font-bold truncate leading-tight">{{ $namaTampil }}</h4>
                                <span class="px-1.5 py-0.5 rounded bg-secondary-container text-on-secondary-container font-label-sm text-[10px] font-bold uppercase shrink-0">
                                    {{ $peg->status_teks === 'KONTRAK' ? 'TPK / ' . ($peg->kategori_non_asn ?? 'Teknis') : $peg->status_teks }}
                                </span>
                            </div>
                            <div class="font-tabular-data text-[11px] text-on-surface-variant mt-0.5">
                                {{ $peg->status_teks === 'KONTRAK' ? 'NIK: ' . ($peg->nik ?? '-') : 'ID: ' . ($peg->nomor_induk ?? $peg->nik) }}
                            </div>
                            @if(!empty($pensiunInfo['badge_label']))
                                <div class="mt-1">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $pensiunInfo['status_bup'] === 'segera' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                        <span class="material-symbols-outlined text-[12px]">schedule</span>
                                        {{ $pensiunInfo['badge_label'] }} • {{ $pensiunInfo['tgl_bup_fmt'] }}
                                    </span>
                                </div>
                            @elseif(!empty($pensiunInfo['kontrak_alert']))
                                <div class="mt-1">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <span class="material-symbols-outlined text-[12px]">event_upcoming</span>
                                        {{ $pensiunInfo['kontrak_label'] }} • {{ $pensiunInfo['tgl_kontrak_fmt'] }}
                                    </span>
                                </div>
                            @endif
                            <div class="flex items-center justify-between text-[11px] text-on-surface-variant mt-1.5">
                                <span class="truncate">{{ $peg->nama_unit ?? '-' }}</span>
                                <span class="font-label-sm text-secondary font-bold">{{ $jumlahDok }} Dok</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="emptyActiveMessage" class="p-space-md text-center text-on-surface-variant font-body-sm">
                        Data pegawai aktif belum ditemukan di database.
                    </div>
                @endforelse

                {{-- 2. DAFTAR PEGAWAI ARSIP / NON-AKTIF --}}
                @foreach($arsipPegawaiList ?? [] as $arsip)
                    @php
                        $namaArsip = trim(($arsip->gelar_depan ? $arsip->gelar_depan . ' ' : '') . $arsip->nama_lengkap . ($arsip->gelar_belakang ? ', ' . $arsip->gelar_belakang : ''));
                        $inisialArsip = strtoupper(substr($arsip->nama_lengkap, 0, 2));
                        $tglArsip = $arsip->deleted_at ? \Carbon\Carbon::parse($arsip->deleted_at)->format('d/m/Y H:i') : '-';
                        $pendArsip = $pendidikanTerakhirMap[$arsip->id] ?? null;
                        $tglIjazahArsip = ($pendArsip && !empty($pendArsip->tanggal_ijazah))
                            ? \Carbon\Carbon::parse($pendArsip->tanggal_ijazah)->format('Y-m-d')
                            : '';
                    @endphp
                    <div class="personnel-card arsip-employee-card p-space-sm rounded-xl bg-amber-50/60 hover:bg-amber-100/60 border border-amber-200/80 text-on-surface cursor-pointer transition-all flex-col gap-2"
                         style="display: none;"
                         onclick="selectPersonnelFromDb(this)"
                         data-is-arsip="1"
                         data-id="{{ $arsip->id }}"
                         data-nama="{{ $namaArsip }}"
                         data-nama-raw="{{ $arsip->nama_lengkap }}"
                         data-gelar-depan="{{ $arsip->gelar_depan ?? '' }}"
                         data-gelar-belakang="{{ $arsip->gelar_belakang ?? '' }}"
                         data-gender="{{ $arsip->jenis_kelamin ?? 'L' }}"
                         data-status="{{ $arsip->status_teks }}"
                         data-kategori-non-asn="{{ $arsip->kategori_non_asn ?? 'Teknis' }}"
                         data-sumber-pembiayaan="{{ $arsip->sumber_pembiayaan ?? 'APBD' }}"
                         data-nomor="{{ $arsip->nomor_induk ?? '' }}"
                         data-unit="{{ $arsip->nama_unit ?? 'Belum Ditempatkan' }}"
                         data-unit-id="{{ $arsip->unit_kerja_aktif_id ?? '' }}"
                         data-jabatan="{{ $arsip->nama_jabatan ?? '-' }}"
                         data-jabatan-id="{{ $arsip->jabatan_aktif_id ?? '' }}"
                         data-pola="-"
                         data-pola-id="{{ $arsip->pola_kerja_id ?? '' }}"
                         data-nik="{{ $arsip->nik ?? '-' }}"
                         data-npwp="{{ $arsip->npwp ?? '-' }}"
                         data-tempat-lahir="{{ $arsip->tempat_lahir ?? '' }}"
                         data-tgl-lahir="{{ $arsip->tgl_lahir ?? '' }}"
                         data-tmt-masuk="{{ $arsip->tmt_awal_masuk ?? '' }}"
                         data-ttl="{{ ($arsip->tempat_lahir ?? '-') . ', ' . ($arsip->tgl_lahir ?? '-') }}"
                         data-hp="{{ $arsip->no_hp ?? '-' }}"
                         data-email="{{ $arsip->email ?? '-' }}"
                         data-alamat="{{ $arsip->alamat_domisili ?? '-' }}"
                         data-kelas="-"
                         data-tpp="0"
                         data-pend-jenjang="{{ $pendArsip->jenjang ?? ($arsip->pendidikan_terakhir_jenjang ?? 'S-1') }}"
                         data-pend-jurusan="{{ $pendArsip->jurusan_prodi ?? ($arsip->pendidikan_terakhir_jurusan ?? '') }}"
                         data-pend-institusi="{{ $pendArsip->nama_institusi ?? ($arsip->pendidikan_terakhir_institusi ?? '') }}"
                         data-pend-tahun="{{ $pendArsip->tahun_lulus ?? ($arsip->tahun_lulus_terakhir ?? '') }}"
                         data-pend-no-ijazah="{{ $pendArsip->nomor_ijazah ?? '' }}"
                         data-pend-tgl-ijazah="{{ $tglIjazahArsip }}"
                         data-pend-ijazah-url="{{ $pendArsip->ijazah_url ?? '' }}"
                         data-status-bup="normal"
                         data-bup-label=""
                         data-usia-bup=""
                         data-tgl-bup-fmt="-"
                         data-kontrak-alert="0"
                         data-kontrak-label=""
                         data-tgl-kontrak-fmt="-"
                         data-alasan-nonaktif="{{ $arsip->alasan_nonaktif ?? '-' }}"
                         data-deleted-at="{{ $tglArsip }}"
                         data-diarsipkan-oleh="{{ $arsip->diarsipkan_oleh ?? '-' }}">
                        <div class="flex items-start gap-space-sm w-full">
                            <div class="w-12 h-12 rounded-xl bg-amber-600 text-white flex items-center justify-center font-headline-sm shrink-0">
                                {{ $inisialArsip }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1">
                                    <h4 class="font-headline-sm text-[14px] text-slate-800 font-bold truncate leading-tight">{{ $namaArsip }}</h4>
                                    <span class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 font-label-sm text-[10px] font-bold uppercase shrink-0">
                                        NON-AKTIF
                                    </span>
                                </div>
                                <div class="font-tabular-data text-[11px] text-slate-600 mt-0.5">
                                    ID: {{ $arsip->nomor_induk ?? $arsip->nik }} • {{ $arsip->status_teks }}
                                </div>
                                <div class="text-[11px] text-slate-500 truncate mt-1">
                                    {{ $arsip->nama_unit ?? '-' }}
                                </div>
                            </div>
                        </div>
                        <div class="w-full pt-1.5 border-t border-amber-200/70 flex items-center justify-between text-[11px] text-amber-900">
                            <span class="truncate max-w-[210px]" title="{{ $arsip->alasan_nonaktif }}">
                                <strong>Alasan:</strong> {{ $arsip->alasan_nonaktif ?? '-' }}
                            </span>
                            <span class="text-[10px] text-slate-500 shrink-0">{{ $tglArsip }}</span>
                        </div>
                    </div>
                @endforeach

                <div id="emptyArsipMessage" style="display: none;" class="p-space-md text-center text-on-surface-variant font-body-sm">
                    Belum ada data pegawai yang diarsipkan.
                </div>
            </div>
        </div>

        <!-- RIGHT: Active Detail Dossier Profile & e-File -->
        <div class="xl:col-span-8 space-y-space-md">
            <!-- Banner Peringatan Pegawai Akan Memasuki Masa Pensiun (BUP) -->
            <div id="bannerInfoPensiun" class="hidden w-full rounded-xl bg-rose-50 border border-rose-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-rose-700 text-[24px] mt-0.5">event_busy</span>
                    <div>
                        <h4 class="text-sm font-bold text-rose-900">
                            Perhatian Operator: Pegawai Akan Memasuki Masa Pensiun (BUP <span id="detailUsiaBup">-</span> Tahun)
                        </h4>
                        <p class="text-xs text-rose-800 mt-0.5">
                            <strong>Perkiraan TMT Pensiun:</strong> <span id="detailTglBup">-</span>
                            (<span id="detailBadgeBup">-</span>). Pastikan berkas e-File &amp; administrasi pensiun diproses tepat waktu.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Banner Info Khusus Jika Pegawai Berstatus Arsip / Non-Aktif -->
            <div id="bannerInfoArsip" class="hidden w-full rounded-xl bg-amber-50 border border-amber-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-amber-700 text-[24px] mt-0.5">inventory_2</span>
                    <div>
                        <h4 class="text-sm font-bold text-amber-900">Status Pegawai: Non-Aktif / Diarsipkan</h4>
                        <p class="text-xs text-amber-800 mt-0.5">
                            <strong>Alasan:</strong> <span id="detailAlasanNonaktif">-</span>
                        </p>
                        <p class="text-[11px] text-amber-700 mt-0.5">
                            Diarsipkan pada <span id="detailDeletedAt">-</span> oleh <span id="detailDiarsipkanOleh">-</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card 1: Profil Induk -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md pb-space-sm">
                    <div class="flex items-center gap-space-md">
                        <div class="w-16 h-16 rounded-xl bg-primary-container text-on-primary flex items-center justify-center font-headline-md shadow-sm shrink-0">
                            <span class="material-symbols-outlined text-[32px]">person</span>
                        </div>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-space-xs">
                                <h3 class="font-headline-lg text-headline-lg text-primary leading-tight" id="detailNama">{{ $firstNama }}</h3>
                                <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-bold uppercase" id="detailStatus">
                                    {{ $firstPeg->status_teks ?? '-' }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-body-md text-on-surface-variant text-[13px]">
                                <span class="font-tabular-data flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px] text-outline">badge</span>
                                    <span id="detailNomor">ID: {{ $firstPeg->nomor_induk ?? ($firstPeg->nik ?? '-') }}</span>
                                </span>
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px] text-outline">corporate_fare</span>
                                    <span id="detailUnit">{{ $firstPeg->nama_unit ?? '-' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    @if($firstPeg)
                    <div class="flex flex-wrap items-center gap-space-xs shrink-0 self-end md:self-center">
                        @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']))
                        <button id="btnEditProfil" onclick="openModalEdit()" class="px-3.5 py-2 rounded-xl bg-secondary hover:bg-secondary/90 text-on-secondary font-label-md text-label-md flex items-center gap-1 shadow-sm transition-all" type="button">
                            <span class="material-symbols-outlined text-[18px]">edit_document</span>
                            <span>Edit Profil</span>
                        </button>
                        @endif

                        @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
                        <button id="btnArsipkanPegawai" onclick="openModalArsip()" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-label-md text-label-md flex items-center gap-1 shadow-sm transition-all" type="button">
                            <span class="material-symbols-outlined text-[18px]">archive</span>
                            <span>Arsipkan</span>
                        </button>
                        @endif

                        @if(in_array($userRole, ['SuperAdmin', 'Pimpinan']))
                        <form id="formRestorePegawai" action="{{ route('pegawai.restore', $firstPeg->id) }}" method="POST" class="hidden">
                            @csrf
                            @method('PATCH')
                            <button type="submit" onclick="return confirm('Aktifkan kembali pegawai ini beserta akun login SIMPEG-nya?')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-label-md text-label-md flex items-center gap-1 shadow-sm transition-all">
                                <span class="material-symbols-outlined text-[18px]">unarchive</span>
                                <span>Pulihkan Data</span>
                            </button>
                        </form>
                        @endif

                        @if($userRole === 'SuperAdmin')
                        <button id="btnHapusPermanen" onclick="openModalHapusPermanen()" class="px-3.5 py-2 rounded-xl bg-error hover:bg-error/90 text-on-error font-label-md text-label-md flex items-center gap-1 shadow-sm transition-all" type="button">
                            <span class="material-symbols-outlined text-[18px]">delete_forever</span>
                            <span>Hapus Permanen</span>
                        </button>
                        @endif
                    </div>
                    @endif
                </div>

                <!-- Identitas Dasar -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-space-sm p-space-md bg-surface-container-low rounded-xl">
                    <div class="space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">NIK Kependudukan</span>
                        <div class="font-tabular-data text-body-md text-on-surface font-semibold" id="detailNik">{{ $firstPeg->nik ?? '-' }}</div>
                    </div>
                    <div class="space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">NPWP Pajak</span>
                        <div class="font-tabular-data text-body-md text-on-surface font-semibold" id="detailNpwp">{{ $firstPeg->npwp ?? '-' }}</div>
                    </div>
                    <div class="space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">Tempat / Tgl Lahir</span>
                        <div class="text-body-md text-on-surface font-semibold" id="detailTtl">{{ ($firstPeg->tempat_lahir ?? '-') . ', ' . ($firstPeg->tgl_lahir ?? '-') }}</div>
                    </div>
                    <div class="space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">Kontak Ponsel</span>
                        <div class="font-tabular-data text-body-md text-on-surface font-semibold" id="detailHp">{{ $firstPeg->no_hp ?? '-' }}</div>
                    </div>
                    <div class="space-y-0.5 md:col-span-2">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">Alamat Domisili</span>
                        <div class="text-body-md text-on-surface truncate" id="detailAlamat">{{ $firstPeg->alamat_domisili ?? '-' }}</div>
                    </div>
                    <div class="space-y-0.5 md:col-span-2">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase tracking-wider">Email Kedinasan</span>
                        <div class="text-body-md text-on-surface truncate font-semibold" id="detailEmail">{{ $firstPeg->email ?? '-' }}</div>
                    </div>
                </div>

                <!-- Atribut Jabatan, Pola Kerja & Pendidikan Terakhir -->
                <div class="p-space-md rounded-xl bg-surface space-y-space-md">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-space-md">
                        <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-sm space-y-1">
                            <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Jabatan / Kategori Tugas</span>
                            <div class="font-headline-sm text-[15px] text-primary font-bold" id="detailJabatan">{{ $firstJabatanTampil }}</div>
                        </div>
                        <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-sm space-y-1">
                            <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Pola Waktu Kerja</span>
                            <div class="font-headline-sm text-[15px] text-secondary font-bold" id="detailPola">{{ $firstPeg->nama_pola ?? 'Reguler' }}</div>
                        </div>
                        <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-sm space-y-1">
                            <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Kelas Jabatan</span>
                            <div class="font-headline-sm text-[15px] text-primary font-bold" id="detailKelas">Kelas {{ $firstPeg->kelas_jabatan ?? '-' }}</div>
                        </div>
                        <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-sm space-y-1">
                            <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Pagu Dasar TPP</span>
                            <div class="font-headline-sm text-[15px] text-primary font-bold font-tabular-data" id="detailTpp">Rp {{ number_format($firstPeg->pagu_tpp_dasar ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-surface-container-lowest p-space-sm rounded-lg shadow-sm space-y-1 md:col-span-4">
                            <span class="font-label-sm text-[11px] text-on-surface-variant uppercase flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px] text-primary">school</span>
                                <span>Pendidikan Terakhir / Ijazah Diakui</span>
                            </span>
                            <div class="font-headline-sm text-[14px] text-primary font-bold" id="detailPendidikan">
                                @if(!empty($firstPendInstitusi) || !empty($firstPendJenjang))
                                    {{ $firstPendJenjang }}{{ $firstPendJurusan ? ' ' . $firstPendJurusan : '' }}{{ $firstPendInstitusi ? ' — ' . $firstPendInstitusi : '' }}{{ $firstPendTahun ? ' (' . $firstPendTahun . ')' : '' }}
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Manajemen Dokumen Digital (e-File) -->
            @if($firstPeg)
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-xs border-b border-outline-variant/30">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[20px]">folder_shared</span>
                            <h4 class="font-headline-sm text-base font-bold text-primary">Arsip Dokumen Digital (e-File)</h4>
                            <span id="efileCountBadge" class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container font-label-sm text-[11px] font-bold">
                                {{ count($dokumenByPegawai[$firstPeg->id] ?? []) }} Berkas
                            </span>
                        </div>
                        <p class="font-body-sm text-xs text-on-surface-variant mt-0.5">
                            Berkas PDF kepegawaian terverifikasi (SK CPNS/PNS, SK Kontrak PPPK/TPK, Ijazah, Transkrip Nilai, KTP, KK, &amp; Buku Rekening).
                        </p>
                    </div>

                    @if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']))
                    <button id="btnUploadEfile" onclick="openModalUploadEfile()" type="button" class="px-3.5 py-2 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-md text-xs flex items-center gap-1.5 shadow-sm transition-all shrink-0">
                        <span class="material-symbols-outlined text-[18px]">upload_file</span>
                        <span>Unggah PDF e-File</span>
                    </button>
                    @endif
                </div>

                <div id="efileListContainer" class="space-y-2.5"></div>
            </div>
            @endif
        </div>
    </div>
</div>

<datalist id="list_kota_lahir"></datalist>

@if(session('success'))
    <div id="alert-toast" class="fixed bottom-5 right-5 z-50 bg-secondary text-on-secondary px-5 py-3 rounded-xl shadow-lg font-label-md text-sm flex items-center gap-3">
        <span class="material-symbols-outlined text-[20px]">check_circle</span>
        <span>{{ session('success') }}</span>
        <button type="button" onclick="document.getElementById('alert-toast').remove()" class="opacity-80 hover:opacity-100 text-lg leading-none">&times;</button>
    </div>
@endif

@if($errors->any() || session('error'))
    <div id="alert-error" class="fixed bottom-5 right-5 z-50 bg-error text-on-error px-5 py-3 rounded-xl shadow-lg text-sm max-w-md">
        <div class="flex justify-between items-center font-semibold mb-1">
            <span>Terjadi Kesalahan:</span>
            <button type="button" onclick="document.getElementById('alert-error').remove()" class="opacity-80 hover:opacity-100 text-lg leading-none">&times;</button>
        </div>
        <ul class="list-disc list-inside text-xs space-y-0.5">
            @if(session('error')) <li>{{ session('error') }}</li> @endif
            @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
        </ul>
    </div>
@endif

{{-- MODAL ARSIP --}}
@if(in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
<div id="modalArsipPegawai" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center bg-amber-50">
            <div class="flex items-center gap-2 text-amber-900">
                <span class="material-symbols-outlined text-[22px]">archive</span>
                <h3 class="font-headline-sm text-base font-bold">Arsipkan Data Pegawai</h3>
            </div>
            <button type="button" onclick="closeModal('modalArsipPegawai')" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
        </div>
        <form id="formArsipPegawai" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('DELETE')
            <p class="text-xs text-on-surface-variant leading-relaxed">
                Pegawai <strong id="arsipTargetNama" class="text-primary"></strong> akan dipindahkan ke tab <strong>Arsip / Non-Aktif</strong> dan akun login SIMPEG-nya dinonaktifkan.
            </p>
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                    Alasan Penonaktifan / Arsip <span class="text-error">*</span>
                </label>
                <textarea name="alasan_nonaktif" rows="3" required minlength="5" maxlength="500"
                    class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-amber-500 focus:outline-none"
                    placeholder="Contoh: Mutasi keluar ke OPD lain, Pensiun BUP, Meninggal dunia, atau Kontrak selesai..."></textarea>
            </div>
            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalArsipPegawai')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-label-md text-sm shadow-sm">Ya, Arsipkan Pegawai</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL HAPUS PERMANEN --}}
@if($userRole === 'SuperAdmin')
<div id="modalHapusPermanen" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-md overflow-hidden border-t-4 border-error">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center bg-error-container/30">
            <div class="flex items-center gap-2 text-error">
                <span class="material-symbols-outlined text-[22px]">warning</span>
                <h3 class="font-headline-sm text-base font-bold">Hapus Permanen Data Pegawai</h3>
            </div>
            <button type="button" onclick="closeModal('modalHapusPermanen')" class="text-slate-500 hover:text-slate-800 text-2xl leading-none">&times;</button>
        </div>
        <form id="formHapusPermanen" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('DELETE')
            <div class="p-3 rounded-xl bg-error-container/40 text-on-error-container text-xs leading-relaxed">
                <strong>PERINGATAN KERAS:</strong> Tindakan ini akan menghapus permanen profil <strong id="hapusTargetNama"></strong>, akun login, seluruh berkas PDF e-File di server, serta seluruh riwayatnya dan <strong>tidak dapat dibatalkan</strong>.
            </div>
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                    Ketik ulang NIP / Nomor Induk (<span id="hapusTargetNipBadge" class="font-mono text-error font-bold"></span>) untuk konfirmasi:
                </label>
                <input type="text" name="konfirmasi_nip" required autocomplete="off"
                    class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm font-mono text-on-surface focus:border-error focus:outline-none">
            </div>
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                    Alasan Penghapusan Permanen <span class="text-error">*</span>
                </label>
                <input type="text" name="alasan_hapus" required minlength="5" maxlength="500"
                    class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-error focus:outline-none">
            </div>
            <div class="pt-3 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalHapusPermanen')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-error hover:bg-error/90 text-on-error font-label-md text-sm shadow-sm">Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL TAMBAH PEGAWAI BARU --}}
<div id="modalTambahPegawai" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center sticky top-0 bg-surface-container-lowest z-10">
            <h3 class="font-headline-sm text-lg font-bold text-primary">Tambah Pegawai Baru</h3>
            <button type="button" onclick="closeModal('modalTambahPegawai')" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
        </div>
        <form id="formTambahPegawai" action="{{ route('pegawai.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Status Kepegawaian <span class="text-error">*</span></label>
                    <select id="tambah_status_kepegawaian" name="status_kepegawaian" onchange="toggleFormByStatus('tambah')" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                        <option value="PNS">PNS</option>
                        <option value="CPNS">CPNS</option>
                        <option value="PPPK_PENUH">PPPK Penuh Waktu</option>
                        <option value="PPPK_PARUH">PPPK Paruh Waktu</option>
                        <option value="KONTRAK">Tenaga Kontrak / PJLP (Non-ASN)</option>
                    </select>
                </div>

                <div id="tambah_wrapper_nomor_induk">
                    <label id="tambah_label_nomor_induk" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                        NIP / NI PPPK <span class="text-error">*</span>
                    </label>
                    <input type="text" id="tambah_nomor_induk" name="nomor_induk" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none" placeholder="Contoh: 199508172022031001">
                </div>

                <div id="tambah_info_nomor_kontrak" class="hidden flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-surface-container-low border border-outline-variant/60 text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-primary text-[20px] shrink-0">badge</span>
                    <span><strong>ID Login &amp; Nomor Induk:</strong> Otomatis menggunakan <strong>16 digit NIK Kependudukan</strong> yang diisi di bawah.</span>
                </div>

                <div id="tambah_blok_non_asn" class="hidden md:col-span-2 p-3.5 rounded-xl bg-teal-50/70 border border-teal-200 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="md:col-span-2 flex items-center gap-1.5 text-xs font-bold text-teal-900">
                        <span class="material-symbols-outlined text-[16px]">assignment_ind</span>
                        <span>Atribut Tenaga Pendukung Kegiatan (TPK) / PJLP Non-ASN</span>
                    </div>
                    <div>
                        <label class="block font-label-sm text-xs font-semibold text-teal-900 mb-1">Kategori Non-ASN <span class="text-error">*</span></label>
                        <select id="tambah_kategori_non_asn" name="kategori_non_asn" class="w-full rounded-xl bg-white border border-teal-300 px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                            <option value="Teknis">Teknis (Administrasi / IT / Keuangan / Operasional)</option>
                            <option value="Kesehatan">Kesehatan</option>
                            <option value="Pendidikan">Pendidikan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-label-sm text-xs font-semibold text-teal-900 mb-1">Sumber Pembiayaan</label>
                        <select id="tambah_sumber_pembiayaan" name="sumber_pembiayaan" class="w-full rounded-xl bg-white border border-teal-300 px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                            <option value="APBD">APBD</option>
                            <option value="BLUD">BLUD</option>
                            <option value="Lainnya">Sumber Pembiayaan Lainnya</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Depan</label>
                    <input type="text" name="gelar_depan" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface" placeholder="Drs., Ir., Hj.">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface" placeholder="S.Kom., M.M.">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Nama Lengkap (Tanpa Gelar) <span class="text-error">*</span></label>
                    <input type="text" name="nama_lengkap" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">NIK Kependudukan <span class="text-error">*</span></label>
                    <input type="text" id="tambah_nik" name="nik" maxlength="16" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface" placeholder="16 digit NIK">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">NPWP</label>
                    <input type="text" name="npwp" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tempat Lahir <span class="text-error">*</span></label>
                    <input type="text" id="input_tempat_lahir" name="tempat_lahir" list="list_kota_lahir" required autocomplete="off"
                        class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none"
                        placeholder="Ketik nama kota/kabupaten...">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tanggal Lahir <span class="text-error">*</span></label>
                    <input type="date" name="tgl_lahir" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">TMT Awal Masuk / Pengangkatan Pertama <span class="text-error">*</span></label>
                    <input type="date" name="tmt_awal_masuk" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Jenis Kelamin <span class="text-error">*</span></label>
                    <select name="jenis_kelamin" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface" placeholder="0812xxxxxxxx">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Unit Kerja / Bidang <span class="text-error">*</span></label>
                    <select name="unit_kerja_aktif_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach($unitKerjaList as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label id="tambah_label_jabatan" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                        Jabatan <span class="text-error">*</span>
                    </label>
                    <select id="tambah_jabatan_aktif_id" name="jabatan_aktif_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach($jabatanGrouped as $jenis => $daftarJabatan)
                            <optgroup label="══ {{ strtoupper($jenis) }} ══">
                                @foreach($daftarJabatan as $jab)
                                    <option value="{{ $jab->id }}"
                                            data-jenis="{{ $jab->jenis_jabatan_teks ?? $jenis }}"
                                            data-kelas="{{ $jab->kelas_jabatan ?? '' }}">
                                        {{ $jab->nama_jabatan }}
                                        @if(!empty($jab->kelas_jabatan))
                                            (Kelas {{ $jab->kelas_jabatan }})
                                        @endif
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Pola Kerja / Shift <span class="text-error">*</span></label>
                    <select name="pola_kerja_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="">-- Pilih Pola Kerja --</option>
                        @foreach($polaKerjaList as $pola)
                            <option value="{{ $pola->id }}">{{ $pola->nama_pola }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Email Kedinasan</label>
                    <input type="email" name="email" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface" placeholder="nama@mataramkota.go.id">
                </div>

                <div class="md:col-span-2 border-t border-outline-variant/30 pt-4 mt-1 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-headline-sm text-sm font-bold text-primary">Alamat Domisili Lengkap</h4>
                        <span class="text-[11px] text-on-surface-variant">Default NTB / Kota Mataram (dapat diganti)</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Provinsi <span class="text-error">*</span></label>
                            <select id="select_provinsi" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                                <option value="">-- Memuat Provinsi... --</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kabupaten / Kota <span class="text-error">*</span></label>
                            <select id="select_kota" required disabled class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none disabled:opacity-60">
                                <option value="">-- Pilih Kabupaten / Kota --</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kecamatan <span class="text-error">*</span></label>
                            <select id="select_kecamatan" required disabled class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none disabled:opacity-60">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kelurahan / Desa <span class="text-error">*</span></label>
                            <select id="select_kelurahan" required disabled class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none disabled:opacity-60">
                                <option value="">-- Pilih Kelurahan / Desa --</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kode Pos</label>
                            <input type="text" id="input_kodepos" placeholder="Otomatis terisi"
                                class="w-full rounded-xl bg-surface-container-low border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Detail Alamat (Nama Jalan, No. Rumah, RT/RW) <span class="text-error">*</span></label>
                            <textarea id="input_alamat_detail" rows="2" required
                                placeholder="Contoh: Jl. Pejanggik No. 12, Lingkungan Karang Jangkong, RT 002 / RW 004"
                                class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none"></textarea>
                        </div>
                    </div>

                    <input type="hidden" id="alamat_domisili_gabungan" name="alamat_domisili">
                </div>

                @include('data-pegawai.partials._form-pendidikan', ['mode' => 'create'])
            </div>
            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalTambahPegawai')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm hover:bg-surface-container-highest">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-label-md text-sm hover:bg-primary-container">Simpan &amp; Buat Akun</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT PROFIL PEGAWAI --}}
<div id="modalEditPegawai" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center sticky top-0 bg-surface-container-lowest z-10">
            <h3 class="font-headline-sm text-lg font-bold text-primary">Edit Profil Pegawai</h3>
            <button type="button" onclick="closeModal('modalEditPegawai')" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
        </div>
        <form id="formEditPegawai" action="" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Status Kepegawaian <span class="text-error">*</span></label>
                    <select id="edit_status_kepegawaian" name="status_kepegawaian" onchange="toggleFormByStatus('edit')" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="PNS">PNS</option>
                        <option value="CPNS">CPNS</option>
                        <option value="PPPK_PENUH">PPPK Penuh Waktu</option>
                        <option value="PPPK_PARUH">PPPK Paruh Waktu</option>
                        <option value="KONTRAK">Tenaga Kontrak / PJLP (Non-ASN)</option>
                    </select>
                </div>
                <div>
                    <label id="edit_label_nomor_induk" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                        NIP / Nomor Induk <span class="text-error">*</span>
                    </label>
                    <input type="text" id="edit_nomor_induk" name="nomor_induk" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>

                <div id="edit_blok_non_asn" class="hidden md:col-span-2 p-3.5 rounded-xl bg-teal-50/70 border border-teal-200 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="md:col-span-2 flex items-center gap-1.5 text-xs font-bold text-teal-900">
                        <span class="material-symbols-outlined text-[16px]">assignment_ind</span>
                        <span>Atribut Tenaga Pendukung Kegiatan (TPK) / PJLP Non-ASN</span>
                    </div>
                    <div>
                        <label class="block font-label-sm text-xs font-semibold text-teal-900 mb-1">Kategori Non-ASN <span class="text-error">*</span></label>
                        <select id="edit_kategori_non_asn" name="kategori_non_asn" class="w-full rounded-xl bg-white border border-teal-300 px-3 py-2 text-sm text-on-surface">
                            <option value="Teknis">Teknis (Administrasi / IT / Keuangan / Operasional)</option>
                            <option value="Kesehatan">Kesehatan</option>
                            <option value="Pendidikan">Pendidikan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-label-sm text-xs font-semibold text-teal-900 mb-1">Sumber Pembiayaan</label>
                        <select id="edit_sumber_pembiayaan" name="sumber_pembiayaan" class="w-full rounded-xl bg-white border border-teal-300 px-3 py-2 text-sm text-on-surface">
                            <option value="APBD">APBD</option>
                            <option value="BLUD">BLUD</option>
                            <option value="Lainnya">Sumber Pembiayaan Lainnya</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Depan</label>
                    <input type="text" id="edit_gelar_depan" name="gelar_depan" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Belakang</label>
                    <input type="text" id="edit_gelar_belakang" name="gelar_belakang" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Nama Lengkap <span class="text-error">*</span></label>
                    <input type="text" id="edit_nama_lengkap" name="nama_lengkap" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">NIK Kependudukan <span class="text-error">*</span></label>
                    <input type="text" id="edit_nik" name="nik" maxlength="16" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">NPWP</label>
                    <input type="text" id="edit_npwp" name="npwp" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tempat Lahir <span class="text-error">*</span></label>
                    <input type="text" id="edit_tempat_lahir" name="tempat_lahir" list="list_kota_lahir" required autocomplete="off" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tanggal Lahir <span class="text-error">*</span></label>
                    <input type="date" id="edit_tgl_lahir" name="tgl_lahir" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">TMT Awal Masuk / Pengangkatan Pertama <span class="text-error">*</span></label>
                    <input type="date" id="edit_tmt_awal_masuk" name="tmt_awal_masuk" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Jenis Kelamin <span class="text-error">*</span></label>
                    <select id="edit_jenis_kelamin" name="jenis_kelamin" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">No. HP / WhatsApp</label>
                    <input type="text" id="edit_no_hp" name="no_hp" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Unit Kerja / Bidang <span class="text-error">*</span></label>
                    <select id="edit_unit_kerja_aktif_id" name="unit_kerja_aktif_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        @foreach($unitKerjaList as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label id="edit_label_jabatan" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                        Jabatan <span class="text-error">*</span>
                    </label>
                    <select id="edit_jabatan_aktif_id" name="jabatan_aktif_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach($jabatanGrouped as $jenis => $daftarJabatan)
                            <optgroup label="══ {{ strtoupper($jenis) }} ══">
                                @foreach($daftarJabatan as $jab)
                                    <option value="{{ $jab->id }}"
                                            data-jenis="{{ $jab->jenis_jabatan_teks ?? $jenis }}"
                                            data-kelas="{{ $jab->kelas_jabatan ?? '' }}">
                                        {{ $jab->nama_jabatan }}
                                        @if(!empty($jab->kelas_jabatan))
                                            (Kelas {{ $jab->kelas_jabatan }})
                                        @endif
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Pola Kerja / Shift <span class="text-error">*</span></label>
                    <select id="edit_pola_kerja_id" name="pola_kerja_id" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        @foreach($polaKerjaList as $pola)
                            <option value="{{ $pola->id }}">{{ $pola->nama_pola }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Email Kedinasan</label>
                    <input type="email" id="edit_email" name="email" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                </div>
                <div class="md:col-span-2">
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Alamat Domisili</label>
                    <textarea id="edit_alamat_domisili" name="alamat_domisili" rows="2" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface"></textarea>
                </div>

                @include('data-pegawai.partials._form-pendidikan', ['mode' => 'edit'])
            </div>
            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalEditPegawai')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm hover:bg-surface-container-highest">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-on-secondary font-label-md text-sm hover:bg-secondary/90">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL UNGGAH E-FILE --}}
<div id="modalUploadEfile" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center">
            <div>
                <h3 class="font-headline-sm text-lg font-bold text-primary">Unggah Dokumen e-File (PDF)</h3>
                <p id="uploadEfileTargetNama" class="text-xs text-on-surface-variant mt-0.5"></p>
            </div>
            <button type="button" onclick="closeModal('modalUploadEfile')" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
        </div>
        <form id="formUploadEfile" action="" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kategori Dokumen <span class="text-error">*</span></label>
                <select name="kategori_dokumen" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                    <option value="SK CPNS / Pengangkatan Awal">SK CPNS / Pengangkatan Awal</option>
                    <option value="SK PNS / SK PPPK / SPK Kontrak">SK PNS / SK PPPK / SPK Kontrak</option>
                    <option value="Ijazah Terakhir">Ijazah Terakhir</option>
                    <option value="Transkrip Nilai Terakhir">Transkrip Nilai Terakhir</option>
                    <option value="KTP">KTP</option>
                    <option value="Kartu Keluarga">Kartu Keluarga</option>
                    <option value="Buku Rekening Gaji">Buku Rekening Gaji</option>
                    <option value="Dokumen Pendukung Lainnya">Dokumen Pendukung Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Berkas PDF (Maks. 5 MB) <span class="text-error">*</span></label>
                <input type="file" name="file_pdf" accept="application/pdf" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-on-primary file:text-xs file:font-semibold">
            </div>
            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalUploadEfile')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-label-md text-sm">Unggah Berkas</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL PRATINJAU PDF --}}
<div id="modalPreviewEfile" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-4xl h-[88vh] flex flex-col overflow-hidden">
        <div class="px-6 py-3.5 border-b border-outline-variant/30 flex justify-between items-center">
            <div class="min-w-0 pr-4">
                <h3 id="previewEfileTitle" class="font-headline-sm text-base font-bold text-primary truncate">Pratinjau Dokumen</h3>
                <p id="previewEfileSubtitle" class="text-xs text-on-surface-variant truncate"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="previewEfileDownload" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-surface-container-high text-on-surface text-xs font-semibold hover:bg-surface-container-highest flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                    <span>Tab Baru</span>
                </a>
                <button type="button" onclick="closeModal('modalPreviewEfile')" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none px-1">&times;</button>
            </div>
        </div>
        <div class="flex-1 bg-surface-container">
            <iframe id="previewEfileFrame" src="" class="w-full h-full border-0"></iframe>
        </div>
    </div>
</div>

{{-- MODAL VERIFIKASI E-FILE --}}
<div id="modalVerifikasiEfile" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center">
            <h3 class="font-headline-sm text-lg font-bold text-primary">Verifikasi Berkas e-File</h3>
            <button type="button" onclick="closeModal('modalVerifikasiEfile')" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
        </div>
        <form id="formVerifikasiEfile" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <p id="verifikasiDocLabel" class="text-xs font-semibold text-on-surface-variant mb-3"></p>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Keputusan Verifikasi <span class="text-error">*</span></label>
                <select id="verifikasi_status" name="status_verifikasi" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                    <option value="Valid">Valid (Sesuai &amp; Terverifikasi)</option>
                    <option value="Ditolak">Ditolak (Perlu Unggah Ulang)</option>
                    <option value="Pending">Pending (Menunggu Pemeriksaan)</option>
                </select>
            </div>
            <div>
                <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Catatan Operator Kepegawaian</label>
                <textarea id="verifikasi_catatan" name="catatan_operator" rows="3" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface"></textarea>
            </div>
            <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modalVerifikasiEfile')" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-secondary text-on-secondary font-label-md text-sm">Simpan Status</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const dokumenByPegawai = @json($dokumenByPegawai ?? []);
    const canVerifyEfile = @json(in_array(Auth::user()->role->nama_role ?? '', ['SuperAdmin', 'Operator_Kepegawaian']));
    let currentTabStatus = 'all';

    function openModal(id) {
        document.getElementById(id)?.classList.remove('hidden');
    }

    function closeModal(id) {
        document.getElementById(id)?.classList.add('hidden');
        if (id === 'modalPreviewEfile') {
            document.getElementById('previewEfileFrame').src = '';
        }
    }

    function toggleFormByStatus(prefix) {
        const statusEl       = document.getElementById(`${prefix}_status_kepegawaian`);
        const blokNonAsn     = document.getElementById(`${prefix}_blok_non_asn`);
        const katSelect      = document.getElementById(`${prefix}_kategori_non_asn`);
        const labelNomor     = document.getElementById(`${prefix}_label_nomor_induk`);
        const inputNomor     = document.getElementById(`${prefix}_nomor_induk`);
        const wrapperNomor   = document.getElementById(`${prefix}_wrapper_nomor_induk`);
        const infoKontrak    = document.getElementById(`${prefix}_info_nomor_kontrak`);
        const labelJabatan   = document.getElementById(`${prefix}_label_jabatan`);
        const jabatanSelect  = document.getElementById(`${prefix}_jabatan_aktif_id`);

        if (!statusEl || !jabatanSelect) return;

        const status    = statusEl.value;
        const isKontrak = status === 'KONTRAK';
        const isNonAsn  = ['KONTRAK', 'PPPK_PARUH'].includes(status);

        if (blokNonAsn) {
            blokNonAsn.classList.toggle('hidden', !isKontrak);
        }
        if (katSelect) {
            katSelect.required = isKontrak;
        }

        if (prefix === 'tambah' && wrapperNomor && inputNomor) {
            if (isKontrak) {
                wrapperNomor.classList.add('hidden');
                infoKontrak?.classList.remove('hidden');
                inputNomor.value = '';
                inputNomor.required = false;
            } else {
                wrapperNomor.classList.remove('hidden');
                infoKontrak?.classList.add('hidden');
                inputNomor.required = true;
            }
        } else if (labelNomor && inputNomor) {
            if (isKontrak) {
                labelNomor.innerHTML = 'Nomor Induk / ID Kontrak <span class="text-slate-400 font-normal">(Otomatis NIK jika kosong)</span>';
                inputNomor.required = false;
                inputNomor.placeholder = 'Otomatis memakai NIK';
            } else {
                labelNomor.innerHTML = 'NIP / NI PPPK <span class="text-error">*</span>';
                inputNomor.required = true;
                inputNomor.placeholder = 'Contoh: 199508172022031001';
            }
        }

        const firstOpt = jabatanSelect.options[0];
        if (labelJabatan) {
            if (isKontrak) {
                labelJabatan.innerHTML = 'Jabatan <span class="text-slate-400 font-normal">(Opsional untuk TPK / PJLP)</span>';
                jabatanSelect.required = false;
                if (firstOpt) firstOpt.textContent = '-- Tanpa Jabatan Struktural/Fungsional (TPK / PJLP) --';
            } else {
                labelJabatan.innerHTML = 'Jabatan <span class="text-error">*</span>';
                jabatanSelect.required = true;
                if (firstOpt) firstOpt.textContent = '-- Pilih Jabatan --';
            }
        }

        const groups = Array.from(jabatanSelect.querySelectorAll('optgroup'));
        const hasNonAsnGroup = groups.some(group => {
            const label = (group.label || '').toLowerCase();
            return (label.includes('non-asn') || label.includes('non asn') || label.includes('kontrak'))
                && group.querySelectorAll('option').length > 0;
        });

        groups.forEach(group => {
            const label = (group.label || '').toLowerCase();
            const groupIsNonAsn = label.includes('non-asn') || label.includes('non asn') || label.includes('kontrak');
            const groupIsPelaksana = label.includes('pelaksana');

            if (!status) {
                group.hidden = false;
                group.disabled = false;
            } else if (isNonAsn) {
                if (hasNonAsnGroup) {
                    const show = groupIsNonAsn || groupIsPelaksana;
                    group.hidden = !show;
                    group.disabled = !show;
                } else {
                    group.hidden = false;
                    group.disabled = false;
                }
            } else {
                group.hidden = groupIsNonAsn;
                group.disabled = groupIsNonAsn;
            }
        });

        const selectedOpt = jabatanSelect.options[jabatanSelect.selectedIndex];
        if (selectedOpt && selectedOpt.parentElement && selectedOpt.parentElement.hidden) {
            jabatanSelect.value = '';
        }
    }

    function openModalTambah() {
        toggleFormByStatus('tambah');
        openModal('modalTambahPegawai');
    }

    function getActiveCard() {
        return document.querySelector('.personnel-card.active-card') || document.querySelector('.personnel-card');
    }

    function openModalEdit() {
        const activeCard = getActiveCard();
        if (!activeCard) return;

        const d = activeCard.dataset;
        document.getElementById('formEditPegawai').action = `/data-pegawai/${d.id}`;
        document.getElementById('edit_nomor_induk').value = d.nomor || '';

        const statusEditEl = document.getElementById('edit_status_kepegawaian');
        statusEditEl.value = d.status || 'PNS';
        toggleFormByStatus('edit');

        if (document.getElementById('edit_kategori_non_asn')) {
            document.getElementById('edit_kategori_non_asn').value = d.kategoriNonAsn || 'Teknis';
        }
        if (document.getElementById('edit_sumber_pembiayaan')) {
            document.getElementById('edit_sumber_pembiayaan').value = d.sumberPembiayaan || 'APBD';
        }

        document.getElementById('edit_gelar_depan').value = d.gelarDepan || '';
        document.getElementById('edit_gelar_belakang').value = d.gelarBelakang || '';
        document.getElementById('edit_nama_lengkap').value = d.namaRaw || '';
        document.getElementById('edit_nik').value = (d.nik && d.nik !== '-') ? d.nik : '';
        document.getElementById('edit_npwp').value = (d.npwp && d.npwp !== '-') ? d.npwp : '';
        document.getElementById('edit_tempat_lahir').value = d.tempatLahir || '';
        document.getElementById('edit_tgl_lahir').value = d.tglLahir || '';
        document.getElementById('edit_tmt_awal_masuk').value = d.tmtMasuk || '';
        document.getElementById('edit_jenis_kelamin').value = d.gender || 'L';
        document.getElementById('edit_no_hp').value = (d.hp && d.hp !== '-') ? d.hp : '';
        document.getElementById('edit_unit_kerja_aktif_id').value = d.unitId || '';
        document.getElementById('edit_jabatan_aktif_id').value = d.jabatanId || '';
        document.getElementById('edit_pola_kerja_id').value = d.polaId || '';
        document.getElementById('edit_email').value = (d.email && d.email !== '-') ? d.email : '';
        document.getElementById('edit_alamat_domisili').value = (d.alamat && d.alamat !== '-') ? d.alamat : '';

        const jenjangVal = d.pendJenjang || 'S-1';
        const jurusanVal = d.pendJurusan || '';
        const institusiVal = d.pendInstitusi || '';

        if (document.getElementById('edit_jenjang')) {
            document.getElementById('edit_jenjang').value = jenjangVal;
        }
        if (document.getElementById('edit_jurusan_prodi')) {
            document.getElementById('edit_jurusan_prodi').value = jurusanVal;
        }
        if (document.getElementById('edit_nama_institusi')) {
            document.getElementById('edit_nama_institusi').value = institusiVal;
        }
        if (document.getElementById('edit_tahun_lulus')) {
            document.getElementById('edit_tahun_lulus').value = d.pendTahun || '';
        }
        if (document.getElementById('edit_nomor_ijazah')) {
            document.getElementById('edit_nomor_ijazah').value = d.pendNoIjazah || '';
        }
        if (document.getElementById('edit_tanggal_ijazah')) {
            document.getElementById('edit_tanggal_ijazah').value = d.pendTglIjazah || '';
        }

        window.dispatchEvent(new CustomEvent('set-pendidikan-edit', {
            detail: {
                jenjang: jenjangVal,
                jurusan_prodi: jurusanVal,
                nama_institusi: institusiVal,
                ijazah_url: d.pendIjazahUrl || null
            }
        }));

        openModal('modalEditPegawai');
    }

    function openModalArsip() {
        const activeCard = getActiveCard();
        if (!activeCard) return;

        const d = activeCard.dataset;
        document.getElementById('formArsipPegawai').action = `/data-pegawai/${d.id}/archive`;
        document.getElementById('arsipTargetNama').innerText = `${d.nama} (${d.nomor})`;
        openModal('modalArsipPegawai');
    }

    function openModalHapusPermanen() {
        const activeCard = getActiveCard();
        if (!activeCard) return;

        const d = activeCard.dataset;
        document.getElementById('formHapusPermanen').action = `/data-pegawai/${d.id}/force-delete`;
        document.getElementById('hapusTargetNama').innerText = d.nama;
        document.getElementById('hapusTargetNipBadge').innerText = d.nomor;
        openModal('modalHapusPermanen');
    }

    function openModalUploadEfile() {
        const activeCard = getActiveCard();
        if (!activeCard) return;

        const d = activeCard.dataset;
        document.getElementById('formUploadEfile').action = `/data-pegawai/${d.id}/efile`;
        document.getElementById('uploadEfileTargetNama').innerText = `Pegawai: ${d.nama} (${d.nomor})`;
        openModal('modalUploadEfile');
    }

    function openPreviewEfile(title, fileName, fileUrl) {
        document.getElementById('previewEfileTitle').innerText = title;
        document.getElementById('previewEfileSubtitle').innerText = fileName;
        document.getElementById('previewEfileDownload').href = fileUrl;
        document.getElementById('previewEfileFrame').src = fileUrl;
        openModal('modalPreviewEfile');
    }

    function openVerifikasiEfile(docId, kategori, statusSaatIni, catatanSaatIni) {
        document.getElementById('formVerifikasiEfile').action = `/data-pegawai/efile/${docId}/verifikasi`;
        document.getElementById('verifikasiDocLabel').innerText = `Dokumen: ${kategori}`;
        document.getElementById('verifikasi_status').value = statusSaatIni || 'Valid';
        document.getElementById('verifikasi_catatan').value = catatanSaatIni || '';
        openModal('modalVerifikasiEfile');
    }

    function renderEfileList(pegawaiId) {
        const container = document.getElementById('efileListContainer');
        const badge = document.getElementById('efileCountBadge');
        if (!container) return;

        const docs = dokumenByPegawai[pegawaiId] || [];
        if (badge) badge.innerText = `${docs.length} Berkas`;

        if (docs.length === 0) {
            container.innerHTML = `
                <div class="p-6 rounded-xl bg-surface text-center border border-dashed border-outline-variant">
                    <span class="material-symbols-outlined text-on-surface-variant text-[32px]">folder_off</span>
                    <p class="font-body-sm text-xs text-on-surface-variant mt-1">Belum ada berkas PDF e-File yang diunggah untuk pegawai ini.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = docs.map(doc => {
            let statusBadge = '';
            if (doc.status_verifikasi === 'Valid') {
                statusBadge = `<span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[10px] font-bold uppercase">Valid</span>`;
            } else if (doc.status_verifikasi === 'Ditolak') {
                statusBadge = `<span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-[10px] font-bold uppercase">Ditolak</span>`;
            } else {
                statusBadge = `<span class="px-2 py-0.5 rounded-full bg-tertiary-container text-on-tertiary-container font-label-sm text-[10px] font-bold uppercase">Pending</span>`;
            }

            const catatanHtml = doc.catatan_operator
                ? `<div class="text-[11px] text-error mt-1">Catatan: ${doc.catatan_operator}</div>`
                : '';

            const verifBtn = canVerifyEfile
                ? `<button type="button" onclick='openVerifikasiEfile(${doc.id}, ${JSON.stringify(doc.kategori_dokumen)}, ${JSON.stringify(doc.status_verifikasi)}, ${JSON.stringify(doc.catatan_operator || "")})' class="px-2.5 py-1.5 rounded-lg bg-secondary-container hover:bg-secondary hover:text-on-secondary text-on-secondary-container font-label-sm text-xs font-semibold flex items-center gap-1 transition-all">
                        <span class="material-symbols-outlined text-[15px]">verified</span>
                        <span>Verifikasi</span>
                   </button>`
                : '';

            return `
                <div class="p-3.5 rounded-xl bg-surface hover:bg-surface-container-low transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-error-container/50 text-error flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">picture_as_pdf</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-headline-sm text-sm font-bold text-primary truncate">${doc.kategori_dokumen}</span>
                                ${statusBadge}
                            </div>
                            <div class="text-xs text-on-surface-variant truncate mt-0.5">${doc.nama_file}</div>
                            <div class="text-[11px] text-on-surface-variant/80 mt-0.5">
                                Diunggah: ${doc.uploaded_at ?? '-'} ${doc.verifier_nama && doc.verifier_nama !== '-' ? '• Verifikator: ' + doc.verifier_nama : ''}
                            </div>
                            ${catatanHtml}
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                        <button type="button" onclick='openPreviewEfile(${JSON.stringify(doc.kategori_dokumen)}, ${JSON.stringify(doc.nama_file)}, ${JSON.stringify(doc.file_url)})' class="px-2.5 py-1.5 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-label-sm text-xs font-semibold flex items-center gap-1 transition-all">
                            <span class="material-symbols-outlined text-[15px]">visibility</span>
                            <span>Pratinjau</span>
                        </button>
                        ${verifBtn}
                    </div>
                </div>
            `;
        }).join('');
    }

    function filterStatus(status, btnElement) {
        currentTabStatus = status;

        document.querySelectorAll('.status-tab-btn').forEach(btn => {
            btn.classList.remove('bg-primary-container', 'text-on-primary');
            btn.classList.add('bg-surface-container', 'text-on-surface-variant');
        });
        btnElement.classList.remove('bg-surface-container', 'text-on-surface-variant');
        btnElement.classList.add('bg-primary-container', 'text-on-primary');

        let visibleCount = 0;
        let firstVisibleCard = null;

        document.querySelectorAll('.personnel-card').forEach(card => {
            const isArsip = card.dataset.isArsip === '1';
            const st = (card.dataset.status || '').toLowerCase();
            let match = false;

            if (status === 'arsip') {
                match = isArsip;
            } else if (isArsip) {
                match = false;
            } else if (status === 'pensiun') {
                const stBup = card.dataset.statusBup || 'normal';
                match = (stBup === 'segera' || stBup === 'mendekati');
            } else if (status === 'all') {
                match = true;
            } else if (status === 'pns') {
                match = (st === 'pns' || st === 'cpns');
            } else if (status === 'pppk-penuh') {
                match = st.includes('penuh');
            } else if (status === 'pppk-paruh') {
                match = st.includes('paruh');
            } else if (status === 'kontrak') {
                match = (!st.includes('pns') && !st.includes('pppk'));
            }

            card.style.display = match ? 'flex' : 'none';
            if (match) {
                visibleCount++;
                if (!firstVisibleCard) firstVisibleCard = card;
            }
        });

        const listHeaderTitle = document.getElementById('listHeaderTitle');
        const listCountBadge = document.getElementById('listCountBadge');
        const emptyArsipMsg = document.getElementById('emptyArsipMessage');

        if (listHeaderTitle) {
            listHeaderTitle.innerText = status === 'arsip'
                ? 'Arsip Pegawai Non-Aktif'
                : (status === 'pensiun' ? 'Pegawai Akan Pensiun (BUP)' : 'Daftar Pegawai');
        }
        if (listCountBadge) {
            listCountBadge.innerText = `${visibleCount} Record`;
        }
        if (emptyArsipMsg) {
            emptyArsipMsg.style.display = (status === 'arsip' && visibleCount === 0) ? 'block' : 'none';
        }

        if (firstVisibleCard) {
            selectPersonnelFromDb(firstVisibleCard);
        }
    }

    function selectPersonnelFromDb(element) {
        document.querySelectorAll('.personnel-card').forEach(card => {
            card.classList.remove('active-card', 'bg-surface-container-high/80', 'shadow-sm', 'ring-2', 'ring-amber-400');
            if (card.dataset.isArsip !== '1') {
                card.classList.add('bg-surface');
            }
        });

        if (element.dataset.isArsip === '1') {
            element.classList.add('active-card', 'shadow-sm', 'ring-2', 'ring-amber-400');
        } else {
            element.classList.remove('bg-surface');
            element.classList.add('active-card', 'bg-surface-container-high/80', 'shadow-sm');
        }

        const isKontrak = element.dataset.status === 'KONTRAK';
        const badgeText = isKontrak
            ? `TPK / PJLP • ${element.dataset.kategoriNonAsn || 'Teknis'}`
            : element.dataset.status;

        document.getElementById('detailNama').innerText = element.dataset.nama;
        document.getElementById('detailStatus').innerText = element.dataset.isArsip === '1'
            ? `${badgeText} (NON-AKTIF)`
            : badgeText;
        document.getElementById('detailNomor').innerText = isKontrak
            ? `NIK: ${element.dataset.nik}`
            : `ID: ${element.dataset.nomor}`;
        document.getElementById('detailUnit').innerText = element.dataset.unit;
        document.getElementById('detailNik').innerText = element.dataset.nik;
        document.getElementById('detailNpwp').innerText = element.dataset.npwp;
        document.getElementById('detailTtl').innerText = element.dataset.ttl;
        document.getElementById('detailHp').innerText = element.dataset.hp;
        document.getElementById('detailAlamat').innerText = element.dataset.alamat;
        document.getElementById('detailEmail').innerText = element.dataset.email;
        document.getElementById('detailJabatan').innerText = element.dataset.jabatan;
        document.getElementById('detailPola').innerText = element.dataset.pola;
        document.getElementById('detailKelas').innerText = isKontrak
            ? `Sumber: ${element.dataset.sumberPembiayaan || 'APBD'}`
            : `Kelas ${element.dataset.kelas}`;
        document.getElementById('detailTpp').innerText = 'Rp ' + element.dataset.tpp;

        const elPend = document.getElementById('detailPendidikan');
        if (elPend) {
            if (element.dataset.pendInstitusi) {
                const jur = element.dataset.pendJurusan ? ` ${element.dataset.pendJurusan}` : '';
                const thn = element.dataset.pendTahun ? ` (${element.dataset.pendTahun})` : '';
                elPend.innerText = `${element.dataset.pendJenjang}${jur} — ${element.dataset.pendInstitusi}${thn}`;
            } else {
                elPend.innerText = '-';
            }
        }

        const isArsip = element.dataset.isArsip === '1';
        const bannerPensiun = document.getElementById('bannerInfoPensiun');
        const stBup = element.dataset.statusBup || 'normal';
        if (!isArsip && (stBup === 'segera' || stBup === 'mendekati')) {
            bannerPensiun?.classList.remove('hidden');
            document.getElementById('detailUsiaBup').innerText = element.dataset.usiaBup || '-';
            document.getElementById('detailTglBup').innerText = element.dataset.tglBupFmt || '-';
            document.getElementById('detailBadgeBup').innerText = element.dataset.bupLabel || 'Mendekati BUP';
        } else {
            bannerPensiun?.classList.add('hidden');
        }

        const bannerArsip = document.getElementById('bannerInfoArsip');
        const btnEdit = document.getElementById('btnEditProfil');
        const btnArsip = document.getElementById('btnArsipkanPegawai');
        const btnUpload = document.getElementById('btnUploadEfile');
        const formRestore = document.getElementById('formRestorePegawai');

        if (isArsip) {
            bannerArsip?.classList.remove('hidden');
            document.getElementById('detailAlasanNonaktif').innerText = element.dataset.alasanNonaktif || '-';
            document.getElementById('detailDeletedAt').innerText = element.dataset.deletedAt || '-';
            document.getElementById('detailDiarsipkanOleh').innerText = element.dataset.diarsipkanOleh || '-';

            btnEdit?.classList.add('hidden');
            btnArsip?.classList.add('hidden');
            btnUpload?.classList.add('hidden');

            if (formRestore) {
                formRestore.classList.remove('hidden');
                formRestore.action = `/data-pegawai/${element.dataset.id}/restore`;
            }
        } else {
            bannerArsip?.classList.add('hidden');
            btnEdit?.classList.remove('hidden');
            btnArsip?.classList.remove('hidden');
            btnUpload?.classList.remove('hidden');
            formRestore?.classList.add('hidden');
        }

        renderEfileList(element.dataset.id);
    }

    function searchPegawai() {
        const keyword = document.getElementById('pegawaiSearch').value.toLowerCase();
        document.querySelectorAll('.personnel-card').forEach(card => {
            const isArsip = card.dataset.isArsip === '1';
            if ((currentTabStatus === 'arsip' && !isArsip) || (currentTabStatus !== 'arsip' && isArsip)) {
                card.style.display = 'none';
                return;
            }
            const text = card.innerText.toLowerCase();
            card.style.display = text.includes(keyword) ? 'flex' : 'none';
        });
    }

    function initWilayahLokal() {
        const BASE_URL = '/data/wilayah';
        const datalistKotaLahir = document.getElementById('list_kota_lahir');

        const elProvinsi  = document.getElementById('select_provinsi');
        const elKota      = document.getElementById('select_kota');
        const elKecamatan = document.getElementById('select_kecamatan');
        const elKelurahan = document.getElementById('select_kelurahan');
        const elKodePos   = document.getElementById('input_kodepos');
        const elDetail    = document.getElementById('input_alamat_detail');
        const elGabungan  = document.getElementById('alamat_domisili_gabungan');
        const formTambah  = document.getElementById('formTambahPegawai');

        if (!elProvinsi) return;

        function resetDropdown(selectEl, placeholderText) {
            selectEl.innerHTML = `<option value="">${placeholderText}</option>`;
            selectEl.disabled = true;
        }

        function updateAlamatGabungan() {
            const provText = elProvinsi.options[elProvinsi.selectedIndex]?.text || '';
            const kotaText = elKota.options[elKota.selectedIndex]?.text || '';
            const kecText  = elKecamatan.options[elKecamatan.selectedIndex]?.text || '';
            const kelText  = elKelurahan.options[elKelurahan.selectedIndex]?.text || '';
            const kodePos  = (elKodePos.value || '').trim();
            const detail   = (elDetail.value || '').trim();

            const parts = [];
            if (detail) parts.push(detail);
            if (kelText && !kelText.startsWith('--')) parts.push(`Kel. ${kelText}`);
            if (kecText && !kecText.startsWith('--')) parts.push(`Kec. ${kecText}`);
            if (kotaText && !kotaText.startsWith('--')) parts.push(kotaText);
            if (provText && !provText.startsWith('--')) parts.push(provText);

            let hasil = parts.join(', ');
            if (kodePos) hasil += ` ${kodePos}`;
            elGabungan.value = hasil;
        }

        async function loadAllRegenciesForBirthplace(provinces) {
            if (!datalistKotaLahir) return;
            try {
                const requests = provinces.map(prov => {
                    const pId = prov.id || prov.code;
                    return fetch(`${BASE_URL}/regencies/${pId}.json`)
                        .then(r => r.ok ? r.json() : [])
                        .catch(() => []);
                });
                const results = await Promise.all(requests);

                const fragment = document.createDocumentFragment();
                results.forEach(json => {
                    const regencies = Array.isArray(json) ? json : (json.data || []);
                    regencies.forEach(reg => {
                        const option = document.createElement('option');
                        const cleanName = reg.name.replace(/^(Kabupaten|Kota)\s+/i, '');
                        option.value = cleanName;
                        option.label = reg.name;
                        fragment.appendChild(option);
                    });
                });
                datalistKotaLahir.innerHTML = '';
                datalistKotaLahir.appendChild(fragment);
            } catch (error) {
                console.error('Gagal memuat daftar kota tempat lahir:', error);
            }
        }

        async function loadProvinsi() {
            try {
                const res = await fetch(`${BASE_URL}/provinces.json`);
                const json = await res.json();
                const provinces = Array.isArray(json) ? json : (json.data || []);

                elProvinsi.innerHTML = '<option value="">-- Pilih Provinsi --</option>';
                let defaultProvId = '';

                provinces.forEach(item => {
                    const id = String(item.id || item.code);
                    const option = document.createElement('option');
                    option.value = id;
                    option.textContent = item.name;
                    elProvinsi.appendChild(option);

                    if (item.name.toUpperCase().includes('NUSA TENGGARA BARAT')) {
                        defaultProvId = id;
                    }
                });

                loadAllRegenciesForBirthplace(provinces);

                if (defaultProvId) {
                    elProvinsi.value = defaultProvId;
                    await loadKota(defaultProvId, true);
                }
            } catch (error) {
                console.error('Gagal memuat provinsi:', error);
                elProvinsi.innerHTML = '<option value="">Gagal memuat data wilayah lokal</option>';
            }
        }

        async function loadKota(provId, isInit = false) {
            resetDropdown(elKota, '-- Memuat Kab/Kota... --');
            resetDropdown(elKecamatan, '-- Pilih Kecamatan --');
            resetDropdown(elKelurahan, '-- Pilih Kelurahan / Desa --');
            elKodePos.value = '';
            updateAlamatGabungan();

            if (!provId) return;

            try {
                const res = await fetch(`${BASE_URL}/regencies/${provId}.json`);
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                const regencies = Array.isArray(json) ? json : (json.data || []);

                elKota.innerHTML = '<option value="">-- Pilih Kabupaten / Kota --</option>';
                let defaultKotaId = '';

                regencies.forEach(item => {
                    const id = String(item.id || item.code);
                    const option = document.createElement('option');
                    option.value = id;
                    option.textContent = item.name;
                    elKota.appendChild(option);

                    if (item.name.toUpperCase().includes('KOTA MATARAM')) {
                        defaultKotaId = id;
                    }
                });
                elKota.disabled = false;

                if (isInit && defaultKotaId) {
                    elKota.value = defaultKotaId;
                    await loadKecamatan(defaultKotaId);
                }
            } catch (error) {
                console.error('Gagal memuat kota:', error);
                resetDropdown(elKota, '-- Data Kab/Kota tidak ditemukan --');
            }
        }

        async function loadKecamatan(kotaId) {
            resetDropdown(elKecamatan, '-- Memuat Kecamatan... --');
            resetDropdown(elKelurahan, '-- Pilih Kelurahan / Desa --');
            elKodePos.value = '';
            updateAlamatGabungan();

            if (!kotaId) return;

            try {
                const res = await fetch(`${BASE_URL}/districts/${kotaId}.json`);
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                const districts = Array.isArray(json) ? json : (json.data || []);

                elKecamatan.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                districts.forEach(item => {
                    const option = document.createElement('option');
                    option.value = String(item.id || item.code);
                    option.textContent = item.name;
                    elKecamatan.appendChild(option);
                });
                elKecamatan.disabled = false;
            } catch (error) {
                console.error('Gagal memuat kecamatan:', error);
                resetDropdown(elKecamatan, '-- Data Kecamatan tidak ditemukan --');
            }
        }

        async function loadKelurahan(kecId) {
            resetDropdown(elKelurahan, '-- Memuat Kelurahan... --');
            elKodePos.value = '';
            updateAlamatGabungan();

            if (!kecId) return;

            try {
                const res = await fetch(`${BASE_URL}/villages/${kecId}.json`);
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();
                const villages = Array.isArray(json) ? json : (json.data || []);

                elKelurahan.innerHTML = '<option value="">-- Pilih Kelurahan / Desa --</option>';
                villages.forEach(item => {
                    const option = document.createElement('option');
                    option.value = String(item.id || item.code);
                    option.textContent = item.name;
                    option.dataset.postal = item.postal_code || item.postal || '';
                    elKelurahan.appendChild(option);
                });
                elKelurahan.disabled = false;
            } catch (error) {
                console.error('Gagal memuat kelurahan:', error);
                resetDropdown(elKelurahan, '-- Data Kelurahan tidak ditemukan --');
            }
        }

        elProvinsi.addEventListener('change', (e) => loadKota(e.target.value, false));
        elKota.addEventListener('change', (e) => loadKecamatan(e.target.value));
        elKecamatan.addEventListener('change', (e) => loadKelurahan(e.target.value));

        elKelurahan.addEventListener('change', (e) => {
            const selectedOption = e.target.options[e.target.selectedIndex];
            elKodePos.value = selectedOption?.dataset.postal || '';
            updateAlamatGabungan();
        });

        elKodePos.addEventListener('input', updateAlamatGabungan);
        elDetail.addEventListener('input', updateAlamatGabungan);

        formTambah?.addEventListener('submit', () => {
            updateAlamatGabungan();

            const statusVal = document.getElementById('tambah_status_kepegawaian')?.value;
            const inputNomor = document.getElementById('tambah_nomor_induk');
            const inputNik   = document.getElementById('tambah_nik');
            if (statusVal === 'KONTRAK' && inputNomor && inputNik && !inputNomor.value.trim()) {
                inputNomor.value = inputNik.value.trim();
            }
        });

        loadProvinsi();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const firstCard = getActiveCard();
        if (firstCard) {
            selectPersonnelFromDb(firstCard);
        }
        initWilayahLokal();
    });
</script>
@endpush