@extends('layouts.app')

@section('title', 'Dashboard & Bezetting SDM - SIMPEG BKD Kota Mataram')

@section('content')
<div class="flex flex-col w-full pb-space-2xl space-y-space-lg">

    @if($errors->has('password'))
        <div class="rounded-xl border border-error/40 bg-error-container px-4 py-3 text-sm font-medium text-on-error-container flex items-center justify-between">
            <span>{{ $errors->first('password') }}</span>
        </div>
    @endif

    <!-- Header Banner + Dropdown Filter Bidang / Subbidang -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md">
        <div class="space-y-1">
            <div class="flex items-center gap-space-sm">
                <span class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container font-label-sm text-[11px] uppercase tracking-wider font-semibold">Ringkasan Eksekutif</span>
                <span class="flex items-center gap-1 font-label-sm text-secondary font-semibold text-[11px]">
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                    Data Real-time PostgreSQL
                </span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Dashboard &amp; Bezetting SDM BKD</h2>
            <p class="font-body-md text-body-md text-on-surface-variant">
                Pemetaan komposisi PPPK Penuh &amp; Paruh Waktu, selisih kebutuhan ABK (+/-), serta proyeksi BUP &amp; habis kontrak (1–5 tahun).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-space-sm">
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                <select name="unit_id" onchange="this.form.submit()"
                        class="rounded-xl border border-outline-variant bg-surface px-3 py-2 text-xs font-semibold text-on-surface max-w-[270px]">
                    <option value="">Semua Unit / Rekap BKD</option>
                    @foreach($bidangList ?? [] as $b)
                        <option value="{{ $b->id }}" {{ (string) ($unitFilterId ?? '') === (string) $b->id ? 'selected' : '' }}>
                            [Bidang] {{ $b->nama_unit }}
                        </option>
                    @endforeach
                    @foreach($subbidangList ?? [] as $sb)
                        <option value="{{ $sb->id }}" {{ (string) ($unitFilterId ?? '') === (string) $sb->id ? 'selected' : '' }}>
                            &nbsp;&nbsp;&bull; {{ $sb->nama_unit }}
                        </option>
                    @endforeach
                </select>

                <select name="horizon" onchange="this.form.submit()"
                        class="rounded-xl border border-outline-variant bg-surface px-3 py-2 text-xs font-semibold text-on-surface">
                    @for($th = 1; $th <= 5; $th++)
                        <option value="{{ $th }}" {{ ($horizonTahun ?? 1) === $th ? 'selected' : '' }}>
                            Proyeksi {{ $th }} Tahun
                        </option>
                    @endfor
                </select>

                @if(!empty($unitFilterId) || ($horizonTahun ?? 1) !== 1)
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-xl bg-surface-container-low text-xs font-medium text-on-surface-variant hover:text-on-surface">
                        Reset
                    </a>
                @endif
            </form>

            @if(in_array(Auth::user()->role->nama_role ?? '', ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
            <a href="{{ route('pegawai.index') }}" class="flex items-center gap-space-xs px-space-md py-2.5 rounded-xl bg-primary text-on-primary hover:bg-primary-container font-label-lg text-label-lg transition-all shadow-sm">
                <span class="material-symbols-outlined text-[18px]">badge</span>
                <span>Kelola Data Pegawai</span>
            </a>
            @endif
        </div>
    </div>

    <!-- 5 Kartu KPI Komposisi Pegawai (PPPK Penuh & Paruh Waktu Dipisah) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-space-md">
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between space-y-space-sm border-l-4 border-primary">
            <div class="flex items-center justify-between">
                <span class="font-label-sm text-on-surface-variant uppercase">Total Aparatur Aktif</span>
                <span class="material-symbols-outlined text-primary text-[20px]">groups</span>
            </div>
            <div>
                <div class="font-headline-xl text-headline-xl text-primary font-tabular-data">{{ $stats['total'] ?? 0 }}</div>
                <span class="font-body-sm text-[12px] text-on-surface-variant">{{ $unitAktif->nama_unit ?? 'Seluruh Unit BKD' }}</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between space-y-space-sm border-l-4 border-secondary">
            <div class="flex items-center justify-between">
                <span class="font-label-sm text-on-surface-variant uppercase">PNS &amp; CPNS</span>
                <span class="material-symbols-outlined text-secondary text-[20px]">verified_user</span>
            </div>
            <div>
                <div class="font-headline-xl text-headline-xl text-secondary font-tabular-data">{{ $stats['pns'] ?? 0 }}</div>
                <span class="font-body-sm text-[12px] text-on-surface-variant">ASN Tetap</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between space-y-space-sm border-l-4 border-blue-600">
            <div class="flex items-center justify-between">
                <span class="font-label-sm text-on-surface-variant uppercase">PPPK Penuh Waktu</span>
                <span class="material-symbols-outlined text-blue-600 text-[20px]">badge</span>
            </div>
            <div>
                <div class="font-headline-xl text-headline-xl text-blue-700 font-tabular-data">{{ $stats['pppk_penuh'] ?? 0 }}</div>
                <span class="font-body-sm text-[12px] text-on-surface-variant">PPPK Penuh</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between space-y-space-sm border-l-4 border-amber-500">
            <div class="flex items-center justify-between">
                <span class="font-label-sm text-on-surface-variant uppercase">PPPK Paruh Waktu</span>
                <span class="material-symbols-outlined text-amber-600 text-[20px]">schedule</span>
            </div>
            <div>
                <div class="font-headline-xl text-headline-xl text-amber-700 font-tabular-data">{{ $stats['pppk_paruh'] ?? 0 }}</div>
                <span class="font-body-sm text-[12px] text-on-surface-variant">PPPK Paruh</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between space-y-space-sm border-l-4 border-on-tertiary-container">
            <div class="flex items-center justify-between">
                <span class="font-label-sm text-on-surface-variant uppercase">Tenaga Kontrak / Non-ASN</span>
                <span class="material-symbols-outlined text-tertiary text-[20px]">engineering</span>
            </div>
            <div>
                <div class="font-headline-xl text-headline-xl text-tertiary font-tabular-data">{{ $stats['kontrak'] ?? 0 }}</div>
                <span class="font-body-sm text-[12px] text-on-surface-variant">Kontrak / PJLP</span>
            </div>
        </div>
    </div>

    <!-- Tabel Matriks Bezetting, Kalkulasi ABK (+/-), & Proyeksi BUP/Kontrak -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary">
                    Matriks Bezetting, Selisih ABK (+/-) &amp; Proyeksi ({{ $horizonTahun ?? 1 }} Tahun)
                </h3>
                <p class="font-body-sm text-on-surface-variant">
                    @if($kolomKebutuhan ?? null)
                        Selisih dihitung dari <strong>Eksisting (B) &minus; Kebutuhan ABK (K)</strong> serta proyeksi keluar (BUP 60 thn Eselon II/Fungsional, 58 thn staf, &amp; Kontrak akan selesai) dalam {{ $horizonTahun ?? 1 }} tahun.
                    @else
                        Catatan: Kolom kebutuhan ABK pada <code>master_jabatan</code> belum terdeteksi sehingga status formasi ditandai <strong>ABK Belum Disetel</strong> (tidak asal Terpenuhi). Proyeksi BUP &amp; kontrak akan selesai tetap dihitung.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="px-3 py-1.5 rounded-lg bg-surface-container-low font-label-sm text-primary">
                    Rencana Keluar ({{ $horizonTahun ?? 1 }} Thn): <strong>{{ $totalProyeksiKeluarAll ?? 0 }}</strong> Orang
                </span>

                @if(in_array(Auth::user()->role->nama_role ?? '', ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']))
                    <button type="button"
                            onclick="openBezettingTteModal('csv')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">download</span>
                        <span>Ekspor CSV / Excel</span>
                    </button>

                    <button type="button"
                            onclick="openBezettingTteModal('print')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-semibold shadow-sm transition cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">qr_code_2</span>
                        <span>Cetak / PDF + QR TTE</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-low text-on-surface-variant font-label-sm uppercase text-[11px]">
                        <th class="py-3 px-3 rounded-tl-lg">Unit Kerja / Bidang / Subbidang</th>
                        <th class="py-3 px-2 text-center">PNS</th>
                        <th class="py-3 px-2 text-center">PPPK Penuh</th>
                        <th class="py-3 px-2 text-center">PPPK Paruh</th>
                        <th class="py-3 px-2 text-center">Non-ASN</th>
                        <th class="py-3 px-2 text-center">Eksisting (B)</th>
                        <th class="py-3 px-2 text-center">ABK (K)</th>
                        <th class="py-3 px-2 text-center">Selisih (+/-)</th>
                        <th class="py-3 px-2 text-center">BUP &amp; Kontrak ({{ $horizonTahun ?? 1 }}T)</th>
                        <th class="py-3 px-3 text-center rounded-tr-lg">Status Formasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container text-body-md">
                    @forelse($bezettingUnit ?? [] as $unit)
                    @php
                        $tone = $unit['status_tone'] ?? 'neutral';
                        if ($tone === 'danger') {
                            $badgeClass = 'bg-error-container text-on-error-container';
                        } elseif ($tone === 'warning') {
                            $badgeClass = 'bg-amber-100 text-amber-800';
                        } elseif ($tone === 'success') {
                            $badgeClass = 'bg-secondary-container text-on-secondary-container';
                        } else {
                            $badgeClass = 'bg-surface-container-high text-on-surface-variant';
                        }

                        $selisih = $unit['selisih'];
                        if (is_null($selisih)) {
                            $selisihText = '-';
                            $selisihClass = 'text-on-surface-variant';
                        } elseif ($selisih < 0) {
                            $selisihText = (string) $selisih;
                            $selisihClass = 'text-error';
                        } elseif ($selisih > 0) {
                            $selisihText = '+' . $selisih;
                            $selisihClass = 'text-amber-700';
                        } else {
                            $selisihText = '0';
                            $selisihClass = 'text-secondary';
                        }
                    @endphp
                    <tr class="hover:bg-surface-container-low/50 transition-colors">
                        <td class="py-3 px-3 {{ !empty($unit['is_sub']) ? 'pl-8 text-on-surface font-normal' : 'font-semibold text-primary' }}">
                            @if(!empty($unit['is_sub']))
                                <span class="text-on-surface-variant mr-1">&rarr;</span>
                            @endif
                            {{ $unit['nama'] }}
                        </td>
                        <td class="py-3 px-2 text-center font-tabular-data">{{ $unit['pns'] }}</td>
                        <td class="py-3 px-2 text-center font-tabular-data">{{ $unit['pppk_penuh'] }}</td>
                        <td class="py-3 px-2 text-center font-tabular-data">{{ $unit['pppk_paruh'] }}</td>
                        <td class="py-3 px-2 text-center font-tabular-data">{{ $unit['kontrak'] }}</td>
                        <td class="py-3 px-2 text-center font-tabular-data font-bold text-primary">{{ $unit['total'] }}</td>
                        <td class="py-3 px-2 text-center font-tabular-data">
                            {{ $unit['has_abk'] ? $unit['kebutuhan'] : '-' }}
                        </td>
                        <td class="py-3 px-2 text-center font-tabular-data font-semibold {{ $selisihClass }}">
                            {{ $selisihText }}
                        </td>
                        <td class="py-3 px-2 text-center font-tabular-data text-xs">
                            <span class="font-semibold">{{ $unit['proyeksi_keluar'] }}</span>
                            <span class="text-on-surface-variant">(BUP:{{ $unit['bup_count'] }}, Ktk:{{ $unit['kontrak_selesai_count'] }})</span>
                        </td>
                        <td class="py-3 px-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full font-label-sm text-[11px] font-semibold {{ $badgeClass }}">
                                {{ $unit['status_label'] }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-6 text-center text-on-surface-variant font-body-sm">
                            Belum ada data agregasi unit kerja. Pastikan tabel pegawai sudah terisi dari proses seeding.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Otorisasi Password & TTE Elektronik BSrE BSSN -->
<div id="modalBezettingTte"
     style="display: none;"
     class="fixed inset-0 z-50 items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-surface-container-lowest p-6 shadow-xl border border-outline-variant/40 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container text-[10px] font-bold uppercase tracking-wider">
                    Otorisasi TTE Elektronik
                </span>
                <h4 id="modalBezettingTitle" class="mt-1 font-headline-sm text-primary">
                    Konfirmasi Password Akun
                </h4>
            </div>
            <button type="button" onclick="closeBezettingTteModal()" class="text-on-surface-variant hover:text-on-surface cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <p class="text-xs text-on-surface-variant leading-relaxed">
            Masukkan <strong>password akun Anda</strong> untuk menerbitkan <strong>QR Code TTE</strong> dan membubuhkan identitas penandatangan elektronik pada dokumen Matriks Bezetting (waktu zona <strong>WITA</strong>).
        </p>

        <form id="formBezettingTte" method="POST" action="{{ route('dashboard.bezetting.cetak') }}">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unitFilterId ?? '' }}">
            <input type="hidden" name="horizon" value="{{ $horizonTahun ?? 1 }}">

            <div class="space-y-1.5">
                <label for="bezetting_tte_password" class="block text-xs font-semibold text-on-surface">
                    Password Akun ({{ Auth::user()->pegawai->nama_lengkap ?? Auth::user()->name ?? Auth::user()->username }})
                </label>
                <input type="password"
                       id="bezetting_tte_password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan password login Anda..."
                       class="w-full rounded-xl border border-outline-variant bg-surface px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none">
            </div>

            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button"
                        onclick="closeBezettingTteModal()"
                        class="px-4 py-2 rounded-xl bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-on-surface-variant cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        id="btnSubmitBezettingTte"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-xs font-semibold shadow-sm cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    <span id="btnSubmitBezettingLabel">Verifikasi &amp; Lanjutkan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openBezettingTteModal(mode) {
        var modal = document.getElementById('modalBezettingTte');
        var form = document.getElementById('formBezettingTte');
        var title = document.getElementById('modalBezettingTitle');
        var btnLabel = document.getElementById('btnSubmitBezettingLabel');
        var pwdInput = document.getElementById('bezetting_tte_password');

        if (mode === 'csv') {
            form.action = @json(route('dashboard.bezetting.export'));
            form.target = '_self';
            title.textContent = 'Otorisasi Ekspor CSV / Excel (WITA + TTE)';
            btnLabel.textContent = 'Verifikasi & Unduh CSV';
        } else {
            form.action = @json(route('dashboard.bezetting.cetak'));
            form.target = '_blank';
            title.textContent = 'Otorisasi Cetak / PDF + QR Code TTE';
            btnLabel.textContent = 'Verifikasi & Buka Halaman Cetak';
        }

        pwdInput.value = '';
        modal.style.display = 'flex';
        setTimeout(function () { pwdInput.focus(); }, 80);

        if (mode === 'print') {
            form.onsubmit = function () {
                setTimeout(function () { closeBezettingTteModal(); }, 300);
            };
        } else {
            form.onsubmit = null;
        }
    }

    function closeBezettingTteModal() {
        var modal = document.getElementById('modalBezettingTte');
        modal.style.display = 'none';
    }
</script>
@endsection