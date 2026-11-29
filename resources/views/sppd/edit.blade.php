@extends('layouts.app')

@section('title', 'Edit SPT / SPPD')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Edit Surat Tugas & SPPD</h1>
            <p class="text-sm text-slate-500 mt-1">
                Perubahan jadwal atau peserta akan otomatis menyinkronkan ulang rekap dinas luar bulanan.
            </p>
        </div>
        <a href="{{ route('sppd.show', $sppd->id) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800 space-y-1">
            <div class="font-semibold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">error</span>
                Validasi Gagal:
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('sppd.update', $sppd->id) }}" method="POST" enctype="multipart/form-data"
          class="bg-surface-container-lowest rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        {{-- Informasi Dokumen --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Nomor Surat Tugas (ST) <span class="text-rose-600">*</span>
                </label>
                <input type="text" name="nomor_st" value="{{ old('nomor_st', $sppd->nomor_st) }}" required
                       placeholder="Contoh: 090/142/BKD/2026"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Nomor SPPD (Opsional)
                </label>
                <input type="text" name="nomor_sppd" value="{{ old('nomor_sppd', $sppd->nomor_sppd) }}"
                       placeholder="Contoh: 094/088/BKD/2026"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Kategori Tujuan <span class="text-rose-600">*</span>
                </label>
                <select name="kategori_tujuan" required
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
                    <option value="Dalam_Kota" {{ old('kategori_tujuan', $sppd->kategori_tujuan) === 'Dalam_Kota' ? 'selected' : '' }}>Dalam Kota</option>
                    <option value="Luar_Daerah" {{ old('kategori_tujuan', $sppd->kategori_tujuan) === 'Luar_Daerah' ? 'selected' : '' }}>Luar Daerah</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Lokasi Tujuan <span class="text-rose-600">*</span>
                </label>
                <input type="text" name="lokasi_tujuan" value="{{ old('lokasi_tujuan', $sppd->lokasi_tujuan) }}" required
                       placeholder="Contoh: Kementerian Keuangan RI, Jakarta Pusat"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tanggal Berangkat <span class="text-rose-600">*</span>
                </label>
                <input type="date" name="tgl_berangkat"
                       value="{{ old('tgl_berangkat', optional($sppd->tgl_berangkat)->format('Y-m-d')) }}" required
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tanggal Kembali <span class="text-rose-600">*</span>
                </label>
                <input type="date" name="tgl_kembali"
                       value="{{ old('tgl_kembali', optional($sppd->tgl_kembali)->format('Y-m-d')) }}" required
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Sumber Anggaran
                </label>
                <input type="text" name="sumber_anggaran"
                       value="{{ old('sumber_anggaran', $sppd->sumber_anggaran) }}"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Ganti Scan ST / SPPD (PDF, Maks 5MB)
                </label>
                <input type="file" name="file_st" accept="application/pdf"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary-container file:text-on-primary-container hover:file:opacity-90">
                @if($sppd->file_st_path)
                    <p class="text-xs text-slate-500 mt-1">
                        File saat ini:
                        <a href="{{ Storage::url($sppd->file_st_path) }}" target="_blank" class="text-primary font-semibold hover:underline">
                            Lihat PDF terlampir
                        </a> (kosongkan jika tidak ingin mengganti).
                    </p>
                @endif
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                Maksud Perjalanan Dinas <span class="text-rose-600">*</span>
            </label>
            <textarea name="maksud_perjalanan" rows="3" required
                      placeholder="Uraikan dasar surat undangan/kegiatan dan tujuan pelaksanaan tugas..."
                      class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">{{ old('maksud_perjalanan', $sppd->maksud_perjalanan) }}</textarea>
        </div>

        {{-- Daftar Peserta Tim --}}
        <div class="border-t border-slate-200 pt-5 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tim Peserta Perjalanan Dinas</h2>
                    <p class="text-xs text-slate-500">Pilih pegawai beserta perannya dalam tim (Penanggung Jawab, Ketua Tim, Anggota).</p>
                </div>
                <button type="button" id="btn-add-peserta"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-primary-container text-on-primary-container text-xs font-semibold hover:opacity-90">
                    <span class="material-symbols-outlined text-[17px]">person_add</span>
                    Tambah Peserta
                </button>
            </div>

            <div id="peserta-container" class="space-y-2.5">
                @php
                    $defaultPeserta = $sppd->peserta->map(function ($item) {
                        return [
                            'pegawai_id' => $item->pegawai_id,
                            'peran_tim'  => $item->peran_tim,
                        ];
                    })->toArray();

                    $formPeserta = old('peserta', !empty($defaultPeserta) ? $defaultPeserta : [['pegawai_id' => '', 'peran_tim' => 'Ketua_Tim']]);
                @endphp

                @foreach($formPeserta as $idx => $row)
                    <div class="peserta-row grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div class="md:col-span-7">
                            <select name="peserta[{{ $idx }}][pegawai_id]" required
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                                <option value="">-- Pilih Pegawai --</option>
                                @foreach($pegawaiList as $peg)
                                    <option value="{{ $peg->id }}" {{ (string) ($row['pegawai_id'] ?? '') === (string) $peg->id ? 'selected' : '' }}>
                                        {{ $peg->nama_lengkap }} ({{ $peg->nomor_induk }}) — {{ optional($peg->jabatanAktif)->nama_jabatan ?? '-' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-4">
                            <select name="peserta[{{ $idx }}][peran_tim]" required
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                                <option value="Penanggung_Jawab" {{ ($row['peran_tim'] ?? '') === 'Penanggung_Jawab' ? 'selected' : '' }}>Penanggung Jawab</option>
                                <option value="Ketua_Tim" {{ ($row['peran_tim'] ?? '') === 'Ketua_Tim' ? 'selected' : '' }}>Ketua Tim</option>
                                <option value="Anggota" {{ ($row['peran_tim'] ?? '') === 'Anggota' ? 'selected' : '' }}>Anggota</option>
                            </select>
                        </div>

                        <div class="md:col-span-1 flex justify-end">
                            <button type="button" onclick="removePesertaRow(this)"
                                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100" title="Hapus baris">
                                <span class="material-symbols-outlined text-[19px]">delete</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('sppd.show', $sppd->id) }}"
               class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary-container text-on-primary-container text-sm font-semibold shadow-sm hover:opacity-95">
                <span class="material-symbols-outlined text-[19px]">save</span>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<template id="peserta-row-template">
    <div class="peserta-row grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
        <div class="md:col-span-7">
            <select name="peserta[__INDEX__][pegawai_id]" required
                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Pegawai --</option>
                @foreach($pegawaiList as $peg)
                    <option value="{{ $peg->id }}">
                        {{ $peg->nama_lengkap }} ({{ $peg->nomor_induk }}) — {{ optional($peg->jabatanAktif)->nama_jabatan ?? '-' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-4">
            <select name="peserta[__INDEX__][peran_tim]" required
                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white">
                <option value="Penanggung_Jawab">Penanggung Jawab</option>
                <option value="Ketua_Tim">Ketua Tim</option>
                <option value="Anggota" selected>Anggota</option>
            </select>
        </div>
        <div class="md:col-span-1 flex justify-end">
            <button type="button" onclick="removePesertaRow(this)"
                    class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100" title="Hapus baris">
                <span class="material-symbols-outlined text-[19px]">delete</span>
            </button>
        </div>
    </div>
</template>

@push('scripts')
<script>
    let pesertaIndex = {{ count($formPeserta) }};

    document.getElementById('btn-add-peserta').addEventListener('click', function () {
        const container = document.getElementById('peserta-container');
        const template = document.getElementById('peserta-row-template').innerHTML;
        const html = template.replace(/__INDEX__/g, pesertaIndex++);
        container.insertAdjacentHTML('beforeend', html);
    });

    function removePesertaRow(btn) {
        const rows = document.querySelectorAll('.peserta-row');
        if (rows.length <= 1) {
            alert('Minimal 1 peserta harus tetap ada.');
            return;
        }
        btn.closest('.peserta-row').remove();
    }
</script>
@endpush
@endsection