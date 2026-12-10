@extends('layouts.app')

@section('title', 'Buat SPT / SPPD Baru')

@section('content')
@php
    $selectedJenis = old('jenis_dokumen', 'ST_DAN_SPPD_BKD');
@endphp

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Terbitkan Surat Tugas &amp; SPPD</h1>
            <p class="text-sm text-slate-500 mt-1">
                Nomor ST terbit otomatis (Kode Klasifikasi Perwal 47/2022: <strong>000.1.2.3</strong>); Nomor SPPD terbit otomatis khusus pilihan Surat Tugas + SPPD BKD.
            </p>
        </div>
        <a href="{{ route('sppd.index') }}"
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

    <form action="{{ route('sppd.store') }}" method="POST" enctype="multipart/form-data"
          class="bg-surface-container-lowest rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        @csrf

        {{-- Pilihan Jenis Dokumen --}}
        <div class="space-y-2.5">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                Jenis Dokumen Penugasan <span class="text-rose-600">*</span>
            </label>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <label class="cursor-pointer rounded-xl border p-3.5 transition flex items-start gap-2.5 {{ $selectedJenis === 'HANYA_ST' ? 'border-primary bg-primary-container/15' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50' }}">
                    <input type="radio" name="jenis_dokumen" value="HANYA_ST" onchange="toggleJenisDokumenUI()"
                           class="mt-1 text-primary focus:ring-primary" {{ $selectedJenis === 'HANYA_ST' ? 'checked' : '' }}>
                    <div>
                        <div class="text-sm font-bold text-slate-900">1. Hanya Surat Tugas (ST)</div>
                        <div class="text-xs text-slate-500 mt-0.5">Penugasan saja tanpa SPPD BKD (mis. dalam kota / tanpa biaya SPPD).</div>
                    </div>
                </label>

                <label class="cursor-pointer rounded-xl border p-3.5 transition flex items-start gap-2.5 {{ $selectedJenis === 'ST_DAN_SPPD_BKD' ? 'border-primary bg-primary-container/15' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50' }}">
                    <input type="radio" name="jenis_dokumen" value="ST_DAN_SPPD_BKD" onchange="toggleJenisDokumenUI()"
                           class="mt-1 text-primary focus:ring-primary" {{ $selectedJenis === 'ST_DAN_SPPD_BKD' ? 'checked' : '' }}>
                    <div>
                        <div class="text-sm font-bold text-slate-900">2. Surat Tugas + SPPD BKD</div>
                        <div class="text-xs text-slate-500 mt-0.5">No. ST &amp; No. SPPD otomatis untuk perjalanan dinas anggaran BKD.</div>
                    </div>
                </label>

                <label class="cursor-pointer rounded-xl border p-3.5 transition flex items-start gap-2.5 {{ $selectedJenis === 'ST_BIAYA_LUAR' ? 'border-primary bg-primary-container/15' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-50' }}">
                    <input type="radio" name="jenis_dokumen" value="ST_BIAYA_LUAR" onchange="toggleJenisDokumenUI()"
                           class="mt-1 text-primary focus:ring-primary" {{ $selectedJenis === 'ST_BIAYA_LUAR' ? 'checked' : '' }}>
                    <div>
                        <div class="text-sm font-bold text-slate-900">3. ST — Anggaran Luar OPD</div>
                        <div class="text-xs text-slate-500 mt-0.5">Surat tugas dari BKD; SPPD/biaya ditanggung instansi luar atau panitia.</div>
                    </div>
                </label>
            </div>
        </div>

        {{-- Informasi Dokumen --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Nomor Surat Tugas (ST) — Otomatis
                </label>
                <input type="text" name="nomor_st" id="input_nomor_st"
                       value="{{ old('nomor_st', $previewNomorSt ?? '000.1.2.3/001/BKD/' . date('Y')) }}"
                       readonly
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-semibold">
            </div>

            <div id="wrap_nomor_sppd">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Nomor SPPD — Otomatis (Opsi 2)
                </label>
                <input type="text" name="nomor_sppd" id="input_nomor_sppd"
                       value="{{ old('nomor_sppd', $previewNomorSppd ?? '000.1.2.3/001/SPPD-BKD/' . date('Y')) }}"
                       readonly
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 bg-slate-100 text-slate-700 font-semibold">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Kategori Tujuan <span class="text-rose-600">*</span>
                </label>
                <select name="kategori_tujuan" id="select_kategori_tujuan" required
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
                    <option value="Dalam_Kota" {{ old('kategori_tujuan') === 'Dalam_Kota' ? 'selected' : '' }}>Dalam Kota</option>
                    <option value="Luar_Daerah" {{ old('kategori_tujuan') === 'Luar_Daerah' ? 'selected' : '' }}>Luar Daerah</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Lokasi Tujuan <span class="text-rose-600">*</span>
                </label>
                <input type="text" name="lokasi_tujuan" value="{{ old('lokasi_tujuan') }}" required
                       placeholder="Contoh: Kementerian Keuangan RI, Jakarta Pusat"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tanggal Berangkat <span class="text-rose-600">*</span>
                </label>
                <input type="date" name="tgl_berangkat" id="input_tgl_berangkat" value="{{ old('tgl_berangkat') }}" onchange="syncPreviewNomorTahun()" required
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Tanggal Kembali <span class="text-rose-600">*</span>
                </label>
                <input type="date" name="tgl_kembali" value="{{ old('tgl_kembali') }}" required
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div id="wrap_sumber_anggaran">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Sumber Anggaran
                </label>
                <input type="text" name="sumber_anggaran" id="input_sumber_anggaran"
                       value="{{ old('sumber_anggaran', 'DPA BKD Kota Mataram') }}"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div id="wrap_instansi_luar" class="hidden">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Instansi / Penyelenggara Penanggung Biaya
                </label>
                <input type="text" name="instansi_anggaran_luar" id="input_instansi_luar"
                       value="{{ old('instansi_anggaran_luar') }}"
                       placeholder="Contoh: Kementerian Keuangan / BPKP Perwakilan NTB"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div id="wrap_dasar_surat_luar" class="hidden md:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Dasar Surat Undangan / Permintaan OPD Lain (Tercetak pada Bagian "Dasar" ST)
                </label>
                <input type="text" name="dasar_surat_opd_lain" id="input_dasar_surat_luar"
                       value="{{ old('dasar_surat_opd_lain') }}"
                       placeholder="Contoh: Surat Kepala BKPSDM Kota Mataram Nomor 800/123/BKPSDM/2026 tanggal 05 Desember 2026 perihal Undangan Rapat"
                       class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                    Unggah Scan ST / Undangan (PDF, Maks 5MB)
                </label>
                <input type="file" name="file_st" accept="application/pdf"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary-container file:text-on-primary-container hover:file:opacity-90">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                Maksud Perjalanan Dinas / Penugasan <span class="text-rose-600">*</span>
            </label>
            <textarea name="maksud_perjalanan" rows="3" required
                      placeholder="Uraikan dasar surat undangan/kegiatan dan tujuan pelaksanaan tugas..."
                      class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-primary/30">{{ old('maksud_perjalanan') }}</textarea>
        </div>

        {{-- Daftar Peserta Tim --}}
        <div class="border-t border-slate-200 pt-5 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tim Peserta</h2>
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
                    $oldPeserta = old('peserta', [['pegawai_id' => '', 'peran_tim' => 'Ketua_Tim']]);
                @endphp

                @foreach($oldPeserta as $idx => $row)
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
            <a href="{{ route('sppd.index') }}"
               class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" id="btn-submit-dokumen"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary-container text-on-primary-container text-sm font-semibold shadow-sm hover:opacity-95">
                <span class="material-symbols-outlined text-[19px]">save</span>
                Simpan &amp; Terbitkan Dokumen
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
    let pesertaIndex = {{ count($oldPeserta) }};
    const defaultSppdPreview = @json($previewNomorSppd ?? '000.1.2.3/001/SPPD-BKD/' . date('Y'));

    function getJenisDokumen() {
        const checked = document.querySelector('input[name="jenis_dokumen"]:checked');
        return checked ? checked.value : 'ST_DAN_SPPD_BKD';
    }

    function syncPreviewNomorTahun() {
        const tglInput = document.getElementById('input_tgl_berangkat');
        const stInput = document.getElementById('input_nomor_st');
        const sppdInput = document.getElementById('input_nomor_sppd');
        if (!tglInput || !tglInput.value) return;
        const year = tglInput.value.substring(0, 4);
        if (!/^\d{4}$/.test(year)) return;
        if (stInput && stInput.value) {
            stInput.value = stInput.value.replace(/\/\d{4}$/, `/${year}`);
        }
        if (sppdInput && sppdInput.value) {
            sppdInput.value = sppdInput.value.replace(/\/\d{4}$/, `/${year}`);
        }
    }

    function toggleJenisDokumenUI() {
        const jenis = getJenisDokumen();
        const wrapSppd = document.getElementById('wrap_nomor_sppd');
        const inputSppd = document.getElementById('input_nomor_sppd');
        const wrapAnggaran = document.getElementById('wrap_sumber_anggaran');
        const inputAnggaran = document.getElementById('input_sumber_anggaran');
        const wrapInstansiLuar = document.getElementById('wrap_instansi_luar');
        const wrapDasarSuratLuar = document.getElementById('wrap_dasar_surat_luar');
        const btnSubmit = document.getElementById('btn-submit-dokumen');

        document.querySelectorAll('input[name="jenis_dokumen"]').forEach(radio => {
            const card = radio.closest('label');
            if (!card) return;
            if (radio.checked) {
                card.classList.remove('border-slate-200', 'bg-slate-50/60');
                card.classList.add('border-primary', 'bg-primary-container/15');
            } else {
                card.classList.add('border-slate-200', 'bg-slate-50/60');
                card.classList.remove('border-primary', 'bg-primary-container/15');
            }
        });

        if (jenis === 'ST_DAN_SPPD_BKD') {
            wrapSppd.classList.remove('hidden');
            if (!inputSppd.value) inputSppd.value = defaultSppdPreview;
            wrapAnggaran.classList.remove('hidden');
            if (inputAnggaran.value === 'Tanpa Biaya SPPD (Hanya Surat Tugas)') {
                inputAnggaran.value = 'DPA BKD Kota Mataram';
            }
            wrapInstansiLuar.classList.add('hidden');
            wrapDasarSuratLuar.classList.add('hidden');
            btnSubmit.innerHTML = '<span class="material-symbols-outlined text-[19px]">save</span> Simpan & Terbitkan ST + SPPD';
        } else if (jenis === 'ST_BIAYA_LUAR') {
            wrapSppd.classList.add('hidden');
            inputSppd.value = '';
            wrapAnggaran.classList.add('hidden');
            wrapInstansiLuar.classList.remove('hidden');
            wrapDasarSuratLuar.classList.remove('hidden');
            btnSubmit.innerHTML = '<span class="material-symbols-outlined text-[19px]">save</span> Simpan & Terbitkan ST (Biaya Luar OPD)';
        } else {
            wrapSppd.classList.add('hidden');
            inputSppd.value = '';
            wrapAnggaran.classList.add('hidden');
            wrapInstansiLuar.classList.add('hidden');
            wrapDasarSuratLuar.classList.add('hidden');
            inputAnggaran.value = 'Tanpa Biaya SPPD (Hanya Surat Tugas)';
            btnSubmit.innerHTML = '<span class="material-symbols-outlined text-[19px]">save</span> Simpan & Terbitkan Surat Tugas';
        }

        syncPreviewNomorTahun();
    }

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

    toggleJenisDokumenUI();
</script>
@endpush
@endsection