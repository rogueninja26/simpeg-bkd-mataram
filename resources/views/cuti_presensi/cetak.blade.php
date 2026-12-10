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
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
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

        /* Kop Surat Resmi dengan Logo Kota Mataram */
        .kop {
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 10px;
            position: relative;
        }

        .kop-logo {
            width: 62px;
            height: auto;
            margin-right: 14px;
            flex-shrink: 0;
        }

        .kop-text {
            text-align: center;
            flex: 1;
            padding-right: 62px; /* Penyeimbang lebar logo agar teks tepat di tengah kertas */
        }

        .kop-text h3 {
            margin: 0;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }

        .kop-text h2 {
            margin: 2px 0;
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.6px;
        }

        .kop-text p {
            margin: 1px 0 0 0;
            font-size: 8.5pt;
        }

        .judul {
            text-align: center;
            margin-bottom: 10px;
        }

        .judul u {
            font-weight: bold;
            font-size: 11.5pt;
            letter-spacing: 0.4px;
        }

        table.form-cuti {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 9.5pt;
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
            font-size: 8.5pt;
            margin-right: 4px;
        }

        .tte-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            margin: 4px 0;
        }

        .qr-box {
            padding: 3px;
            border: 1px solid #000;
            background: #fff;
            display: inline-block;
            line-height: 0;
        }

        .tte-caption {
            font-size: 7.5pt;
            color: #334155;
            line-height: 1.2;
        }

        .tte-timestamp {
            font-size: 8pt;
            color: #1e293b;
            margin-top: 6px;
        }

        .footer-wrapper {
            margin-top: 12px;
        }

        .bsre-above-line {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            font-style: italic;
            color: #000;
            margin-bottom: 4px;
        }

        .print-footer {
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
            font-family: Arial, Helvetica, sans-serif;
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

    // URL validitas dokumen yang dituju saat QR Code di-scan
    $qrValidityUrl = ($apr && $apr->qr_token)
        ? route('approval.verify-qr', $apr->qr_token)
        : null;

    // Step paraf terakhir sebelum TTD Final (Atasan Langsung / Eselon IV / Eselon III)
    $approvedParafSteps = $apr ? $apr->steps->where('status', 'APPROVED')->where('tipe_aksi', 'PARAF') : collect();
    $lastParafStep = $approvedParafSteps->last();
    $atasanParaf = $lastParafStep ? $lastParafStep->approver : $cuti->atasan;

    // Pejabat Penandatangan Akhir & Timestamp TTE
    $finalSigner = $isSigned ? $apr->finalSigner : null;
    $signerNama = optional($finalSigner)->nama_lengkap ?? '....................................................';
    $prefixAtasNama = $isSigned ? ($apr->prefix_atas_nama ?? null) : null;
    $jabatanAkhir = !empty($prefixAtasNama)
        ? 'Sekretaris Badan Keuangan Daerah,'
        : 'Kepala Badan Keuangan Daerah Kota Mataram,';
    $waktuTandaTangan = ($isSigned && $apr->final_signed_at)
        ? Carbon\Carbon::parse($apr->final_signed_at)->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i:s') . ' WITA'
        : null;

    // Identitas Pencetak & Waktu Cetak WITA
    $userCetak = auth()->user();
    $namaPencetak = optional($userCetak->pegawai)->nama_lengkap ?? ($userCetak->name ?? $userCetak->username ?? 'Sistem');
    $nipPencetak = optional($userCetak->pegawai)->nomor_induk ?? ($userCetak->username ?? '-');
    $waktuCetak = now()->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i') . ' WITA';
@endphp

    <div class="no-print-bar">
        <div>
            <strong>Format Legal Portrait (8,5" &times; 14")</strong> — Formulir Permintaan &amp; Pemberian Cuti / Izin ASN
        </div>
        <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF (Legal)</button>
    </div>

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
                <u>FORMULIR PERMINTAAN DAN PEMBERIAN CUTI / IZIN</u>
                <div style="font-size:9.5pt; margin-top:2px;">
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
                    <td style="width:125px;">
                        <strong>
                            {{ $cuti->jumlah_hari_kerja }}
                            {{ in_array($cuti->jenis_cuti_izin, ['Cuti_Tahunan', 'Izin_Kontrak'], true) ? 'Hari Kerja' : 'Hari Kalender' }}
                        </strong>
                    </td>
                    <td style="width:95px;">Mulai tanggal</td>
                    <td style="width:140px;">{{ $cuti->tgl_mulai->translatedFormat('d F Y') }}</td>
                    <td style="width:35px; text-align:center;">s.d.</td>
                    <td>{{ $cuti->tgl_selesai->translatedFormat('d F Y') }}</td>
                </tr>
            </table>

            {{-- V. ALAMAT SELAMA MENJALANKAN CUTI & TTE PEMOHON --}}
            <table class="form-cuti">
                <tr>
                    <th colspan="2">V. ALAMAT SELAMA MENJALANKAN CUTI</th>
                </tr>
                <tr>
                    <td style="width:55%;">
                        <div>{{ filled($cuti->alamat_selama_cuti) ? $cuti->alamat_selama_cuti : ($pegawai->alamat_domisili ?? 'Kota Mataram') }}</div>
                        <div style="margin-top:8px;">No. Telepon / HP : {{ $pegawai->no_hp ?? '-' }}</div>
                    </td>
                    <td style="text-align:center;">
                        <div>Hormat saya,</div>
                        <div class="tte-block">
                            @if($qrValidityUrl)
                                <div id="qr-pemohon-legal" class="qr-box"></div>
                                <div class="tte-caption">Scan QR untuk validitas dokumen</div>
                            @else
                                <div style="height:44px;"></div>
                            @endif
                        </div>
                        <div style="font-weight:bold; text-decoration:underline;">{{ $pegawai->nama_lengkap }}</div>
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
                            <ul style="margin:4px 0 0 16px; padding:0; font-size:8.5pt;">
                                @foreach($approvedParafSteps as $st)
                                    @php
                                        $stTime = $st->acted_at
                                            ? Carbon\Carbon::parse($st->acted_at)->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i:s') . ' WITA'
                                            : '-';
                                    @endphp
                                    <li>
                                        {{ $st->peran_label ?? $st->nama_peran }}: <strong>{{ optional($st->approver)->nama_lengkap }}</strong><br>
                                        <span style="color:#334155;">Diparaf pada: {{ $stTime }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div style="font-size:8.5pt; color:#475569; margin-top:4px;">
                                {{ $cuti->status_approval === 'Ditolak' ? 'Alasan Penolakan: ' . $cuti->catatan_penolakan : 'Menunggu paraf atasan langsung pada Pusat Approval.' }}
                            </div>
                        @endif
                    </td>
                    <td colspan="2" style="text-align:center;">
                        <div>{{ optional(optional($atasanParaf)->jabatanAktif)->nama_jabatan ?? 'Atasan Langsung,' }}</div>
                        @if($lastParafStep && $qrValidityUrl)
                            <div class="tte-block">
                                <div id="qr-paraf-legal" class="qr-box"></div>
                                <div class="tte-caption">Diparaf Elektronik — Scan QR Validitas</div>
                            </div>
                        @else
                            <div style="height:44px;"></div>
                        @endif
                        <div style="font-weight:bold; text-decoration:underline;">{{ optional($atasanParaf)->nama_lengkap ?? '........................................' }}</div>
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
                    <td colspan="2" style="width:46%;">
                        @if($cuti->status_approval === 'Ditolak' && $cuti->catatan_penolakan)
                            <strong>Catatan Penolakan:</strong><br>{{ $cuti->catatan_penolakan }}
                        @else
                            <strong>Keterangan:</strong><br>
                            Surat Izin Cuti ini sah dan terintegrasi dengan Rekap Presensi Bulanan BKD Kota Mataram.
                            @if($waktuTandaTangan)
                                <div class="tte-timestamp">Ditandatangani: {{ $waktuTandaTangan }}</div>
                            @endif
                        @endif
                    </td>
                    <td colspan="2" style="text-align:center;">
                        @if($prefixAtasNama)
                            <div style="font-weight:bold;">{{ $prefixAtasNama }}</div>
                        @endif
                        <div style="font-weight:bold;">{{ $jabatanAkhir }}</div>

                        @if($isSigned && $qrValidityUrl)
                            <div class="tte-block">
                                <div id="qr-cuti-legal" class="qr-box"></div>
                                <div class="tte-caption">TTE Sah — Scan QR untuk validitas dokumen</div>
                            </div>
                        @else
                            <div style="height:54px;"></div>
                        @endif

                        <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Redaksi BSrE di atas garis putus-putus & Footer Jejak Audit Cetak --}}
        <div class="footer-wrapper">
            @if($isSigned)
                <div class="bsre-above-line">
                    Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.
                </div>
            @endif
            <div class="print-footer">
                <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>{{ $waktuCetak }}</strong></span>
                <span>Dicetak oleh: <strong>{{ $namaPencetak }}</strong> (NIP/ID: {{ $nipPencetak }})</span>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof QRCode === 'undefined') return;

            const validityUrl = @json($qrValidityUrl);
            if (!validityUrl) return;

            const pemohonContainer = document.getElementById('qr-pemohon-legal');
            if (pemohonContainer) {
                new QRCode(pemohonContainer, {
                    text: validityUrl,
                    width: 56,
                    height: 56,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }

            @if($lastParafStep)
            const parafContainer = document.getElementById('qr-paraf-legal');
            if (parafContainer) {
                new QRCode(parafContainer, {
                    text: validityUrl,
                    width: 56,
                    height: 56,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
            @endif

            @if($isSigned)
            const finalContainer = document.getElementById('qr-cuti-legal');
            if (finalContainer) {
                new QRCode(finalContainer, {
                    text: validityUrl,
                    width: 68,
                    height: 68,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
            @endif
        });
    </script>
</body>
</html>