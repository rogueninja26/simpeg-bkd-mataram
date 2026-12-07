@extends('layouts.app')

@section('title', 'Cuti, Izin & Presensi - SIMPEG BKD Kota Mataram')

@section('content')
@php
    $isAdminOrOp = in_array($roleName, ['SuperAdmin', 'Superadmin', 'Operator_Kepegawaian', 'Admin_Kepegawaian', 'Operator'], true);
    $jenisKelaminLogin = strtoupper((string) optional($pegawaiLogin)->jenis_kelamin);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Cuti, Izin & Rekap Presensi</h1>
            <p class="text-sm text-slate-500">Pengajuan cuti mandiri ASN sesuai PP 11/2017 & Perka BKN 7/2021, persetujuan terpusat, dan sinkronisasi presensi bulanan.</p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
        <div class="mb-4 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Kartu Ringkasan Kuota & Saldo Cuti ASN -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Hak Cuti Tahunan ({{ $saldoCuti['tahun'] }})</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $saldoCuti['total_hak_tahunan'] }} <span class="text-xs font-normal text-slate-500">hari kerja</span></div>
            <div class="text-[11px] text-slate-400 mt-1">
                Dasar: {{ $saldoCuti['kuota_dasar'] }} hr {{ $saldoCuti['sisa_tahun_lalu'] > 0 ? "+ Sisa lalu: {$saldoCuti['sisa_tahun_lalu']} hr" : '' }}
            </div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Sudah Terpakai / Disetujui</div>
            <div class="text-2xl font-bold text-blue-700 mt-1">{{ $saldoCuti['terpakai_disetujui'] }} <span class="text-xs font-normal text-slate-500">hari kerja</span></div>
            <div class="text-[11px] text-slate-400 mt-1">Tercatat pada rekap tahun {{ $saldoCuti['tahun'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Menunggu Approval</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $saldoCuti['sedang_diajukan'] }} <span class="text-xs font-normal text-slate-500">hari kerja</span></div>
            <div class="text-[11px] text-slate-400 mt-1">Sedang diproses di Pusat Approval</div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-emerald-200 bg-emerald-50/40 shadow-sm">
            <div class="text-xs font-semibold text-emerald-800">Sisa Kuota Tersedia</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $saldoCuti['sisa_tersedia'] }} <span class="text-xs font-normal text-emerald-700">hari kerja</span></div>
            <div class="text-[11px] text-emerald-700/80 mt-1 truncate" title="{{ $saldoCuti['catatan_regulasi'] }}">{{ $saldoCuti['catatan_regulasi'] }}</div>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <div class="border-b border-slate-200 mb-6">
        <nav class="-mb-px flex space-x-6" id="tabNav">
            <button type="button" onclick="switchTab('tab-cuti')" id="btn-tab-cuti"
                class="tab-btn border-b-2 border-blue-600 py-3 px-1 text-sm font-semibold text-blue-600">
                Pengajuan & Approval Cuti/Izin
            </button>
            <button type="button" onclick="switchTab('tab-presensi')" id="btn-tab-presensi"
                class="tab-btn border-b-2 border-transparent py-3 px-1 text-sm font-medium text-slate-500 hover:text-slate-700">
                Rekap Presensi Bulanan
            </button>
        </nav>
    </div>

    <!-- TAB 1: PENGAJUAN & APPROVAL CUTI/IZIN -->
    <div id="tab-cuti" class="tab-content grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Pengajuan Mandiri -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 h-fit">
            <h2 class="text-base font-bold text-slate-800 mb-4 border-b pb-2">Form Pengajuan Mandiri</h2>
            <form action="{{ route('cuti-presensi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Cuti / Izin *</label>
                    <select name="jenis_cuti_izin" id="jenis_cuti_izin" onchange="updateRegulasiInfo()" required class="w-full rounded-lg border-slate-300 text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Pilih Jenis --</option>
                        @if($saldoCuti['is_non_asn'])
                            <option value="Izin_Kontrak" {{ old('jenis_cuti_izin') === 'Izin_Kontrak' ? 'selected' : '' }}>Izin Kontrak (PPPK Paruh / Non-ASN)</option>
                        @else
                            <option value="Cuti_Tahunan" {{ old('jenis_cuti_izin') === 'Cuti_Tahunan' ? 'selected' : '' }}>Cuti Tahunan (Maks. 12 Hari Kerja/Thn)</option>
                            <option value="Cuti_Sakit" {{ old('jenis_cuti_izin') === 'Cuti_Sakit' ? 'selected' : '' }}>Cuti Sakit</option>
                            @if($jenisKelaminLogin !== 'L')
                                <option value="Cuti_Melahirkan" {{ old('jenis_cuti_izin') === 'Cuti_Melahirkan' ? 'selected' : '' }}>Cuti Melahirkan (Maks. 3 Bulan)</option>
                            @endif
                            <option value="Cuti_Alasan_Penting" {{ old('jenis_cuti_izin') === 'Cuti_Alasan_Penting' ? 'selected' : '' }}>Cuti Karena Alasan Penting (Maks. 1 Bulan)</option>
                            <option value="Cuti_Besar" {{ old('jenis_cuti_izin') === 'Cuti_Besar' ? 'selected' : '' }}>Cuti Besar (Min. Masa Kerja 5 Thn)</option>
                        @endif
                    </select>
                    <p id="info_regulasi_cuti" class="hidden mt-1.5 text-[11px] p-2 rounded-lg bg-blue-50 text-blue-800 border border-blue-200"></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Atasan Langsung (Opsional — Otomatis dari Hierarki)</label>
                    <select name="atasan_id" class="w-full rounded-lg border-slate-300 text-sm focus:ring-blue-500 focus:border-blue-500">
                        <option value="">-- Otomatis Mengikuti Hierarki Approval --</option>
                        @foreach($daftarAtasan as $atasan)
                            <option value="{{ $atasan->id }}" {{ old('atasan_id') == $atasan->id ? 'selected' : '' }}>
                                {{ $atasan->nama_lengkap }} ({{ $atasan->jabatan->nama_jabatan ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai *</label>
                        <input type="date" name="tgl_mulai" id="tgl_mulai" value="{{ old('tgl_mulai') }}" onchange="updateRegulasiInfo()" required class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai *</label>
                        <input type="date" name="tgl_selesai" id="tgl_selesai" value="{{ old('tgl_selesai') }}" onchange="updateRegulasiInfo()" required class="w-full rounded-lg border-slate-300 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Cuti / Izin *</label>
                    <textarea name="alasan" rows="3" required placeholder="Tuliskan keperluan cuti/izin..."
                        class="w-full rounded-lg border-slate-300 text-sm">{{ old('alasan') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Selama Cuti</label>
                    <input type="text" name="alamat_selama_cuti" value="{{ old('alamat_selama_cuti') }}" placeholder="Contoh: Jl. Pejanggik, Mataram"
                        class="w-full rounded-lg border-slate-300 text-sm">
                </div>

                <div>
                    <label id="label_lampiran_bukti" class="block text-xs font-semibold text-slate-700 mb-1">Lampiran Bukti (Surat Dokter/Pendukung)</label>
                    <input type="file" name="lampiran_bukti" id="lampiran_bukti" accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                    Kirim &amp; Ajukan ke Pusat Approval
                </button>
            </form>
        </div>

        <!-- Daftar Pengajuan & Panel Approval -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <h2 class="text-base font-bold text-slate-800 mb-4 border-b pb-2">Riwayat & Antrean Persetujuan Cuti</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2.5 text-left font-semibold text-slate-600">Pegawai</th>
                            <th class="px-3 py-2.5 text-left font-semibold text-slate-600">Jenis & Tanggal</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Status</th>
                            <th class="px-3 py-2.5 text-right font-semibold text-slate-600">Aksi & Cetak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($daftarCuti as $item)
                            @php
                                $apr = $item->approvalDokumen;
                                $verifyUrl = ($apr && $apr->qr_token) ? route('approval.verify-qr', $apr->qr_token) : null;
                                $badge = [
                                    'Diajukan' => 'bg-amber-100 text-amber-800',
                                    'Disetujui_Atasan' => 'bg-sky-100 text-sky-800',
                                    'Disetujui_Kaban' => 'bg-emerald-100 text-emerald-800',
                                    'Ditolak' => 'bg-rose-100 text-rose-800',
                                ][$item->status_approval] ?? 'bg-slate-100 text-slate-800';

                                $satuanLabel = in_array($item->jenis_cuti_izin, ['Cuti_Tahunan', 'Izin_Kontrak'], true) ? 'hari kerja' : 'hari kalender';
                                $bisaHapusCuti = $isAdminOrOp || (
                                    (optional($pegawaiLogin)->id === $item->pegawai_id) && $item->status_approval !== 'Disetujui_Kaban'
                                );
                            @endphp
                            <tr>
                                <td class="px-3 py-3">
                                    <div class="font-semibold text-slate-800">{{ $item->pegawai->nama_lengkap }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->pegawai->nomor_induk }}</div>
                                    @if($apr)
                                        <div class="text-[11px] font-mono text-indigo-600 mt-0.5">Tiket: {{ $apr->nomor_tiket }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <span class="font-medium text-blue-700">{{ $item->label_jenis }}</span>
                                    <div class="text-xs text-slate-600">
                                        {{ $item->tgl_mulai->format('d/m/Y') }} - {{ $item->tgl_selesai->format('d/m/Y') }}
                                        ({{ $item->jumlah_hari_kerja }} {{ $satuanLabel }})
                                    </div>
                                    <div class="text-xs text-slate-400 italic mt-0.5">"{{ \Illuminate\Support\Str::limit($item->alasan, 45) }}"</div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badge }}">
                                        {{ str_replace('_', ' ', $item->status_approval) }}
                                    </span>
                                    @if($item->nomor_surat)
                                        <div class="text-[11px] text-slate-500 mt-1">No: {{ $item->nomor_surat }}</div>
                                    @endif
                                    @if($item->status_approval === 'Ditolak' && $item->catatan_penolakan)
                                        <div class="text-[11px] text-rose-600 mt-0.5 max-w-[160px] truncate" title="{{ $item->catatan_penolakan }}">
                                            Alasan: {{ $item->catatan_penolakan }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('cuti-presensi.cetak', $item->id) }}" target="_blank"
                                       class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs px-2.5 py-1.5 rounded-md font-medium">
                                        Cetak Legal
                                    </a>

                                    @if(!in_array($item->status_approval, ['Disetujui_Kaban', 'Ditolak']))
                                        <a href="{{ route('approval.index', ['modul' => 'CUTI']) }}"
                                           class="inline-block bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs px-2.5 py-1.5 rounded-md font-semibold">
                                            Pusat Approval
                                        </a>
                                    @elseif($item->status_approval === 'Disetujui_Kaban' && $verifyUrl)
                                        <a href="{{ $verifyUrl }}" target="_blank"
                                           class="inline-block bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-xs px-2.5 py-1.5 rounded-md font-semibold">
                                            Verifikasi QR
                                        </a>
                                    @endif

                                    @if($bisaHapusCuti)
                                        <form action="{{ route('cuti-presensi.destroy', $item->id) }}" method="POST" class="inline-block"
                                              onsubmit="return confirm('Yakin ingin menghapus pengajuan {{ $item->label_jenis }} milik {{ $item->pegawai->nama_lengkap ?? '' }}? Tiket approval terkait juga akan dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="bg-rose-600 hover:bg-rose-700 text-white text-xs px-2.5 py-1.5 rounded-md font-medium transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-6 text-center text-slate-400">Belum ada data pengajuan cuti/izin.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $daftarCuti->links() }}
            </div>
        </div>
    </div>

    <!-- TAB 2: REKAP PRESENSI BULANAN -->
    <div id="tab-presensi" class="tab-content hidden bg-white rounded-xl shadow-sm border border-slate-200 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5 border-b pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">Rekapitulasi Kehadiran Bulanan</h2>
                <p class="text-xs text-slate-500">Data otomatis terhubung dengan cuti berstatus <strong>Disetujui Kaban</strong> sebagai dasar perhitungan TPP/Penghasilan.</p>
            </div>
            <form method="GET" action="{{ route('cuti-presensi.index') }}" class="flex items-center gap-2">
                <select name="bulan" class="rounded-lg border-slate-300 text-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
                <input type="number" name="tahun" value="{{ $tahun }}" class="w-24 rounded-lg border-slate-300 text-sm">
                <button type="submit" class="bg-blue-600 text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
                    Filter
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-semibold text-slate-600">Nama Pegawai</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Wajib Kerja</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Hadir</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Cuti / Izin</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Dinas Luar</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Terlambat (Mnt)</th>
                        <th class="px-3 py-2.5 text-center font-semibold text-slate-600">Alpa</th>
                        <th class="px-3 py-2.5 text-right font-semibold text-slate-600">Disiplin (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekapPresensi as $rekap)
                        <tr>
                            <td class="px-3 py-3">
                                <div class="font-semibold text-slate-800">{{ $rekap->pegawai->nama_lengkap }}</div>
                                <div class="text-xs text-slate-500">{{ $rekap->pegawai->unitKerja->nama_unit ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-3 text-center">{{ $rekap->wajib_hari_kerja }}</td>
                            <td class="px-3 py-3 text-center font-medium text-emerald-700">{{ $rekap->jumlah_hadir }}</td>
                            <td class="px-3 py-3 text-center font-semibold text-blue-700">{{ $rekap->jumlah_cuti_izin }}</td>
                            <td class="px-3 py-3 text-center">{{ $rekap->jumlah_dinas_luar }}</td>
                            <td class="px-3 py-3 text-center text-amber-600">{{ $rekap->total_terlambat_menit }}</td>
                            <td class="px-3 py-3 text-center text-rose-600 font-semibold">{{ $rekap->tanpa_keterangan }}</td>
                            <td class="px-3 py-3 text-right font-bold text-slate-800">{{ number_format($rekap->persentase_disiplin, 2) }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-6 text-center text-slate-400">Belum ada rekap presensi untuk periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.getElementById(tabId).classList.remove('hidden');

        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-blue-600', 'text-blue-600', 'font-semibold');
            btn.classList.add('border-transparent', 'text-slate-500', 'font-medium');
        });
        const activeBtn = document.getElementById('btn-' + tabId);
        activeBtn.classList.add('border-blue-600', 'text-blue-600', 'font-semibold');
        activeBtn.classList.remove('border-transparent', 'text-slate-500', 'font-medium');
    }

    function updateRegulasiInfo() {
        const jenis = document.getElementById('jenis_cuti_izin').value;
        const tglMulai = document.getElementById('tgl_mulai').value;
        const tglSelesai = document.getElementById('tgl_selesai').value;
        const infoBox = document.getElementById('info_regulasi_cuti');
        const labelLampiran = document.getElementById('label_lampiran_bukti');
        const inputLampiran = document.getElementById('lampiran_bukti');

        let durasiKalender = 0;
        if (tglMulai && tglSelesai) {
            const d1 = new Date(tglMulai);
            const d2 = new Date(tglSelesai);
            if (d2 >= d1) {
                durasiKalender = Math.floor((d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
            }
        }

        const rules = {
            'Cuti_Tahunan': 'Dihitung hari kerja aktif (hari libur & akhir pekan tidak memotong kuota). Maksimal sesuai sisa saldo cuti tahunan Anda.',
            'Cuti_Sakit': 'Dihitung hari kalender. Jika lebih dari 1 hari, wajib melampirkan Surat Keterangan Dokter.',
            'Cuti_Melahirkan': 'Khusus ASN Perempuan, durasi maksimal 3 bulan (90 hari kalender) untuk kelahiran anak ke-1 s.d. ke-3.',
            'Cuti_Alasan_Penting': 'Maksimal 1 bulan (30 hari kalender) dan wajib melampirkan bukti pendukung (surat sakit keluarga/kematian/nikah/kelahiran).',
            'Cuti_Besar': 'Khusus PNS dengan masa kerja minimal 5 tahun terus-menerus (maks. 3 bulan). Mengambil Cuti Besar menggugurkan Cuti Tahunan tahun berjalan.',
            'Izin_Kontrak': 'Dihitung hari kerja aktif sesuai ketentuan kontrak kerja pegawai.'
        };

        if (jenis && rules[jenis]) {
            infoBox.innerText = rules[jenis];
            infoBox.classList.remove('hidden');
        } else {
            infoBox.classList.add('hidden');
        }

        const wajibLampiran = (jenis === 'Cuti_Alasan_Penting') || (jenis === 'Cuti_Sakit' && durasiKalender > 1);
        inputLampiran.required = wajibLampiran;
        labelLampiran.innerText = wajibLampiran
            ? 'Lampiran Bukti (Surat Dokter / Pendukung) *WAJIB'
            : 'Lampiran Bukti (Surat Dokter/Pendukung)';
    }

    document.addEventListener('DOMContentLoaded', updateRegulasiInfo);
</script>
@endsection