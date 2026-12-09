<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Matriks Bezetting SDM</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
            font-size: 11px;
        }
        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 28px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        .toolbar {
            max-width: 1120px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #1e3a8a;
            color: #ffffff;
            border-color: #1e3a8a;
        }
        .kop {
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
            text-align: center;
        }
        .kop h1 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .kop h2 {
            margin: 2px 0;
            font-size: 17px;
            text-transform: uppercase;
        }
        .kop p {
            margin: 0;
            font-size: 10.5px;
            color: #374151;
        }
        .doc-title {
            text-align: center;
            margin-bottom: 12px;
        }
        .doc-title h3 {
            margin: 0 0 3px 0;
            font-size: 13.5px;
            text-transform: uppercase;
        }
        .meta-grid {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .meta-grid td {
            padding: 2px 4px;
            font-size: 11px;
        }
        table.matrix {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.matrix th,
        table.matrix td {
            border: 1px solid #374151;
            padding: 5px 6px;
            font-size: 10.5px;
        }
        table.matrix th {
            background: #e5e7eb;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: 700;
        }
        .sub-unit {
            padding-left: 20px !important;
        }
        .tte-box {
            margin-top: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            page-break-inside: avoid;
        }
        .bsre-note {
            flex: 1;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.5;
        }
        .signer-card {
            width: 315px;
            border: 1px solid #94a3b8;
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .signer-card img {
            width: 90px;
            height: 90px;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            padding: 2px;
            background: #fff;
        }
        .signer-info {
            font-size: 10px;
            line-height: 1.45;
        }
        .signer-info .label {
            color: #475569;
            font-size: 9.5px;
        }
        .signer-info .name {
            font-weight: 700;
            font-size: 11px;
            margin-top: 4px;
            text-decoration: underline;
        }
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('dashboard', request()->only(['unit_id', 'horizon'])) }}" class="btn">
            &larr; Kembali ke Dashboard
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="sheet">
        <div class="kop">
            <h1>Pemerintah Kota Mataram</h1>
            <h2>Badan Keuangan Daerah</h2>
            <p>Jl. Pejanggik No. 16 Mataram &bull; Sistem Informasi Manajemen Kepegawaian (SIMPEG BKD)</p>
        </div>

        <div class="doc-title">
            <h3>Matriks Bezetting, Selisih Kebutuhan ABK (+/-) &amp; Proyeksi SDM ({{ $horizonTahun }} Tahun)</h3>
        </div>

        <table class="meta-grid">
            <tr>
                <td style="width: 130px;"><strong>Unit Kerja</strong></td>
                <td style="width: 10px;">:</td>
                <td>{{ $unitAktif->nama_unit ?? 'Semua Unit / Rekap BKD Kota Mataram' }}</td>
                <td style="width: 130px;"><strong>Waktu Cetak</strong></td>
                <td style="width: 10px;">:</td>
                <td>{{ $tteMeta['waktu_wita_teks'] }}</td>
            </tr>
            <tr>
                <td><strong>Horizon Proyeksi</strong></td>
                <td>:</td>
                <td colspan="4">{{ $horizonTahun }} Tahun (Rencana Keluar: {{ $totalProyeksiKeluarAll }} Orang)</td>
            </tr>
        </table>

        <table class="matrix">
            <thead>
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Unit Kerja / Bidang / Subbidang</th>
                    <th style="width: 48px;">PNS</th>
                    <th style="width: 60px;">PPPK Penuh</th>
                    <th style="width: 60px;">PPPK Paruh</th>
                    <th style="width: 58px;">Non-ASN</th>
                    <th style="width: 64px;">Eksisting (B)</th>
                    <th style="width: 55px;">ABK (K)</th>
                    <th style="width: 62px;">Selisih (+/-)</th>
                    <th style="width: 115px;">BUP &amp; Kontrak ({{ $horizonTahun }}T)</th>
                    <th style="width: 95px;">Status Formasi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sumPns = 0;
                    $sumPppkPenuh = 0;
                    $sumPppkParuh = 0;
                    $sumKontrak = 0;
                    $sumTotal = 0;
                    $sumKebutuhan = 0;
                    $hasAnyAbk = false;
                    $sumKeluar = 0;
                @endphp
                @foreach($bezettingUnit as $idx => $unit)
                    @php
                        $sumPns += (int) $unit['pns'];
                        $sumPppkPenuh += (int) $unit['pppk_penuh'];
                        $sumPppkParuh += (int) $unit['pppk_paruh'];
                        $sumKontrak += (int) $unit['kontrak'];
                        $sumTotal += (int) $unit['total'];
                        $sumKeluar += (int) $unit['proyeksi_keluar'];
                        if ($unit['has_abk']) {
                            $hasAnyAbk = true;
                            $sumKebutuhan += (int) $unit['kebutuhan'];
                        }
                        $sel = $unit['selisih'];
                        $selTeks = is_null($sel) ? '-' : ($sel > 0 ? '+' . $sel : (string) $sel);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="{{ !empty($unit['is_sub']) ? 'sub-unit' : 'font-bold' }}">
                            {{ !empty($unit['is_sub']) ? '→ ' : '' }}{{ $unit['nama'] }}
                        </td>
                        <td class="text-center">{{ $unit['pns'] }}</td>
                        <td class="text-center">{{ $unit['pppk_penuh'] }}</td>
                        <td class="text-center">{{ $unit['pppk_paruh'] }}</td>
                        <td class="text-center">{{ $unit['kontrak'] }}</td>
                        <td class="text-center font-bold">{{ $unit['total'] }}</td>
                        <td class="text-center">{{ $unit['has_abk'] ? $unit['kebutuhan'] : '-' }}</td>
                        <td class="text-center font-bold">{{ $selTeks }}</td>
                        <td class="text-center">
                            {{ $unit['proyeksi_keluar'] }} (BUP:{{ $unit['bup_count'] }}, Ktk:{{ $unit['kontrak_selesai_count'] }})
                        </td>
                        <td class="text-center font-bold">{{ $unit['status_label'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @php
                    $totSel = $hasAnyAbk ? ($sumTotal - $sumKebutuhan) : null;
                    $totSelTeks = is_null($totSel) ? '-' : ($totSel > 0 ? '+' . $totSel : (string) $totSel);
                    if (!$hasAnyAbk) {
                        $totStatus = 'ABK Belum Disetel';
                    } elseif ($totSel < 0) {
                        $totStatus = 'Kurang ' . abs($totSel);
                    } elseif ($totSel > 0) {
                        $totStatus = 'Lebih +' . $totSel;
                    } else {
                        $totStatus = 'Sesuai ABK';
                    }
                @endphp
                <tr style="background: #f3f4f6; font-weight: 700;">
                    <td colspan="2" class="text-center">TOTAL REKAPITULASI</td>
                    <td class="text-center">{{ $sumPns }}</td>
                    <td class="text-center">{{ $sumPppkPenuh }}</td>
                    <td class="text-center">{{ $sumPppkParuh }}</td>
                    <td class="text-center">{{ $sumKontrak }}</td>
                    <td class="text-center">{{ $sumTotal }}</td>
                    <td class="text-center">{{ $hasAnyAbk ? $sumKebutuhan : '-' }}</td>
                    <td class="text-center">{{ $totSelTeks }}</td>
                    <td class="text-center">{{ $sumKeluar }}</td>
                    <td class="text-center">{{ $totStatus }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="tte-box">
            <div class="bsre-note">
                Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.
            </div>

            <div class="signer-card">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($tteMeta['qr_payload']) }}"
                     alt="QR Code TTE">
                <div class="signer-info">
                    <div class="label">Ditandatangani secara elektronik oleh:</div>
                    <div class="name">{{ $tteMeta['nama_penandatangan'] }}</div>
                    <div class="label" style="margin-top: 4px;">{{ $tteMeta['waktu_wita_teks'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 400);
        });
    </script>
</body>
</html>