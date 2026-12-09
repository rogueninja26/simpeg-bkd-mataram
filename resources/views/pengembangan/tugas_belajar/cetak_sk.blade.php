<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Surat Rekomendasi Studi - {{ $tubel->pegawai->nama_lengkap ?? $tubel->pegawai->nama ?? 'Pegawai' }}</title>
    <style>
        @page {
            size: 8.5in 14in; /* Legal Portrait */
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
            line-height: 1.4;
            background: #f1f5f9;
        }

        .sheet {
            width: 8.5in;
            min-height: 13.2in;
            margin: 0 auto;
            background: #fff;
            padding: 12mm 15mm 14mm 15mm;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .kop h3 {
            margin: 0;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .kop h2 {
            margin: 2px 0;
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .kop p {
            margin: 1px 0 0 0;
            font-size: 8.5pt;
        }

        .judul {
            text-align: center;
            margin-bottom: 14px;
        }

        .judul u {
            font-weight: bold;
            font-size: 11.5pt;
            text-transform: uppercase;
        }

        .judul .nomor {
            font-size: 10pt;
            margin-top: 2px;
        }

        table.info-tbl {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
            font-size: 10pt;
        }

        table.info-tbl td {
            padding: 2.5px 4px;
            vertical-align: top;
        }

        .sign-section {
            width: 100%;
            margin-top: 16px;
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
    $pegawai = $tubel->pegawai;
    $namaPegawai = $pegawai
        ? trim(($pegawai->gelar_depan ? $pegawai->gelar_depan . ' ' : '') . ($pegawai->nama_lengkap ?? $pegawai->nama ?? '-') . ($pegawai->gelar_belakang ? ', ' . $pegawai->gelar_belakang : ''))
        : '-';
    $nip = optional($pegawai)->nomor_induk ?? optional($pegawai)->nip_baru ?? optional($pegawai)->nip ?? '-';
    $pangkat = optional($tubel->riwayatPangkat)->pangkat_golongan ?? '-';
    $jabatan = optional(optional($pegawai)->jabatanAktif)->nama_jabatan ?? '-';
    $unitKerja = optional(optional($pegawai)->unitKerjaAktif)->nama_unit ?? 'Badan Keuangan Daerah Kota Mataram';

    $isIzinMandiri = $tubel->jenis_tubel === 'IZIN_KULIAH_MANDIRI';
    $judulSurat = $isIzinMandiri
        ? 'SURAT REKOMENDASI IZIN KULIAH MANDIRI'
        : 'SURAT REKOMENDASI TUGAS BELAJAR';

    $apr = $approvalDokumen ?? null;
    $steps = $apr ? $apr->steps()->with('approver')->orderBy('step_order')->get() : collect();
    $isSigned = $apr && $apr->status === 'DISETUJUI' && !empty($apr->qr_token);
    $verifyUrl = $isSigned ? route('approval.verify-qr', $apr->qr_token) : null;

    $nomorSurat = $apr->nomor_tiket ?? ('REK-TUBEL/' . date('Y') . '/' . $tubel->id);
    $tglSurat = !empty($tubel->tanggal_sk_tubel)
        ? \Carbon\Carbon::parse($tubel->tanggal_sk_tubel)->timezone('Asia/Makassar')->translatedFormat('d F Y')
        : now()->timezone('Asia/Makassar')->translatedFormat('d F Y');

    $signer = ($isSigned && optional($apr)->finalSigner)
        ? $apr->finalSigner
        : optional($pejabatKaban ?? null)->pegawai;

    $signerNama = $signer
        ? trim(($signer->gelar_depan ? $signer->gelar_depan . ' ' : '') . ($signer->nama_lengkap ?? $signer->nama ?? 'Kepala Badan') . ($signer->gelar_belakang ? ', ' . $signer->gelar_belakang : ''))
        : '....................................................';

    $tglFinalSigned = ($isSigned && !empty($apr->final_signed_at))
        ? \Carbon\Carbon::parse($apr->final_signed_at)->timezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA'
        : null;

    $userCetak = auth()->user();
    $namaPencetak = optional(optional($userCetak)->pegawai)->nama_lengkap
        ?? ($userCetak->name ?? $userCetak->username ?? 'Sistem');
    $waktuCetak = now()->timezone('Asia/Makassar')->translatedFormat('d F Y, H:i') . ' WITA';
@endphp

    <div class="no-print-bar">
        <div>
            <strong>Format Legal Portrait (8,5" &times; 14") — Arial</strong> &bull;
            <span>{{ $judulSurat }}</span>
        </div>
        <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF (Legal)</button>
    </div>

    <div class="sheet">
        <div>
            <div class="kop">
                <h3>Pemerintah Kota Mataram</h3>
                <h2>Badan Keuangan Daerah</h2>
                <p>Jalan Flamboyan No. 1 Mataram, Nusa Tenggara Barat &bull; Telp. (0370) 631438</p>
                <p>Laman: bkd.mataramkota.go.id &bull; Pos-el: bkd@mataramkota.go.id</p>
            </div>

            <div class="judul">
                <u>{{ $judulSurat }}</u>
                <div class="nomor">Nomor : {{ $nomorSurat }}</div>
            </div>

            <p style="text-align:justify;">
                Berdasarkan Surat Edaran Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi Nomor 28 Tahun 2021 serta ketentuan pengembangan kompetensi ASN, Badan Keuangan Daerah Kota Mataram menerbitkan surat rekomendasi / pengantar ini sebagai bahan proses penetapan yang diterbitkan melalui <strong>BKPSDM Kota Mataram</strong> dan ditandatangani oleh <strong>Sekretaris Daerah Kota Mataram</strong>, atas nama pegawai:
            </p>

            <table class="info-tbl">
                <tr>
                    <td style="width:185px;">Nama Lengkap</td>
                    <td style="width:14px;">:</td>
                    <td><strong>{{ $namaPegawai }}</strong></td>
                </tr>
                <tr>
                    <td>NIP / Nomor Induk</td>
                    <td>:</td>
                    <td>{{ $nip }}</td>
                </tr>
                <tr>
                    <td>Pangkat / Gol. Ruang</td>
                    <td>:</td>
                    <td>{{ $pangkat }}</td>
                </tr>
                <tr>
                    <td>Jabatan</td>
                    <td>:</td>
                    <td>{{ $jabatan }}</td>
                </tr>
                <tr>
                    <td>Unit Kerja</td>
                    <td>:</td>
                    <td>{{ $unitKerja }}</td>
                </tr>
            </table>

            <p style="text-align:justify;">Untuk mengikuti rencana studi lanjutan dengan rincian sebagai berikut:</p>

            <table class="info-tbl">
                <tr>
                    <td style="width:185px;">Skema Studi</td>
                    <td style="width:14px;">:</td>
                    <td><strong>{{ $tubel->label_jenis_tubel }}</strong></td>
                </tr>
                <tr>
                    <td>Jenjang &amp; Program Studi</td>
                    <td>:</td>
                    <td><strong>{{ $tubel->jenjang_pendidikan }} - {{ $tubel->program_studi }}</strong> (Akreditasi {{ $tubel->akreditasi_prodi }})</td>
                </tr>
                <tr>
                    <td>Perguruan Tinggi / Institusi</td>
                    <td>:</td>
                    <td>{{ $tubel->institusi_pendidikan }}</td>
                </tr>
                <tr>
                    <td>Sumber Pembiayaan</td>
                    <td>:</td>
                    <td>{{ str_replace('_', ' ', $tubel->sumber_biaya) }} {{ $tubel->nama_sponsor_beasiswa ? '(' . $tubel->nama_sponsor_beasiswa . ')' : '' }}</td>
                </tr>
                <tr>
                    <td>Jangka Waktu Studi</td>
                    <td>:</td>
                    <td>{{ \Carbon\Carbon::parse($tubel->tanggal_mulai)->translatedFormat('d F Y') }} s.d. {{ \Carbon\Carbon::parse($tubel->tanggal_selesai_rencana)->translatedFormat('d F Y') }}</td>
                </tr>
                @if(($tubel->masa_ikatan_dinas_bulan ?? 0) > 0)
                <tr>
                    <td>Kewajiban Ikatan Dinas</td>
                    <td>:</td>
                    <td>{{ $tubel->masa_ikatan_dinas_bulan }} Bulan setelah menyelesaikan studi</td>
                </tr>
                @endif
            </table>

            <p style="text-align:justify;">
                Demikian surat rekomendasi ini dibuat untuk dipergunakan sebagaimana mestinya dalam proses penetapan melalui BKPSDM Kota Mataram.
            </p>

            {{-- Paraf Hierarki Berjenjang + TTD Kepala Badan (QR & Nama saja) --}}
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
                    <div style="margin-bottom:8px;">Pada tanggal : {{ $tglSurat }}</div>

                    <div style="font-weight:bold;">Kepala Badan Keuangan Daerah</div>
                    <div style="font-weight:bold;">Kota Mataram,</div>

                    @if($isSigned)
                        <div class="qr-tte-wrap">
                            <div id="qr-rekom-tubel" class="qr-box"></div>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @if($isSigned && $verifyUrl)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('qr-rekom-tubel');
            if (container && typeof QRCode !== 'undefined') {
                new QRCode(container, {
                    text: @json($verifyUrl),
                    width: 68,
                    height: 68,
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