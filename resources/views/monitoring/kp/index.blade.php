@extends('layouts.app')

@section('title', 'Monitoring Kenaikan Pangkat - SIMPEG BKD')

@section('content')
@php
    $canEdit = in_array(Auth::user()->role->nama_role ?? '', ['SuperAdmin', 'Operator_Kepegawaian']);
    $jalurAktif = request('jalur');
    $filterAktif = request('filter');
@endphp

<div class="flex flex-col gap-space-md pb-8">
    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-error-container/40 border border-error/30 text-on-error-container text-sm">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span>Terdapat kesalahan input:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header & Aksi Utama --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-surface-container-lowest p-space-md rounded-2xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        <div>
            <h2 class="font-headline-sm text-headline-sm text-primary font-bold">Monitoring Kenaikan Pangkat (KP)</h2>
            <p class="font-body-sm text-on-surface-variant">
                Pemantauan proyeksi KP Reguler/Struktural (+4 tahun) dan Jabatan Fungsional (AK Proporsional e-Kinerja &amp; Kesiapan Rumah Jabatan).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('monitoring.kp.index', array_filter(['jalur' => $jalurAktif, 'filter' => $filterAktif === 'proyeksi' ? null : 'proyeksi'])) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl font-label-md font-semibold {{ $filterAktif === 'proyeksi' ? 'bg-error text-on-error' : 'bg-secondary-container text-on-secondary-container' }}">
                <span class="material-symbols-outlined text-[18px]">notifications_active</span>
                <span>{{ $filterAktif === 'proyeksi' ? 'Tampilkan Semua' : 'Mendekati Proyeksi (' . ($statistik['mendekati'] ?? 0) . ')' }}</span>
            </a>
            @if($canEdit)
                <button type="button" onclick="openModal('modal-tambah-kp')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container text-on-primary font-label-lg font-semibold shadow-sm hover:opacity-95">
                    <span class="material-symbols-outlined text-[20px]">add</span>
                    <span>Input SK Pangkat Baru</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Tab Pemisah Jalur & Filter Status Kesiapan --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-container-lowest px-4 py-3 rounded-2xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('monitoring.kp.index', array_filter(['filter' => $filterAktif])) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ !$jalurAktif ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container-high' }}">
                Semua Jalur ({{ $statistik['total'] ?? 0 }})
            </a>
            <a href="{{ route('monitoring.kp.index', array_filter(['jalur' => 'REGULER_STRUKTURAL', 'filter' => $filterAktif])) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $jalurAktif === 'REGULER_STRUKTURAL' ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container-high' }}">
                Reguler / Struktural ({{ $statistik['reguler'] ?? 0 }})
            </a>
            <a href="{{ route('monitoring.kp.index', array_filter(['jalur' => 'FUNGSIONAL', 'filter' => $filterAktif])) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $jalurAktif === 'FUNGSIONAL' ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container-high' }}">
                Jabatan Fungsional ({{ $statistik['fungsional'] ?? 0 }})
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <a href="{{ route('monitoring.kp.index', array_filter(['jalur' => 'FUNGSIONAL', 'filter' => $filterAktif === 'siap_usul_jf' ? null : 'siap_usul_jf'])) }}"
               class="px-3 py-1.5 rounded-xl font-semibold border transition {{ $filterAktif === 'siap_usul_jf' ? 'bg-emerald-600 text-white border-emerald-600' : 'border-emerald-200 bg-emerald-50/70 text-emerald-800 hover:bg-emerald-100' }}">
                JF Siap Usul KP
            </a>
            <a href="{{ route('monitoring.kp.index', array_filter(['jalur' => 'FUNGSIONAL', 'filter' => $filterAktif === 'tertahan_jenjang' ? null : 'tertahan_jenjang'])) }}"
               class="px-3 py-1.5 rounded-xl font-semibold border transition {{ $filterAktif === 'tertahan_jenjang' ? 'bg-amber-600 text-white border-amber-600' : 'border-amber-200 bg-amber-50/70 text-amber-900 hover:bg-amber-100' }}">
                Tertahan Rumah Jabatan / Ukom
            </a>
        </div>
    </div>

    {{-- Tabel Monitoring Kenaikan Pangkat --}}
    <div class="bg-surface-container-lowest rounded-2xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant/30 font-label-sm text-on-surface-variant uppercase">
                        <th class="p-4">Pegawai &amp; Jabatan</th>
                        <th class="p-4">Pangkat / Jalur KP</th>
                        <th class="p-4">Progres AK &amp; Kesiapan Syarat</th>
                        <th class="p-4">TMT &amp; Proyeksi KP</th>
                        <th class="p-4 text-center">SK PDF</th>
                        @if($canEdit)<th class="p-4 text-right">Aksi &amp; Kontrol</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/20 text-sm">
                    @forelse($pangkatList as $item)
                        @php
                            $isHighlight = request('highlight') == $item->id;
                            $isFungsional = $item->jalur_kp === 'FUNGSIONAL';
                            $sisaHari = $item->proyeksi_kp_berikutnya ? \Carbon\Carbon::today()->diffInDays($item->proyeksi_kp_berikutnya, false) : null;
                            $kesiapan = $item->status_kesiapan_jf;
                            $persenAk = $item->persentase_ak;
                        @endphp
                        <tr class="{{ $isHighlight ? 'bg-error-container/25' : 'hover:bg-surface-container-high/40' }}">
                            {{-- Kolom Pegawai --}}
                            <td class="p-4 align-top">
                                <div class="font-semibold text-on-surface">{{ $item->pegawai->nama_lengkap ?? '-' }}</div>
                                <div class="text-xs text-on-surface-variant font-tabular-data">NIP. {{ $item->pegawai->nomor_induk ?? '-' }}</div>
                                @if($item->pegawai && $item->pegawai->jabatanAktif)
                                    <div class="mt-1 text-xs text-primary font-medium">
                                        {{ $item->pegawai->jabatanAktif->nama_jabatan }}
                                        @if($item->jenjang_jf_saat_ini)
                                            <span class="text-on-surface-variant">({{ str_replace('_', ' ', $item->jenjang_jf_saat_ini) }})</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- Kolom Pangkat & Jalur --}}
                            <td class="p-4 align-top">
                                <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-container/15 text-primary">
                                    {{ $item->golongan ? ($item->golongan->kode_golongan . ' - ' . $item->golongan->nama_pangkat) : 'Golongan #' . $item->golongan_id }}
                                </span>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                    @if($isFungsional)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-100 text-indigo-800">
                                            Fungsional (Koef: {{ number_format((float)$item->koefisien_tahunan, 3, ',', '.') }}/thn)
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-surface-container-high text-on-surface-variant">
                                            Reguler / Struktural
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 text-[11px] text-on-surface-variant font-tabular-data">
                                    SK: {{ $item->nomor_sk }} ({{ optional($item->tgl_sk)->format('d/m/Y') }})
                                </div>
                            </td>

                            {{-- Kolom Progres AK & Kesiapan Syarat --}}
                            <td class="p-4 align-top min-w-[240px]">
                                @if($isFungsional)
                                    <div class="flex items-center justify-between text-xs font-tabular-data mb-1">
                                        <span class="font-semibold text-on-surface">
                                            {{ number_format((float)$item->ak_terkumpul, 3, ',', '.') }} / {{ number_format((float)$item->target_ak, 3, ',', '.') }} AK
                                        </span>
                                        <span class="font-bold {{ $persenAk >= 100 ? 'text-emerald-700' : 'text-primary' }}">{{ $persenAk }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-surface-container-high overflow-hidden mb-2">
                                        <div class="h-full rounded-full transition-all {{ $persenAk >= 100 ? 'bg-emerald-600' : 'bg-primary' }}"
                                             style="width: {{ $persenAk }}%"></div>
                                    </div>

                                    {{-- Status Kesiapan (AK + Rumah Jabatan) --}}
                                    @if($kesiapan['kode'] === 'SIAP_USUL')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                            <span class="material-symbols-outlined text-[14px]">verified</span>
                                            {{ $kesiapan['label'] }}
                                        </span>
                                    @elseif($kesiapan['kode'] === 'TERTAHAN_SYARAT_JENJANG')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">
                                            <span class="material-symbols-outlined text-[14px]">warning</span>
                                            {{ $kesiapan['label'] }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-900">
                                            {{ $kesiapan['label'] }}
                                        </span>
                                    @endif

                                    @if(!empty($kesiapan['hambatan']))
                                        <ul class="mt-1 space-y-0.5 text-[11px] text-on-surface-variant">
                                            @foreach($kesiapan['hambatan'] as $hambatan)
                                                <li class="flex items-center gap-1">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    <span>{{ $hambatan }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                @else
                                    <span class="text-xs text-on-surface-variant">Tidak menggunakan Angka Kredit (Otomatis +4 tahun dari TMT Pangkat).</span>
                                @endif
                            </td>

                            {{-- Kolom TMT & Proyeksi KP --}}
                            <td class="p-4 align-top font-tabular-data">
                                <div class="text-xs text-on-surface-variant">TMT: <span class="font-medium text-on-surface">{{ optional($item->tmt_pangkat)->format('d/m/Y') }}</span></div>
                                <div class="mt-1 font-bold text-primary text-sm">
                                    {{ optional($item->proyeksi_kp_berikutnya)->format('d/m/Y') }}
                                </div>
                                @if($item->tanggal_periode_bkn_murni && $item->proyeksi_kp_berikutnya && !$item->tanggal_periode_bkn_murni->equalTo($item->proyeksi_kp_berikutnya))
                                    <div class="text-[11px] text-on-surface-variant">
                                        Periode BKN: {{ $item->tanggal_periode_bkn_murni->format('d/m/Y') }} (digeser hari kerja)
                                    </div>
                                @endif
                                @if($item->is_aktif && $sisaHari !== null && $sisaHari <= 90)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $sisaHari <= 30 ? 'bg-error text-on-error' : 'bg-error-container text-on-error-container' }}">
                                        {{ $sisaHari <= 0 ? 'Jatuh Tempo' : 'H-' . $sisaHari }}
                                    </span>
                                @endif
                            </td>

                            {{-- Kolom SK PDF --}}
                            <td class="p-4 align-top text-center">
                                @if($item->file_sk_path)
                                    <a href="{{ asset('storage/' . $item->file_sk_path) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-secondary-container text-on-secondary-container text-xs font-semibold">
                                        <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span> Lihat
                                    </a>
                                @else
                                    <span class="text-xs text-outline">-</span>
                                @endif
                            </td>

                            {{-- Kolom Aksi --}}
                            @if($canEdit)
                                <td class="p-4 align-top text-right">
                                    <div class="inline-flex flex-col items-end gap-1.5">
                                        @if($isFungsional)
                                            <button type="button" onclick="openModal('modal-pak-{{ $item->id }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold border border-indigo-200">
                                                <span class="material-symbols-outlined text-[15px]">calculate</span>
                                                <span>Logbook PAK ({{ $item->riwayatPak->count() }})</span>
                                            </button>
                                            <button type="button" onclick="openModal('modal-jenjang-{{ $item->id }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs font-semibold border border-amber-200">
                                                <span class="material-symbols-outlined text-[15px]">domain_verification</span>
                                                <span>Rumah Jabatan</span>
                                            </button>
                                        @endif

                                        <div class="inline-flex items-center gap-1 mt-0.5">
                                            <button type="button" onclick="openModal('modal-edit-kp-{{ $item->id }}')"
                                                    title="Edit Data KP"
                                                    class="p-1.5 rounded-lg text-primary hover:bg-primary-container/15">
                                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                            </button>
                                            <form action="{{ route('monitoring.kp.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat pangkat ini beserta seluruh logbook PAK-nya?')" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" title="Hapus" class="p-1.5 rounded-lg text-error hover:bg-error-container">
                                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-on-surface-variant">Belum ada data riwayat kepangkatan untuk filter yang dipilih.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-outline-variant/20">{{ $pangkatList->withQueryString()->links() }}</div>
    </div>
</div>

@if($canEdit)
{{-- MODAL 1: INPUT RIWAYAT KENAIKAN PANGKAT BARU --}}
<div id="modal-tambah-kp" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-surface-container-lowest rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 shadow-xl">
        <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
            <h3 class="font-headline-sm text-lg font-bold text-primary">Input Riwayat Kenaikan Pangkat</h3>
            <button type="button" onclick="closeModal('modal-tambah-kp')" class="p-1 rounded-lg hover:bg-surface-container-high">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <form action="{{ route('monitoring.kp.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            @csrf
            <div class="md:col-span-2">
                <label class="block font-label-md font-semibold mb-1">Pegawai PNS *</label>
                <select name="pegawai_id" id="tambah_pegawai_id" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                    <option value="">-- Pilih Pegawai --</option>
                    @foreach($pegawaiList as $p)
                        <option value="{{ $p->id }}">{{ $p->nama_lengkap }} ({{ $p->nomor_induk ?? '-' }})</option>
                    @endforeach
                </select>
                <p id="tambah_info_jabatan" class="hidden mt-1 text-xs text-primary font-medium"></p>
            </div>

            <div>
                <label class="block font-label-md font-semibold mb-1">Pangkat / Golongan Ruang *</label>
                <select name="golongan_id" id="tambah_golongan_id" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                    <option value="">-- Pilih Golongan --</option>
                    @foreach($golonganList as $g)
                        <option value="{{ $g->id }}" data-kode="{{ $g->kode_golongan }}">{{ $g->kode_golongan }} - {{ $g->nama_pangkat }} ({{ $g->kategori_asn }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-label-md font-semibold mb-1">Jalur Kenaikan Pangkat *</label>
                <select name="jalur_kp" id="tambah_jalur_kp" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                    <option value="REGULER_STRUKTURAL">Reguler / Struktural (+4 Tahun)</option>
                    <option value="FUNGSIONAL">Jabatan Fungsional (Berbasis Angka Kredit)</option>
                </select>
            </div>

            {{-- Panel Khusus Jalur Fungsional --}}
            <div id="panel_fungsional_tambah" class="hidden md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-3 p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200">
                <div class="md:col-span-3 flex items-center justify-between">
                    <span class="text-xs font-bold text-indigo-900 uppercase tracking-wide">Parameter Angka Kredit &amp; Jenjang JF (PermenPANRB 1/2023)</span>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Jenjang JF Saat Ini</label>
                    <select name="jenjang_jf_saat_ini" id="tambah_jenjang_jf" class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs">
                        <option value="">-- Otomatis --</option>
                        @foreach(['Pemula', 'Terampil', 'Mahir', 'Penyelia', 'Ahli_Pertama', 'Ahli_Muda', 'Ahli_Madya', 'Ahli_Utama'] as $j)
                            <option value="{{ $j }}">{{ str_replace('_', ' ', $j) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Koefisien AK / Tahun</label>
                    <input type="number" step="0.001" name="koefisien_tahunan" id="tambah_koefisien" value="12.500"
                           class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-tabular-data">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Target AK Naik Pangkat</label>
                    <input type="number" step="0.001" name="target_ak" id="tambah_target_ak" value="50.000"
                           class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-tabular-data">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold mb-1">Saldo AK Awal / AK Integrasi SIASN (Opsional)</label>
                    <input type="number" step="0.001" name="ak_dasar_awal" id="tambah_ak_awal" value="0"
                           class="w-full px-3 py-2 rounded-xl border border-indigo-200 bg-white text-xs font-tabular-data"
                           placeholder="Contoh: 40.102 dari PAK Integrasi terakhir sebelum periode berjalan">
                </div>
                <div class="md:col-span-3 pt-2 border-t border-indigo-200/70 space-y-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-950 cursor-pointer">
                        <input type="checkbox" name="perlu_naik_jenjang" id="tambah_perlu_naik_jenjang" value="1" class="rounded text-primary">
                        <span>Kenaikan pangkat berikutnya berpindah jenjang jabatan (misal III/b ke III/c atau III/d ke IV/a)</span>
                    </label>
                    <div id="box_syarat_jenjang_tambah" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-2 pl-5 text-xs">
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="status_formasi_jabatan" value="1" class="rounded">
                            <span>Formasi Peta Jabatan Ada</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="status_ukom" value="1" class="rounded">
                            <span>Lulus Uji Kompetensi</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="status_sk_jenjang" value="1" class="rounded">
                            <span>SK Naik Jenjang Terbit</span>
                        </label>
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-label-md font-semibold mb-1">Nomor SK Pangkat *</label>
                <input type="text" name="nomor_sk" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
            </div>
            <div>
                <label class="block font-label-md font-semibold mb-1">Tanggal SK *</label>
                <input type="date" name="tgl_sk" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
            </div>
            <div>
                <label class="block font-label-md font-semibold mb-1">TMT Pangkat *</label>
                <input type="date" name="tmt_pangkat" id="tmt_pangkat" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
            </div>
            <div>
                <label class="block font-label-md font-semibold mb-1">
                    Proyeksi KP Berikutnya <span id="label_mode_proyeksi" class="text-xs font-normal text-on-surface-variant">(Otomatis +4 Thn)</span>
                </label>
                <input type="date" id="proyeksi_kp_berikutnya" disabled
                       class="w-full px-3 py-2 rounded-xl border border-outline-variant/50 bg-surface-container-high text-on-surface-variant cursor-not-allowed select-none">
                <p id="info_geser_kp" class="hidden mt-1 text-[11px] font-medium text-primary"></p>
            </div>
            <div class="md:col-span-2">
                <label class="block font-label-md font-semibold mb-1">Unggah SK Pangkat (PDF, Maks 5MB)</label>
                <input type="file" name="file_sk" accept="application/pdf" class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
            </div>
            <div class="md:col-span-2 flex justify-end gap-2 pt-3 border-t border-outline-variant/30">
                <button type="button" onclick="closeModal('modal-tambah-kp')" class="px-4 py-2 rounded-xl border border-outline-variant">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-semibold">Simpan Pangkat</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL PER BARIS DATA: EDIT KP, LOGBOOK PAK FUNGSIONAL, & CHECKLIST RUMAH JABATAN --}}
@foreach($pangkatList as $item)
    {{-- Modal Edit KP --}}
    <div id="modal-edit-kp-{{ $item->id }}" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <div class="bg-surface-container-lowest rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
                <h3 class="font-headline-sm text-lg font-bold text-primary">Edit Data Kepangkatan — {{ $item->pegawai->nama_lengkap ?? '-' }}</h3>
                <button type="button" onclick="closeModal('modal-edit-kp-{{ $item->id }}')" class="p-1 rounded-lg hover:bg-surface-container-high">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form action="{{ route('monitoring.kp.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf @method('PUT')
                <div>
                    <label class="block font-label-md font-semibold mb-1">Pangkat / Golongan Ruang *</label>
                    <select name="golongan_id" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                        @foreach($golonganList as $g)
                            <option value="{{ $g->id }}" {{ $item->golongan_id == $g->id ? 'selected' : '' }}>
                                {{ $g->kode_golongan }} - {{ $g->nama_pangkat }} ({{ $g->kategori_asn }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-md font-semibold mb-1">Jalur Kenaikan Pangkat *</label>
                    <select name="jalur_kp" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                        <option value="REGULER_STRUKTURAL" {{ $item->jalur_kp === 'REGULER_STRUKTURAL' ? 'selected' : '' }}>Reguler / Struktural (+4 Tahun)</option>
                        <option value="FUNGSIONAL" {{ $item->jalur_kp === 'FUNGSIONAL' ? 'selected' : '' }}>Jabatan Fungsional (Berbasis AK)</option>
                    </select>
                </div>

                @if($item->jalur_kp === 'FUNGSIONAL')
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-4 gap-3 p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-xs">
                        <div>
                            <label class="block font-semibold mb-1">Jenjang JF</label>
                            <select name="jenjang_jf_saat_ini" class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                                @foreach(['Pemula', 'Terampil', 'Mahir', 'Penyelia', 'Ahli_Pertama', 'Ahli_Muda', 'Ahli_Madya', 'Ahli_Utama'] as $j)
                                    <option value="{{ $j }}" {{ $item->jenjang_jf_saat_ini === $j ? 'selected' : '' }}>{{ str_replace('_', ' ', $j) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Koefisien / Thn</label>
                            <input type="number" step="0.001" name="koefisien_tahunan" value="{{ $item->koefisien_tahunan }}" class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white font-tabular-data">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Saldo AK Awal</label>
                            <input type="number" step="0.001" name="ak_dasar_awal" value="{{ $item->ak_dasar_awal }}" class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white font-tabular-data">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Target AK</label>
                            <input type="number" step="0.001" name="target_ak" value="{{ $item->target_ak }}" class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white font-tabular-data">
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block font-label-md font-semibold mb-1">Nomor SK Pangkat *</label>
                    <input type="text" name="nomor_sk" value="{{ $item->nomor_sk }}" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                </div>
                <div>
                    <label class="block font-label-md font-semibold mb-1">Tanggal SK *</label>
                    <input type="date" name="tgl_sk" value="{{ optional($item->tgl_sk)->format('Y-m-d') }}" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                </div>
                <div>
                    <label class="block font-label-md font-semibold mb-1">TMT Pangkat *</label>
                    <input type="date" name="tmt_pangkat" value="{{ optional($item->tmt_pangkat)->format('Y-m-d') }}" required class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                </div>
                <div>
                    <label class="block font-label-md font-semibold mb-1">Ganti SK PDF (Opsional)</label>
                    <input type="file" name="file_sk" accept="application/pdf" class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface">
                </div>
                <div class="md:col-span-2 flex justify-end gap-2 pt-3 border-t border-outline-variant/30">
                    <button type="button" onclick="closeModal('modal-edit-kp-{{ $item->id }}')" class="px-4 py-2 rounded-xl border border-outline-variant">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    @if($item->jalur_kp === 'FUNGSIONAL')
        {{-- Modal Logbook PAK Fungsional (Tahunan & Proporsional Bulanan e-Kinerja) --}}
        <div id="modal-pak-{{ $item->id }}" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-surface-container-lowest rounded-2xl w-full max-w-4xl max-h-[92vh] overflow-y-auto p-6 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
                    <div>
                        <h3 class="font-headline-sm text-lg font-bold text-primary">Logbook PAK Fungsional — {{ $item->pegawai->nama_lengkap ?? '-' }}</h3>
                        <p class="text-xs text-on-surface-variant">
                            Jenjang: <strong>{{ str_replace('_', ' ', $item->jenjang_jf_saat_ini ?? '-') }}</strong> |
                            Koefisien: <strong>{{ number_format((float)$item->koefisien_tahunan, 3, ',', '.') }}/tahun</strong> |
                            Saldo Awal: <strong>{{ number_format((float)$item->ak_dasar_awal, 3, ',', '.') }}</strong> |
                            Total Terkumpul: <strong class="text-primary">{{ number_format((float)$item->ak_terkumpul, 3, ',', '.') }} / {{ number_format((float)$item->target_ak, 3, ',', '.') }} AK</strong>
                        </p>
                    </div>
                    <button type="button" onclick="closeModal('modal-pak-{{ $item->id }}')" class="p-1 rounded-lg hover:bg-surface-container-high">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                {{-- Form Tambah Entri PAK Baru (Kalkulator Rumus e-Kinerja BKN) --}}
                <form action="{{ route('monitoring.kp.pak.store', $item->id) }}" method="POST"
                      data-pak-calculator
                      data-koefisien="{{ (float) $item->koefisien_tahunan }}"
                      class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 mb-5 grid grid-cols-1 md:grid-cols-6 gap-3 text-xs">
                    @csrf
                    <div class="md:col-span-6 font-bold text-indigo-950 uppercase tracking-wide">
                        Tambah Perolehan Angka Kredit (Tahunan / Proporsional Bulanan e-Kinerja)
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Tahun *</label>
                        <input type="number" name="tahun_penilaian" value="{{ now()->year }}" min="2020" max="2050" required
                               class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white font-tabular-data">
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Bulan Mulai *</label>
                        <select name="bulan_mulai" data-bulan-mulai class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $num => $nama)
                                <option value="{{ $num }}" {{ $num === 1 ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Bulan Selesai *</label>
                        <select name="bulan_selesai" data-bulan-selesai class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $num => $nama)
                                <option value="{{ $num }}" {{ $num === 12 ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Sumber PAK *</label>
                        <select name="sumber_pak" data-sumber-pak class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                            <option value="KINERJA_KONVERSI">Kinerja (Konversi)</option>
                            <option value="SIASN_INTEGRASI">SIASN (Integrasi)</option>
                            <option value="PENYESUAIAN_IJAZAH">Penyesuaian Ijazah</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">Predikat SKP</label>
                        <select name="predikat_kinerja" data-predikat class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                            <option value="SANGAT_BAIK">Sangat Baik (150%)</option>
                            <option value="BAIK" selected>Baik (100%)</option>
                            <option value="BUTUH_PERBAIKAN">Butuh Perbaikan (75%)</option>
                            <option value="KURANG">Kurang (50%)</option>
                            <option value="SANGAT_KURANG">Sangat Kurang (25%)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold mb-1">AK Diperoleh *</label>
                        <input type="number" step="0.001" name="ak_diperoleh" data-ak-output
                               value="{{ number_format((float)$item->koefisien_tahunan, 3, '.', '') }}" required
                               class="w-full px-2.5 py-2 rounded-lg border border-indigo-300 bg-white font-bold text-primary font-tabular-data">
                    </div>

                    <input type="hidden" name="koefisien_tahunan" value="{{ $item->koefisien_tahunan }}">

                    <div class="md:col-span-2">
                        <label class="block font-semibold mb-1">Nomor SK PAK (Opsional)</label>
                        <input type="text" name="nomor_sk_pak" placeholder="Contoh: 800.1.4.5/1/BKD/2026"
                               class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-semibold mb-1">Tanggal SK PAK</label>
                        <input type="date" name="tanggal_sk_pak" class="w-full px-2.5 py-2 rounded-lg border border-indigo-200 bg-white">
                    </div>

                    <div class="md:col-span-2 flex flex-col justify-end">
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="is_manual_override" value="1" data-manual-override class="rounded">
                                <span>Input Manual AK</span>
                            </label>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-container text-on-primary font-semibold">
                                + Simpan PAK
                            </button>
                        </div>
                    </div>

                    <div class="md:col-span-6 text-[11px] text-indigo-800 font-tabular-data" data-rumus-preview>
                        Rumus e-Kinerja: 12 / 12 × 100% × {{ number_format((float)$item->koefisien_tahunan, 3, ',', '.') }} = {{ number_format((float)$item->koefisien_tahunan, 3, ',', '.') }} AK
                    </div>
                </form>

                {{-- Tabel Riwayat PAK Tersimpan --}}
                <div class="border border-outline-variant/30 rounded-xl overflow-hidden">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-surface-container-low text-on-surface-variant uppercase">
                            <tr>
                                <th class="p-3">Periode Penilaian</th>
                                <th class="p-3">Sumber &amp; Predikat</th>
                                <th class="p-3">Nomor &amp; Tgl SK</th>
                                <th class="p-3 text-right">Perolehan AK</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/20">
                            @if((float)$item->ak_dasar_awal > 0)
                                <tr class="bg-surface-container-lowest">
                                    <td class="p-3 font-medium">Saldo Awal / AK Integrasi</td>
                                    <td class="p-3 text-on-surface-variant">Saldo Dasar Sebelumnya</td>
                                    <td class="p-3 text-on-surface-variant">-</td>
                                    <td class="p-3 text-right font-bold font-tabular-data">{{ number_format((float)$item->ak_dasar_awal, 3, ',', '.') }}</td>
                                    <td class="p-3 text-right text-outline">-</td>
                                </tr>
                            @endif
                            @forelse($item->riwayatPak as $pak)
                                <tr>
                                    <td class="p-3 font-semibold">{{ $pak->label_periode }}</td>
                                    <td class="p-3">
                                        <span class="px-2 py-0.5 rounded bg-surface-container-high font-medium">{{ str_replace('_', ' ', $pak->sumber_pak) }}</span>
                                        @if($pak->predikat_kinerja)
                                            <span class="ml-1 text-on-surface-variant">• {{ str_replace('_', ' ', $pak->predikat_kinerja) }} ({{ number_format((float)$pak->persentase_predikat, 0) }}%)</span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-tabular-data">
                                        {{ $pak->nomor_sk_pak ?? '-' }}
                                        @if($pak->tanggal_sk_pak)
                                            <span class="text-on-surface-variant">({{ $pak->tanggal_sk_pak->format('d/m/Y') }})</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-right font-bold text-primary font-tabular-data">+{{ number_format((float)$pak->ak_diperoleh, 3, ',', '.') }}</td>
                                    <td class="p-3 text-right">
                                        <form action="{{ route('monitoring.kp.pak.destroy', $pak->id) }}" method="POST" onsubmit="return confirm('Hapus entri PAK ini?')" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="p-1 rounded text-error hover:bg-error-container">
                                                <span class="material-symbols-outlined text-[16px]">delete</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                @if((float)$item->ak_dasar_awal <= 0)
                                    <tr><td colspan="5" class="p-5 text-center text-on-surface-variant">Belum ada catatan PAK yang diinput.</td></tr>
                                @endif
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Modal Checklist Rumah Jabatan & Syarat Naik Jenjang JF --}}
        <div id="modal-jenjang-{{ $item->id }}" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg p-6 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-outline-variant/30 mb-4">
                    <h3 class="font-headline-sm text-lg font-bold text-primary">Kontrol Rumah Jabatan &amp; Naik Jenjang</h3>
                    <button type="button" onclick="closeModal('modal-jenjang-{{ $item->id }}')" class="p-1 rounded-lg hover:bg-surface-container-high">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <form action="{{ route('monitoring.kp.kesiapan.update', $item->id) }}" method="POST" class="space-y-3 text-sm">
                    @csrf @method('PATCH')
                    <p class="text-xs text-on-surface-variant">
                        Pegawai: <strong>{{ $item->pegawai->nama_lengkap ?? '-' }}</strong> ({{ $item->golongan->kode_golongan ?? '-' }}).
                        Centang kesiapan syarat administratif apabila kenaikan pangkat berikutnya berpindah jenjang jabatan.
                    </p>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-surface-container-low cursor-pointer">
                        <input type="checkbox" name="perlu_naik_jenjang" value="1" {{ $item->perlu_naik_jenjang ? 'checked' : '' }} class="mt-0.5 rounded">
                        <div>
                            <div class="font-semibold text-on-surface">Kenaikan Pangkat Lintas Jenjang Jabatan</div>
                            <div class="text-xs text-on-surface-variant">Wajib dicentang jika naik dari puncak jenjang (misal III/b ke III/c atau III/d ke IV/a).</div>
                        </div>
                    </label>

                    <div class="space-y-2 pl-2">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="status_formasi_jabatan" value="1" {{ $item->status_formasi_jabatan ? 'checked' : '' }} class="rounded">
                            <span>1. Formasi / Rumah Jabatan tersedia di Peta Jabatan (Anjab-ABK)</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="status_ukom" value="1" {{ $item->status_ukom ? 'checked' : '' }} class="rounded">
                            <span>2. Lulus Uji Kompetensi (Sertifikat Ukom terbit)</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="status_sk_jenjang" value="1" {{ $item->status_sk_jenjang ? 'checked' : '' }} class="rounded">
                            <span>3. SK Pengangkatan Kenaikan Jenjang Jabatan sudah diterbitkan</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Nomor SK Naik Jenjang</label>
                            <input type="text" name="nomor_sk_jenjang" value="{{ $item->nomor_sk_jenjang }}" class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tanggal SK Jenjang</label>
                            <input type="date" name="tanggal_sk_jenjang" value="{{ optional($item->tanggal_sk_jenjang)->format('Y-m-d') }}" class="w-full px-3 py-2 rounded-xl border border-outline-variant bg-surface text-xs">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t border-outline-variant/30">
                        <button type="button" onclick="closeModal('modal-jenjang-{{ $item->id }}')" class="px-4 py-2 rounded-xl border border-outline-variant">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-primary-container text-on-primary font-semibold">Simpan Status</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endif

@push('scripts')
<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    document.addEventListener('DOMContentLoaded', function () {
        const daftarHariLibur = new Set(@json($daftarHariLibur ?? []));
        const pegawaiJfMeta = @json($pegawaiJfMeta ?? []);
        const aturanJenjangMap = @json($aturanJenjangMap ?? []);

        const formatYmdLokal = (dateObj) => {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        };

        const formatTanggalIndo = (dateObj) => {
            return dateObj.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            });
        };

        const isHariKerja = (dateObj) => {
            const dayOfWeek = dateObj.getDay();
            if (dayOfWeek === 0 || dayOfWeek === 6) return false;
            return !daftarHariLibur.has(formatYmdLokal(dateObj));
        };

        const geserKeHariKerja = (dateObj) => {
            const hasil = new Date(dateObj.getTime());
            let iterasi = 0;
            while (!isHariKerja(hasil) && iterasi < 60) {
                hasil.setDate(hasil.getDate() + 1);
                iterasi++;
            }
            return { tanggal: hasil, digeser: iterasi > 0 };
        };

        // 1. Auto-deteksi Pegawai JF & Kalkulasi Proyeksi pada Modal Tambah KP
        const pegawaiSelect = document.getElementById('tambah_pegawai_id');
        const golonganSelect = document.getElementById('tambah_golongan_id');
        const jalurSelect = document.getElementById('tambah_jalur_kp');
        const panelJf = document.getElementById('panel_fungsional_tambah');
        const jenjangJfSelect = document.getElementById('tambah_jenjang_jf');
        const koefInput = document.getElementById('tambah_koefisien');
        const targetAkInput = document.getElementById('tambah_target_ak');
        const akAwalInput = document.getElementById('tambah_ak_awal');
        const perluNaikJenjangCb = document.getElementById('tambah_perlu_naik_jenjang');
        const boxSyaratJenjang = document.getElementById('box_syarat_jenjang_tambah');
        const infoJabatanEl = document.getElementById('tambah_info_jabatan');
        const tmtPangkatInput = document.getElementById('tmt_pangkat');
        const proyeksiKpNextInput = document.getElementById('proyeksi_kp_berikutnya');
        const infoGeserEl = document.getElementById('info_geser_kp');
        const labelModeProyeksi = document.getElementById('label_mode_proyeksi');

        const togglePanelJf = () => {
            if (!jalurSelect || !panelJf) return;
            const isJf = jalurSelect.value === 'FUNGSIONAL';
            panelJf.classList.toggle('hidden', !isJf);
            if (labelModeProyeksi) {
                labelModeProyeksi.textContent = isJf ? '(Estimasi AK & 12 Periode BKN)' : '(Otomatis +4 Thn)';
            }
            hitungProyeksiKp();
        };

        const terapkanAturanJenjang = () => {
            if (!jenjangJfSelect || !golonganSelect) return;
            const jenjang = jenjangJfSelect.value;
            const optGol = golonganSelect.options[golonganSelect.selectedIndex];
            const kodeGol = optGol ? optGol.getAttribute('data-kode') : '';
            const key = `${jenjang}|${kodeGol}`;

            if (aturanJenjangMap[key]) {
                koefInput.value = Number(aturanJenjangMap[key].koefisien).toFixed(3);
                targetAkInput.value = Number(aturanJenjangMap[key].target_ak).toFixed(3);
                if (perluNaikJenjangCb) {
                    perluNaikJenjangCb.checked = !!aturanJenjangMap[key].naik_jenjang;
                    if (boxSyaratJenjang) {
                        boxSyaratJenjang.classList.toggle('hidden', !perluNaikJenjangCb.checked);
                    }
                }
            }
            hitungProyeksiKp();
        };

        if (pegawaiSelect) {
            pegawaiSelect.addEventListener('change', function () {
                const meta = pegawaiJfMeta[this.value];
                if (!meta) {
                    if (infoJabatanEl) infoJabatanEl.classList.add('hidden');
                    return;
                }

                if (infoJabatanEl) {
                    infoJabatanEl.textContent = `Jabatan Aktif: ${meta.nama_jabatan}`;
                    infoJabatanEl.classList.remove('hidden');
                }

                if (meta.is_fungsional) {
                    jalurSelect.value = 'FUNGSIONAL';
                    if (meta.jenjang_fungsional && jenjangJfSelect) {
                        jenjangJfSelect.value = meta.jenjang_fungsional;
                    }
                    koefInput.value = Number(meta.koefisien_tahunan).toFixed(3);
                    targetAkInput.value = Number(meta.target_ak).toFixed(3);
                } else {
                    jalurSelect.value = 'REGULER_STRUKTURAL';
                }

                togglePanelJf();
                terapkanAturanJenjang();
            });
        }

        if (jalurSelect) jalurSelect.addEventListener('change', togglePanelJf);
        if (golonganSelect) golonganSelect.addEventListener('change', terapkanAturanJenjang);
        if (jenjangJfSelect) jenjangJfSelect.addEventListener('change', terapkanAturanJenjang);
        if (perluNaikJenjangCb && boxSyaratJenjang) {
            perluNaikJenjangCb.addEventListener('change', () => {
                boxSyaratJenjang.classList.toggle('hidden', !perluNaikJenjangCb.checked);
            });
        }

        const hitungProyeksiKp = () => {
            if (!tmtPangkatInput || !proyeksiKpNextInput || !tmtPangkatInput.value) {
                if (proyeksiKpNextInput) proyeksiKpNextInput.value = '';
                if (infoGeserEl) infoGeserEl.classList.add('hidden');
                return;
            }

            const [y, m, d] = tmtPangkatInput.value.split('-').map(Number);
            if (!y || !m || !d) return;

            const isJf = jalurSelect && jalurSelect.value === 'FUNGSIONAL';
            let tanggalMurni;

            if (!isJf) {
                const nextYear = y + 4;
                const isLeap = (nextYear % 4 === 0 && nextYear % 100 !== 0) || (nextYear % 400 === 0);
                const day = (m === 2 && d === 29 && !isLeap) ? 28 : d;
                tanggalMurni = new Date(nextYear, m - 1, day);
            } else {
                const minDuaTahun = new Date(y + 2, m - 1, d);
                const target = parseFloat(targetAkInput?.value || 0);
                const awal = parseFloat(akAwalInput?.value || 0);
                const koef = parseFloat(koefInput?.value || 12.5) || 12.5;
                const sisaAk = Math.max(0, target - awal);

                const today = new Date();
                const akhirBulanIni = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                let kandidat;

                if (sisaAk <= 0) {
                    kandidat = akhirBulanIni > minDuaTahun ? akhirBulanIni : minDuaTahun;
                } else {
                    const bulanButuh = Math.ceil(sisaAk / (koef / 12));
                    const estimasiAkhir = new Date(today.getFullYear(), today.getMonth() + 1 + bulanButuh, 0);
                    kandidat = estimasiAkhir > minDuaTahun ? estimasiAkhir : minDuaTahun;
                }

                // Snap ke tanggal 1 bulan berikutnya (12 Periode KP BKN - PerBKN 4/2025)
                if (kandidat.getDate() === 1) {
                    tanggalMurni = new Date(kandidat.getFullYear(), kandidat.getMonth(), 1);
                } else {
                    tanggalMurni = new Date(kandidat.getFullYear(), kandidat.getMonth() + 1, 1);
                }
            }

            const hasil = geserKeHariKerja(tanggalMurni);
            proyeksiKpNextInput.value = formatYmdLokal(hasil.tanggal);

            if (infoGeserEl) {
                if (hasil.digeser) {
                    infoGeserEl.textContent = `Digeser ke hari kerja dari ${formatTanggalIndo(tanggalMurni)}`;
                    infoGeserEl.classList.remove('hidden');
                } else if (isJf) {
                    infoGeserEl.textContent = `Periode KP BKN: ${formatTanggalIndo(tanggalMurni)}`;
                    infoGeserEl.classList.remove('hidden');
                } else {
                    infoGeserEl.classList.add('hidden');
                }
            }
        };

        if (tmtPangkatInput) {
            tmtPangkatInput.addEventListener('change', hitungProyeksiKp);
            tmtPangkatInput.addEventListener('input', hitungProyeksiKp);
        }
        [koefInput, targetAkInput, akAwalInput].forEach(el => {
            if (el) el.addEventListener('input', hitungProyeksiKp);
        });

        // 2. Kalkulator Otomatis Rumus e-Kinerja pada Setiap Form Logbook PAK
        const ratePredikat = {
            'SANGAT_BAIK': 150,
            'BAIK': 100,
            'BUTUH_PERBAIKAN': 75,
            'KURANG': 50,
            'SANGAT_KURANG': 25
        };

        document.querySelectorAll('[data-pak-calculator]').forEach(form => {
            const koef = parseFloat(form.getAttribute('data-koefisien')) || 12.5;
            const bulanMulaiEl = form.querySelector('[data-bulan-mulai]');
            const bulanSelesaiEl = form.querySelector('[data-bulan-selesai]');
            const sumberEl = form.querySelector('[data-sumber-pak]');
            const predikatEl = form.querySelector('[data-predikat]');
            const akOutputEl = form.querySelector('[data-ak-output]');
            const manualCb = form.querySelector('[data-manual-override]');
            const previewEl = form.querySelector('[data-rumus-preview]');

            const hitungPak = () => {
                const bMulai = parseInt(bulanMulaiEl.value, 10) || 1;
                let bSelesai = parseInt(bulanSelesaiEl.value, 10) || 12;
                if (bSelesai < bMulai) {
                    bSelesai = bMulai;
                    bulanSelesaiEl.value = bMulai;
                }

                const jmlBulan = (bSelesai - bMulai) + 1;
                const persen = ratePredikat[predikatEl.value] ?? 100;
                const hasilAk = (jmlBulan / 12) * (persen / 100) * koef;

                if (!manualCb.checked && sumberEl.value === 'KINERJA_KONVERSI') {
                    akOutputEl.value = hasilAk.toFixed(3);
                }

                if (previewEl) {
                    previewEl.textContent = `Rumus e-Kinerja: ${jmlBulan} / 12 × ${persen}% × ${koef.toFixed(3)} = ${hasilAk.toFixed(3)} AK`;
                }
            };

            [bulanMulaiEl, bulanSelesaiEl, sumberEl, predikatEl, manualCb].forEach(el => {
                if (el) el.addEventListener('change', hitungPak);
            });
            hitungPak();
        });
    });
</script>
@endpush
@endsection