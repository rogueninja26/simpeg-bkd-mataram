<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak SK / Rekomendasi Studi - {{ $tubel->pegawai->nama_lengkap ?? $tubel->pegawai->nama }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: F4 portrait; margin: 1.5cm 2cm; }
            .no-print { display: none !important; }
            body { background: white !important; }
        }
        body { font-family: 'Times New Roman', Times, serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    {{-- Toolbar Print --}}
    <div class="no-print bg-slate-900 text-white px-6 py-3 flex items-center justify-between shadow">
        <div class="text-sm font-sans">
            Pratinjau Cetak Surat Tugas Belajar / Izin Kuliah Mandiri (F4 Portrait)
        </div>
        <div class="flex gap-2 font-sans">
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold">
                Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" class="px-4 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs">
                Tutup
            </button>
        </div>
    </div>

    @php
        $pegawai = $tubel->pegawai;
        $namaPegawai = trim(($pegawai->gelar_depan ? $pegawai->gelar_depan . ' ' : '') . ($pegawai->nama_lengkap ?? $pegawai->nama) . ($pegawai->gelar_belakang ? ', ' . $pegawai->gelar_belakang : ''));
        $nip = $pegawai->nomor_induk ?? $pegawai->nip_baru ?? $pegawai->nip ?? '-';
        $pangkat = $tubel->riwayatPangkat->pangkat_golongan ?? '-';
        $jabatan = $pegawai->jabatanAktif->nama_jabatan ?? '-';
        $unitKerja = $pegawai->unitKerjaAktif->nama_unit ?? 'Badan Keuangan Daerah Kota Mataram';
        $isIzinMandiri = $tubel->jenis_tubel === 'IZIN_KULIAH_MANDIRI';
        $judulSurat = $isIzinMandiri ? 'SURAT IZIN MENGIKUTI PENDIDIKAN DI LUAR JAM DINAS' : 'SURAT REKOMENDASI / PERSETUJUAN TUGAS BELAJAR';
        $nomorSurat = $tubel->nomor_sk_tubel ?? ($approvalDokumen->nomor_tiket ?? '800.1.4/      /BKD/' . date('Y'));
        $tglSurat = $tubel->tanggal_sk_tubel ? \Carbon\Carbon::parse($tubel->tanggal_sk_tubel)->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
        $qrUrl = $approvalDokumen ? route('approval.verify-qr', $approvalDokumen->qr_token) : url('/');
    @endphp

    <div class="max-w-[215mm] mx-auto my-6 bg-white p-10 shadow-md print:shadow-none print:my-0 print:p-0">
        {{-- Kop Surat Resmi Pemkot Mataram --}}
        <div class="border-b-4 border-double border-slate-900 pb-3 mb-6 flex items-center gap-4">
            <img src="{{ asset('images/logo-mataram.png') }}" onerror="this.style.display='none'" alt="Logo" class="w-16 h-20 object-contain">
            <div class="text-center flex-1">
                <div class="text-base font-bold uppercase tracking-wide">Pemerintah Kota Mataram</div>
                <div class="text-xl font-bold uppercase tracking-wider">Badan Keuangan Daerah</div>
                <div class="text-xs mt-0.5">Jalan Flamboyan No. 1 Mataram, Nusa Tenggara Barat &bull; Telp. (0370) 631438</div>
                <div class="text-xs">Laman: bkd.mataramkota.go.id &bull; Pos-el: bkd@mataramkota.go.id</div>
            </div>
        </div>

        {{-- Judul & Nomor --}}
        <div class="text-center mb-6">
            <div class="text-base font-bold underline uppercase">{{ $judulSurat }}</div>
            <div class="text-sm mt-0.5">Nomor: {{ $nomorSurat }}</div>
        </div>

        {{-- Dasar Hukum --}}
        <div class="text-sm leading-relaxed space-y-3 text-justify">
            <p>
                Berdasarkan Surat Edaran Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi Nomor 28 Tahun 2021 tentang Pengembangan Kompetensi bagi Pegawai Negeri Sipil Melalui Jalur Pendidikan serta memperhatikan kebutuhan pengembangan kompetensi sumber daya manusia pada Badan Keuangan Daerah Kota Mataram, Kepala Badan Keuangan Daerah Kota Mataram dengan ini memberikan persetujuan kepada:
            </p>

            <table class="w-full text-sm my-3">
                <tr>
                    <td class="w-48 py-1 align-top">Nama Lengkap</td>
                    <td class="w-4 py-1 align-top">:</td>
                    <td class="py-1 font-bold">{{ $namaPegawai }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">NIP / Nomor Induk</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $nip }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Pangkat / Gol. Ruang</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $pangkat }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Jabatan</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $jabatan }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Unit Kerja</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $unitKerja }}</td>
                </tr>
            </table>

            <p>Untuk mengikuti pendidikan lanjutan dengan rincian sebagai berikut:</p>

            <table class="w-full text-sm my-3">
                <tr>
                    <td class="w-48 py-1 align-top">Skema Studi</td>
                    <td class="w-4 py-1 align-top">:</td>
                    <td class="py-1 font-semibold">{{ $tubel->label_jenis_tubel }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Jenjang & Program Studi</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1 font-semibold">{{ $tubel->jenjang_pendidikan }} - {{ $tubel->program_studi }} (Akreditasi {{ $tubel->akreditasi_prodi }})</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Perguruan Tinggi</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $tubel->institusi_pendidikan }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Sumber Pembiayaan</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ str_replace('_', ' ', $tubel->sumber_biaya) }} {{ $tubel->nama_sponsor_beasiswa ? '(' . $tubel->nama_sponsor_beasiswa . ')' : '' }}</td>
                </tr>
                <tr>
                    <td class="py-1 align-top">Jangka Waktu Studi</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $tubel->tanggal_mulai->translatedFormat('d F Y') }} s.d. {{ $tubel->tanggal_selesai_rencana->translatedFormat('d F Y') }}</td>
                </tr>
                @if($tubel->masa_ikatan_dinas_bulan > 0)
                <tr>
                    <td class="py-1 align-top">Kewajiban Ikatan Dinas</td>
                    <td class="py-1 align-top">:</td>
                    <td class="py-1">{{ $tubel->masa_ikatan_dinas_bulan }} Bulan setelah menyelesaikan studi</td>
                </tr>
                @endif
            </table>

            <p>Dengan ketentuan bahwa yang bersangkutan wajib:</p>
            <ol class="list-decimal ml-6 space-y-1">
                @if($tubel->jenis_tubel !== 'DIBEBASKAN')
                    <li>Mengikuti perkuliahan di luar jam kerja dinas dan tidak mengganggu pelaksanaan tugas pokok sehari-hari;</li>
                @else
                    <li>Melaporkan perkembangan hasil studi setiap semester kepada Kepala Badan Keuangan Daerah Kota Mataram;</li>
                @endif
                <li>Menyelesaikan pendidikan tepat waktu sesuai jangka waktu yang ditetapkan;</li>
                <li>Melaporkan kelulusan dan menyerahkan fotokopi ijazah serta transkrip nilai yang dilegalisir guna proses administrasi kepegawaian lebih lanjut.</li>
            </ol>

            <p class="pt-2">Demikian surat ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        </div>

        {{-- Blok Tanda Tangan Elektronik & QR Code --}}
        <div class="mt-10 flex justify-between items-end">
            <div class="text-xs text-slate-600 max-w-xs">
                @if($approvalDokumen && $approvalDokumen->status === 'DISETUJUI')
                    <div class="border border-slate-300 p-2.5 rounded">
                        <div class="font-bold text-slate-800 mb-1">Verifikasi Tanda Tangan Elektronik</div>
                        <div>Tiket: {{ $approvalDokumen->nomor_tiket }}</div>
                        <div>Waktu TTE: {{ optional($approvalDokumen->final_signed_at)->format('d/m/Y H:i') }} WITA</div>
                        <div class="break-all text-[10px] mt-1 text-slate-500">SHA256: {{ substr($approvalDokumen->signature_hash, 0, 24) }}...</div>
                    </div>
                @endif
            </div>

            <div class="text-sm text-center w-80">
                <div>Mataram, {{ $tglSurat }}</div>
                @if($approvalDokumen && $approvalDokumen->prefix_atas_nama)
                    <div class="font-semibold mt-1">{{ $approvalDokumen->prefix_atas_nama }}</div>
                @endif
                <div class="font-bold uppercase">Kepala Badan Keuangan Daerah<br>Kota Mataram,</div>

                <div class="my-3 flex justify-center">
                    @if($approvalDokumen && $approvalDokumen->status === 'DISETUJUI')
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=95x95&data={{ urlencode($qrUrl) }}" alt="QR TTE" class="w-24 h-24 border p-1">
                    @else
                        <div class="h-20 flex items-center justify-center text-xs italic text-slate-400">
                            [Menunggu TTE Kepala Badan]
                        </div>
                    @endif
                </div>

                @php
                    $signer = $approvalDokumen->finalSigner ?? $pejabatKaban->pegawai ?? null;
                    $namaSigner = $signer ? trim(($signer->gelar_depan ? $signer->gelar_depan . ' ' : '') . ($signer->nama_lengkap ?? $signer->nama) . ($signer->gelar_belakang ? ', ' . $signer->gelar_belakang : '')) : '........................................';
                    $nipSigner = $signer ? ($signer->nomor_induk ?? $signer->nip_baru ?? $signer->nip ?? '-') : '........................';
                @endphp
                <div class="font-bold underline uppercase">{{ $namaSigner }}</div>
                <div>NIP. {{ $nipSigner }}</div>
            </div>
        </div>
    </div>
</body>
</html>