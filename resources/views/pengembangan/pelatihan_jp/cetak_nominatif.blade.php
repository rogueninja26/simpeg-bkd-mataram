<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nominatif Pemenuhan 20 JP & Skor IP ASN Tahun {{ $tahun }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: F4 landscape; margin: 1.2cm 1.5cm; }
            .no-print { display: none !important; }
            body { background: white !important; }
        }
        body { font-family: Arial, Helvetica, sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="no-print bg-slate-900 text-white px-6 py-3 flex items-center justify-between shadow">
        <div class="text-sm">
            Pratinjau Cetak Daftar Nominatif Pemenuhan 20 JP & Dimensi Kompetensi IP ASN (F4 Landscape)
        </div>
        <div class="flex gap-2">
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold">
                Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="px-4 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs">
                Tutup
            </button>
        </div>
    </div>

    <div class="max-w-[330mm] mx-auto my-6 bg-white p-8 shadow-md print:shadow-none print:my-0 print:p-0">
        {{-- Header Laporan --}}
        <div class="text-center border-b-2 border-slate-900 pb-3 mb-5">
            <div class="text-sm font-bold uppercase">Pemerintah Kota Mataram &bull; Badan Keuangan Daerah</div>
            <div class="text-base font-bold uppercase mt-0.5">
                Daftar Nominatif Capaian Pengembangan Kompetensi (Minimal 20 JP) & Skor Dimensi Kompetensi IP ASN
            </div>
            <div class="text-xs text-slate-600 mt-0.5">
                Tahun Anggaran {{ $tahun }} {{ $unitKerja ? '— Unit Kerja: ' . $unitKerja->nama_unit : '— Seluruh Bidang / Unit Kerja' }}
            </div>
        </div>

        {{-- Tabel Nominatif --}}
        <table class="w-full border-collapse border border-slate-800 text-[11px]">
            <thead>
                <tr class="bg-slate-100 font-bold text-center">
                    <th class="border border-slate-800 px-2 py-2 w-8">No</th>
                    <th class="border border-slate-800 px-2 py-2 text-left">Nama Lengkap & NIP</th>
                    <th class="border border-slate-800 px-2 py-2 w-20">Status</th>
                    <th class="border border-slate-800 px-2 py-2 text-left">Jabatan & Bidang / Subbag</th>
                    <th class="border border-slate-800 px-2 py-2 w-20">Target JP</th>
                    <th class="border border-slate-800 px-2 py-2 w-24">Capaian JP Sah</th>
                    <th class="border border-slate-800 px-2 py-2 w-20">Selisih JP</th>
                    <th class="border border-slate-800 px-2 py-2 w-24">Skor IP ASN<br>(Maks 40.0)</th>
                    <th class="border border-slate-800 px-2 py-2 w-28">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalMemenuhi = 0;
                    $sumSkor = 0;
                @endphp
                @foreach($rekapPegawai as $idx => $p)
                    @php
                        $a = $p->analisa_jp;
                        if ($a['terpenuhi']) $totalMemenuhi++;
                        $sumSkor += $a['skor_kompetensi_ip_asn'];
                        $nama = trim(($p->gelar_depan ? $p->gelar_depan . ' ' : '') . ($p->nama_lengkap ?? $p->nama) . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''));
                        $nip = $p->nomor_induk ?? $p->nip_baru ?? $p->nip ?? '-';
                    @endphp
                    <tr>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $idx + 1 }}</td>
                        <td class="border border-slate-800 px-2 py-1.5">
                            <div class="font-bold">{{ $nama }}</div>
                            <div class="text-[10px] text-slate-600">NIP. {{ $nip }}</div>
                        </td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $p->status_kepegawaian ?? 'PNS' }}</td>
                        <td class="border border-slate-800 px-2 py-1.5">
                            <div>{{ $p->jabatanAktif->nama_jabatan ?? '-' }}</div>
                            <div class="text-[10px] text-slate-600">{{ $p->unitKerjaAktif->nama_unit ?? '-' }}</div>
                        </td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $a['target_jp'] }} JP</td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center font-bold">{{ number_format($a['total_jp_terverifikasi'], 1) }} JP</td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center">
                            {{ $a['sisa_jp_kurang'] > 0 ? '-' . number_format($a['sisa_jp_kurang'], 1) . ' JP' : '0' }}
                        </td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center font-bold">
                            {{ number_format($a['skor_kompetensi_ip_asn'], 2) }}
                        </td>
                        <td class="border border-slate-800 px-2 py-1.5 text-center font-semibold">
                            {{ $a['terpenuhi'] ? 'TERPENUHI' : 'BELUM TERPENUHI' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-slate-100 font-bold">
                    <td colspan="4" class="border border-slate-800 px-2 py-2 text-right">
                        RINGKASAN CAPAIAN ({{ $totalMemenuhi }} dari {{ $rekapPegawai->count() }} Pegawai Memenuhi Target JP)
                    </td>
                    <td colspan="3" class="border border-slate-800 px-2 py-2 text-center">
                        Kepatuhan: {{ $rekapPegawai->count() > 0 ? round(($totalMemenuhi / $rekapPegawai->count()) * 100, 1) : 0 }}%
                    </td>
                    <td class="border border-slate-800 px-2 py-2 text-center">
                        Rata-rata: {{ $rekapPegawai->count() > 0 ? number_format($sumSkor / $rekapPegawai->count(), 2) : '0.00' }}
                    </td>
                    <td class="border border-slate-800 px-2 py-2"></td>
                </tr>
            </tfoot>
        </table>

        {{-- Blok Pengesahan --}}
        <div class="mt-8 grid grid-cols-2 text-xs">
            <div class="text-center">
                <div>Mengetahui,</div>
                <div class="font-bold uppercase">Kepala Badan Keuangan Daerah<br>Kota Mataram,</div>
                <div class="h-16"></div>
                @php
                    $kaban = $pejabatKaban->pegawai ?? null;
                    $namaKaban = $kaban ? trim(($kaban->gelar_depan ? $kaban->gelar_depan . ' ' : '') . ($kaban->nama_lengkap ?? $kaban->nama) . ($kaban->gelar_belakang ? ', ' . $kaban->gelar_belakang : '')) : '........................................';
                    $nipKaban = $kaban ? ($kaban->nomor_induk ?? $kaban->nip_baru ?? $kaban->nip ?? '-') : '........................';
                @endphp
                <div class="font-bold underline uppercase">{{ $namaKaban }}</div>
                <div>NIP. {{ $nipKaban }}</div>
            </div>

            <div class="text-center">
                <div>Mataram, {{ now()->translatedFormat('d F Y') }}</div>
                <div class="font-bold uppercase">Kasubag Umum dan Kepegawaian<br>BKD Kota Mataram,</div>
                <div class="h-16"></div>
                @php
                    $kasubag = $pejabatKasubag->pegawai ?? null;
                    $namaKasubag = $kasubag ? trim(($kasubag->gelar_depan ? $kasubag->gelar_depan . ' ' : '') . ($kasubag->nama_lengkap ?? $kasubag->nama) . ($kasubag->gelar_belakang ? ', ' . $kasubag->gelar_belakang : '')) : '........................................';
                    $nipKasubag = $kasubag ? ($kasubag->nomor_induk ?? $kasubag->nip_baru ?? $kasubag->nip ?? '-') : '........................';
                @endphp
                <div class="font-bold underline uppercase">{{ $namaKasubag }}</div>
                <div>NIP. {{ $nipKasubag }}</div>
            </div>
        </div>
    </div>
</body>
</html>