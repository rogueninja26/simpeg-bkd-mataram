@extends('layouts.app')

@section('title', 'Perjalanan Dinas (SPPD)')

@section('content')
@php
    $roleName = optional(auth()->user()->role)->nama_role;
    $canManage = in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian'], true);
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Perjalanan Dinas (SPT &amp; SPPD)</h1>
            <p class="text-sm text-slate-500 mt-1">
                Manajemen Surat Tugas, SPPD kolektif, dan sinkronisasi otomatis ke rekap dinas luar bulanan.
            </p>
        </div>

        @if($canManage)
        <a href="{{ route('sppd.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container text-on-primary-container font-semibold text-sm shadow-sm hover:opacity-95 transition">
            <span class="material-symbols-outlined text-[20px]">add_circle</span>
            Buat SPT / SPPD Baru
        </a>
        @endif
    </div>

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-surface-container-lowest rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-primary-container/20 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined">flight_takeoff</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Total SPT / SPPD</p>
                <p class="text-xl font-bold text-slate-900">{{ number_format($stats['total']) }}</p>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                <span class="material-symbols-outlined">explore</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Luar Daerah</p>
                <p class="text-xl font-bold text-slate-900">{{ number_format($stats['luar_daerah']) }}</p>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center">
                <span class="material-symbols-outlined">location_city</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Dalam Kota</p>
                <p class="text-xl font-bold text-slate-900">{{ number_format($stats['dalam_kota']) }}</p>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                <span class="material-symbols-outlined">schedule_send</span>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Sedang Bertugas</p>
                <p class="text-xl font-bold text-slate-900">{{ number_format($stats['sedang_jalan']) }}</p>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('sppd.index') }}"
          class="bg-surface-container-lowest rounded-2xl p-4 border border-slate-200/80 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-4 relative">
            <span class="material-symbols-outlined text-slate-400 text-[20px] absolute left-3 top-2.5">search</span>
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari No. ST, SPPD, lokasi tujuan, atau nama/NIP pegawai..."
                   class="w-full pl-10 pr-3 py-2 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30 focus:border-primary">
        </div>

        <div class="md:col-span-3">
            <select name="jenis_dokumen"
                    class="w-full py-2 px-3 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Jenis Dokumen</option>
                <option value="HANYA_ST" {{ request('jenis_dokumen') === 'HANYA_ST' ? 'selected' : '' }}>Hanya Surat Tugas (ST)</option>
                <option value="ST_DAN_SPPD_BKD" {{ request('jenis_dokumen') === 'ST_DAN_SPPD_BKD' ? 'selected' : '' }}>Surat Tugas + SPPD BKD</option>
                <option value="ST_BIAYA_LUAR" {{ request('jenis_dokumen') === 'ST_BIAYA_LUAR' ? 'selected' : '' }}>ST — Anggaran Luar OPD</option>
            </select>
        </div>

        <div class="md:col-span-2">
            <select name="kategori_tujuan"
                    class="w-full py-2 px-3 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Kategori</option>
                <option value="Dalam_Kota" {{ request('kategori_tujuan') === 'Dalam_Kota' ? 'selected' : '' }}>Dalam Kota</option>
                <option value="Luar_Daerah" {{ request('kategori_tujuan') === 'Luar_Daerah' ? 'selected' : '' }}>Luar Daerah</option>
            </select>
        </div>

        <div class="md:col-span-1">
            <select name="bulan"
                    class="w-full py-2 px-3 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
                <option value="">Bln</option>
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ (int) request('bulan') === $m ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('M') }}
                    </option>
                @endfor
            </select>
        </div>

        <div class="md:col-span-2 flex gap-2">
            <button type="submit"
                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 text-white text-sm font-medium hover:bg-slate-800 transition">
                <span class="material-symbols-outlined text-[18px]">filter_list</span>
                Filter
            </button>
            @if(request()->hasAny(['q', 'jenis_dokumen', 'kategori_tujuan', 'bulan', 'tahun']))
                <a href="{{ route('sppd.index') }}"
                   class="inline-flex items-center justify-center px-3 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50"
                   title="Reset Filter">
                    <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel Daftar SPPD --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80 text-slate-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 text-left">Nomor ST / SPPD</th>
                        <th class="px-4 py-3.5 text-left">Tujuan &amp; Maksud</th>
                        <th class="px-4 py-3.5 text-left">Jadwal</th>
                        <th class="px-4 py-3.5 text-left">Tim Peserta</th>
                        <th class="px-4 py-3.5 text-center">Berkas</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sppdList as $item)
                        @php
                            $statusApprovalSppd = optional($item->approvalDokumen)->status;
                            $bisaHapusSppd = $canManage || ($roleName === 'Pegawai' && $statusApprovalSppd !== 'DISETUJUI');
                            $isBiayaLuar = str_contains(strtolower((string) $item->sumber_anggaran), 'luar');
                            $labelSppd = $item->nomor_sppd
                                ? 'SPPD: ' . $item->nomor_sppd
                                : ($isBiayaLuar ? 'Hanya ST (Biaya Luar OPD)' : 'Hanya ST (Tanpa SPPD)');
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-semibold text-slate-900">{{ $item->nomor_st }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $labelSppd }}
                                </div>
                                <span class="inline-flex items-center gap-1 mt-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium
                                    {{ $item->kategori_tujuan === 'Luar_Daerah' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800' }}">
                                    <span class="material-symbols-outlined text-[13px]">
                                        {{ $item->kategori_tujuan === 'Luar_Daerah' ? 'flight' : 'directions_car' }}
                                    </span>
                                    {{ $item->kategori_label }}
                                </span>
                            </td>

                            <td class="px-4 py-3.5 align-top max-w-xs">
                                <div class="font-medium text-slate-800 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px] text-primary">location_on</span>
                                    {{ $item->lokasi_tujuan }}
                                </div>
                                <p class="text-xs text-slate-600 mt-1 line-clamp-2">
                                    {{ $item->maksud_perjalanan }}
                                </p>
                            </td>

                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                <div class="text-slate-800 font-medium">
                                    {{ $item->tgl_berangkat->format('d M Y') }} – {{ $item->tgl_kembali->format('d M Y') }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Durasi: <span class="font-semibold text-slate-700">{{ $item->durasi_hari }} hari</span>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <div class="space-y-1">
                                    @foreach($item->peserta->take(3) as $p)
                                        <div class="flex items-center gap-1.5 text-xs">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                                                {{ $p->peran_label }}
                                            </span>
                                            <span class="text-slate-800 truncate max-w-[180px]">
                                                {{ optional($p->pegawai)->nama_lengkap }}
                                            </span>
                                        </div>
                                    @endforeach
                                    @if($item->peserta->count() > 3)
                                        <div class="text-[11px] text-primary font-medium">
                                            +{{ $item->peserta->count() - 3 }} peserta lainnya
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3.5 align-top text-center">
                                @if($item->file_st_path)
                                    <a href="{{ Storage::url($item->file_st_path) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-medium">
                                        <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                                        PDF
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum unggah</span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('sppd.show', $item->id) }}"
                                       class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-100" title="Detail">
                                        <span class="material-symbols-outlined text-[19px]">visibility</span>
                                    </a>
                                    <a href="{{ route('sppd.cetak-spt', $item->id) }}" target="_blank"
                                       class="p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50" title="Cetak SPT">
                                        <span class="material-symbols-outlined text-[19px]">print</span>
                                    </a>
                                    @if($canManage)
                                        <a href="{{ route('sppd.edit', $item->id) }}"
                                           class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50" title="Edit">
                                            <span class="material-symbols-outlined text-[19px]">edit</span>
                                        </a>
                                    @endif
                                    @if($bisaHapusSppd)
                                        <form action="{{ route('sppd.destroy', $item->id) }}" method="POST" class="inline-block"
                                              onsubmit="return confirm('Hapus SPT/SPPD nomor {{ $item->nomor_st }}? Data peserta dan riwayat approval terkait akan ikut terhapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition"
                                                    title="Hapus Perjalanan Dinas">
                                                <span class="material-symbols-outlined text-[19px]">delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                <span class="material-symbols-outlined text-4xl text-slate-300 block mb-2">luggage</span>
                                Belum ada data Surat Tugas / SPPD yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sppdList->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $sppdList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection