<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Cuti / Izin - {{ $cuti->pegawai->nama_lengkap }}</title>
    <style>
        @page {
            size: 8.5in 14in; /* Legal Portrait (216mm x 356mm) */
            margin: 10mm 14mm 14mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            color: #000;
            margin: 0;
            padding: 16px;
            line-height: 1.32;
            background: #f1f5f9;
        }

        .sheet {
            width: 8.5in;
            min-height: 13.3in;
            margin: 0 auto;
            background: #fff;
            padding: 10mm 14mm 14mm 14mm;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }

        .kop h3 {
            margin: 0;
            font-size: 12.5pt;
            font-weight: bold;
        }

        .kop h2 {
            margin: 2px 0;
            font-size: 14.5pt;
            font-weight: bold;
        }

        .kop p {
            margin: 1px 0 0 0;
            font-size: 9pt;
        }

        .judul {
            text-align: center;
            margin-bottom: 10px;
        }

        .judul u {
            font-weight: bold;
            font-size: 12pt;
            letter-spacing: 0.5px;
        }

        table.form-cuti {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 10pt;
        }

        table.form-cuti th,
        table.form-cuti td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: top;
        }

        table.form-cuti th {
            background: #f3f4f6;
            text-align: left;
            font-weight: bold;
        }

        .check-box {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 1px solid #000;
            text-align: center;
            line-height: 12px;
            font-weight: bold;
            font-size: 9pt;
            margin-right: 4px;
        }

        .qr-tte-wrap {
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qr-box {
            padding: 3px;
            border: 1px solid #000;
            background: #fff;
            display: inline-block;
            line-height: 0;
        }

        .qr-meta {
            font-family: 'Courier New', Courier, monospace;
            font-size: 7.5pt;
            line-height: 1.25;
            text-align: left;
        }

        .print-footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px dashed #64748b;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .no-print-bar {
            width: 8.5in;
            margin: 0 auto 12px auto;
            background: #1e293b;
            color: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: sans-serif;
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
    $pegawai = $cuti->pegawai;
    $pangkatAktif = optional(optional($pegawai->riwayatPangkat->where('is_aktif', true)->first())->golongan)->nama_pangkat ?? '-';
    $jabatanPegawai = optional($pegawai->jabatanAktif)->nama_jabatan ?? '-';
    $unitKerjaPegawai = optional($pegawai->unitKerjaAktif)->nama_unit ?? 'Badan Keuangan Daerah Kota Mataram';

    $apr = $cuti->approvalDokumen;
    $isSigned = $apr && $apr->status === 'DISETUJUI' && $apr->qr_token;
    $verifyUrl = $isSigned ? route('approval.verify-qr', $apr->qr_token) : null;

    // Ambil step paraf terakhir sebelum TTD Final (Atasan Langsung / Eselon IV / Eselon III)
    $approvedParafSteps = $apr ? $apr->steps->where('status', 'APPROVED')->where('tipe_aksi', 'PARAF') : collect();
    $lastParafStep = $approvedParafSteps->last();
    $atasanParaf = $lastParafStep ? $lastParafStep->approver : $cuti->atasan;

    // Pejabat Penandatangan Akhir
    $finalSigner = $isSigned ? $apr->finalSigner : null;
    $signerNama = optional($finalSigner)->nama_lengkap ?? '....................................................';
    $signerNip = optional($finalSigner)->nomor_induk ?? '........................................';
    $prefixAtasNama = $isSigned ? ($apr->prefix_atas_nama ?? null) : null;
    $jabatanAkhir = !empty($prefixAtasNama)
        ? 'Sekretaris Badan Keuangan Daerah,'
        : 'Kepala Badan Keuangan Daerah Kota Mataram,';

    // Identitas Pencetak & Waktu Cetak WITA
    $userCetak = auth()->user();
    $namaPencetak = optional($userCetak->pegawai)->nama_lengkap ?? ($userCetak->name ?? $userCetak->username ?? 'Sistem');
    $nipPencetak = optional($userCetak->pegawai)->nomor_induk ?? ($userCetak->username ?? '-');
    $waktuCetak = now()->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i') . ' WITA';
@endphp

    <div class="no-print-bar">
        <div>
            <strong>Format Legal Portrait (8,5" × 14")</strong> — Formulir Permintaan &amp; Pemberian Cuti / Izin ASN
        </div>
        <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF (Legal)</button>
    </div>

    <div class="sheet">
        <div>
            <div class="kop">
                <h3>PEMERINTAH KOTA MATARAM</h3>
                <h2>BADAN KEUANGAN DAERAH</h2>
                <p>Jalan HOS Cokroaminoto No.1 Mataram Barat, Kec. Selaparang, Kota Mataram, Nusa Tenggara Barat</p>
            </div>

            <div style="text-align:right; font-size:10pt; margin-bottom:6px;">
                Mataram, {{ $cuti->tgl_mulai->translatedFormat('d F Y') }}
            </div>

            <div class="judul">
                <u>FORMULIR PERMINTAAN DAN PEMBERIAN CUTI / IZIN</u>
                <div style="font-size:10pt; margin-top:2px;">
                    Nomor Surat : <strong>{{ $cuti->nomor_surat ?? ($apr->nomor_tiket ?? '-') }}</strong>
                </div>
            </div>

            {{-- I. DATA PEGAWAI --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="4">I. DATA PEGAWAI</th>
                </tr>
                <tr>
                    <td style="width:120px;">Nama</td>
                    <td style="width:240px;"><strong>{{ $pegawai->nama_lengkap }}</strong></td>
                    <td style="width:115px;">NIP / Nomor Induk</td>
                    <td>{{ $pegawai->nomor_induk ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Jabatan</td>
                    <td>{{ $jabatanPegawai }}</td>
                    <td>Pangkat / Gol.</td>
                    <td>{{ $pangkatAktif }}</td>
                </tr>
                <tr>
                    <td>Unit Kerja</td>
                    <td colspan="3">{{ $unitKerjaPegawai }} — Badan Keuangan Daerah Kota Mataram</td>
                </tr>
            </table>

            {{-- II. JENIS CUTI YANG DIAMBIL --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="4">II. JENIS CUTI / IZIN YANG DIAMBIL</th>
                </tr>
                <tr>
                    <td style="width:25%;">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Cuti_Tahunan' ? '✓' : ' ' }}</span> 1. Cuti Tahunan
                    </td>
                    <td style="width:25%;">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Cuti_Besar' ? '✓' : ' ' }}</span> 2. Cuti Besar
                    </td>
                    <td style="width:25%;">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Cuti_Sakit' ? '✓' : ' ' }}</span> 3. Cuti Sakit
                    </td>
                    <td style="width:25%;">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Cuti_Melahirkan' ? '✓' : ' ' }}</span> 4. Cuti Melahirkan
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Cuti_Alasan_Penting' ? '✓' : ' ' }}</span> 5. Cuti Karena Alasan Penting
                    </td>
                    <td colspan="2">
                        <span class="check-box">{{ $cuti->jenis_cuti_izin === 'Izin_Kontrak' ? '✓' : ' ' }}</span> 6. Izin Kontrak (Non-ASN / PPPK Paruh Waktu)
                    </td>
                </tr>
            </table>

            {{-- III. ALASAN CUTI --}}
            <table class="form-cuti">
                <tr>
                    <th>III. ALASAN CUTI / IZIN</th>
                </tr>
                <tr>
                    <td style="min-height:44px;">{{ $cuti->alasan }}</td>
                </tr>
            </table>

            {{-- IV. LAMANYA CUTI --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="6">IV. LAMANYA CUTI / IZIN</th>
                </tr>
                <tr>
                    <td style="width:70px;">Selama</td>
                    <td style="width:120px;"><strong>{{ $cuti->jumlah_hari_kerja }} Hari Kerja</strong></td>
                    <td style="width:95px;">Mulai tanggal</td>
                    <td style="width:140px;">{{ $cuti->tgl_mulai->translatedFormat('d F Y') }}</td>
                    <td style="width:35px; text-align:center;">s.d.</td>
                    <td>{{ $cuti->tgl_selesai->translatedFormat('d F Y') }}</td>
                </tr>
            </table>

            {{-- V. ALAMAT SELAMA MENJALANKAN CUTI & PEMOHON --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="2">V. ALAMAT SELAMA MENJALANKAN CUTI</th>
                </tr>
                <tr>
                    <td style="width:55%;">
                        <div>{{ $cuti->alamat_selama_cuti ?: ($pegawai->alamat_domisili ?? 'Kota Mataram') }}</div>
                        <div style="margin-top:8px;">No. Telepon / HP : {{ $pegawai->no_hp ?? '-' }}</div>
                    </td>
                    <td style="text-align:center;">
                        <div>Hormat saya,</div>
                        <div style="height:44px;"></div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ $pegawai->nama_lengkap }}</div>
                        <div>NIP. {{ $pegawai->nomor_induk ?? '-' }}</div>
                    </td>
                </tr>
            </table>

            {{-- VI. PERTIMBANGAN ATASAN LANGSUNG (PARAF BERJENJANG) --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="4">VI. PERTIMBANGAN ATASAN LANGSUNG (VERIFIKASI &amp; PARAF BERJENJANG)</th>
                </tr>
                <tr>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box">{{ in_array($cuti->status_approval, ['Disetujui_Atasan', 'Disetujui_Kaban']) ? '✓' : ' ' }}</span> DISETUJUI
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box"> </span> PERUBAHAN
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box"> </span> DITANGGUHKAN
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box">{{ $cuti->status_approval === 'Ditolak' ? '✓' : ' ' }}</span> TIDAK DISETUJUI
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="width:55%;">
                        <strong>Riwayat Paraf Elektronik:</strong>
                        @if($approvedParafSteps->isNotEmpty())
                            <ul style="margin:4px 0 0 16px; padding:0; font-size:9pt;">
                                @foreach($approvedParafSteps as $st)
                                    <li>
                                        {{ $st->nama_peran }}: <strong>{{ optional($st->approver)->nama_lengkap }}</strong>
                                        ({{ optional($st->acted_at)->format('d/m/Y H:i') }})
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div style="font-size:9pt; color:#475569; margin-top:4px;">
                                {{ $cuti->status_approval === 'Ditolak' ? 'Alasan Penolakan: ' . $cuti->catatan_penolakan : 'Menunggu paraf atasan langsung pada Pusat Approval.' }}
                            </div>
                        @endif
                    </td>
                    <td colspan="2" style="text-align:center;">
                        <div>{{ optional(optional($atasanParaf)->jabatanAktif)->nama_jabatan ?? 'Atasan Langsung,' }}</div>
                        <div style="height:38px; display:flex; align-items:center; justify-content:center; font-size:8.5pt; color:#047857;">
                            {{ $lastParafStep ? '[✓ Diparaf Elektronik]' : '' }}
                        </div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ optional($atasanParaf)->nama_lengkap ?? '........................................' }}</div>
                        <div>NIP. {{ optional($atasanParaf)->nomor_induk ?? '........................................' }}</div>
                    </td>
                </tr>
            </table>

            {{-- VII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="4">VII. KEPUTUSAN PEJABAT YANG BERWENANG MEMBERIKAN CUTI</th>
                </tr>
                <tr>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box">{{ $cuti->status_approval === 'Disetujui_Kaban' ? '✓' : ' ' }}</span> DISETUJUI
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box"> </span> PERUBAHAN
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box"> </span> DITANGGUHKAN
                    </td>
                    <td style="width:25%; text-align:center;">
                        <span class="check-box">{{ $cuti->status_approval === 'Ditolak' ? '✓' : ' ' }}</span> TIDAK DISETUJUI
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="width:50%;">
                        @if($cuti->status_approval === 'Ditolak' && $cuti->catatan_penolakan)
                            <strong>Catatan Penolakan:</strong><br>{{ $cuti->catatan_penolakan }}
                        @else
                            <strong>Keterangan:</strong><br>
                            Surat Izin Cuti ini sah dan terintegrasi dengan Rekap Presensi Bulanan BKD Kota Mataram.
                        @endif
                    </td>
                    <td colspan="2" style="text-align:left; padding-left:14px;">
                        @if($prefixAtasNama)
                            <div style="font-weight:bold;">{{ $prefixAtasNama }}</div>
                        @endif
                        <div style="font-weight:bold;">{{ $jabatanAkhir }}</div>

                        @if($isSigned)
                            <div class="qr-tte-wrap">
                                <div id="qr-cuti-legal" class="qr-box"></div>
                                <div class="qr-meta">
                                    <strong>TTE SAH TERVERIFIKASI</strong><br>
                                    Tiket: {{ $apr->nomor_tiket }}<br>
                                    Tgl: {{ optional($apr->final_signed_at)->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        @else
                            <div style="height:54px; display:flex; align-items:center; font-style:italic; font-size:8.5pt; color:#64748b;">
                                [Menunggu Tanda Tangan Elektronik Pusat Approval]
                            </div>
                        @endif

                        <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                        <div>NIP. {{ $signerNip }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Footer Jejak Audit Cetak --}}
        <div class="print-footer">
            <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>{{ $waktuCetak }}</strong></span>
            <span>Dicetak oleh: <strong>{{ $namaPencetak }}</strong> (NIP/ID: {{ $nipPencetak }})</span>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @if($isSigned)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('qr-cuti-legal');
            if (container && typeof QRCode !== 'undefined') {
                new QRCode(container, {
                    text: @json($verifyUrl),
                    width: 64,
                    height: 64,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });
    </script>
    @endif
</body>
</html>