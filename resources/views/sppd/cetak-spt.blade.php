<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak SPT{{ !empty($sppd->nomor_sppd) ? ' & SPPD' : '' }} - {{ $sppd->nomor_st }}</title>
    <style>
        @page {
            size: 8.5in 14in; /* Legal Portrait (216mm x 356mm) */
            margin: 12mm 15mm 14mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #000;
            margin: 0;
            padding: 18px;
            line-height: 1.38;
            background: #f1f5f9;
        }

        .sheet {
            width: 8.5in;
            min-height: 13.2in;
            margin: 0 auto 20px auto;
            background: #fff;
            padding: 12mm 15mm 14mm 15mm;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .page-break {
            page-break-before: always;
        }

        /* Kop Surat Resmi dengan Logo Kota Mataram */
        .kop {
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .kop-logo {
            width: 64px;
            height: auto;
            margin-right: 14px;
            flex-shrink: 0;
        }

        .kop-text {
            text-align: center;
            flex: 1;
            padding-right: 64px; /* Penyeimbang lebar logo agar teks kop tetap center */
        }

        .kop-text h3 {
            margin: 0;
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }

        .kop-text h2 {
            margin: 2px 0;
            font-size: 14.5pt;
            font-weight: bold;
            letter-spacing: 0.6px;
        }

        .kop-text p {
            margin: 1px 0 0 0;
            font-size: 9pt;
        }

        .judul {
            text-align: center;
            margin-bottom: 14px;
        }

        .judul u {
            font-weight: bold;
            font-size: 12pt;
            letter-spacing: 0.6px;
        }

        .judul .nomor {
            font-size: 10.5pt;
            margin-top: 2px;
        }

        /* Layout Format Surat Tugas (Dasar - Kepada - Untuk) */
        table.struktur-spt {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table.struktur-spt > tbody > tr > td {
            vertical-align: top;
            padding: 3px 2px;
        }

        .kolom-label {
            width: 105px;
            font-weight: bold;
        }

        .kolom-titik {
            width: 14px;
            text-align: center;
        }

        /* Biodata Pelaksana Tunggal (Sendiri) */
        table.biodata-tunggal {
            width: 100%;
            border-collapse: collapse;
        }

        table.biodata-tunggal td {
            padding: 2px 4px;
            vertical-align: top;
        }

        /* Tabel Peserta Berkelompok (> 1 Orang) */
        table.peserta-kelompok {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 8px 0;
            font-size: 9.5pt;
        }

        table.peserta-kelompok th,
        table.peserta-kelompok td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }

        table.peserta-kelompok th {
            background: #f3f4f6;
            text-align: center;
            font-weight: bold;
        }

        /* Lembar SPPD Resmi */
        table.sppd-box {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-top: 6px;
        }

        table.sppd-box td {
            border: 1px solid #000;
            padding: 4.5px 6px;
            vertical-align: top;
        }

        /* Area Paraf Hierarki (Kiri) & Tanda Tangan Kepala Badan (Kanan) */
        .sign-section {
            width: 100%;
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
        }

        .paraf-hierarki-box {
            width: 315px;
            font-size: 8.5pt;
        }

        .paraf-hierarki-title {
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
            font-size: 8pt;
            letter-spacing: 0.3px;
        }

        table.tbl-paraf {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }

        table.tbl-paraf th,
        table.tbl-paraf td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }

        table.tbl-paraf th {
            background: #f3f4f6;
            font-weight: bold;
            text-align: left;
        }

        .ttd-box {
            width: 300px;
            text-align: left;
            font-size: 10pt;
        }

        .qr-tte-wrap {
            margin: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qr-box {
            padding: 3px;
            border: 1px solid #000;
            background: #fff;
            display: inline-block;
            line-height: 0;
        }

        .qr-meta {
            font-size: 7.5pt;
            line-height: 1.3;
        }

        /* Redaksi BSrE & Footer Jejak Audit Cetak */
        .bottom-audit-wrap {
            margin-top: 14px;
        }

        .bsre-note {
            font-size: 8pt;
            font-style: italic;
            color: #000;
            margin-bottom: 5px;
        }

        .print-footer {
            padding-top: 6px;
            border-top: 1px dashed #64748b;
            font-size: 7.5pt;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .no-print-bar {
            width: 8.5in;
            margin: 0 auto 14px auto;
            background: #1e293b;
            color: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }

        .btn-print {
            padding: 8px 16px;
            background: #059669;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .sheet {
                width: 100%;
                min-height: 13.1in;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
@php
    // Helper terbilang angka aman tanpa bergantung pada ekstensi PHP intl
    $terbilangHari = function (int $angka): string {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($angka < 12) return $satuan[$angka] ?? (string) $angka;
        if ($angka < 20) return ($satuan[$angka - 10] ?? '') . ' belas';
        if ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;
            return trim(($satuan[$puluh] ?? '') . ' puluh ' . ($satuan[$sisa] ?? ''));
        }
        return (string) $angka;
    };

    $pesertaList = $sppd->peserta ?? collect();
    $jumlahPeserta = $pesertaList->count();
    $isBerkelompok = $jumlahPeserta > 1;
    $pelaksanaTunggal = $pesertaList->first();
    $pegawaiTunggal = optional($pelaksanaTunggal)->pegawai;

    $pangkatTunggal = '-';
    if ($pegawaiTunggal && method_exists($pegawaiTunggal, 'riwayatPangkat')) {
        $pangkatAktif = $pegawaiTunggal->riwayatPangkat()->where('is_aktif', true)->with('golongan')->first();
        $pangkatTunggal = optional(optional($pangkatAktif)->golongan)->nama_pangkat ?? '-';
    }

    $isLuarDaerah = ($sppd->kategori_tujuan === \App\Models\SuratTugasSppd::KATEGORI_LUAR_DAERAH);
    $isAnggaranOpdLain = ($sppd->kategori_tujuan === \App\Models\SuratTugasSppd::KATEGORI_ANGGARAN_OPD_LAIN)
        || stripos((string) $sppd->sumber_anggaran, 'Anggaran Luar') !== false;
    $jenisSppdText = $isLuarDaerah ? 'PERJALANAN DINAS LUAR DAERAH' : 'PERJALANAN DINAS DALAM DAERAH';
    $hasSppdSheet = !empty($sppd->nomor_sppd);
    $kodeKlasifikasi = $sppd->kode_klasifikasi ?? '000.1.2.3';

    // Muat relasi approval & step berjenjang (Kabid -> Sekretaris -> Kepala Badan)
    $apr = $sppd->approvalDokumen;
    $steps = $apr ? $apr->steps()->with('approver')->orderBy('step_order')->get() : collect();

    $isSigned = $apr && $apr->status === 'DISETUJUI' && !empty($apr->qr_token);
    $verifyUrl = $isSigned ? route('approval.verify-qr', $apr->qr_token) : null;

    // Cari step Kepala Badan (penandatangan akhir)
    $stepKaban = $steps->first(function ($s) {
        return stripos((string) $s->peran_label, 'Kepala Badan') !== false || $s->tipe_aksi === 'TTD_FINAL';
    });

    $finalSigner = ($isSigned && $apr->finalSigner)
        ? $apr->finalSigner
        : optional($stepKaban)->approver;

    if (!$finalSigner) {
        $pejabatKaban = \App\Models\PejabatStrukturalBkd::where('kode_posisi', 'KEPALA_BADAN')->with('pegawai')->first();
        $finalSigner = optional($pejabatKaban)->pegawai;
    }

    $signerNama = optional($finalSigner)->nama_lengkap ?? '....................................................';

    $tglFinalSigned = null;
    if ($isSigned && !empty($apr->final_signed_at)) {
        $tglFinalSigned = \Carbon\Carbon::parse($apr->final_signed_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA';
    } elseif ($stepKaban && $stepKaban->status === 'APPROVED' && !empty($stepKaban->acted_at)) {
        $tglFinalSigned = \Carbon\Carbon::parse($stepKaban->acted_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA';
    }

    // Identitas Pencetak & Waktu Cetak WITA
    $userCetak = auth()->user();
    $namaPencetak = optional(optional($userCetak)->pegawai)->nama_lengkap
        ?? ($userCetak->name ?? $userCetak->username ?? 'Sistem');
    $waktuCetak = now()->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i') . ' WITA';

    $tglBerangkat = \Carbon\Carbon::parse($sppd->tgl_berangkat);
    $tglKembali = \Carbon\Carbon::parse($sppd->tgl_kembali);
    $durasiHari = (int) ($sppd->durasi_hari ?: ($tglBerangkat->diffInDays($tglKembali) + 1));
@endphp

    {{-- Toolbar Pratinjau Cetak --}}
    <div class="no-print-bar">
        <div>
            <strong>Format Legal Portrait (8,5" &times; 14") — Arial</strong> &bull;
            Mode: <span>{{ $isBerkelompok ? "Berkelompok ({$jumlahPeserta} Pelaksana)" : 'Sendiri (1 Pelaksana)' }}</span> &bull;
            <span>{{ $hasSppdSheet ? 'SPT + SPPD BKD' : ($isAnggaranOpdLain ? 'Surat Tugas (Anggaran OPD Lain)' : 'Hanya Surat Perintah Tugas (SPT)') }}</span>
        </div>
        <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF (Legal)</button>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 1: SURAT PERINTAH TUGAS (SPT)                                 --}}
    {{-- ===================================================================== --}}
    <div class="sheet">
        <div>
            <div class="kop">
                <img src="{{ asset('images/logo-kota-mataram.png') }}" alt="Logo Kota Mataram" class="kop-logo">
                <div class="kop-text">
                    <h3>PEMERINTAH KOTA MATARAM</h3>
                    <h2>BADAN KEUANGAN DAERAH</h2>
                    <p>Jalan HOS Cokroaminoto No.1 Mataram Barat, Kec. Selaparang, Kota Mataram, Nusa Tenggara Barat</p>
                </div>
            </div>

            <div class="judul">
                <u>SURAT PERINTAH TUGAS</u>
                <div class="nomor">Nomor : {{ $sppd->nomor_st }}</div>
            </div>

            <table class="struktur-spt">
                <tbody>
                    <tr>
                        <td class="kolom-label">Dasar</td>
                        <td class="kolom-titik">:</td>
                        <td>
                            @if($isAnggaranOpdLain)
                                1. {{ filled($sppd->dasar_surat_opd_lain) ? $sppd->dasar_surat_opd_lain : ('Surat Permintaan / Undangan dari ' . ($sppd->instansi_pemberi_anggaran ?? 'OPD / Instansi Penyelenggara')) }};<br>
                                2. Kepentingan Dinas pada Badan Keuangan Daerah Kota Mataram.
                            @else
                                1. Dokumen Pelaksanaan Anggaran (DPA) Badan Keuangan Daerah Kota Mataram Tahun Anggaran {{ $tglBerangkat->format('Y') }};<br>
                                2. Kepentingan Dinas pada Badan Keuangan Daerah Kota Mataram ({{ $sppd->kategori_label }}).
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align:center; font-weight:bold; padding: 8px 0 6px 0; letter-spacing: 1px;">
                            MEMERINTAHKAN :
                        </td>
                    </tr>
                    <tr>
                        <td class="kolom-label">Kepada</td>
                        <td class="kolom-titik">:</td>
                        <td>
                            @if(!$isBerkelompok && $pegawaiTunggal)
                                <table class="biodata-tunggal">
                                    <tr>
                                        <td style="width:145px;">Nama</td>
                                        <td style="width:12px;">:</td>
                                        <td><strong>{{ $pegawaiTunggal->nama_lengkap }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td>NIP / Nomor Induk</td>
                                        <td>:</td>
                                        <td>{{ $pegawaiTunggal->nomor_induk ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td>Pangkat / Golongan</td>
                                        <td>:</td>
                                        <td>{{ $pangkatTunggal }}</td>
                                    </tr>
                                    <tr>
                                        <td>Jabatan</td>
                                        <td>:</td>
                                        <td>{{ optional($pegawaiTunggal->jabatanAktif)->nama_jabatan ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td>Unit Kerja</td>
                                        <td>:</td>
                                        <td>{{ optional($pegawaiTunggal->unitKerjaAktif)->nama_unit ?? 'Badan Keuangan Daerah Kota Mataram' }}</td>
                                    </tr>
                                </table>
                            @else
                                <table class="peserta-kelompok">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">No</th>
                                            <th>Nama / NIP</th>
                                            <th>Jabatan</th>
                                            <th style="width:105px;">Peran Tim</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pesertaList as $idx => $p)
                                            <tr>
                                                <td style="text-align:center;">{{ $idx + 1 }}</td>
                                                <td>
                                                    <strong>{{ optional($p->pegawai)->nama_lengkap ?? '-' }}</strong><br>
                                                    <span style="font-size:8.5pt;">NIP. {{ optional($p->pegawai)->nomor_induk ?? '-' }}</span>
                                                </td>
                                                <td>{{ optional(optional($p->pegawai)->jabatanAktif)->nama_jabatan ?? '-' }}</td>
                                                <td style="text-align:center;">{{ $p->peran_label }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="kolom-label">Untuk</td>
                        <td class="kolom-titik">:</td>
                        <td>
                            <table class="biodata-tunggal">
                                <tr>
                                    <td style="width:145px;">Maksud Tugas</td>
                                    <td style="width:12px;">:</td>
                                    <td>{{ $sppd->maksud_perjalanan }}</td>
                                </tr>
                                <tr>
                                    <td>Tempat Tujuan</td>
                                    <td>:</td>
                                    <td><strong>{{ $sppd->lokasi_tujuan }}</strong> ({{ $sppd->kategori_label }})</td>
                                </tr>
                                <tr>
                                    <td>Lamanya Tugas</td>
                                    <td>:</td>
                                    <td>{{ $durasiHari }} ({{ $terbilangHari($durasiHari) }}) hari, tanggal {{ $tglBerangkat->translatedFormat('d F Y') }} s.d. {{ $tglKembali->translatedFormat('d F Y') }}</td>
                                </tr>
                                <tr>
                                    <td>Beban Anggaran</td>
                                    <td>:</td>
                                    <td>{{ $sppd->sumber_anggaran }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

            <p style="margin-top:8px; text-align:justify;">
                Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan menyampaikan laporan tertulis setelah selesai melaksanakan tugas.
            </p>

            {{-- Blok Paraf Hierarki (Kabid -> Sekretaris) & Tanda Tangan Kepala Badan --}}
            <div class="sign-section">
                <div class="paraf-hierarki-box">
                    <div class="paraf-hierarki-title">Paraf Hierarki &amp; Verifikasi Berjenjang</div>
                    <table class="tbl-paraf">
                        <thead>
                            <tr>
                                <th>Jabatan</th>
                                <th>Pejabat</th>
                                <th style="width:92px;">Status / Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($steps as $st)
                                @php
                                    $ts = !empty($st->acted_at)
                                        ? \Carbon\Carbon::parse($st->acted_at)->timezone('Asia/Makassar')->format('d/m/Y H:i')
                                        : null;
                                @endphp
                                <tr>
                                    <td>{{ $st->peran_label }}</td>
                                    <td>{{ optional($st->approver)->nama_lengkap ?? '-' }}</td>
                                    <td>
                                        @if($st->status === 'APPROVED')
                                            <strong>{{ $st->tipe_aksi === 'TTD_FINAL' ? 'TTE Sah' : 'Diparaf' }}</strong><br>
                                            <span>{{ $ts }}</span>
                                        @elseif($st->status === 'SKIPPED')
                                            <em>Dilewati</em>
                                        @else
                                            <em>Menunggu</em>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align:center; font-style:italic;">Belum ada riwayat paraf hierarki</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ttd-box">
                    <div>Ditetapkan di : Mataram</div>
                    <div style="margin-bottom:8px;">Pada tanggal : {{ $tglBerangkat->translatedFormat('d F Y') }}</div>

                    <div style="font-weight:bold;">Kepala Badan Keuangan Daerah</div>
                    <div style="font-weight:bold;">Kota Mataram,</div>

                    @if($isSigned)
                        <div class="qr-tte-wrap">
                            <div id="qr-spt-legal" class="qr-box"></div>
                            <div class="qr-meta">
                                <strong>TTE SAH TERVERIFIKASI</strong><br>
                                Tiket: {{ $apr->nomor_tiket }}<br>
                                @if($tglFinalSigned)
                                    Tgl: {{ $tglFinalSigned }}
                                @endif
                            </div>
                        </div>
                    @else
                        <div style="height:68px; display:flex; align-items:center; font-style:italic; font-size:8.5pt; color:#64748b;">
                            [Menunggu TTE Kepala Badan Keuangan Daerah]
                        </div>
                    @endif

                    <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                </div>
            </div>
        </div>

        {{-- Redaksi BSrE BSSN + Footer Jejak Audit Cetak --}}
        <div class="bottom-audit-wrap">
            @if($isSigned)
                <div class="bsre-note">
                    Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.
                </div>
            @endif
            <div class="print-footer">
                <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>{{ $waktuCetak }}</strong></span>
                <span>Dicetak oleh: <strong>{{ $namaPencetak }}</strong></span>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 2: LEMBAR SURAT PERJALANAN DINAS (SPPD) - KHUSUS OPSI 2       --}}
    {{-- ===================================================================== --}}
    @if($hasSppdSheet)
    <div class="sheet page-break">
        <div>
            <div class="kop">
                <img src="{{ asset('images/logo-kota-mataram.png') }}" alt="Logo Kota Mataram" class="kop-logo">
                <div class="kop-text">
                    <h3>PEMERINTAH KOTA MATARAM</h3>
                    <h2>BADAN KEUANGAN DAERAH</h2>
                    <p>Jalan HOS Cokroaminoto No.1 Mataram Barat, Kec. Selaparang, Kota Mataram, Nusa Tenggara Barat</p>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; font-size:9pt; margin-bottom:6px;">
                <table style="border-collapse:collapse;">
                    <tr><td style="width:85px;">Lembar ke</td><td>: I (Satu)</td></tr>
                    <tr><td>Kode No.</td><td>: {{ $kodeKlasifikasi }} ({{ $isLuarDaerah ? 'LD' : 'DD' }})</td></tr>
                    <tr><td>Nomor SPPD</td><td>: <strong>{{ $sppd->nomor_sppd }}</strong></td></tr>
                </table>
            </div>

            <div class="judul" style="margin-bottom:10px;">
                <u>SURAT PERJALANAN DINAS (SPPD)</u>
                <div class="nomor" style="font-size:9.5pt; font-weight:bold;">{{ $jenisSppdText }}</div>
            </div>

            <table class="sppd-box">
                <tr>
                    <td style="width:28px; text-align:center;">1.</td>
                    <td style="width:235px;">Pejabat Pembuat Komitmen / Pengguna Anggaran</td>
                    <td colspan="2">Kepala Badan Keuangan Daerah Kota Mataram</td>
                </tr>
                <tr>
                    <td style="text-align:center;">2.</td>
                    <td>Nama / NIP Pegawai yang melaksanakan perjalanan dinas</td>
                    <td colspan="2">
                        @if(!$isBerkelompok && $pegawaiTunggal)
                            <strong>{{ $pegawaiTunggal->nama_lengkap }}</strong><br>
                            NIP. {{ $pegawaiTunggal->nomor_induk ?? '-' }}
                        @else
                            <strong>{{ optional($pegawaiTunggal)->nama_lengkap ?? '-' }}</strong> (Ketua Tim / Koordinator)<br>
                            NIP. {{ optional($pegawaiTunggal)->nomor_induk ?? '-' }} &mdash; <em>beserta {{ max(0, $jumlahPeserta - 1) }} orang pengikut (lihat butir 8)</em>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;">3.</td>
                    <td>
                        a. Pangkat dan Golongan<br>
                        b. Jabatan / Instansi<br>
                        c. Tingkat Biaya Perjalanan Dinas
                    </td>
                    <td colspan="2">
                        a. {{ $pangkatTunggal }}<br>
                        b. {{ optional(optional($pegawaiTunggal)->jabatanAktif)->nama_jabatan ?? '-' }} / BKD Kota Mataram<br>
                        c. {{ $sppd->kategori_label }}
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;">4.</td>
                    <td>Maksud Perjalanan Dinas</td>
                    <td colspan="2">{{ $sppd->maksud_perjalanan }}</td>
                </tr>
                <tr>
                    <td style="text-align:center;">5.</td>
                    <td>Alat angkutan yang dipergunakan</td>
                    <td colspan="2">{{ $isLuarDaerah ? 'Angkutan Umum / Udara / Darat' : 'Kendaraan Dinas / Roda Dua / Roda Empat' }}</td>
                </tr>
                <tr>
                    <td style="text-align:center;">6.</td>
                    <td>
                        a. Tempat berangkat<br>
                        b. Tempat tujuan
                    </td>
                    <td colspan="2">
                        a. Kota Mataram<br>
                        b. <strong>{{ $sppd->lokasi_tujuan }}</strong>
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;">7.</td>
                    <td>
                        a. Lamanya Perjalanan Dinas<br>
                        b. Tanggal berangkat<br>
                        c. Tanggal harus kembali
                    </td>
                    <td colspan="2">
                        a. {{ $durasiHari }} ({{ $terbilangHari($durasiHari) }}) hari<br>
                        b. {{ $tglBerangkat->translatedFormat('d F Y') }}<br>
                        c. {{ $tglKembali->translatedFormat('d F Y') }}
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;">8.</td>
                    <td>Pengikut : &nbsp;&nbsp; Nama / NIP</td>
                    <td style="width:170px;">Jabatan</td>
                    <td>Peran / Keterangan</td>
                </tr>
                @if($isBerkelompok)
                    @foreach($pesertaList->skip(1) as $idx => $pengikut)
                        <tr>
                            <td></td>
                            <td>{{ $loop->iteration }}. {{ optional($pengikut->pegawai)->nama_lengkap ?? '-' }} (NIP. {{ optional($pengikut->pegawai)->nomor_induk ?? '-' }})</td>
                            <td>{{ optional(optional($pengikut->pegawai)->jabatanAktif)->nama_jabatan ?? '-' }}</td>
                            <td>{{ $pengikut->peran_label }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td></td>
                        <td>- (Perjalanan Dinas Sendiri / Tunggal)</td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                @endif
                <tr>
                    <td style="text-align:center;">9.</td>
                    <td>
                        Pembebanan Anggaran :<br>
                        a. Instansi<br>
                        b. Akun / Sumber Dana
                    </td>
                    <td colspan="2">
                        <br>
                        a. Badan Keuangan Daerah Kota Mataram<br>
                        b. {{ $sppd->sumber_anggaran }}
                    </td>
                </tr>
                <tr>
                    <td style="text-align:center;">10.</td>
                    <td>Keterangan lain-lain</td>
                    <td colspan="2">Surat Perintah Tugas Nomor: {{ $sppd->nomor_st }}</td>
                </tr>
            </table>

            {{-- Blok Paraf Hierarki & Tanda Tangan Kepala Badan pada SPPD --}}
            <div class="sign-section">
                <div class="paraf-hierarki-box">
                    <div class="paraf-hierarki-title">Paraf Hierarki &amp; Verifikasi Berjenjang</div>
                    <table class="tbl-paraf">
                        <thead>
                            <tr>
                                <th>Jabatan</th>
                                <th>Pejabat</th>
                                <th style="width:92px;">Status / Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($steps as $st)
                                @php
                                    $ts = !empty($st->acted_at)
                                        ? \Carbon\Carbon::parse($st->acted_at)->timezone('Asia/Makassar')->format('d/m/Y H:i')
                                        : null;
                                @endphp
                                <tr>
                                    <td>{{ $st->peran_label }}</td>
                                    <td>{{ optional($st->approver)->nama_lengkap ?? '-' }}</td>
                                    <td>
                                        @if($st->status === 'APPROVED')
                                            <strong>{{ $st->tipe_aksi === 'TTD_FINAL' ? 'TTE Sah' : 'Diparaf' }}</strong><br>
                                            <span>{{ $ts }}</span>
                                        @elseif($st->status === 'SKIPPED')
                                            <em>Dilewati</em>
                                        @else
                                            <em>Menunggu</em>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="text-align:center; font-style:italic;">Belum ada riwayat paraf hierarki</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ttd-box">
                    <div>Dikeluarkan di : Mataram</div>
                    <div style="margin-bottom:6px;">Pada tanggal : {{ $tglBerangkat->translatedFormat('d F Y') }}</div>

                    <div style="font-weight:bold;">Kepala Badan Keuangan Daerah</div>
                    <div style="font-weight:bold;">Kota Mataram,</div>

                    @if($isSigned)
                        <div class="qr-tte-wrap">
                            <div id="qr-sppd-legal" class="qr-box"></div>
                            <div class="qr-meta">
                                <strong>TTE SAH TERVERIFIKASI</strong><br>
                                Tiket: {{ $apr->nomor_tiket }}<br>
                                @if($tglFinalSigned)
                                    Tgl: {{ $tglFinalSigned }}
                                @endif
                            </div>
                        </div>
                    @else
                        <div style="height:64px; display:flex; align-items:center; font-style:italic; font-size:8.5pt; color:#64748b;">
                            [Menunggu TTE Kepala Badan Keuangan Daerah]
                        </div>
                    @endif

                    <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                </div>
            </div>
        </div>

        {{-- Redaksi BSrE BSSN + Footer Jejak Audit Cetak --}}
        <div class="bottom-audit-wrap">
            @if($isSigned)
                <div class="bsre-note">
                    Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.
                </div>
            @endif
            <div class="print-footer">
                <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>{{ $waktuCetak }}</strong></span>
                <span>Dicetak oleh: <strong>{{ $namaPencetak }}</strong></span>
            </div>
        </div>
    </div>
    @endif

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @if($isSigned)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const verifyUrl = @json($verifyUrl);
            ['qr-spt-legal', 'qr-sppd-legal'].forEach(function (elId) {
                const container = document.getElementById(elId);
                if (container && typeof QRCode !== 'undefined') {
                    new QRCode(container, {
                        text: verifyUrl,
                        width: 68,
                        height: 68,
                        colorDark: '#000000',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            });
        });
    </script>
    @endif
</body>
</html>