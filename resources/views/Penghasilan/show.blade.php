@extends('layouts.app')

@section('title', 'Rincian Penghasilan & Audit Log')

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $roleUser = auth()->user()->role->nama_role;
    $isEditable = in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian'])
        && in_array($rekap->status_pencairan, ['Draft', 'Diverifikasi_Kepegawaian']);
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    {{-- Top Navigation --}}
    <div class="flex items-center justify-between">
        <a href="{{ $roleUser === 'Pegawai' ? route('penghasilan.slip-saya') : route('penghasilan.index', ['bulan' => $rekap->bulan, 'tahun' => $rekap->tahun]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            <span>Kembali ke Daftar</span>
        </a>
        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-teal-50 text-teal-800 border border-teal-200">
            Periode: {{ $namaBulan[$rekap->bulan] }} {{ $rekap->tahun }}
        </span>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Profil Penerima & Status Workflow --}}
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-slate-100">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $rekap->pegawai->nama_lengkap }}</h2>
                <p class="text-sm text-slate-500">
                    NIP/ID: {{ $rekap->pegawai->nomor_induk }} • {{ $rekap->pegawai->jabatanAktif->nama_jabatan ?? '-' }} ({{ $rekap->pegawai->unitKerjaAktif->nama_unit ?? '-' }})
                </p>
                <p class="text-xs text-slate-500 mt-1">
                    Rekening Transfer: <strong>{{ $rekap->pegawai->nama_bank ?? '-' }} — {{ $rekap->pegawai->nomor_rekening ?? 'Belum diisi' }}</strong>
                </p>
            </div>
            <div class="text-left md:text-right">
                <span class="text-xs text-slate-500 block mb-1">Status Pencairan Saat Ini</span>
                <span class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-bold bg-primary-container text-white">
                    {{ $rekap->label_status_pencairan }}
                </span>
            </div>
        </div>

        {{-- Form Edit Komponen (Hanya untuk Operator/SuperAdmin sebelum Siap Bayar) --}}
        <form action="{{ route('penghasilan.update', $rekap->id) }}" method="POST" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Pembayaran</label>
                    <input type="text" value="{{ $rekap->label_jenis_pembayaran }}" disabled class="w-full rounded-xl bg-slate-50 border-slate-200 text-sm text-slate-700 font-medium">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Pagu Dasar (Rp)</label>
                    <input type="number" step="0.01" name="pagu_dasar" value="{{ old('pagu_dasar', $rekap->pagu_dasar) }}"
                           {{ $isEditable ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 text-sm {{ $isEditable ? '' : 'bg-slate-50' }}">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Skor Disiplin Presensi (%)</label>
                    <input type="number" step="0.01" name="skor_disiplin_persen" value="{{ old('skor_disiplin_persen', $rekap->skor_disiplin_persen) }}"
                           {{ $isEditable ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 text-sm {{ $isEditable ? '' : 'bg-slate-50' }}">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Skor Produktivitas Kinerja (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="skor_kinerja_persen" value="{{ old('skor_kinerja_persen', $rekap->skor_kinerja_persen) }}"
                           {{ $isEditable ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 text-sm font-semibold text-teal-800 {{ $isEditable ? 'bg-teal-50/30' : 'bg-slate-50' }}">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Potongan Absensi (Rp)</label>
                    <input type="number" step="0.01" name="potongan_absensi" value="{{ old('potongan_absensi', $rekap->potongan_absensi) }}"
                           {{ $isEditable ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 text-sm text-rose-700 {{ $isEditable ? '' : 'bg-slate-50' }}">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Potongan Pajak PPh 21 (Rp)</label>
                    <input type="number" step="0.01" name="potongan_pajak_pph21" value="{{ old('potongan_pajak_pph21', $rekap->potongan_pajak_pph21) }}"
                           {{ $isEditable ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300 text-sm {{ $isEditable ? '' : 'bg-slate-50' }}">
                </div>
            </div>

            <div class="p-4 rounded-xl bg-emerald-50/80 border border-emerald-200 flex items-center justify-between">
                <span class="text-sm font-semibold text-emerald-900">Nominal Bersih Diterima (Take Home Pay)</span>
                <span class="text-2xl font-bold text-emerald-700">Rp {{ number_format($rekap->nominal_bersih_cair, 2, ',', '.') }}</span>
            </div>

            @if($isEditable)
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary-container text-white text-sm font-semibold hover:opacity-95 transition">
                    <span class="material-symbols-outlined text-lg">save</span>
                    <span>Simpan & Hitung Ulang</span>
                </button>
            </div>
            @endif
        </form>

        {{-- Tombol Transisi Status Pencairan --}}
        @if(in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']) && $rekap->status_pencairan !== 'Cair')
        <div class="mt-6 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tindakan Verifikasi & Pencairan:</span>
            <div class="flex flex-wrap gap-2">
                @if($rekap->status_pencairan === 'Draft' && in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
                    <form action="{{ route('penghasilan.ubah-status', $rekap->id) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status_pencairan" value="Diverifikasi_Kepegawaian">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold hover:bg-sky-700">
                            Verifikasi Kepegawaian
                        </button>
                    </form>
                @endif

                @if($rekap->status_pencairan === 'Diverifikasi_Kepegawaian')
                    @if(in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
                    <form action="{{ route('penghasilan.ubah-status', $rekap->id) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status_pencairan" value="Draft">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-300">
                            Kembalikan ke Draft
                        </button>
                    </form>
                    @endif

                    <form action="{{ route('penghasilan.ubah-status', $rekap->id) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status_pencairan" value="Siap_Bayar_Bendahara">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700">
                            Teruskan ke Bendahara (Siap Bayar)
                        </button>
                    </form>
                @endif

                @if($rekap->status_pencairan === 'Siap_Bayar_Bendahara')
                    <form action="{{ route('penghasilan.ubah-status', $rekap->id) }}" method="POST" onsubmit="return confirm('Konfirmasi bahwa dana telah cair ke rekening pegawai?')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status_pencairan" value="Cair">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                            Konfirmasi Sudah Cair
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endif
    </div>

    {{-- Riwayat Jejak Audit (JSONB audit_logs) --}}
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-teal-700">history</span>
            <h3 class="text-base font-bold text-slate-900">Jejak Audit Perubahan Data (JSONB Log)</h3>
        </div>

        <div class="space-y-3">
            @forelse($auditLogs as $log)
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <span class="font-bold text-slate-800">{{ $log->aksi }}</span>
                    <span class="text-slate-500">
                        Oleh: <strong>{{ $log->user->username_login ?? 'Sistem' }}</strong> • {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') }} • IP: {{ $log->ip_address }}
                    </span>
                </div>
                @if($log->data_baru_json)
                <pre class="bg-white p-2.5 rounded-lg border border-slate-200 overflow-x-auto text-[11px] text-slate-700">{{ json_encode($log->data_baru_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @endif
            </div>
            @empty
            <p class="text-xs text-slate-500">Belum ada riwayat perubahan tercatat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection