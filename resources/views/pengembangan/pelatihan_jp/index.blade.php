@extends('layouts.app')

@section('title', 'Rekapitulasi Pelatihan & Logbook 20 JP ASN')

@section('content')
@php
    $userRole = Auth::user()->role->nama_role ?? 'Pegawai';
    $canPrintNominatif = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan'], true);
    $isOperatorOrAdmin = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian'], true);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="pelatihanJpApp()">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pelatihan & Logbook 20 JP ASN</h1>
            <p class="text-sm text-slate-600 mt-1">
                Monitoring pemenuhan kewajiban minimal 20 JP/tahun (PP 17/2020) & Dimensi Kompetensi IP ASN (Bobot 40%).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('pengembangan.jp.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <select name="tahun" onchange="this.form.submit()" class="rounded-xl border-slate-300 text-sm font-semibold text-slate-700">
                    @for($y = date('Y') + 1; $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endfor
                </select>
            </form>

            @if($canPrintNominatif)
                <a href="{{ route('pengembangan.jp.cetak_nominatif', ['tahun' => $tahun]) }}" target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-sm transition">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Cetak Nominatif IP ASN
                </a>
            @endif

            <button @click="modalTambah = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Catat Sertifikat JP
            </button>
        </div>
    </div>

    {{-- Kartu KPI IP ASN & Kepatuhan 20 JP --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Kepatuhan Target 20 JP</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $statistik['persen_kepatuhan'] }}%</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $statistik['pegawai_terpenuhi'] }} dari {{ $statistik['total_pegawai'] }} Pegawai</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-indigo-600">Rata-rata Skor IP ASN</div>
            <div class="text-2xl font-bold text-indigo-700 mt-1">{{ $statistik['rata_skor_ip_asn'] }} <span class="text-xs font-normal text-slate-400">/ 40</span></div>
            <div class="text-[11px] text-slate-500 mt-0.5">Dimensi Kompetensi</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Total JP Terverifikasi</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($statistik['total_jp_sah'], 1) }} JP</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Tahun {{ $tahun }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-sky-600">Sertifikat Tercatat</div>
            <div class="text-2xl font-bold text-sky-700 mt-1">{{ $statistik['total_sertifikat'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-amber-600">Menunggu Verifikasi</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ $statistik['menunggu_verifikasi'] }}</div>
        </div>
    </div>

    {{-- Navigasi Tab --}}
    <div class="flex gap-2 border-b border-slate-200 mb-6">
        <a href="{{ route('pengembangan.jp.index', ['tahun' => $tahun, 'tab' => 'logbook']) }}"
           class="px-4 py-2.5 text-sm font-semibold border-b-2 transition {{ $tab === 'logbook' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Logbook Sertifikat Pelatihan
        </a>
        @if($canPrintNominatif)
            <a href="{{ route('pengembangan.jp.index', ['tahun' => $tahun, 'tab' => 'rekap-ip-asn']) }}"
               class="px-4 py-2.5 text-sm font-semibold border-b-2 transition {{ $tab === 'rekap-ip-asn' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
                Rekapitulasi 20 JP & Skor IP ASN Pegawai
            </a>
        @endif
    </div>

    @if($tab === 'logbook' || !$canPrintNominatif)
        {{-- Filter Logbook --}}
        <form method="GET" action="{{ route('pengembangan.jp.index') }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm mb-6">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="tab" value="logbook">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIP, kegiatan, nomor sertifikat..."
                       class="rounded-xl border-slate-300 text-sm">
                <select name="kategori_ip_asn" class="rounded-xl border-slate-300 text-sm">
                    <option value="">Semua Kategori IP ASN</option>
                    <option value="DIKLAT_STRUKTURAL" {{ request('kategori_ip_asn') == 'DIKLAT_STRUKTURAL' ? 'selected' : '' }}>Diklat Struktural (PKP/PKA/PKN)</option>
                    <option value="DIKLAT_FUNGSIONAL" {{ request('kategori_ip_asn') == 'DIKLAT_FUNGSIONAL' ? 'selected' : '' }}>Diklat Jabatan Fungsional</option>
                    <option value="DIKLAT_TEKNIS_20JP" {{ request('kategori_ip_asn') == 'DIKLAT_TEKNIS_20JP' ? 'selected' : '' }}>Diklat Teknis (Min 20 JP)</option>
                    <option value="SEMINAR_WORKSHOP" {{ request('kategori_ip_asn') == 'SEMINAR_WORKSHOP' ? 'selected' : '' }}>Seminar / Workshop / Bimtek / MOOC</option>
                </select>
                <select name="status_verifikasi" class="rounded-xl border-slate-300 text-sm">
                    <option value="">Semua Status Verifikasi</option>
                    <option value="MENUNGGU" {{ request('status_verifikasi') == 'MENUNGGU' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="TERVERIFIKASI" {{ request('status_verifikasi') == 'TERVERIFIKASI' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="DITOLAK" {{ request('status_verifikasi') == 'DITOLAK' ? 'selected' : '' }}>Ditolak</option>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-slate-800 text-white text-sm font-medium rounded-xl px-4 py-2">Filter</button>
                    <a href="{{ route('pengembangan.jp.index', ['tahun' => $tahun, 'tab' => 'logbook']) }}" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 text-sm">Reset</a>
                </div>
            </div>
        </form>

        {{-- Tabel Logbook --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 text-left">Pegawai</th>
                            <th class="px-4 py-3.5 text-left">Kegiatan & Penyelenggara</th>
                            <th class="px-4 py-3.5 text-left">Kategori IP ASN</th>
                            <th class="px-4 py-3.5 text-center">Bobot JP</th>
                            <th class="px-4 py-3.5 text-left">Sertifikat</th>
                            <th class="px-4 py-3.5 text-left">Status</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($daftarPelatihan as $item)
                            @php
                                $pegawai = $item->pegawai;
                                $namaPegawai = $pegawai->nama_lengkap ?? $pegawai->nama ?? '-';
                                $nip = $pegawai->nomor_induk ?? $pegawai->nip_baru ?? $pegawai->nip ?? '-';
                                $badge = $item->badge_verifikasi;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $namaPegawai }}</div>
                                    <div class="text-xs text-slate-500">NIP. {{ $nip }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-800">{{ $item->nama_kegiatan }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->penyelenggara }} ({{ $item->tanggal_mulai->format('d/m/Y') }})</div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-700">
                                    {{ $item->label_kategori_ip_asn }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-xs">
                                        {{ number_format($item->jumlah_jp, 1) }} JP
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    <div class="font-medium text-slate-700">{{ $item->nomor_sertifikat }}</div>
                                    @if($item->file_sertifikat_path)
                                        <a href="{{ asset('storage/' . $item->file_sertifikat_path) }}" target="_blank" class="text-indigo-600 hover:underline font-medium">
                                            Lihat File Sertifikat &rarr;
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right space-x-1">
                                    @if($item->status_verifikasi === 'MENUNGGU' && $isOperatorOrAdmin)
                                        <form method="POST" action="{{ route('pengembangan.jp.verifikasi', $item->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_verifikasi" value="TERVERIFIKASI">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">
                                                Sahkan
                                            </button>
                                        </form>
                                    @endif
                                    @if($isOperatorOrAdmin || $item->status_verifikasi !== 'TERVERIFIKASI')
                                        <form method="POST" action="{{ route('pengembangan.jp.destroy', $item->id) }}" class="inline" onsubmit="return confirm('Hapus catatan sertifikat JP ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 text-xs hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                    Belum ada riwayat pelatihan ber-JP pada tahun {{ $tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $daftarPelatihan->links() }}
            </div>
        </div>
    @else
        {{-- TAB 2: REKAPITULASI 20 JP & SKOR IP ASN PER PEGAWAI (Hanya SuperAdmin, Operator_Kepegawaian, Pimpinan) --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 text-left">Nama Pegawai & Jabatan</th>
                            <th class="px-4 py-3.5 text-left">Status ASN</th>
                            <th class="px-4 py-3.5 text-left w-64">Progres Target JP ({{ $tahun }})</th>
                            <th class="px-4 py-3.5 text-center">Skor Kompetensi IP ASN</th>
                            <th class="px-4 py-3.5 text-center">Status Kewajiban</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($rekapPegawai as $p)
                            @php
                                $a = $p->analisa_jp;
                                $namaPegawai = $p->nama_lengkap ?? $p->nama ?? '-';
                                $nip = $p->nomor_induk ?? $p->nip_baru ?? $p->nip ?? '-';
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $namaPegawai }}</div>
                                    <div class="text-xs text-slate-500">NIP. {{ $nip }} &bull; {{ $p->jabatanAktif->nama_jabatan ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-700">
                                    {{ $p->status_kepegawaian ?? 'PNS' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="font-bold text-slate-800">{{ number_format($a['total_jp_terverifikasi'], 1) }} / {{ $a['target_jp'] }} JP</span>
                                        <span class="font-semibold {{ $a['terpenuhi'] ? 'text-emerald-600' : 'text-amber-600' }}">{{ $a['persentase_target'] }}%</span>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                        <div class="h-2 rounded-full {{ $a['terpenuhi'] ? 'bg-emerald-500' : 'bg-amber-500' }}"
                                             style="width: {{ $a['persentase_target'] }}%"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-800 font-bold text-xs">
                                        {{ number_format($a['skor_kompetensi_ip_asn'], 1) }} / 40.0
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($a['terpenuhi'])
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Terpenuhi</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            Kurang {{ number_format($a['sisa_jp_kurang'], 1) }} JP
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- MODAL CATAT SERTIFIKAT JP --}}
    <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3 mb-4">
                <h3 class="text-lg font-bold text-slate-900">Catat Sertifikat Pengembangan Kompetensi (JP)</h3>
                <button @click="modalTambah = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form method="POST" action="{{ route('pengembangan.jp.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pegawai ASN</label>
                    @if($userRole === 'Pegawai' && Auth::user()->pegawai)
                        <input type="hidden" name="pegawai_id" value="{{ Auth::user()->pegawai->id }}">
                        <input type="text" readonly
                               value="{{ Auth::user()->pegawai->nama_lengkap }} ({{ Auth::user()->pegawai->status_kepegawaian ?? 'PNS' }})"
                               class="w-full rounded-xl border-slate-300 bg-slate-100 text-sm text-slate-700 font-semibold">
                    @else
                        <select name="pegawai_id" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Pilih Pegawai --</option>
                            @foreach($pegawaiList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_lengkap ?? $p->nama }} ({{ $p->status_kepegawaian ?? 'PNS' }})</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Indikator IP ASN</label>
                        <select name="kategori_ip_asn" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="SEMINAR_WORKSHOP">Seminar / Workshop / Bimtek / Webinar / MOOC</option>
                            <option value="DIKLAT_TEKNIS_20JP">Diklat Teknis (Minimal 20 JP)</option>
                            <option value="DIKLAT_FUNGSIONAL">Diklat Jabatan Fungsional</option>
                            <option value="DIKLAT_STRUKTURAL">Diklat Kepemimpinan / Struktural (PKP/PKA/PKN)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bentuk Pengembangan (PerLAN 10/2018)</label>
                        <select name="bentuk_pengembangan" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="WORKSHOP_BIMTEK">Workshop / Bimbingan Teknis (Bimtek)</option>
                            <option value="SEMINAR_WEBINAR">Seminar / Webinar / Konferensi</option>
                            <option value="KLASIKAL_DIKLAT">Pelatihan Klasikal / Diklat</option>
                            <option value="ELEARNING_MOOC">E-Learning / MOOC (LAN / BKN / Kemenkeu)</option>
                            <option value="COACHING_MENTORING">Coaching / Mentoring</option>
                            <option value="MAGANG_PATOK_BANDING">Magang / Patok Banding</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kegiatan Pelatihan / Diklat</label>
                    <input type="text" name="nama_kegiatan" required placeholder="Contoh: Bimtek Pengelolaan Pajak Daerah Berbasis Digital"
                           class="w-full rounded-xl border-slate-300 text-sm">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Instansi Penyelenggara</label>
                        <input type="text" name="penyelenggara" required placeholder="Contoh: BPSDM Prov. NTB / LAN RI"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Jam Pelajaran (JP)</label>
                        <input type="number" step="0.5" min="0.5" name="jumlah_jp" required placeholder="Contoh: 20"
                               class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Sertifikat</label>
                        <input type="text" name="nomor_sertifikat" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Unggah Scan Sertifikat (PDF/JPG/PNG, Maks 5MB)</label>
                    <input type="file" name="file_sertifikat" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600">
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-xl border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Sertifikat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function pelatihanJpApp() {
    return {
        modalTambah: false
    }
}
</script>
@endsection