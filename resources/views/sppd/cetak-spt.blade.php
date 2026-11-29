<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak SPT - {{ $sppd->nomor_st }}</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; margin: 2cm; line-height: 1.45; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop h2, .kop h3, .kop p { margin: 2px 0; }
        .judul { text-align: center; margin-bottom: 18px; }
        .judul u { font-weight: bold; font-size: 13pt; letter-spacing: 1px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { vertical-align: top; padding: 3px 4px; }
        table.peserta { width: 100%; border-collapse: collapse; margin: 12px 0 18px; }
        table.peserta th, table.peserta td { border: 1px solid #000; padding: 6px 8px; font-size: 11pt; }
        .ttd { width: 45%; margin-left: auto; margin-top: 30px; text-align: left; }
        @media print { .no-print { display: none; } body { margin: 1.5cm; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:16px; text-align:right;">
        <button onclick="window.print()" style="padding:8px 16px; background:#1e3a8a; color:#fff; border:none; border-radius:6px; cursor:pointer; font-family:sans-serif; font-weight:bold;">
            Cetak Dokumen
        </button>
    </div>

    <div class="kop">
        <h3>PEMERINTAH KOTA MATARAM</h3>
        <h2>BADAN KEUANGAN DAERAH</h2>
        <p style="font-size:10pt;">Jalan HOS Cokroaminoto No.1 Mataram Barat, Selaparang, Mataram, Nusa Tenggara Barat</p>
    </div>

    <div class="judul">
        <u>SURAT PERINTAH TUGAS</u><br>
        <span>Nomor: {{ $sppd->nomor_st }}</span>
    </div>

    <p>Kepala Badan Keuangan Daerah Kota Mataram dengan ini menugaskan kepada:</p>

    <table class="peserta">
        <thead>
            <tr>
                <th style="width:35px;">No</th>
                <th>Nama / NIP</th>
                <th>Jabatan</th>
                <th>Peran Tim</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sppd->peserta as $idx => $p)
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ optional($p->pegawai)->nama_lengkap }}</strong><br>
                        NIP/NI: {{ optional($p->pegawai)->nomor_induk }}
                    </td>
                    <td>{{ optional(optional($p->pegawai)->jabatanAktif)->nama_jabatan ?? '-' }}</td>
                    <td>{{ $p->peran_label }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="meta">
        <tr>
            <td style="width:160px;">Maksud Tugas</td>
            <td style="width:15px;">:</td>
            <td>{{ $sppd->maksud_perjalanan }}</td>
        </tr>
        <tr>
            <td>Tempat Tujuan</td>
            <td>:</td>
            <td>{{ $sppd->lokasi_tujuan }} ({{ $sppd->kategori_label }})</td>
        </tr>
        <tr>
            <td>Lamanya Tugas</td>
            <td>:</td>
            <td>{{ $sppd->durasi_hari }} hari, terhitung mulai tanggal {{ $sppd->tgl_berangkat->format('d-m-Y') }} s.d. {{ $sppd->tgl_kembali->format('d-m-Y') }}</td>
        </tr>
        <tr>
            <td>Beban Anggaran</td>
            <td>:</td>
            <td>{{ $sppd->sumber_anggaran }}</td>
        </tr>
    </table>

    <p>Demikian Surat Perintah Tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan melaporkan hasilnya setelah selesai melaksanakan tugas.</p>

    <div class="ttd">
        Ditetapkan di : Mataram<br>
        Pada tanggal : {{ now()->format('d F Y') }}<br><br>
        <strong>Kepala Badan Keuangan Daerah Kota Mataram,</strong>
        <br><br><br><br>
        <u><strong>....................................................</strong></u><br>
        NIP. ........................................
    </div>
</body>
</html>