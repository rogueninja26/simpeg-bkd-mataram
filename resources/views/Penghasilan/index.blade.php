@extends('layouts.app')

@section('title', 'Rekap TPP & Honorarium Bulanan')

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $roleUser = auth()->user()->role->nama_role;
@endphp

<div class="space-y-6">
    {{-- Header & Action Bar --}}
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-teal-700 mb-1">
                <span class="material-symbols-outlined text-base">payments</span>
                <span>Penggajian & Tunjangan ASN / Non-ASN</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">
                Rekap TPP & Honorarium — {{ $namaBulan[$bulan] }} {{ $tahun }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Kalkulasi otomatis berbasis Pagu Jabatan, Nilai Kontrak Aktif, dan Persentase Disiplin Presensi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if(in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
            <form action="{{ route('penghasilan.generate') }}" method="POST" onsubmit="return confirm('Generate / sinkronisasi ulang data penghasilan bulan {{ $namaBulan[$bulan] }} {{ $tahun }}? Data yang sudah diverifikasi tidak akan tertimpa.')">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container text-white font-medium text-sm hover:opacity-95 transition shadow-sm">
                    <span class="material-symbols-outlined text-lg">sync</span>
                    <span>Generate / Tarik Data</span>
                </button>
            </form>
            @endif

            <a href="{{ route('penghasilan.cetak-nominatif', ['bulan' => $bulan, 'tahun' => $tahun, 'jenis_pembayaran' => $jenis, 'unit_kerja_id' => $unitId]) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 font-medium text-sm hover:bg-slate-50 transition">
                <span class="material-symbols-outlined text-lg">print</span>
                <span>Cetak Nominatif</span>
            </a>
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3">
            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3">
            <span class="material-symbols-outlined text-rose-600">error</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pagu Kotor</span>
                <span class="material-symbols-outlined text-teal-700 bg-teal-50 p-2 rounded-xl">account_balance_wallet</span>
            </div>
            <p class="text-xl font-bold text-slate-900 mt-3">Rp {{ number_format($kpi['total_pagu'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $kpi['total_pegawai'] }} penerima terdaftar</p>
        </div>

        <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Potongan & PPh 21</span>
                <span class="material-symbols-outlined text-amber-700 bg-amber-50 p-2 rounded-xl">receipt_long</span>
            </div>
            <p class="text-xl font-bold text-amber-700 mt-3">Rp {{ number_format($kpi['total_potongan'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Akumulasi absensi & pajak</p>
        </div>

        <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Bersih Cair</span>
                <span class="material-symbols-outlined text-emerald-700 bg-emerald-50 p-2 rounded-xl">payments</span>
            </div>
            <p class="text-xl font-bold text-emerald-700 mt-3">Rp {{ number_format($kpi['total_bersih'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Netto ditransfer ke rekening</p>
        </div>

        <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Progres Pencairan</span>
                <span class="material-symbols-outlined text-indigo-700 bg-indigo-50 p-2 rounded-xl">verified</span>
            </div>
            <div class="mt-3 flex flex-wrap gap-1.5 text-xs font-medium">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">Draft: {{ $kpi['count_draft'] }}</span>
                <span class="px-2 py-0.5 rounded-md bg-sky-100 text-sky-800">Verif: {{ $kpi['count_verif'] }}</span>
                <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-800">Siap: {{ $kpi['count_siap'] }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800">Cair: {{ $kpi['count_cair'] }}</span>
            </div>
        </div>
    </div>

    {{-- Workflow Action Massal --}}
    @if($kpi['total_pegawai'] > 0)
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm text-slate-600">
            <span class="material-symbols-outlined text-teal-700">account_tree</span>
            <span>Alur Persetujuan Massal Periode <strong>{{ $namaBulan[$bulan] }} {{ $tahun }}</strong>:</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($kpi['count_draft'] > 0 && in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
            <form action="{{ route('penghasilan.ubah-status-massal') }}" method="POST" onsubmit="return confirm('Verifikasi seluruh {{ $kpi['count_draft'] }} data Draft menjadi Diverifikasi Kepegawaian?')">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="status_asal" value="Draft">
                <input type="hidden" name="status_tujuan" value="Diverifikasi_Kepegawaian">
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold hover:bg-sky-700 transition">
                    <span class="material-symbols-outlined text-base">fact_check</span>
                    <span>Verifikasi Semua Draft ({{ $kpi['count_draft'] }})</span>
                </button>
            </form>
            @endif

            @if($kpi['count_verif'] > 0 && in_array($roleUser, ['SuperAdmin', 'Pimpinan', 'Operator_Kepegawaian']))
            <form action="{{ route('penghasilan.ubah-status-massal') }}" method="POST" onsubmit="return confirm('Teruskan {{ $kpi['count_verif'] }} data terverifikasi ke Bendahara (Siap Bayar)?')">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="status_asal" value="Diverifikasi_Kepegawaian">
                <input type="hidden" name="status_tujuan" value="Siap_Bayar_Bendahara">
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition">
                    <span class="material-symbols-outlined text-base">send_money</span>
                    <span>Setujui Siap Bayar ({{ $kpi['count_verif'] }})</span>
                </button>
            </form>
            @endif

            @if($kpi['count_siap'] > 0 && in_array($roleUser, ['SuperAdmin', 'Pimpinan', 'Operator_Kepegawaian']))
            <form action="{{ route('penghasilan.ubah-status-massal') }}" method="POST" onsubmit="return confirm('Tandai {{ $kpi['count_siap'] }} data Siap Bayar menjadi SUDAH CAIR? Data yang sudah cair akan terkunci.')">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="status_asal" value="Siap_Bayar_Bendahara">
                <input type="hidden" name="status_tujuan" value="Cair">
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition">
                    <span class="material-symbols-outlined text-base">paid</span>
                    <span>Tandai Cair Semua ({{ $kpi['count_siap'] }})</span>
                </button>
            </form>
            @endif
        </div>
    </div>
    @endif

    {{-- Pengajuan Approval Rekap TPP per Bidang ke Pusat Approval --}}
    @if(in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="material-symbols-outlined text-indigo-700 bg-indigo-50 p-2 rounded-xl">approval_delegation</span>
            <div>
                <h3 class="text-sm font-bold text-slate-900">Pengajuan Approval Rekap TPP per Bidang (Pusat Approval)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pastikan seluruh pegawai pada bidang terkait sudah berstatus <strong>Diverifikasi Kepegawaian</strong> sebelum diajukan ke Kasubag, Kepala Bidang, &amp; Sekretaris/Kepala Badan.
                </p>
            </div>
        </div>
        <form action="{{ route('penghasilan.ajukan-approval-bidang') }}" method="POST" class="flex flex-wrap items-center gap-2">
            @csrf
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <select name="unit_kerja_id" required class="rounded-xl border-slate-300 text-xs py-2 px-3 bg-white focus:ring-indigo-600 focus:border-indigo-600">
                <option value="">-- Pilih Bidang / Unit Kerja --</option>
                @foreach($unitKerjaList as $unit)
                    @php $tiketUnit = $approvalPerBidang[$unit->id] ?? null; @endphp
                    <option value="{{ $unit->id }}" {{ (string)$unitId === (string)$unit->id ? 'selected' : '' }}>
                        {{ $unit->nama_unit }} {{ $tiketUnit ? "[Tiket: {$tiketUnit->status}]" : '' }}
                    </option>
                @endforeach
            </select>
            <button type="submit"
                    onclick="return confirm('Ajukan Rekap TPP bidang terpilih ke Pusat Approval?')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <span class="material-symbols-outlined text-base">send</span>
                <span>Ajukan Approval Bidang</span>
            </button>
        </form>
    </div>
    @endif

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('penghasilan.index') }}" class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl p-4 shadow-sm grid grid-cols-1 md:grid-cols-6 gap-3">
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Bulan</label>
            <select name="bulan" class="w-full rounded-xl border-slate-300 text-sm focus:ring-teal-600 focus:border-teal-600">
                @foreach($namaBulan as $num => $label)
                    <option value="{{ $num }}" {{ $bulan === $num ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Tahun</label>
            <input type="number" name="tahun" value="{{ $tahun }}" min="2020" max="2099" class="w-full rounded-xl border-slate-300 text-sm">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Pembayaran</label>
            <select name="jenis_pembayaran" class="w-full rounded-xl border-slate-300 text-sm">
                <option value="">Semua Jenis</option>
                @foreach(\App\Models\RekapPenghasilanBulanan::JENIS_PEMBAYARAN as $key => $val)
                    <option value="{{ $key }}" {{ $jenis === $key ? 'selected' : '' }}>{{ $val }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Status Pencairan</label>
            <select name="status_pencairan" class="w-full rounded-xl border-slate-300 text-sm">
                <option value="">Semua Status</option>
                @foreach(\App\Models\RekapPenghasilanBulanan::STATUS_PENCAIRAN as $key => $val)
                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $val }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Unit Kerja</label>
            <select name="unit_kerja_id" class="w-full rounded-xl border-slate-300 text-sm">
                <option value="">Semua Bidang / Unit</option>
                @foreach($unitKerjaList as $unit)
                    <option value="{{ $unit->id }}" {{ (string)$unitId === (string)$unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label class="block text-xs font-medium text-slate-500 mb-1">Cari Nama / NIP</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik nama/NIP..." class="w-full rounded-xl border-slate-300 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-900">
                Filter
            </button>
        </div>
    </form>

    {{-- Tabel Rekapitulasi --}}
    <div class="bg-surface-container-lowest border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/90 text-slate-600 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 text-left font-semibold">Pegawai & Jabatan</th>
                        <th class="px-4 py-3.5 text-left font-semibold">Jenis</th>
                        <th class="px-4 py-3.5 text-right font-semibold">Pagu Dasar</th>
                        <th class="px-4 py-3.5 text-center font-semibold">Disiplin / Kinerja</th>
                        <th class="px-4 py-3.5 text-right font-semibold">Pot. Absensi</th>
                        <th class="px-4 py-3.5 text-right font-semibold">PPh 21</th>
                        <th class="px-4 py-3.5 text-right font-semibold">Bersih Cair</th>
                        <th class="px-4 py-3.5 text-center font-semibold">Status</th>
                        <th class="px-4 py-3.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekapList as $row)
                    @php
                        $badgeStatus = [
                            'Draft' => 'bg-slate-100 text-slate-700 border-slate-200',
                            'Diverifikasi_Kepegawaian' => 'bg-sky-50 text-sky-700 border-sky-200',
                            'Siap_Bayar_Bendahara' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'Cair' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        ][$row->status_pencairan] ?? 'bg-slate-100 text-slate-700';
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $row->pegawai->nama_lengkap }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $row->pegawai->nomor_induk }} • {{ $row->pegawai->jabatanAktif->nama_jabatan ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-medium bg-teal-50 text-teal-800">
                                {{ $row->jenis_pembayaran }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-medium text-slate-800">
                            Rp {{ number_format($row->pagu_dasar, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <div class="inline-flex items-center gap-1.5 text-xs font-semibold">
                                <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700" title="Skor Disiplin">D: {{ number_format($row->skor_disiplin_persen, 1) }}%</span>
                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700" title="Skor Kinerja">K: {{ number_format($row->skor_kinerja_persen, 1) }}%</span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-right text-rose-600 font-medium">
                            -Rp {{ number_format($row->potongan_absensi, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-right text-slate-600">
                            -Rp {{ number_format($row->potongan_pajak_pph21, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold text-emerald-700">
                            Rp {{ number_format($row->nominal_bersih_cair, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeStatus }}">
                                {{ $row->label_status_pencairan }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <a href="{{ route('penghasilan.show', $row->id) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-primary-container hover:text-white text-slate-700 text-xs font-semibold transition">
                                <span class="material-symbols-outlined text-sm">tune</span>
                                <span>Rincian</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-slate-500">
                            <span class="material-symbols-outlined text-4xl text-slate-300 block mb-2">account_balance_wallet</span>
                            Belum ada data rekap penghasilan untuk periode <strong>{{ $namaBulan[$bulan] }} {{ $tahun }}</strong>.
                            @if(in_array($roleUser, ['SuperAdmin', 'Operator_Kepegawaian']))
                                Klik tombol <strong>Generate / Tarik Data</strong> di kanan atas untuk memulai.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rekapList->hasPages())
        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/50">
            {{ $rekapList->links() }}
        </div>
        @endif
    </div>
</div>
@endsection