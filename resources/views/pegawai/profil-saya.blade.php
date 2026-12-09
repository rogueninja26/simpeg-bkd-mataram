@extends('layouts.app')

@section('title', 'Profil & e-File Saya - SIMPEG BKD Kota Mataram')

@section('content')
@php
    $namaLengkapGelar = trim(
        ($pegawai->gelar_depan ? $pegawai->gelar_depan . ' ' : '') .
        $pegawai->nama_lengkap .
        ($pegawai->gelar_belakang ? ', ' . $pegawai->gelar_belakang : '')
    );
    $pendTerakhir = $riwayatPendidikan->first();
    $jumlahValid = $dokumenList->where('status_verifikasi', 'Valid')->count();
    $jumlahPending = $dokumenList->where('status_verifikasi', 'Pending')->count();
@endphp

<div x-data="{
        openEditProfil: false,
        openUploadEfile: false,
        jenjangPendidikan: @js(old('jenjang', $pendTerakhir->jenjang ?? '')),
        previewTitle: '',
        previewSubtitle: '',
        previewUrl: null,
        bukaPreview(title, subtitle, url) {
            this.previewTitle = title;
            this.previewSubtitle = subtitle;
            this.previewUrl = url;
        }
     }"
     class="flex flex-col w-full pb-space-2xl space-y-space-lg">

    <!-- Header Banner -->
    <div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-[11px] uppercase tracking-wider font-bold">
                    Layanan Mandiri Aparatur
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary font-label-sm text-[11px] uppercase tracking-wider font-bold">
                    {{ $pegawai->status_teks }}
                </span>
            </div>
            <h2 class="font-headline-lg text-headline-lg text-primary tracking-tight">Profil &amp; Arsip Digital (e-File) Saya</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Periksa kelengkapan data kepegawaian Anda, perbarui data pribadi serta riwayat pendidikan terakhir secara mandiri, dan unggah berkas PDF kepegawaian untuk diverifikasi Operator BKD.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-space-sm shrink-0">
            <button type="button" @click="openEditProfil = true"
                    class="flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-secondary hover:bg-secondary/90 text-on-secondary font-label-lg text-label-lg shadow-sm transition-all">
                <span class="material-symbols-outlined text-[18px]">edit_document</span>
                <span>Edit Profil &amp; Pendidikan</span>
            </button>
            <button type="button" @click="openUploadEfile = true"
                    class="flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg shadow-sm transition-all">
                <span class="material-symbols-outlined text-[18px]">upload_file</span>
                <span>Unggah PDF e-File</span>
            </button>
        </div>
    </div>

    <!-- Grid Utama: Profil (Kiri 7 Kolom) & e-File (Kanan 5 Kolom) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg items-start">

        <!-- KIRI: Informasi Profil Kepegawaian & Identitas Pribadi -->
        <div class="xl:col-span-7 space-y-space-md">
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <!-- Header Kartu Profil -->
                <div class="flex items-center gap-space-md pb-space-sm border-b border-outline-variant/30">
                    <div class="w-16 h-16 rounded-2xl bg-primary-container text-on-primary flex items-center justify-center font-headline-md text-xl font-bold shadow-sm shrink-0">
                        {{ strtoupper(substr($pegawai->nama_lengkap, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-headline-lg text-lg font-bold text-primary leading-tight">{{ $namaLengkapGelar }}</h3>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-on-surface-variant mt-1">
                            <span class="font-tabular-data flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">badge</span>
                                <span>NIP / ID: {{ $pegawai->nomor_induk }}</span>
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">corporate_fare</span>
                                <span>{{ $pegawai->nama_unit ?? 'Belum Ditempatkan' }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Jabatan & Posisi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl bg-surface-container-low space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Jabatan Aktif</span>
                        <div class="font-headline-sm text-sm font-bold text-primary">{{ $pegawai->nama_jabatan ?? '-' }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-surface-container-low space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Pola Waktu Kerja</span>
                        <div class="font-headline-sm text-sm font-bold text-secondary">{{ $pegawai->nama_pola ?? 'Reguler' }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-surface-container-low space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Kelas Jabatan / TMT Masuk</span>
                        <div class="font-headline-sm text-sm font-bold text-on-surface font-tabular-data">
                            Kelas {{ $pegawai->kelas_jabatan ?? '-' }} &bull; TMT {{ $pegawai->tmt_awal_masuk ? \Carbon\Carbon::parse($pegawai->tmt_awal_masuk)->format('d/m/Y') : '-' }}
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-surface-container-low space-y-0.5">
                        <span class="font-label-sm text-[11px] text-on-surface-variant uppercase">Pendidikan Terakhir</span>
                        <div class="font-headline-sm text-sm font-bold text-primary truncate">
                            @if($pendTerakhir)
                                {{ $pendTerakhir->jenjang }} {{ $pendTerakhir->jurusan_prodi ? $pendTerakhir->jurusan_prodi . ' — ' : '— ' }}{{ $pendTerakhir->nama_institusi }} ({{ $pendTerakhir->tahun_lulus }})
                            @else
                                {{ $pegawai->pendidikan_terakhir_jenjang ?? 'Belum Diisi' }}
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Detail Identitas Pribadi & Kontak -->
                <div class="pt-2 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-headline-sm text-sm font-bold text-primary">Identitas Pribadi, Kontak &amp; Pendidikan</h4>
                        <button type="button" @click="openEditProfil = true" class="text-xs font-semibold text-secondary hover:underline flex items-center gap-1">
                            <span class="material-symbols-outlined text-[15px]">edit</span>
                            <span>Lengkapi / Ubah Data</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-surface border border-outline-variant/30 text-sm">
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">NIK Kependudukan</span>
                            <span class="font-tabular-data font-semibold text-on-surface">{{ $pegawai->nik ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">NPWP Pajak</span>
                            <span class="font-tabular-data font-semibold text-on-surface">{{ $pegawai->npwp ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Tempat, Tanggal Lahir</span>
                            <span class="font-semibold text-on-surface">
                                {{ ($pegawai->tempat_lahir ?? '-') . ', ' . ($pegawai->tgl_lahir ? \Carbon\Carbon::parse($pegawai->tgl_lahir)->format('d/m/Y') : '-') }}
                            </span>
                        </div>
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Jenis Kelamin</span>
                            <span class="font-semibold text-on-surface">{{ ($pegawai->gender_teks ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' }}</span>
                        </div>
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">No. HP / WhatsApp</span>
                            <span class="font-tabular-data font-semibold text-on-surface">{{ $pegawai->no_hp ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Email Kedinasan / Pribadi</span>
                            <span class="font-semibold text-on-surface break-all">{{ $pegawai->email ?: '-' }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Alamat Domisili</span>
                            <span class="text-on-surface">{{ $pegawai->alamat_domisili ?: '-' }}</span>
                        </div>
                        @if($pendTerakhir)
                            <div class="sm:col-span-2 pt-2 border-t border-outline-variant/25 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="block font-label-sm text-[11px] text-on-surface-variant uppercase">Detail Ijazah Terakhir</span>
                                    <span class="font-semibold text-on-surface">
                                        {{ $pendTerakhir->jenjang }} &bull; {{ $pendTerakhir->nama_institusi }}
                                        {{ $pendTerakhir->jurusan_prodi ? '(' . $pendTerakhir->jurusan_prodi . ')' : '' }}
                                        &bull; Lulus {{ $pendTerakhir->tahun_lulus }}
                                        {{ $pendTerakhir->nomor_ijazah ? '• No: ' . $pendTerakhir->nomor_ijazah : '' }}
                                    </span>
                                </div>
                                @if(!empty($pendTerakhir->ijazah_url))
                                    <button type="button"
                                            @click='bukaPreview(@json("Ijazah " . $pendTerakhir->jenjang), @json($pendTerakhir->nama_institusi), @json($pendTerakhir->ijazah_url))'
                                            class="px-2.5 py-1 rounded-lg bg-primary-container/15 text-primary text-xs font-semibold hover:bg-primary-container/25">
                                        Lihat Ijazah PDF
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- KANAN: Arsip Dokumen Digital (e-File) Saya -->
        <div class="xl:col-span-5 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
            <div class="flex items-start justify-between gap-2 pb-3 border-b border-outline-variant/30">
                <div>
                    <h3 class="font-headline-sm text-base font-bold text-primary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[20px]">folder_shared</span>
                        <span>Berkas Digital (e-File) Saya</span>
                    </h3>
                    <p class="text-xs text-on-surface-variant mt-0.5">
                        Total {{ $dokumenList->count() }} berkas ({{ $jumlahValid }} Valid, {{ $jumlahPending }} Menunggu Verifikasi).
                    </p>
                </div>
                <button type="button" @click="openUploadEfile = true"
                        class="px-3 py-1.5 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container shrink-0 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">add</span>
                    <span>Unggah</span>
                </button>
            </div>

            <div class="space-y-2.5 max-h-[620px] overflow-y-auto pr-1">
                @forelse($dokumenList as $doc)
                    <div class="p-3.5 rounded-xl bg-surface hover:bg-surface-container-low border border-outline-variant/25 transition-all space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-error-container/50 text-error flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-headline-sm text-xs font-bold text-primary">{{ $doc->kategori_dokumen }}</span>
                                        @if($doc->status_verifikasi === 'Valid')
                                            <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-bold uppercase">Valid</span>
                                        @elseif($doc->status_verifikasi === 'Ditolak')
                                            <span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container text-[10px] font-bold uppercase">Ditolak</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">Pending</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-on-surface-variant truncate mt-0.5">{{ $doc->nama_file }}</div>
                                    <div class="text-[11px] text-on-surface-variant/80 mt-0.5">
                                        Diunggah: {{ $doc->uploaded_at ? \Carbon\Carbon::parse($doc->uploaded_at)->format('d/m/Y H:i') : '-' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if(!empty($doc->catatan_operator))
                            <div class="px-2.5 py-1.5 rounded-lg bg-error-container/40 text-on-error-container text-[11px]">
                                <strong>Catatan Operator:</strong> {{ $doc->catatan_operator }}
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button type="button"
                                    @click='bukaPreview(@json($doc->kategori_dokumen), @json($doc->nama_file), @json($doc->file_url))'
                                    class="px-2.5 py-1 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface text-xs font-semibold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[15px]">visibility</span>
                                <span>Pratinjau PDF</span>
                            </button>

                            @if($doc->status_verifikasi !== 'Valid')
                                <form action="{{ route('pegawai.profil-saya.efile.destroy', $doc->id) }}" method="POST"
                                      onsubmit="return confirm('Hapus berkas {{ $doc->nama_file }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-lg bg-error-container/50 hover:bg-error text-error hover:text-on-error text-xs font-semibold flex items-center gap-1 transition-colors">
                                        <span class="material-symbols-outlined text-[15px]">delete</span>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 rounded-xl bg-surface border border-dashed border-outline-variant text-center space-y-2">
                        <span class="material-symbols-outlined text-on-surface-variant text-[36px]">folder_off</span>
                        <p class="text-xs text-on-surface-variant">Belum ada dokumen e-File yang Anda unggah.</p>
                        <button type="button" @click="openUploadEfile = true"
                                class="px-3.5 py-1.5 rounded-xl bg-primary text-on-primary text-xs font-semibold">
                            Unggah Dokumen Pertama
                        </button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL EDIT PROFIL LENGKAP & RIWAYAT PENDIDIKAN TERAKHIR             -->
    <!-- =================================================================== -->
    <div x-show="openEditProfil" x-cloak class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="openEditProfil = false" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-4xl max-h-[92vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center sticky top-0 bg-surface-container-lowest z-10">
                <div>
                    <h3 class="font-headline-sm text-lg font-bold text-primary">Edit Profil Lengkap &amp; Pendidikan Terakhir</h3>
                    <p class="text-xs text-on-surface-variant">{{ $pegawai->nama_lengkap }} ({{ $pegawai->nomor_induk }})</p>
                </div>
                <button type="button" @click="openEditProfil = false" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
            </div>

            <form action="{{ route('pegawai.profil-saya.update') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                @csrf
                @method('PUT')

                <!-- Bagian A: Data Kepegawaian SK (Read-Only) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-headline-sm text-xs font-bold uppercase tracking-wider text-primary">A. Data Kepegawaian &amp; Penempatan (Sesuai SK BKD)</h4>
                        <span class="text-[11px] text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full font-semibold">Hanya Diubah Operator BKD</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 p-4 rounded-xl bg-surface-container-low border border-outline-variant/30">
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">NIP / Nomor Induk</label>
                            <input type="text" readonly value="{{ $pegawai->nomor_induk }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs font-tabular-data">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">Nama Lengkap (Tanpa Gelar)</label>
                            <input type="text" readonly value="{{ $pegawai->nama_lengkap }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">NIK Kependudukan</label>
                            <input type="text" readonly value="{{ $pegawai->nik }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs font-tabular-data">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">Status Kepegawaian</label>
                            <input type="text" readonly value="{{ $pegawai->status_teks }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">TMT Awal Masuk</label>
                            <input type="text" readonly value="{{ $pegawai->tmt_awal_masuk ? \Carbon\Carbon::parse($pegawai->tmt_awal_masuk)->format('d/m/Y') : '-' }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">Pola Kerja</label>
                            <input type="text" readonly value="{{ $pegawai->nama_pola ?? 'Reguler' }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">Unit Kerja / Bidang Aktif</label>
                            <input type="text" readonly value="{{ $pegawai->nama_unit ?? '-' }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block font-label-sm text-[11px] font-semibold text-on-surface-variant mb-1">Jabatan Aktif</label>
                            <input type="text" readonly value="{{ $pegawai->nama_jabatan ?? '-' }}" class="w-full rounded-xl bg-surface-container text-on-surface-variant border border-outline-variant/40 px-3 py-2 text-xs">
                        </div>
                    </div>
                </div>

                <!-- Bagian B: Identitas Pribadi & Kontak (Editable) -->
                <div class="space-y-3">
                    <h4 class="font-headline-sm text-xs font-bold uppercase tracking-wider text-primary">B. Identitas Pribadi, Gelar &amp; Kontak</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Depan</label>
                            <input type="text" name="gelar_depan" value="{{ old('gelar_depan', $pegawai->gelar_depan) }}"
                                   placeholder="Drs., Ir., Hj."
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Gelar Belakang</label>
                            <input type="text" name="gelar_belakang" value="{{ old('gelar_belakang', $pegawai->gelar_belakang) }}"
                                   placeholder="S.Kom., M.M."
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tempat Lahir <span class="text-error">*</span></label>
                            <input type="text" name="tempat_lahir" required value="{{ old('tempat_lahir', $pegawai->tempat_lahir) }}"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tanggal Lahir <span class="text-error">*</span></label>
                            <input type="date" name="tgl_lahir" required value="{{ old('tgl_lahir', $pegawai->tgl_lahir) }}"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Jenis Kelamin <span class="text-error">*</span></label>
                            <select name="jenis_kelamin" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                                <option value="L" {{ old('jenis_kelamin', $pegawai->gender_teks) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin', $pegawai->gender_teks) === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">NPWP Pajak</label>
                            <input type="text" name="npwp" value="{{ old('npwp', $pegawai->npwp) }}"
                                   placeholder="Nomor NPWP 15/16 digit"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp', $pegawai->no_hp) }}"
                                   placeholder="0812xxxxxxxx"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email', $pegawai->email) }}"
                                   placeholder="nama@mataramkota.go.id"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Alamat Domisili Lengkap</label>
                            <textarea name="alamat_domisili" rows="2"
                                      class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">{{ old('alamat_domisili', $pegawai->alamat_domisili) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Bagian C: Riwayat Pendidikan Terakhir (Selengkap Form SuperAdmin) -->
                <div class="space-y-3 pt-2 border-t border-outline-variant/30">
                    <h4 class="font-headline-sm text-xs font-bold uppercase tracking-wider text-primary">C. Riwayat Pendidikan Terakhir</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Jenjang Pendidikan</label>
                            <select name="jenjang" x-model="jenjangPendidikan" class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                                <option value="">-- Pilih Jenjang Pendidikan --</option>
                                @foreach(['SD', 'SMP', 'SMA/SMK', 'D-I', 'D-II', 'D-III', 'D-IV', 'S-1', 'S-2', 'S-3'] as $jjg)
                                    <option value="{{ $jjg }}" {{ old('jenjang', $pendTerakhir->jenjang ?? '') === $jjg ? 'selected' : '' }}>{{ $jjg }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tahun Lulus</label>
                            <input type="number" name="tahun_lulus" min="1960" max="{{ date('Y') + 1 }}"
                                   value="{{ old('tahun_lulus', $pendTerakhir->tahun_lulus ?? '') }}"
                                   placeholder="Contoh: 2016"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Nama Universitas / Sekolah</label>
                            <input type="text" name="nama_institusi"
                                   value="{{ old('nama_institusi', $pendTerakhir->nama_institusi ?? '') }}"
                                   placeholder="Contoh: Universitas Mataram"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div x-show="jenjangPendidikan && !['SD', 'SMP'].includes(jenjangPendidikan)">
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Jurusan / Program Studi</label>
                            <input type="text" name="jurusan_prodi"
                                   value="{{ old('jurusan_prodi', $pendTerakhir->jurusan_prodi ?? '') }}"
                                   placeholder="Contoh: Teknik Informatika / Akuntansi"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Nomor Ijazah</label>
                            <input type="text" name="nomor_ijazah"
                                   value="{{ old('nomor_ijazah', $pendTerakhir->nomor_ijazah ?? '') }}"
                                   placeholder="Nomor seri ijazah"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div>
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Tanggal Ijazah</label>
                            <input type="date" name="tanggal_ijazah"
                                   value="{{ old('tanggal_ijazah', $pendTerakhir->tanggal_ijazah ?? '') }}"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Unggah Scan Ijazah Terakhir (PDF, Maks. 5 MB)</label>
                            <input type="file" name="file_ijazah" accept="application/pdf"
                                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-on-primary file:text-xs file:font-semibold">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2 sticky bottom-0 bg-surface-container-lowest py-3">
                    <button type="button" @click="openEditProfil = false" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-secondary text-on-secondary font-label-md text-sm font-semibold">Simpan Semua Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL UNGGAH DOKUMEN E-FILE SAYA                                    -->
    <!-- =================================================================== -->
    <div x-show="openUploadEfile" x-cloak class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="openUploadEfile = false" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg">
            <div class="px-6 py-4 border-b border-outline-variant/30 flex justify-between items-center">
                <div>
                    <h3 class="font-headline-sm text-lg font-bold text-primary">Unggah Dokumen e-File (PDF)</h3>
                    <p class="text-xs text-on-surface-variant mt-0.5">Berkas akan diperiksa dan divalidasi oleh Operator Kepegawaian.</p>
                </div>
                <button type="button" @click="openUploadEfile = false" class="text-on-surface-variant hover:text-on-surface text-2xl leading-none">&times;</button>
            </div>

            <form action="{{ route('pegawai.profil-saya.efile.upload') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Kategori Dokumen <span class="text-error">*</span></label>
                    <select name="kategori_dokumen" required class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface">
                        <option value="SK CPNS / Pengangkatan Awal">SK CPNS / Pengangkatan Awal</option>
                        <option value="SK PNS / SK PPPK / SPK Kontrak">SK PNS / SK PPPK / SPK Kontrak</option>
                        <option value="Ijazah Terakhir">Ijazah Terakhir</option>
                        <option value="Transkrip Nilai Terakhir">Transkrip Nilai Terakhir</option>
                        <option value="KTP">KTP</option>
                        <option value="Kartu Keluarga">Kartu Keluarga</option>
                        <option value="Buku Rekening Gaji">Buku Rekening Gaji</option>
                        <option value="Dokumen Pendukung Lainnya">Dokumen Pendukung Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-xs font-semibold text-on-surface mb-1">Berkas PDF (Maks. 5 MB) <span class="text-error">*</span></label>
                    <input type="file" name="file_pdf" accept="application/pdf" required
                           class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-on-primary file:text-xs file:font-semibold">
                </div>
                <div class="pt-4 border-t border-outline-variant/30 flex justify-end gap-2">
                    <button type="button" @click="openUploadEfile = false" class="px-4 py-2 rounded-xl bg-surface-container-high text-on-surface font-label-md text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-on-primary font-label-md text-sm font-semibold">Unggah Berkas</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL PRATINJAU PDF E-FILE                                          -->
    <!-- =================================================================== -->
    <div x-show="previewUrl" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.outside="previewUrl = null" class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-4xl h-[88vh] flex flex-col overflow-hidden">
            <div class="px-6 py-3.5 border-b border-outline-variant/30 flex justify-between items-center">
                <div class="min-w-0 pr-4">
                    <h3 class="font-headline-sm text-base font-bold text-primary truncate" x-text="previewTitle"></h3>
                    <p class="text-xs text-on-surface-variant truncate" x-text="previewSubtitle"></p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="previewUrl" target="_blank" class="px-3 py-1.5 rounded-lg bg-surface-container-high text-on-surface text-xs font-semibold flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        <span>Tab Baru</span>
                    </a>
                    <button type="button" @click="previewUrl = null" class="text-2xl leading-none px-1">&times;</button>
                </div>
            </div>
            <div class="flex-1 bg-surface-container">
                <iframe :src="previewUrl" class="w-full h-full border-0"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection