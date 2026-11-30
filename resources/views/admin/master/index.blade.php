@extends('layouts.app')

@section('title', 'Master Referensi BKN - SIMPEG BKD Kota Mataram')

@section('content')
<div x-data="masterRefManager('{{ $activeTab }}')" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-surface-container-lowest p-6 rounded-2xl border border-outline-variant/40 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-primary text-xs font-semibold uppercase tracking-wider mb-1">
                <span class="material-symbols-outlined text-[18px]">database</span>
                <span>Referensi Kepegawaian Standar BKN</span>
            </div>
            <h1 class="text-2xl font-bold text-on-surface">Master Referensi BKN & Pola Kerja</h1>
            <p class="text-sm text-on-surface-variant mt-1">Pengelolaan struktur jabatan, pagu dasar TPP, hierarki unit kerja BKD, golongan ASN, dan pola kerja JSONB.</p>
        </div>
        <button @click="openModal()" type="button"
                class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:opacity-95 transition shadow-sm">
            <span class="material-symbols-outlined text-[20px]">add_circle</span>
            <span x-text="addButtonLabel()"></span>
        </button>
    </div>

    <div class="flex flex-wrap gap-2 bg-surface-container-lowest p-2 rounded-2xl border border-outline-variant/40">
        @php
            $tabs = [
                'jabatan'    => ['label' => 'Master Jabatan & Pagu TPP', 'icon' => 'badge'],
                'unit_kerja' => ['label' => 'Master Unit Kerja', 'icon' => 'account_tree'],
                'golongan'   => ['label' => 'Master Golongan ASN', 'icon' => 'military_tech'],
                'pola_kerja' => ['label' => 'Master Pola Kerja', 'icon' => 'schedule'],
            ];
        @endphp
        @foreach($tabs as $key => $info)
            <button type="button" @click="switchTab('{{ $key }}')"
                    :class="tab === '{{ $key }}'
                        ? 'bg-primary-container text-on-primary font-semibold shadow-sm'
                        : 'text-on-surface-variant hover:bg-surface-container'"
                    class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl text-sm transition">
                <span class="material-symbols-outlined text-[19px]">{{ $info['icon'] }}</span>
                <span>{{ $info['label'] }}</span>
            </button>
        @endforeach
    </div>

    <!-- TAB 1: MASTER JABATAN -->
    <div x-show="tab === 'jabatan'" class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">ID</th>
                        <th class="py-3.5 px-space-md">Nama Jabatan</th>
                        <th class="py-3.5 px-space-md">Jenis Jabatan</th>
                        <th class="py-3.5 px-space-md text-center">Eselon / Kelas</th>
                        <th class="py-3.5 px-space-md text-right">Pagu TPP Dasar</th>
                        <th class="py-3.5 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @foreach($jabatanList as $jab)
                        <tr class="hover:bg-surface-container-low/60">
                            <td class="py-3 px-space-md font-mono text-xs text-on-surface-variant">#{{ $jab->id }}</td>
                            <td class="py-3 px-space-md font-semibold">{{ $jab->nama_jabatan }}</td>
                            <td class="py-3 px-space-md">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-secondary-container text-on-secondary-container">
                                    {{ str_replace('_', ' ', $jab->jenis_jabatan) }}
                                </span>
                            </td>
                            <td class="py-3 px-space-md text-center">
                                {{ $jab->eselon ?: '-' }} <span class="text-on-surface-variant">(Kelas {{ $jab->kelas_jabatan ?? '-' }})</span>
                            </td>
                            <td class="py-3 px-space-md text-right font-mono font-semibold text-primary">
                                Rp {{ number_format($jab->pagu_tpp_dasar, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-space-md text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" @click='editItem(@json($jab))' class="p-1.5 rounded-lg text-primary hover:bg-primary-container/20">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.master.destroy', $jab->id) }}" onsubmit="return confirm('Hapus jabatan ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="tab" value="jabatan">
                                        <button type="submit" class="p-1.5 rounded-lg text-error hover:bg-error-container/40">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: MASTER UNIT KERJA -->
    <div x-show="tab === 'unit_kerja'" x-cloak class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">Kode Unit</th>
                        <th class="py-3.5 px-space-md">Nama Unit Kerja</th>
                        <th class="py-3.5 px-space-md">Level Struktur</th>
                        <th class="py-3.5 px-space-md">Induk Unit (Parent)</th>
                        <th class="py-3.5 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @foreach($unitKerjaList as $uk)
                        <tr class="hover:bg-surface-container-low/60">
                            <td class="py-3 px-space-md font-mono text-xs font-semibold">{{ $uk->kode_unit }}</td>
                            <td class="py-3 px-space-md font-semibold">{{ $uk->nama_unit }}</td>
                            <td class="py-3 px-space-md">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-primary-container text-on-primary">
                                    {{ str_replace('_', ' ', $uk->level) }}
                                </span>
                            </td>
                            <td class="py-3 px-space-md text-on-surface-variant">
                                {{ $uk->parent->nama_unit ?? '— Unit Puncak (Root) —' }}
                            </td>
                            <td class="py-3 px-space-md text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" @click='editItem(@json($uk))' class="p-1.5 rounded-lg text-primary hover:bg-primary-container/20">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.master.destroy', $uk->id) }}" onsubmit="return confirm('Hapus unit kerja ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="tab" value="unit_kerja">
                                        <button type="submit" class="p-1.5 rounded-lg text-error hover:bg-error-container/40">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 3: MASTER GOLONGAN -->
    <div x-show="tab === 'golongan'" x-cloak class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">Kode Golongan</th>
                        <th class="py-3.5 px-space-md">Nama Pangkat</th>
                        <th class="py-3.5 px-space-md">Kategori ASN</th>
                        <th class="py-3.5 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @foreach($golonganList as $gol)
                        <tr class="hover:bg-surface-container-low/60">
                            <td class="py-3 px-space-md font-mono font-bold">{{ $gol->kode_golongan }}</td>
                            <td class="py-3 px-space-md">{{ $gol->nama_pangkat }}</td>
                            <td class="py-3 px-space-md">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold
                                    {{ $gol->kategori_asn === 'PNS' ? 'bg-primary-container text-on-primary' : 'bg-tertiary-container text-on-tertiary-container' }}">
                                    {{ $gol->kategori_asn }}
                                </span>
                            </td>
                            <td class="py-3 px-space-md text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" @click='editItem(@json($gol))' class="p-1.5 rounded-lg text-primary hover:bg-primary-container/20">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.master.destroy', $gol->id) }}" onsubmit="return confirm('Hapus golongan ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="tab" value="golongan">
                                        <button type="submit" class="p-1.5 rounded-lg text-error hover:bg-error-container/40">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 4: MASTER POLA KERJA -->
    <div x-show="tab === 'pola_kerja'" x-cloak class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/40">
                        <th class="py-3.5 px-space-md">Nama Pola Kerja</th>
                        <th class="py-3.5 px-space-md">Jam Kerja</th>
                        <th class="py-3.5 px-space-md">Target Mingguan</th>
                        <th class="py-3.5 px-space-md">Hari Kerja Aktif (JSONB)</th>
                        <th class="py-3.5 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @foreach($polaKerjaList as $pk)
                        <tr class="hover:bg-surface-container-low/60">
                            <td class="py-3 px-space-md font-semibold">{{ $pk->nama_pola }}</td>
                            <td class="py-3 px-space-md font-mono">{{ substr($pk->jam_masuk, 0, 5) }} - {{ substr($pk->jam_pulang, 0, 5) }} WITA</td>
                            <td class="py-3 px-space-md font-semibold">{{ $pk->target_jam_mingguan }} Jam / Minggu</td>
                            <td class="py-3 px-space-md">
                                <div class="flex flex-wrap gap-1">
                                    @foreach(($pk->hari_kerja_json ?? []) as $hari)
                                        <span class="px-2 py-0.5 rounded bg-surface-container text-xs font-medium">{{ $hari }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 px-space-md text-right">
                                <div class="inline-flex gap-1">
                                    <button type="button" @click='editItem(@json($pk))' class="p-1.5 rounded-lg text-primary hover:bg-primary-container/20">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.master.destroy', $pk->id) }}" onsubmit="return confirm('Hapus pola kerja ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="tab" value="pola_kerja">
                                        <button type="submit" class="p-1.5 rounded-lg text-error hover:bg-error-container/40">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DINAMIS UNTUK KEEMPAT MASTER REFERENSI -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showModal = false" class="bg-surface-container-lowest w-full max-w-lg rounded-2xl border border-outline-variant p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <h3 class="text-lg font-bold text-on-surface" x-text="modalTitle()"></h3>
                <button @click="showModal = false" class="text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form :action="formAction" method="POST" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="tab" :value="tab">
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <!-- Form Fields: JABATAN -->
                <template x-if="tab === 'jabatan'">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Nama Jabatan *</label>
                            <input type="text" name="nama_jabatan" x-model="form.nama_jabatan" required
                                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Jenis Jabatan (ENUM) *</label>
                                <select name="jenis_jabatan" x-model="form.jenis_jabatan" required
                                        class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                                    <option value="Struktural">Struktural</option>
                                    <option value="Fungsional">Fungsional</option>
                                    <option value="Pelaksana">Pelaksana</option>
                                    <option value="Non_ASN">Non ASN</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Eselon</label>
                                <input type="text" name="eselon" x-model="form.eselon" placeholder="II.b / III.a / IV.a"
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kelas Jabatan</label>
                                <input type="number" name="kelas_jabatan" x-model="form.kelas_jabatan" min="1" max="17"
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Pagu TPP Dasar (Rp) *</label>
                                <input type="number" step="0.01" name="pagu_tpp_dasar" x-model="form.pagu_tpp_dasar" min="0" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Form Fields: UNIT KERJA -->
                <template x-if="tab === 'unit_kerja'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kode Unit (Maks. 20) *</label>
                                <input type="text" name="kode_unit" x-model="form.kode_unit" maxlength="20" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Level Struktur (ENUM) *</label>
                                <select name="level" x-model="form.level" required
                                        class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                                    <option value="Badan">Badan</option>
                                    <option value="Sekretariat">Sekretariat</option>
                                    <option value="Bidang">Bidang</option>
                                    <option value="Subbag_Subbid">Subbag / Subbid</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Nama Unit Kerja *</label>
                            <input type="text" name="nama_unit" x-model="form.nama_unit" required
                                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Induk Unit (Parent)</label>
                            <select name="parent_id" x-model="form.parent_id"
                                    class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                                <option value="">-- Tidak Ada (Unit Puncak / Root) --</option>
                                @foreach($unitKerjaList as $ukOpt)
                                    <option value="{{ $ukOpt->id }}">{{ $ukOpt->kode_unit }} - {{ $ukOpt->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </template>

                <!-- Form Fields: GOLONGAN -->
                <template x-if="tab === 'golongan'">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kategori ASN (ENUM) *</label>
                                <select name="kategori_asn" x-model="form.kategori_asn" required
                                        class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                                    <option value="PNS">PNS</option>
                                    <option value="PPPK">PPPK</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kode Golongan (Maks. 10) *</label>
                                <input type="text" name="kode_golongan" x-model="form.kode_golongan" maxlength="10" placeholder="III/a atau IX" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Nama Pangkat *</label>
                            <input type="text" name="nama_pangkat" x-model="form.nama_pangkat" placeholder="Penata Muda" required
                                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                        </div>
                    </div>
                </template>

                <!-- Form Fields: POLA KERJA -->
                <template x-if="tab === 'pola_kerja'">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1">Nama Pola Kerja *</label>
                            <input type="text" name="nama_pola" x-model="form.nama_pola" placeholder="Reguler 5 Hari Kerja BKD" required
                                   class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Jam Masuk *</label>
                                <input type="time" name="jam_masuk" x-model="form.jam_masuk" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Jam Pulang *</label>
                                <input type="time" name="jam_pulang" x-model="form.jam_pulang" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1">Target Jam/Minggu *</label>
                                <input type="number" name="target_jam_mingguan" x-model="form.target_jam_mingguan" min="1" max="80" required
                                       class="w-full px-3 py-2 rounded-xl bg-surface-container-low border border-outline-variant text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-2">Hari Kerja Aktif (JSONB) *</label>
                            <div class="grid grid-cols-4 gap-2">
                                <template x-for="hari in ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu']" :key="hari">
                                    <label class="flex items-center gap-2 p-2 rounded-lg border border-outline-variant/60 bg-surface-container-low text-xs cursor-pointer">
                                        <input type="checkbox" name="hari_kerja_json[]" :value="hari" x-model="form.hari_kerja_json"
                                               class="rounded text-primary">
                                        <span x-text="hari"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="flex justify-end gap-2 pt-4 border-t border-outline-variant/40">
                    <button type="button" @click="showModal = false"
                            class="px-4 py-2 rounded-xl border border-outline-variant text-sm font-medium">Batal</button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function masterRefManager(initialTab) {
    return {
        tab: initialTab || 'jabatan',
        showModal: false,
        isEdit: false,
        formAction: '{{ route("admin.master.store") }}',
        form: {},
        switchTab(newTab) {
            this.tab = newTab;
            const url = new URL(window.location);
            url.searchParams.set('tab', newTab);
            window.history.replaceState({}, '', url);
        },
        addButtonLabel() {
            const labels = {
                jabatan: 'Tambah Jabatan',
                unit_kerja: 'Tambah Unit Kerja',
                golongan: 'Tambah Golongan',
                pola_kerja: 'Tambah Pola Kerja'
            };
            return labels[this.tab] || 'Tambah Data';
        },
        modalTitle() {
            const prefix = this.isEdit ? 'Ubah ' : 'Tambah ';
            const names = {
                jabatan: 'Master Jabatan & Pagu TPP',
                unit_kerja: 'Master Unit Kerja',
                golongan: 'Master Golongan ASN',
                pola_kerja: 'Master Pola Kerja'
            };
            return prefix + (names[this.tab] || 'Referensi');
        },
        openModal() {
            this.isEdit = false;
            this.formAction = '{{ route("admin.master.store") }}';
            this.form = {
                nama_jabatan: '',
                jenis_jabatan: 'Pelaksana',
                eselon: '',
                kelas_jabatan: 7,
                pagu_tpp_dasar: 0,
                kode_unit: '',
                nama_unit: '',
                level: 'Bidang',
                parent_id: '',
                kategori_asn: 'PNS',
                kode_golongan: '',
                nama_pangkat: '',
                nama_pola: '',
                jam_masuk: '07:30',
                jam_pulang: '16:00',
                target_jam_mingguan: 37,
                hari_kerja_json: ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']
            };
            this.showModal = true;
        },
        editItem(item) {
            this.isEdit = true;
            this.formAction = `/admin-sistem/master-referensi/${item.id}`;
            this.form = Object.assign({}, item);
            if (this.tab === 'pola_kerja') {
                this.form.jam_masuk = (item.jam_masuk || '07:30').substring(0, 5);
                this.form.jam_pulang = (item.jam_pulang || '16:00').substring(0, 5);
                this.form.hari_kerja_json = item.hari_kerja_json || [];
            }
            if (this.tab === 'unit_kerja' && !item.parent_id) {
                this.form.parent_id = '';
            }
            this.showModal = true;
        }
    }
}
</script>
@endpush
@endsection