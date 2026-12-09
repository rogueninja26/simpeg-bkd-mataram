@extends('layouts.app')

@section('title', 'Tugas Belajar & Pencantuman Gelar ASN')

@section('content')
@php
    $institusiOptions = $masterInstitusi ?? [];
    $jurusanMap = $masterJurusan ?? [];
    $allJurusanOptions = collect($jurusanMap)->flatten()->filter()->unique()->values()->all();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="tugasBelajarApp()">
    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tugas Belajar &amp; Pencantuman Gelar</h1>
            <p class="text-sm text-slate-600 mt-1">
                Pengantar/Rekomendasi OPD &amp; pencatatan SK Tugas Belajar (diterbitkan melalui BKPSDM Kota Mataram &amp; ditandatangani Sekretaris Daerah).
            </p>
        </div>
        <button @click="openModalPengajuan()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Ajukan Tugas Belajar / Studi
        </button>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    {{-- Kartu Statistik Ringkas --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Total Riwayat Studi</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $statistik['total'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-indigo-600">Sedang Aktif Kuliah</div>
            <div class="text-2xl font-bold text-indigo-700 mt-1">{{ $statistik['aktif_kuliah'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-amber-600">Dibebaskan dari Jabatan</div>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ $statistik['dibebaskan'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-purple-600">Menunggu Pertek PG BKN</div>
            <div class="text-2xl font-bold text-purple-700 mt-1">{{ $statistik['menunggu_pg'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="text-xs font-medium text-emerald-600">Gelar Sudah Tercantum</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $statistik['selesai_pg'] }}</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('pengembangan.tubel.index') }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIP, prodi, kampus..."
                   class="rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
            <select name="jenis_tubel" class="rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Semua Skema Studi</option>
                <option value="TIDAK_DIBEBASKAN" {{ request('jenis_tubel') == 'TIDAK_DIBEBASKAN' ? 'selected' : '' }}>Tubel Tidak Dibebaskan (PNS)</option>
                <option value="DIBEBASKAN" {{ request('jenis_tubel') == 'DIBEBASKAN' ? 'selected' : '' }}>Tubel Dibebaskan Jabatan (PNS)</option>
                <option value="IZIN_KULIAH_MANDIRI" {{ request('jenis_tubel') == 'IZIN_KULIAH_MANDIRI' ? 'selected' : '' }}>Izin Kuliah Mandiri (PPPK)</option>
            </select>
            <select name="status_tubel" class="rounded-xl border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Semua Status</option>
                <option value="DIAJUKAN" {{ request('status_tubel') == 'DIAJUKAN' ? 'selected' : '' }}>Menunggu SK Tubel</option>
                <option value="AKTIF_KULIAH" {{ request('status_tubel') == 'AKTIF_KULIAH' ? 'selected' : '' }}>Aktif Kuliah</option>
                <option value="LULUS_MENUNGGU_PG" {{ request('status_tubel') == 'LULUS_MENUNGGU_PG' ? 'selected' : '' }}>Lulus - Proses PG BKN</option>
                <option value="SELESAI_PG" {{ request('status_tubel') == 'SELESAI_PG' ? 'selected' : '' }}>Selesai &amp; Gelar Tercantum</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-xl px-4 py-2">Filter</button>
                <a href="{{ route('pengembangan.tubel.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    {{-- Tabel Data --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 text-left">Pegawai &amp; Jabatan</th>
                        <th class="px-4 py-3.5 text-left">Program Studi &amp; Kampus</th>
                        <th class="px-4 py-3.5 text-left">Skema &amp; Ikatan Dinas</th>
                        <th class="px-4 py-3.5 text-left">Legalitas SK &amp; PG BKN</th>
                        <th class="px-4 py-3.5 text-left">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($daftarTubel as $item)
                        @php
                            $pegawai = $item->pegawai;
                            $namaPegawai = $pegawai->nama_lengkap ?? $pegawai->nama ?? '-';
                            $nip = $pegawai->nomor_induk ?? $pegawai->nip_baru ?? $pegawai->nip ?? '-';
                            $badge = $item->badge_status;
                            $scanSkPath = $item->file_sk_path ?? $item->file_sk_tubel_path ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $namaPegawai }}</div>
                                <div class="text-xs text-slate-500">NIP. {{ $nip }}</div>
                                <div class="text-xs text-slate-600 mt-0.5">{{ $pegawai->jabatanAktif->nama_jabatan ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-indigo-900">
                                    {{ $item->jenjang_pendidikan }} - {{ $item->program_studi }}
                                </div>
                                <div class="text-xs text-slate-600">{{ $item->institusi_pendidikan }}</div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium {{ $item->syarat_akreditasi_terpenuhi ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                        Akreditasi {{ $item->akreditasi_prodi }}
                                    </span>
                                    @if($item->is_linier_jabatan)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-sky-50 text-sky-700 border border-sky-200">Linier</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-slate-800">{{ $item->label_jenis_tubel }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Periode: {{ $item->tanggal_mulai->format('d/m/Y') }} s.d. {{ $item->tanggal_selesai_rencana->format('d/m/Y') }}
                                </div>
                                @if($item->masa_ikatan_dinas_bulan > 0)
                                    <div class="text-xs text-amber-700 font-medium mt-0.5">
                                        Ikatan Dinas: {{ $item->masa_ikatan_dinas_bulan }} Bulan
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @if($item->nomor_sk_tubel)
                                    <div class="text-slate-700"><span class="font-semibold">SK Tubel:</span> {{ $item->nomor_sk_tubel }}</div>
                                    <div class="text-[11px] text-slate-500">BKPSDM / Sekda Kota Mataram</div>
                                @else
                                    <div class="text-amber-600 italic">SK Tubel belum dicatat</div>
                                @endif

                                @if($scanSkPath)
                                    <a href="{{ asset('storage/' . $scanSkPath) }}" target="_blank"
                                       class="inline-flex items-center gap-1 mt-1 text-indigo-600 hover:underline font-medium">
                                        Lihat Scan SK
                                    </a>
                                @endif

                                @if($item->nomor_pertek_pg_bkn)
                                    <div class="text-emerald-700 mt-1"><span class="font-semibold">Pertek PG:</span> {{ $item->nomor_pertek_pg_bkn }}</div>
                                @endif

                                @if($item->is_klaim_ak_jf)
                                    <div class="mt-1 inline-flex items-center px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">
                                        +{{ number_format($item->besaran_ak_diklaim, 2) }} AK JF Diklaim
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right space-y-1">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <a href="{{ route('pengembangan.tubel.cetak_sk', $item->id) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-medium transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                        </svg>
                                        Cetak Rekomendasi
                                    </a>

                                    @if($item->status_tubel === 'DIAJUKAN')
                                        <button @click="openModalSk({{ $item->id }}, '{{ addslashes($namaPegawai) }}')"
                                                class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-medium transition">
                                            Catat &amp; Upload SK
                                        </button>
                                    @endif

                                    @if(in_array($item->status_tubel, ['DISETUJUI', 'AKTIF_KULIAH', 'LULUS_MENUNGGU_PG']))
                                        <button @click="openModalPg({{ $item->id }}, '{{ addslashes($namaPegawai) }}', {{ $item->is_linier_jabatan ? 'true' : 'false' }}, '{{ $item->jenis_tubel }}')"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition">
                                            Lulus &amp; PG BKN
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data pengajuan Tugas Belajar atau Pencantuman Gelar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $daftarTubel->links() }}
        </div>
    </div>

    {{-- MODAL 1: PENGAJUAN TUGAS BELAJAR / IZIN KULIAH --}}
    <div x-show="modalPengajuan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b pb-3 mb-4">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Pengajuan Tugas Belajar / Studi Lanjut</h3>
                    <p class="text-xs text-slate-500">OPD menerbitkan Surat Rekomendasi / Pengantar; SK penetapan diterbitkan melalui BKPSDM oleh Sekretaris Daerah.</p>
                </div>
                <button @click="modalPengajuan = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>

            <form method="POST" action="{{ route('pengembangan.tubel.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Pegawai ASN</label>
                    <select name="pegawai_id" x-model="selectedPegawaiId" @change="cekKelayakanPegawai()" required
                            class="w-full rounded-xl border-slate-300 text-sm">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach($pegawaiList as $p)
                            <option value="{{ $p->id }}">{{ $p->nama_lengkap ?? $p->nama }} ({{ $p->status_kepegawaian ?? 'PNS' }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Banner Info Otomatis Status PNS / PPPK & Estimasi AK --}}
                <template x-if="kelayakanInfo">
                    <div class="p-3.5 rounded-xl border text-xs space-y-1"
                         :class="kelayakanInfo.is_pppk ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-indigo-50 border-indigo-200 text-indigo-900'">
                        <div class="font-bold" x-text="'Status Kepegawaian: ' + kelayakanInfo.status_kepegawaian"></div>
                        <template x-if="kelayakanInfo.is_pppk">
                            <div>PPPK hanya dapat mengajukan <strong>Izin Kuliah Mandiri di luar jam dinas</strong> (tidak mengubah golongan gaji secara otomatis).</div>
                        </template>
                        <template x-if="!kelayakanInfo.is_pppk && kelayakanInfo.is_jf">
                            <div x-text="'Pegawai Jabatan Fungsional terdeteksi: Jika program studi linier, setelah lulus berhak klaim +25% AK KP (' + kelayakanInfo.estimasi_ak_25 + ' AK).'"></div>
                        </template>
                    </div>
                </template>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Skema Studi (SE MenPANRB 28/2021)</label>
                        <select name="jenis_tubel" x-model="formTubel.jenis_tubel" required class="w-full rounded-xl border-slate-300 text-sm">
                            <template x-if="!kelayakanInfo || !kelayakanInfo.is_pppk">
                                <option value="TIDAK_DIBEBASKAN">Tugas Belajar Tidak Dibebaskan (Biaya Mandiri)</option>
                            </template>
                            <template x-if="!kelayakanInfo || !kelayakanInfo.is_pppk">
                                <option value="DIBEBASKAN">Tugas Belajar Dibebaskan dari Jabatan</option>
                            </template>
                            <template x-if="!kelayakanInfo || kelayakanInfo.is_pppk">
                                <option value="IZIN_KULIAH_MANDIRI">Izin Kuliah Mandiri Luar Jam Dinas (PPPK)</option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Pembiayaan</label>
                        <select name="sumber_biaya" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="MANDIRI">Biaya Mandiri</option>
                            <option value="APBD_PEMKOT">APBD Pemkot Mataram</option>
                            <option value="BEASISWA_EKSTERNAL">Beasiswa Eksternal (LPDP / Kemenkominfo / dll)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenjang</label>
                        <select name="jenjang_pendidikan" x-model="jenjangDipilih" @change="onJenjangChange()" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="D3">D3 / Diploma III</option>
                            <option value="S1">S1 / Sarjana</option>
                            <option value="D4">D4 / Sarjana Terapan</option>
                            <option value="S2">S2 / Magister</option>
                            <option value="S3">S3 / Doktor</option>
                            <option value="PROFESI">Profesi</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Program Studi (Master Pendidikan)</label>
                        <select name="program_studi" x-model="programStudiDipilih" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Pilih Program Studi dari Master Pendidikan --</option>
                            <template x-for="prodi in availableProdi()" :key="prodi">
                                <option :value="prodi" x-text="prodi"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Perguruan Tinggi / Institusi (Master Pendidikan)</label>
                        <select name="institusi_pendidikan" x-model="institusiDipilih" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="">-- Pilih Perguruan Tinggi / Institusi --</option>
                            @foreach($institusiOptions as $kampus)
                                <option value="{{ $kampus }}">{{ $kampus }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Akreditasi Prodi</label>
                        <select name="akreditasi_prodi" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="UNGGUL">Unggul</option>
                            <option value="A">A</option>
                            <option value="BAIK_SEKALI" selected>Baik Sekali</option>
                            <option value="B">B</option>
                            <option value="BAIK">Baik</option>
                            <option value="C">C</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai Perkuliahan</label>
                        <input type="date" name="tanggal_mulai" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai_rencana" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_linier_jabatan" name="is_linier_jabatan" value="1" checked class="rounded border-slate-300 text-indigo-600">
                    <label for="is_linier_jabatan" class="text-xs text-slate-700 font-medium">
                        Program studi linier dengan tugas jabatan / rumpun Jabatan Fungsional saat ini
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="modalPengajuan = false" class="px-4 py-2 rounded-xl border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Simpan Pengajuan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: CATAT NOMOR & UPLOAD SCAN SK TUGAS BELAJAR (BKPSDM / SEKDA) --}}
    <div x-show="modalSk" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900 mb-1">Catat &amp; Upload SK Tugas Belajar</h3>
            <p class="text-xs text-slate-500 mb-4" x-text="'Pegawai: ' + activeNama + ' — SK diterbitkan melalui BKPSDM & ditandatangani Sekretaris Daerah Kota Mataram.'"></p>
            <form method="POST" enctype="multipart/form-data" :action="'/pengembangan-kompetensi/tugas-belajar/' + activeId + '/terbitkan-sk'" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK Tugas Belajar</label>
                    <input type="text" name="nomor_sk_tubel" required placeholder="800.1.4/ .../BKPSDM/2026" class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal SK</label>
                    <input type="date" name="tanggal_sk_tubel" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Unggah Scan SK Tugas Belajar (PDF / Gambar, Maks 5MB)</label>
                    <input type="file" name="file_sk_tubel" accept="application/pdf,image/jpeg,image/png"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="modalSk = false" class="px-4 py-2 rounded-xl border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 text-white text-sm font-semibold">Simpan Nomor &amp; Scan SK</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 3: KELULUSAN, PENCANTUMAN GELAR BKN & KLAIM 25% AK JF --}}
    <div x-show="modalPg" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900 mb-1">Kelulusan &amp; Pencantuman Gelar (PG BKN)</h3>
            <p class="text-xs text-slate-500 mb-4" x-text="'Pegawai: ' + activeNama"></p>
            <form method="POST" :action="'/pengembangan-kompetensi/tugas-belajar/' + activeId + '/pencantuman-gelar'" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lulus Yudisium</label>
                        <input type="date" name="tanggal_lulus_aktual" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Ijazah</label>
                        <input type="date" name="tanggal_ijazah" required class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Ijazah</label>
                    <input type="text" name="nomor_ijazah" required class="w-full rounded-xl border-slate-300 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Pertek PG BKN (Opsional jika masih proses)</label>
                        <input type="text" name="nomor_pertek_pg_bkn" placeholder="KP-26527..." class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Pertek PG</label>
                        <input type="date" name="tanggal_pertek_pg_bkn" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Depan Baru</label>
                        <input type="text" name="gelar_depan_baru" placeholder="Dr." class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Belakang Baru</label>
                        <input type="text" name="gelar_belakang_baru" placeholder="S.Kom., M.Kom." class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                </div>

                <template x-if="activeLinier && activeJenis !== 'IZIN_KULIAH_MANDIRI'">
                    <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 flex items-start gap-2.5">
                        <input type="checkbox" id="klaim_ak_25_jf" name="klaim_ak_25_jf" value="1" checked class="mt-0.5 rounded border-indigo-300 text-indigo-600">
                        <label for="klaim_ak_25_jf" class="text-xs text-indigo-950">
                            <strong>Suntikkan Otomatis 25% AK Peningkatan Pendidikan</strong> ke Logbook PAK e-Kinerja &amp; hitung ulang proyeksi Kenaikan Pangkat (khusus Jabatan Fungsional).
                        </label>
                    </div>
                </template>

                <div class="flex justify-end gap-2 pt-3 border-t">
                    <button type="button" @click="modalPg = false" class="px-4 py-2 rounded-xl border text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold">Simpan &amp; Proses Gelar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function tugasBelajarApp() {
    const masterJurusan = @json($jurusanMap);
    const allJurusan = @json($allJurusanOptions);

    return {
        modalPengajuan: false,
        modalSk: false,
        modalPg: false,
        selectedPegawaiId: '',
        kelayakanInfo: null,
        activeId: null,
        activeNama: '',
        activeLinier: false,
        activeJenis: '',
        jenjangDipilih: 'S2',
        programStudiDipilih: '',
        institusiDipilih: '',
        formTubel: { jenis_tubel: 'TIDAK_DIBEBASKAN' },

        availableProdi() {
            let list = [];
            if (['S2', 'S3'].includes(this.jenjangDipilih)) {
                list = masterJurusan['PASCASARJANA'] || [];
            } else if (['S1', 'D4'].includes(this.jenjangDipilih)) {
                list = masterJurusan['SARJANA'] || [];
            } else if (['D3'].includes(this.jenjangDipilih)) {
                list = masterJurusan['DIPLOMA'] || [];
            }
            if (!list || list.length === 0) {
                list = allJurusan;
            }
            return list;
        },

        onJenjangChange() {
            const list = this.availableProdi();
            if (!list.includes(this.programStudiDipilih)) {
                this.programStudiDipilih = '';
            }
        },

        openModalPengajuan() {
            this.selectedPegawaiId = '';
            this.kelayakanInfo = null;
            this.jenjangDipilih = 'S2';
            this.programStudiDipilih = '';
            this.institusiDipilih = '';
            this.modalPengajuan = true;
        },

        async cekKelayakanPegawai() {
            if (!this.selectedPegawaiId) {
                this.kelayakanInfo = null;
                return;
            }
            const res = await fetch(`/pengembangan-kompetensi/tugas-belajar/cek-kelayakan/${this.selectedPegawaiId}`);
            this.kelayakanInfo = await res.json();
            this.formTubel.jenis_tubel = this.kelayakanInfo.is_pppk ? 'IZIN_KULIAH_MANDIRI' : 'TIDAK_DIBEBASKAN';
        },

        openModalSk(id, nama) {
            this.activeId = id;
            this.activeNama = nama;
            this.modalSk = true;
        },

        openModalPg(id, nama, isLinier, jenis) {
            this.activeId = id;
            this.activeNama = nama;
            this.activeLinier = isLinier;
            this.activeJenis = jenis;
            this.modalPg = true;
        }
    }
}
</script>
@endsection