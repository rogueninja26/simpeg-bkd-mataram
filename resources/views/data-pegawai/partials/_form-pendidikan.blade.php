@php
    $mode = $mode ?? 'create';
    $prefix = $mode === 'edit' ? 'edit' : 'tambah';
@endphp

<div x-data="{
        jenjang: '{{ $mode === 'create' ? old('jenjang', 'S-1') : 'S-1' }}',
        jurusanVal: '{{ $mode === 'create' ? old('jurusan_prodi', '') : '' }}',
        institusiVal: '{{ $mode === 'create' ? old('nama_institusi', '') : '' }}',
        ijazahUrl: null,

        openJurusan: false,
        openInstitusi: false,

        masterInstitusi: [],
        masterJurusan: {
            'SMA/SMK': [],
            'DIPLOMA': [],
            'SARJANA': [],
            'PASCASARJANA': []
        },

        async init() {
            try {
                const res = await fetch('/data/pendidikan.json?v=' + Date.now());
                if (res.ok) {
                    const data = await res.json();
                    this.masterInstitusi = Array.isArray(data.institusi) ? data.institusi : [];
                    if (data.jurusan) {
                        this.masterJurusan = {
                            'SMA/SMK': data.jurusan['SMA/SMK'] || [],
                            'DIPLOMA': data.jurusan['DIPLOMA'] || [],
                            'SARJANA': data.jurusan['SARJANA'] || [],
                            'PASCASARJANA': data.jurusan['PASCASARJANA'] || []
                        };
                    }
                }
            } catch (e) {
                console.error('Gagal memuat master pendidikan:', e);
            }
        },

        get butuhJurusan() {
            return !['SD', 'SMP'].includes(this.jenjang);
        },

        get daftarJurusanSesuaiJenjang() {
            if (this.jenjang === 'SMA/SMK') return this.masterJurusan['SMA/SMK'] || [];
            if (['D-I', 'D-II', 'D-III', 'D-IV'].includes(this.jenjang)) return this.masterJurusan['DIPLOMA'] || [];
            if (['S-2', 'S-3'].includes(this.jenjang)) return this.masterJurusan['PASCASARJANA'] || [];
            return this.masterJurusan['SARJANA'] || [];
        },

        get filteredJurusan() {
            const kw = (this.jurusanVal || '').toLowerCase().trim();
            if (!kw) return this.daftarJurusanSesuaiJenjang;
            return this.daftarJurusanSesuaiJenjang.filter(item => item.toLowerCase().includes(kw));
        },

        get filteredInstitusi() {
            const kw = (this.institusiVal || '').toLowerCase().trim();
            if (!kw) return this.masterInstitusi;
            return this.masterInstitusi.filter(item => item.toLowerCase().includes(kw));
        }
     }"
     @set-pendidikan-{{ $prefix }}.window="
        jenjang = $event.detail.jenjang || 'S-1';
        jurusanVal = $event.detail.jurusan_prodi || (document.getElementById('{{ $prefix }}_jurusan_prodi')?.value || '');
        institusiVal = $event.detail.nama_institusi || (document.getElementById('{{ $prefix }}_nama_institusi')?.value || '');
        ijazahUrl = $event.detail.ijazah_url || null;
     "
     class="md:col-span-2 border-t border-outline-variant/30 pt-4 mt-1 space-y-3">

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-[20px]">school</span>
            <h4 class="font-headline-sm text-sm font-bold text-primary">Pendidikan Terakhir / Ijazah Diakui</h4>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-[11px] text-on-surface-variant">Tersambung ke Riwayat Pendidikan &amp; e-File</span>
            <a href="{{ route('pengembangan.pendidikan.index', ['tab' => 'master']) }}" target="_blank"
               class="text-[11px] font-semibold text-primary hover:underline">
                + Kelola Master
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        {{-- 1. Jenjang Pendidikan --}}
        <div class="md:col-span-3">
            <label for="{{ $prefix }}_jenjang" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Jenjang <span class="text-error">*</span>
            </label>
            <select id="{{ $prefix }}_jenjang" name="jenjang" x-model="jenjang"
                    @change="if(!butuhJurusan) jurusanVal = ''"
                    required
                    class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                @foreach(['SD', 'SMP', 'SMA/SMK', 'D-I', 'D-II', 'D-III', 'D-IV', 'S-1', 'S-2', 'S-3'] as $item)
                    <option value="{{ $item }}">{{ $item }}</option>
                @endforeach
            </select>
        </div>

        {{-- 2. Jurusan / Program Studi (Searchable Scrollable Dropdown dari Master Pendidikan) --}}
        <div class="md:col-span-5 relative" x-show="butuhJurusan" x-transition @click.outside="openJurusan = false">
            <label for="{{ $prefix }}_jurusan_prodi" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Jurusan / Program Studi <span class="text-error">*</span>
            </label>
            <div class="relative">
                <input type="text" id="{{ $prefix }}_jurusan_prodi" name="jurusan_prodi"
                       x-model="jurusanVal"
                       @focus="openJurusan = true"
                       @input="openJurusan = true"
                       autocomplete="off"
                       placeholder="Pilih atau ketik jurusan/prodi..."
                       :required="butuhJurusan"
                       class="w-full rounded-xl bg-surface border border-outline-variant pl-3 pr-9 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                <button type="button" @click="openJurusan = !openJurusan" tabindex="-1"
                        class="absolute inset-y-0 right-0 px-2.5 flex items-center text-on-surface-variant hover:text-primary">
                    <span class="material-symbols-outlined text-[18px]" x-text="openJurusan ? 'expand_less' : 'expand_more'">expand_more</span>
                </button>
            </div>

            {{-- Panel Dropdown Scrollable Jurusan --}}
            <div x-show="openJurusan" x-cloak
                 class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto rounded-xl bg-surface-container-lowest border border-outline-variant shadow-lg z-50 divide-y divide-outline-variant/20">
                <template x-for="item in filteredJurusan" :key="item">
                    <button type="button"
                            @click="jurusanVal = item; openJurusan = false"
                            class="w-full text-left px-3.5 py-2 text-xs text-on-surface hover:bg-primary-container hover:text-on-primary transition-colors flex items-center justify-between">
                        <span x-text="item"></span>
                        <span x-show="jurusanVal === item" class="material-symbols-outlined text-[14px]">check</span>
                    </button>
                </template>
                <div x-show="filteredJurusan.length === 0" class="px-3.5 py-2.5 text-xs text-on-surface-variant">
                    Tidak ditemukan di master. Teks yang diketik tetap bisa disimpan, atau tambah ke Master Pendidikan.
                </div>
            </div>
        </div>

        {{-- 3. Tahun Lulus --}}
        <div :class="butuhJurusan ? 'md:col-span-4' : 'md:col-span-9'">
            <label for="{{ $prefix }}_tahun_lulus" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Tahun Lulus <span class="text-error">*</span>
            </label>
            <input type="number" id="{{ $prefix }}_tahun_lulus" name="tahun_lulus"
                   min="1960" max="{{ date('Y') + 1 }}"
                   value="{{ $mode === 'create' ? old('tahun_lulus') : '' }}"
                   placeholder="Contoh: 2016" required
                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
        </div>

        {{-- 4. Nama Universitas / Sekolah (Searchable Scrollable Dropdown dari Master Pendidikan) --}}
        <div class="md:col-span-6 relative" @click.outside="openInstitusi = false">
            <label for="{{ $prefix }}_nama_institusi" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Nama Universitas / Sekolah <span class="text-error">*</span>
            </label>
            <div class="relative">
                <input type="text" id="{{ $prefix }}_nama_institusi" name="nama_institusi"
                       x-model="institusiVal"
                       @focus="openInstitusi = true"
                       @input="openInstitusi = true"
                       autocomplete="off"
                       placeholder="Pilih atau ketik nama kampus/sekolah..." required
                       class="w-full rounded-xl bg-surface border border-outline-variant pl-3 pr-9 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
                <button type="button" @click="openInstitusi = !openInstitusi" tabindex="-1"
                        class="absolute inset-y-0 right-0 px-2.5 flex items-center text-on-surface-variant hover:text-primary">
                    <span class="material-symbols-outlined text-[18px]" x-text="openInstitusi ? 'expand_less' : 'expand_more'">expand_more</span>
                </button>
            </div>

            {{-- Panel Dropdown Scrollable Universitas --}}
            <div x-show="openInstitusi" x-cloak
                 class="absolute left-0 right-0 mt-1 max-h-56 overflow-y-auto rounded-xl bg-surface-container-lowest border border-outline-variant shadow-lg z-50 divide-y divide-outline-variant/20">
                <template x-for="kampus in filteredInstitusi" :key="kampus">
                    <button type="button"
                            @click="institusiVal = kampus; openInstitusi = false"
                            class="w-full text-left px-3.5 py-2 text-xs text-on-surface hover:bg-primary-container hover:text-on-primary transition-colors flex items-center justify-between">
                        <span x-text="kampus"></span>
                        <span x-show="institusiVal === kampus" class="material-symbols-outlined text-[14px]">check</span>
                    </button>
                </template>
                <div x-show="filteredInstitusi.length === 0" class="px-3.5 py-2.5 text-xs text-on-surface-variant">
                    Kampus belum ada di master. Teks tetap dapat disimpan atau tambahkan di menu Master Pendidikan.
                </div>
            </div>
        </div>

        {{-- 5. Nomor Ijazah --}}
        <div class="md:col-span-3">
            <label for="{{ $prefix }}_nomor_ijazah" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Nomor Ijazah
            </label>
            <input type="text" id="{{ $prefix }}_nomor_ijazah" name="nomor_ijazah"
                   value="{{ $mode === 'create' ? old('nomor_ijazah') : '' }}"
                   placeholder="Nomor seri ijazah"
                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
        </div>

        {{-- 6. Tanggal Ijazah --}}
        <div class="md:col-span-3">
            <label for="{{ $prefix }}_tanggal_ijazah" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Tanggal Ijazah
            </label>
            <input type="date" id="{{ $prefix }}_tanggal_ijazah" name="tanggal_ijazah"
                   value="{{ $mode === 'create' ? old('tanggal_ijazah') : '' }}"
                   class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-2 text-sm text-on-surface focus:border-primary focus:outline-none">
        </div>

        {{-- 7. Upload Scan Ijazah PDF --}}
        <div class="md:col-span-12">
            <label for="{{ $prefix }}_file_ijazah" class="block font-label-sm text-xs font-semibold text-on-surface mb-1">
                Scan Ijazah (Format PDF, Maks. 5 MB)
            </label>
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <input type="file" id="{{ $prefix }}_file_ijazah" name="file_ijazah" accept="application/pdf"
                       class="w-full rounded-xl bg-surface border border-outline-variant px-3 py-1.5 text-xs text-on-surface file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-on-primary file:text-xs file:font-semibold">

                @if($mode === 'edit')
                    <template x-if="ijazahUrl">
                        <a :href="ijazahUrl" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-secondary-container text-on-secondary-container text-xs font-semibold hover:opacity-90 shrink-0">
                            <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                            <span>Lihat Ijazah Tersimpan</span>
                        </a>
                    </template>
                @endif
            </div>
        </div>
    </div>
</div>