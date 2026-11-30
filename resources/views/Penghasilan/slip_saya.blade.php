@extends('layouts.app')

@section('title', 'Slip TPP & Honorarium Saya')

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Rincian TPP & Honorarium Saya</h1>
            <p class="text-sm text-slate-500">{{ $pegawai->nama_lengkap }} ({{ $pegawai->nomor_induk }})</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <label class="text-xs font-semibold text-slate-600">Tahun:</label>
            <input type="number" name="tahun" value="{{ $tahun }}" class="w-28 rounded-xl border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 rounded-xl bg-primary-container text-white text-sm font-medium">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($riwayatSlip as $slip)
        <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <span class="font-bold text-slate-900">{{ $namaBulan[$slip->bulan] }} {{ $slip->tahun }}</span>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-50 text-teal-800">
                        {{ $slip->label_status_pencairan }}
                    </span>
                </div>
                <div class="mt-3 space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Pagu Dasar ({{ $slip->jenis_pembayaran }})</span>
                        <span>Rp {{ number_format($slip->pagu_dasar, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Skor Disiplin / Kinerja</span>
                        <span>{{ number_format($slip->skor_disiplin_persen, 1) }}% / {{ number_format($slip->skor_kinerja_persen, 1) }}%</span>
                    </div>
                    <div class="flex justify-between text-rose-600">
                        <span>Potongan Absensi & PPh 21</span>
                        <span>-Rp {{ number_format($slip->potongan_absensi + $slip->potongan_pajak_pph21, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-emerald-700 pt-2 border-t border-slate-100 text-base">
                        <span>Bersih Diterima</span>
                        <span>Rp {{ number_format($slip->nominal_bersih_cair, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 text-right">
                <a href="{{ route('penghasilan.show', $slip->id) }}" class="text-xs font-semibold text-teal-700 hover:underline">
                    Lihat Detail & Audit Log →
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-2 bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-8 text-center text-slate-500 text-sm">
            Belum ada catatan penghasilan pada tahun {{ $tahun }}.
        </div>
        @endforelse
    </div>
</div>
@endsection