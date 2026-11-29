{{-- resources/views/sppd/show.blade.php --}}
@extends('layouts.app')

@section('title', 'Detail SPT / SPPD')

@section('content')
@php
    $roleName = optional(auth()->user()->role)->nama_role;
    $canManage = in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian'], true);
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold
                {{ $sppd->kategori_tujuan === 'Luar_Daerah' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800' }}">
                {{ $sppd->kategori_label }}
            </span>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $sppd->nomor_st }}</h1>
            <p class="text-sm text-slate-500">Nomor SPPD: {{ $sppd->nomor_sppd ?: '-' }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('sppd.cetak-spt', $sppd->id) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">
                <span class="material-symbols-outlined text-[18px]">print</span>
                Cetak SPT
            </a>
            @if($canManage)
                <a href="{{ route('sppd.edit', $sppd->id) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-white text-sm font-semibold hover:bg-amber-600">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                    Edit
                </a>
                <form action="{{ route('sppd.destroy', $sppd->id) }}" method="POST"
                      onsubmit="return confirm('Hapus SPT/SPPD ini? Rekap dinas luar bulanan peserta akan otomatis disesuaikan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl border border-slate-200/80 shadow-sm p-6 grid grid-cols-1 md:grid-cols-2 gap-5 text-sm">
        <div>
            <p class="text-xs font-semibold uppercase text-slate-400">Lokasi Tujuan</p>
            <p class="font-semibold text-slate-900 mt-1">{{ $sppd->lokasi_tujuan }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-slate-400">Jadwal & Lama Tugas</p>
            <p class="font-semibold text-slate-900 mt-1">
                {{ $sppd->tgl_berangkat->format('d F Y') }} s.d. {{ $sppd->tgl_kembali->format('d F Y') }}
                ({{ $sppd->durasi_hari }} Hari)
            </p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-slate-400">Sumber Anggaran</p>
            <p class="font-medium text-slate-800 mt-1">{{ $sppd->sumber_anggaran }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase text-slate-400">Dokumen Scan ST / SPPD</p>
            <div class="mt-1">
                @if($sppd->file_st_path)
                    <a href="{{ Storage::url($sppd->file_st_path) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 text-primary font-semibold hover:underline">
                        <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                        Lihat / Unduh Berkas PDF
                    </a>
                @else
                    <span class="text-slate-400 italic">Belum ada file PDF terlampir</span>
                @endif
            </div>
        </div>
        <div class="md:col-span-2">
            <p class="text-xs font-semibold uppercase text-slate-400">Maksud Perjalanan Dinas</p>
            <p class="text-slate-800 mt-1 leading-relaxed">{{ $sppd->maksud_perjalanan }}</p>
        </div>
    </div>

    {{-- Daftar Peserta --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Daftar Pegawai yang Ditugaskan ({{ $sppd->peserta->count() }} Orang)</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                <tr>
                    <th class="px-6 py-3 text-left">No</th>
                    <th class="px-6 py-3 text-left">Nama & NIP / Nomor Induk</th>
                    <th class="px-6 py-3 text-left">Jabatan / Unit Kerja</th>
                    <th class="px-6 py-3 text-left">Peran Tim</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($sppd->peserta as $i => $p)
                    <tr>
                        <td class="px-6 py-3.5 text-slate-500">{{ $i + 1 }}</td>
                        <td class="px-6 py-3.5">
                            <div class="font-semibold text-slate-900">{{ optional($p->pegawai)->nama_lengkap }}</div>
                            <div class="text-xs text-slate-500">{{ optional($p->pegawai)->nomor_induk }}</div>
                        </td>
                        <td class="px-6 py-3.5">
                            <div class="text-slate-800">{{ optional(optional($p->pegawai)->jabatanAktif)->nama_jabatan ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ optional(optional($p->pegawai)->unitKerjaAktif)->nama_unit ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-3.5">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-container/25 text-primary">
                                {{ $p->peran_label }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection