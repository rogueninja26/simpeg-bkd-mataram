<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak SPT & SPPD - {{ $sppd->nomor_st }}</title>
    <style>
        @page {
            size: 8.5in 14in; /* Legal Portrait (216mm x 356mm) */
            margin: 12mm 15mm 16mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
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
            padding: 12mm 15mm 16mm 15mm;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .page-break {
            page-break-before: always;
        }

        /* Kop Surat Resmi */
        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .kop h3 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .kop h2 {
            margin: 2px 0;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.8px;
        }

        .kop p {
            margin: 1px 0 0 0;
            font-size: 9.5pt;
        }

        .judul {
            text-align: center;
            margin-bottom: 14px;
        }

        .judul u {
            font-weight: bold;
            font-size: 12.5pt;
            letter-spacing: 0.8px;
        }

        .judul .nomor {
            font-size: 11pt;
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
            font-size: 10pt;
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
            font-size: 10pt;
            margin-top: 6px;
        }

        table.sppd-box td {
            border: 1px solid #000;
            padding: 5px 7px;
            vertical-align: top;
        }

        /* Blok Tanda Tangan & QR Code TTE */
        .ttd-wrapper {
            width: 100%;
            margin-top: 14px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            width: 315px;
            text-align: left;
            font-size: 10.5pt;
        }

        .qr-tte-wrap {
            margin: 6px 0;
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
            font-family: 'Courier New', Courier, monospace;
            font-size: 7.5pt;
            line-height: 1.25;
        }

        /* Footer Jejak Audit Cetak */
        .print-footer {
            margin-top: 16px;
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
            margin: 0 auto 14px auto;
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
                min-height: 13in;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
@php
    $pesertaList = $sppd->peserta;
    $jumlahPeserta = $pesertaList->count();
    $isBerkelompok = $jumlahPeserta > 1;
    $pelaksanaTunggal = $pesertaList->first();
    $pegawaiTunggal = optional($pelaksanaTunggal)->pegawai;

    $isLuarDaerah = ($sppd->kategori_tujuan === \App\Models\SuratTugasSppd::KATEGORI_LUAR_DAERAH);
    $jenisSppdText = $isLuarDaerah ? 'PERJALANAN DINAS LUAR DAERAH' : 'PERJALANAN DINAS DALAM DAERAH';

    $apr = $sppd->approvalDokumen;
    $isSigned = $apr && $apr->status === 'DISETUJUI' && $apr->qr_token;
    $verifyUrl = $isSigned ? route('approval.verify-qr', $apr->qr_token) : null;

    $finalSigner = $isSigned ? $apr->finalSigner : null;
    $signerNama = optional($finalSigner)->nama_lengkap ?? '....................................................';
    $signerNip = optional($finalSigner)->nomor_induk ?? '........................................';

    // Penentuan Jabatan Penandatangan (Otomatis a.n. jika Dalam Daerah / Sekretaris)
    $prefixAtasNama = $apr->prefix_atas_nama ?? (!$isLuarDaerah ? 'a.n. Kepala Badan Keuangan Daerah Kota Mataram' : null);
    $jabatanPenandatangan = (!$isLuarDaerah || !empty($apr->prefix_atas_nama))
        ? 'Sekretaris Badan Keuangan Daerah,'
        : 'Kepala Badan Keuangan Daerah Kota Mataram,';

    // Identitas Pencetak & Waktu Cetak WITA
    $userCetak = auth()->user();
    $namaPencetak = optional($userCetak->pegawai)->nama_lengkap ?? ($userCetak->name ?? $userCetak->username ?? 'Sistem');
    $nipPencetak = optional($userCetak->pegawai)->nomor_induk ?? ($userCetak->username ?? '-');
    $waktuCetak = now()->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i') . ' WITA';
@endphp

    {{-- Toolbar Pratinjau Cetak --}}
    <div class="no-print-bar">
        <div>
            <strong>Format Legal Portrait (8,5" × 14")</strong> —
            Mode: <span>{{ $isBerkelompok ? "Berkelompok ({$jumlahPeserta} Pelaksana)" : 'Sendiri (1 Pelaksana)' }}</span> •
            <span>{{ $sppd->kategori_label }}</span>
        </div>
        <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF (Legal)</button>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 1: SURAT PERINTAH TUGAS (SPT)                                 --}}
    {{-- ===================================================================== --}}
    <div class="sheet">
        <div>
            <div class="kop">
                <h3>PEMERINTAH KOTA MATARAM</h3>
                <h2>BADAN KEUANGAN DAERAH</h2>
                <p>Jalan HOS Cokroaminoto No.1 Mataram Barat, Kec. Selaparang, Kota Mataram, Nusa Tenggara Barat</p>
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
                            1. Dokumen Pelaksanaan Anggaran (DPA) Badan Keuangan Daerah Kota Mataram Tahun Anggaran {{ $sppd->tgl_berangkat->format('Y') }};<br>
                            2. Kepentingan Dinas pada Badan Keuangan Daerah Kota Mataram ({{ $sppd->kategori_label }}).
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
                                {{-- FORMAT SENDIRI (1 ORANG): Biodata Lengkap Tanpa Tabel Kolom --}}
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
                                        <td>{{ optional(optional($pegawaiTunggal->riwayatPangkat->where('is_aktif', true)->first())->golongan)->nama_pangkat ?? '-' }}</td>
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
                                {{-- FORMAT BERKELOMPOK (> 1 ORANG): Tabel Daftar Tim Pelaksana --}}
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
                                                    <strong>{{ optional($p->pegawai)->nama_lengkap }}</strong><br>
                                                    <span style="font-size:9pt;">NIP. {{ optional($p->pegawai)->nomor_induk ?? '-' }}</span>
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
                                    <td>{{ $sppd->durasi_hari }} ({{ \Illuminate\Support\Number::spell($sppd->durasi_hari, 'id') }}) hari, tanggal {{ $sppd->tgl_berangkat->translatedFormat('d F Y') }} s.d. {{ $sppd->tgl_kembali->translatedFormat('d F Y') }}</td>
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

            {{-- Blok Tanda Tangan & QR Code TTE --}}
            <div class="ttd-wrapper">
                <div class="ttd-box">
                    <div>Ditetapkan di : Mataram</div>
                    <div style="margin-bottom:8px;">Pada tanggal : {{ $sppd->tgl_berangkat->translatedFormat('d F Y') }}</div>

                    @if($prefixAtasNama)
                        <div style="font-weight:bold;">{{ $prefixAtasNama }}</div>
                    @endif
                    <div style="font-weight:bold;">{{ $jabatanPenandatangan }}</div>

                    @if($isSigned)
                        <div class="qr-tte-wrap">
                            <div id="qr-spt-legal" class="qr-box"></div>
                            <div class="qr-meta">
                                <strong>TTE SAH TERVERIFIKASI</strong><br>
                                Tiket: {{ $apr->nomor_tiket }}<br>
                                Tgl: {{ optional($apr->final_signed_at)->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    @else
                        <div style="height:64px; display:flex; align-items:center; font-style:italic; font-size:9pt; color:#64748b;">
                            [Menunggu Tanda Tangan Elektronik Pusat Approval]
                        </div>
                    @endif

                    <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                    <div>NIP. {{ $signerNip }}</div>
                </div>
            </div>
        </div>

        {{-- Footer Jejak Audit Cetak --}}
        <div class="print-footer">
            <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>{{ $waktuCetak }}</strong></span>
            <span>Dicetak oleh: <strong>{{ $namaPencetak }}</strong> (NIP/ID: {{ $nipPencetak }})</span>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- HALAMAN 2: LEMBAR SURAT PERJALANAN DINAS (SPPD)                       --}}
    {{-- ===================================================================== --}}
    <div class="sheet page-break">
        <div>
            <div class="kop">
                <h3>PEMERINTAH KOTA MATARAM</h3>
                <h2>BADAN KEUANGAN DAERAH</h2>
                <p>Jalan HOS Cokroaminoto No.1 Mataram Barat, Kec. Selaparang, Kota Mataram, Nusa Tenggara Barat</p>
            </div>

            <div style="display:flex; justify-content:flex-end; font-size:9.5pt; margin-bottom:6px;">
                <table style="border-collapse:collapse;">
                    <tr><td style="width:85px;">Lembar ke</td><td>: I (Satu)</td></tr>
                    <tr><td>Kode No.</td><td>: {{ $isLuarDaerah ? '094 / LD' : '094 / DD' }}</td></tr>
                    <tr><td>Nomor SPPD</td><td>: <strong>{{ $sppd->nomor_sppd ?? $sppd->nomor_st }}</strong></td></tr>
                </table>
            </div>

            <div class="judul" style="margin-bottom:10px;">
                <u>SURAT PERJALANAN DINAS (SPPD)</u>
                <div class="nomor" style="font-size:10pt; font-weight:bold;">{{ $jenisSppdText }}</div>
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
                            <strong>{{ optional($pegawaiTunggal)->nama_lengkap }}</strong> (Ketua Tim / Koordinator)<br>
                            NIP. {{ optional($pegawaiTunggal)->nomor_induk ?? '-' }} — <em>beserta {{ $jumlahPeserta - 1 }} orang pengikut (lihat butir 6)</em>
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
                        a. {{ optional(optional(optional($pegawaiTunggal)->riwayatPangkat->where('is_aktif', true)->first())->golongan)->nama_pangkat ?? '-' }}<br>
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
                        a. {{ $sppd->durasi_hari }} hari<br>
                        b. {{ $sppd->tgl_berangkat->translatedFormat('d F Y') }}<br>
                        c. {{ $sppd->tgl_kembali->translatedFormat('d F Y') }}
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
                            <td>{{ $idx }}. {{ optional($pengikut->pegawai)->nama_lengkap }} (NIP. {{ optional($pengikut->pegawai)->nomor_induk ?? '-' }})</td>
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

            {{-- Blok Tanda Tangan SPPD --}}
            <div class="ttd-wrapper">
                <div class="ttd-box">
                    <div>Dikeluarkan di : Mataram</div>
                    <div style="margin-bottom:6px;">Pada tanggal : {{ $sppd->tgl_berangkat->translatedFormat('d F Y') }}</div>

                    @if($prefixAtasNama)
                        <div style="font-weight:bold;">{{ $prefixAtasNama }}</div>
                    @endif
                    <div style="font-weight:bold;">{{ $jabatanPenandatangan }}</div>

                    @if($isSigned)
                        <div class="qr-tte-wrap">
                            <div id="qr-sppd-legal" class="qr-box"></div>
                            <div class="qr-meta">
                                <strong>TTE SAH TERVERIFIKASI</strong><br>
                                Tiket: {{ $apr->nomor_tiket }}<br>
                                Tgl: {{ optional($apr->final_signed_at)->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    @else
                        <div style="height:56px; display:flex; align-items:center; font-style:italic; font-size:9pt; color:#64748b;">
                            [Menunggu Tanda Tangan Elektronik Pusat Approval]
                        </div>
                    @endif

                    <div style="font-weight:bold; text-decoration:underline; text-transform:uppercase;">{{ $signerNama }}</div>
                    <div>NIP. {{ $signerNip }}</div>
                </div>
            </div>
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