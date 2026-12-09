@extends('layouts.app')

@push('styles')
<style>
    @media print {
        @page {
            size: 8.5in 14in; /* Legal Portrait (216mm x 356mm) */
            margin: 10mm 12mm;
        }

        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            height: auto !important;
            font-family: Arial, Helvetica, sans-serif !important;
        }

        aside, header, main > *:not(#modalPreviewDk) {
            display: none !important;
        }

        body > div {
            padding: 0 !important;
            margin: 0 !important;
            min-height: auto !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
        }

        #modalPreviewDk {
            display: block !important;
            position: static !important;
            inset: auto !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
            overflow: visible !important;
        }

        #modalPreviewDk > div {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        #previewPrintArea {
            padding: 0 !important;
            font-family: Arial, Helvetica, sans-serif !important;
            font-size: 9.5pt !important;
            line-height: 1.25 !important;
            color: #000 !important;
        }

        #previewPrintArea table {
            margin-bottom: 7px !important;
        }

        #previewPrintArea th,
        #previewPrintArea td {
            padding-top: 2px !important;
            padding-bottom: 2px !important;
        }

        .print\:hidden {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $rawRole = Auth::user()->role->nama_role ?? (Auth::user()->role_name ?? (Auth::user()->role ?? ''));
    $normalizedRole = strtolower(str_replace([' ', '_'], '', is_string($rawRole) ? $rawRole : ''));
    $canEdit = in_array($normalizedRole, ['superadmin', 'operatorkepegawaian', 'pegawai']);
    $isAdminOrOp = in_array($normalizedRole, ['superadmin', 'operatorkepegawaian']);
    $isSuperAdmin = ($normalizedRole === 'superadmin');
    $isPimpinan = ($normalizedRole === 'pimpinan');
@endphp

<div class="w-full min-w-0 space-y-6">
    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Daftar Keluarga (Model DK)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Lampiran Data Keluarga untuk Tunjangan Gaji ASN — Auto-Sync Data Induk Pegawai</p>
        </div>
        @if($canEdit)
        <button type="button" onclick="openCreateModal()" class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <span>+ Buat / Perbarui Model DK</span>
        </button>
        @endif
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium">
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('model-dk.index') }}" class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Tahun Berlaku</label>
            <select name="tahun" class="rounded-lg border-slate-300 text-sm py-2 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Semua Tahun</option>
                @for($y = date('Y') + 1; $y >= 2024; $y--)
                    <option value="{{ $y }}" {{ request('tahun') == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Approval</label>
            <select name="status" class="rounded-lg border-slate-300 text-sm py-2 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="">Semua Status</option>
                <option value="Draft" {{ request('status') == 'Draft' ? 'selected' : '' }}>Draft</option>
                <option value="Diajukan" {{ request('status') == 'Diajukan' ? 'selected' : '' }}>Diajukan (Diproses di Pusat Approval)</option>
                <option value="Diparaf_Eselon_4" {{ request('status') == 'Diparaf_Eselon_4' ? 'selected' : '' }}>Diparaf Tahap 1 (Menunggu TTD Akhir)</option>
                <option value="Disetujui_Eselon_3" {{ request('status') == 'Disetujui_Eselon_3' ? 'selected' : '' }}>Disetujui &amp; Terverifikasi QR</option>
                <option value="Ditolak" {{ request('status') == 'Ditolak' ? 'selected' : '' }}>Ditolak / Revisi</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg">Filter</button>
    </form>

    {{-- Tabel Daftar Pengajuan Model DK --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                        <th class="py-3.5 px-4">Pegawai / NIP</th>
                        <th class="py-3.5 px-4">Tahun</th>
                        <th class="py-3.5 px-4">Tanggungan Gaji</th>
                        <th class="py-3.5 px-4">Pemaraf Tahap 1</th>
                        <th class="py-3.5 px-4">Penandatangan Akhir</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi &amp; Otorisasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($daftarModelDk as $row)
                    @php
                        $pasanganList = $row->details->where('kategori_tabel', 'PASANGAN');
                        $pasanganTunjanganCount = $pasanganList->where('masuk_tunjangan', true)->count();
                        $pasanganNonTunjanganCount = $pasanganList->where('masuk_tunjangan', false)->count();
                        $anakGajiCount = $row->details->where('kategori_tabel', 'ANAK_MASUK_GAJI')->count();
                        $badgeColors = [
                            'Draft' => 'bg-slate-100 text-slate-700',
                            'Diajukan' => 'bg-amber-100 text-amber-800',
                            'Diparaf_Eselon_4' => 'bg-blue-100 text-blue-800',
                            'Disetujui_Eselon_3' => 'bg-emerald-100 text-emerald-800',
                            'Ditolak' => 'bg-rose-100 text-rose-800',
                        ];
                        $apr = $row->approvalDokumen;
                        $verifyUrl = ($apr && $apr->qr_token) ? route('approval.verify-qr', $apr->qr_token) : null;
                        $canRowEdit = $canEdit && ($isAdminOrOp || (optional($currentPegawai)->id === $row->pegawai_id && in_array($row->status_approval, ['Draft', 'Ditolak'])));
                        $canSubmitApproval = $canEdit && in_array($row->status_approval, ['Draft', 'Ditolak']) && ($isAdminOrOp || (optional($currentPegawai)->id === $row->pegawai_id));
                        $namaRowPegawai = $row->snapshot_pegawai_json['nama_lengkap'] ?? ($row->pegawai->nama_lengkap ?? 'Pengaju');
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-800">{{ $row->snapshot_pegawai_json['nama_lengkap'] ?? $row->pegawai->nama_lengkap }}</div>
                            <div class="text-xs text-slate-500">NIP. {{ $row->snapshot_pegawai_json['nip'] ?? $row->pegawai->nomor_induk }}</div>
                            @if($apr)
                                <div class="text-[11px] font-mono text-indigo-600 mt-0.5">Tiket: {{ $apr->nomor_tiket }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-medium">{{ $row->tahun_berlaku }}</td>
                        <td class="py-3.5 px-4 text-xs text-slate-600 space-y-0.5">
                            <div>Pasangan Masuk Tunjangan: <strong class="text-emerald-700">{{ $pasanganTunjanganCount }}</strong>
                                @if($pasanganNonTunjanganCount > 0)
                                    <span class="text-amber-700">({{ $pasanganNonTunjanganCount }} tidak ditanggung)</span>
                                @endif
                            </div>
                            <div>Anak Masuk Gaji: <strong>{{ $anakGajiCount }}</strong></div>
                        </td>
                        <td class="py-3.5 px-4 text-xs">
                            <div class="font-medium text-slate-700">{{ optional($row->pemarafEselon4)->nama_lengkap ?? 'Kasubag Umum & Kepegawaian' }}</div>
                            @if($row->paraf_eselon4_at)
                                <span class="text-emerald-600">✓ Diparaf {{ $row->paraf_eselon4_at->format('d-m-Y H:i') }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-xs">
                            @if($apr && $apr->prefix_atas_nama)
                                <div class="text-[11px] font-semibold text-indigo-700">{{ $apr->prefix_atas_nama }}</div>
                            @endif
                            <div class="font-medium text-slate-700">
                                {{ optional(optional($apr)->finalSigner)->nama_lengkap ?? optional($row->penyetujuEselon3)->nama_lengkap ?? 'Sekretaris BKD' }}
                            </div>
                            @if($row->approve_eselon3_at)
                                <span class="text-emerald-600">✓ TTE Sah {{ $row->approve_eselon3_at->format('d-m-Y H:i') }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeColors[$row->status_approval] ?? 'bg-slate-100' }}">
                                {{ str_replace('_', ' ', $row->status_approval) }}
                            </span>
                            @if($row->status_approval === 'Ditolak' && $row->catatan_penolakan)
                                <div class="text-[11px] text-rose-600 mt-1 max-w-[180px] truncate" title="{{ $row->catatan_penolakan }}">
                                    Alasan: {{ $row->catatan_penolakan }}
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                            <button type="button"
                                    onclick='openPreviewModal(@json($row), @json($row->details), @json($apr), @json($verifyUrl))'
                                    class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-medium">
                                Lihat / Cetak Legal
                            </button>

                            @if($canSubmitApproval)
                                <button type="button"
                                        onclick='openAjukanTteModal("{{ route('model-dk.ajukan-approval', $row->id) }}", @json($namaRowPegawai), "{{ $row->tahun_berlaku }}")'
                                        class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold">
                                    TTE &amp; Ajukan Approval
                                </button>
                            @elseif(in_array($row->status_approval, ['Diajukan', 'Diparaf_Eselon_4']))
                                <a href="{{ route('approval.index', ['modul' => 'MODEL_DK']) }}"
                                   class="inline-block px-3 py-1.5 bg-amber-100 hover:bg-amber-200 text-amber-800 rounded-lg text-xs font-semibold">
                                    Diproses di Pusat Approval
                                </a>
                            @elseif($row->status_approval === 'Disetujui_Eselon_3' && $verifyUrl)
                                <a href="{{ $verifyUrl }}" target="_blank"
                                   class="inline-block px-3 py-1.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-800 rounded-lg text-xs font-semibold">
                                    Verifikasi QR
                                </a>
                            @endif

                            @if($canRowEdit)
                            <button type="button" onclick='openEditModal(@json($row), @json($row->details))' class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-medium">
                                Edit
                            </button>
                            @endif

                            @if($isSuperAdmin)
                            <form action="{{ route('model-dk.destroy', $row->id) }}" method="POST" class="inline-block"
                                  onsubmit="return confirm('Yakin ingin menghapus permanen Model DK tahun {{ $row->tahun_berlaku }} milik {{ $namaRowPegawai }}? Riwayat approval terkait juga akan dihapus.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-medium transition inline-flex items-center gap-1"
                                        title="Hapus Model DK">
                                    Hapus
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">Belum ada pengajuan Model DK.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">
            {{ $daftarModelDk->links() }}
        </div>
    </div>
</div>

{{-- MODAL TTE PENGAJU SEBELUM AJUKAN APPROVAL --}}
@if($canEdit)
<div id="modalAjukanTte" class="fixed inset-0 z-50 hidden bg-slate-900/60 overflow-y-auto p-4">
    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden my-12">
        <div class="flex items-center justify-between px-5 py-4 bg-slate-50 border-b border-slate-200">
            <div>
                <h3 class="text-base font-bold text-slate-800">Tanda Tangan Elektronik Pengaju (TTE)</h3>
                <p id="ajukanTteSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeModal('modalAjukanTte')" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2">&times;</button>
        </div>
        <form id="formAjukanTte" method="POST" action="" class="p-5 space-y-4">
            @csrf
            <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-slate-700">
                Dokumen Model DK akan ditandatangani secara elektronik oleh pengaju terlebih dahulu sebelum diteruskan ke antrean <strong>Pusat Approval</strong>.
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Passphrase / Kata Sandi TTE Pengaju *</label>
                <input type="password" name="passphrase_tte" required autocomplete="current-password"
                       placeholder="Masukkan kata sandi akun SIMPEG Anda..."
                       class="w-full rounded-xl border-slate-300 text-sm py-2.5 px-3">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalAjukanTte')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Tanda Tangani &amp; Ajukan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH / EDIT MODEL DK --}}
<div id="modalFormDk" class="fixed inset-0 z-50 hidden bg-slate-900/60 overflow-y-auto p-3 sm:p-6">
    <div class="max-w-5xl mx-auto bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden my-4">
        <div class="flex items-center justify-between px-6 py-4 bg-slate-50 border-b border-slate-200">
            <div>
                <h3 id="modalFormTitle" class="text-xl font-bold text-slate-800">Formulir Daftar Keluarga (Model DK)</h3>
                <p class="text-sm text-slate-500 mt-0.5">Data yang sudah tersedia di Data Induk &amp; Monitoring KGB otomatis terisi &amp; terkunci.</p>
            </div>
            <button type="button" onclick="closeModal('modalFormDk')" class="text-slate-400 hover:text-slate-700 text-2xl font-bold px-2">&times;</button>
        </div>

        <form id="formModelDk" method="POST" action="{{ route('model-dk.store') }}" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">
            <input type="hidden" name="tmt_masuk" id="dk_tmt_masuk" value="">

            {{-- Pilihan Pegawai & Tahun --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 bg-indigo-50/70 p-5 rounded-xl border border-indigo-200">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pegawai *</label>
                    <select name="pegawai_id" id="select_pegawai_id" onchange="fetchPegawaiAutoPull(this.value)" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" {{ !$isAdminOrOp ? 'readonly' : '' }} required>
                        @if($isAdminOrOp)
                            <option value="">-- Pilih Pegawai (Auto-Tarik Data) --</option>
                            @foreach($pegawaiList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_lengkap }} ({{ $p->nomor_induk }})</option>
                            @endforeach
                        @elseif($currentPegawai)
                            <option value="{{ $currentPegawai->id }}" selected>{{ $currentPegawai->nama_lengkap }} ({{ $currentPegawai->nomor_induk }})</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun Berlaku *</label>
                    <input type="number" name="tahun_berlaku" id="dk_tahun_berlaku" value="{{ date('Y') }}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tanggal Surat *</label>
                    <input type="date" name="tgl_pengajuan" id="dk_tgl_pengajuan" value="{{ date('Y-m-d') }}" onchange="recalculateMkgFromTmt()" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" required>
                </div>
            </div>

            {{-- Bagian I: 12 Butir Data Pegawai --}}
            <div class="border border-slate-200 rounded-xl p-5 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                    <h4 class="font-bold text-base text-slate-800">I. DATA PEGAWAI (Otomatis dari Data Induk &amp; KGB)</h4>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-medium">Kolom abu-abu otomatis terkunci jika sudah terisi</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">1a. Nama Lengkap &amp; Gelar</label>
                        <input type="text" name="nama_lengkap" id="dk_nama_lengkap" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">1b. NIP / Nomor Induk</label>
                        <input type="text" name="nip" id="dk_nip" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">4. Agama *</label>
                        <select name="agama" id="dk_agama" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" required>
                            <option value="ISLAM">ISLAM</option>
                            <option value="KRISTEN">KRISTEN</option>
                            <option value="KATOLIK">KATOLIK</option>
                            <option value="HINDU">HINDU</option>
                            <option value="BUDDHA">BUDDHA</option>
                            <option value="KHONGHUCU">KHONGHUCU</option>
                        </select>
                    </div>

                    <div class="relative kota-autocomplete-wrap">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">2a. Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" id="dk_tempat_lahir" autocomplete="off" oninput="filterKotaDropdown(this)" onfocus="filterKotaDropdown(this)" placeholder="Ketik nama kota/kabupaten..." class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                        <div class="kota-dropdown-list hidden absolute z-50 left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-lg text-sm"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">2b. Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" id="dk_tgl_lahir" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">3. Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="dk_jenis_kelamin" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                            <option value="L">Laki-Laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">5a. Pangkat / Golongan</label>
                        <input type="text" name="pangkat_golongan" id="dk_pangkat_golongan" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">5b. TMT Pangkat</label>
                        <input type="date" name="tmt_pangkat" id="dk_tmt_pangkat" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">7. Status Kepegawaian</label>
                        <input type="text" name="status_kepegawaian" id="dk_status_kepegawaian" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">6a. Jabatan</label>
                        <input type="text" name="jabatan" id="dk_jabatan" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">6b. Gaji Pokok Baru (Rp)</label>
                        <input type="number" name="gaji_pokok" id="dk_gaji_pokok" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">8. Eselon / TMT Eselon</label>
                        <input type="text" name="eselon" id="dk_eselon" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">9a. Masa Kerja Golongan (Tahun)</label>
                        <input type="number" name="mkg_tahun" id="dk_mkg_tahun" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                        <p id="mkg_helper_info" class="text-xs text-indigo-600 mt-1 hidden"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">9b. Masa Kerja Golongan (Bulan)</label>
                        <input type="number" name="mkg_bulan" id="dk_mkg_bulan" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">10. TMT Berkala Berikutnya</label>
                        <input type="date" name="tmt_kgb_berikutnya" id="dk_tmt_kgb_berikutnya" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5">
                        <p id="kgb_helper_info" class="text-xs text-indigo-600 mt-1 hidden">Otomatis dari Monitoring KGB</p>
                    </div>
                </div>

                {{-- 11. Alamat Domisili + Helper Wilayah Lokal JSON --}}
                <div class="pt-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-semibold text-slate-700">11. Alamat / Tempat Tinggal (Otomatis sinkron ke Data Pegawai)</label>
                        <button type="button" onclick="toggleWilayahHelper()" class="text-sm text-indigo-600 hover:underline font-semibold">
                            Bantu Susun Alamat via Wilayah Lokal
                        </button>
                    </div>
                    <textarea name="alamat_domisili" id="dk_alamat_domisili" rows="2" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5"></textarea>

                    <div id="wilayahHelperBox" class="hidden mt-3 p-4 bg-slate-50 rounded-xl border border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                        <select id="wil_prov" onchange="loadRegencies(this.value)" class="rounded-lg border-slate-300 py-2 px-3"></select>
                        <select id="wil_kota" onchange="loadDistricts(this.value)" class="rounded-lg border-slate-300 py-2 px-3"></select>
                        <select id="wil_kec" onchange="loadVillages(this.value)" class="rounded-lg border-slate-300 py-2 px-3"></select>
                        <select id="wil_kel" onchange="applyWilayahToAlamat()" class="rounded-lg border-slate-300 py-2 px-3"></select>
                    </div>
                </div>
            </div>

            {{-- Bagian II: Data Istri / Suami (Maksimal 4) --}}
            <div class="border border-slate-200 rounded-xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                    <h4 class="font-bold text-base text-slate-800">II. DATA ISTRI / SUAMI (Maks. 4 Pasangan)</h4>
                    <button type="button" id="btn_add_pasangan" onclick="addKeluargaRow('PASANGAN')" class="px-3.5 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl text-sm font-semibold transition">
                        + Tambah Pasangan (0/4)
                    </button>
                </div>
                <div id="container_pasangan" class="space-y-4"></div>
            </div>

            {{-- Bagian III: Anak Masuk Daftar Gaji (Maksimal 2) --}}
            <div class="border border-slate-200 rounded-xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                    <h4 class="font-bold text-base text-slate-800">III. ANAK TANGGUNGAN (MASUK DAFTAR GAJI — Maks. 2 Anak)</h4>
                    <button type="button" id="btn_add_anak_gaji" onclick="addKeluargaRow('ANAK_MASUK_GAJI')" class="px-3.5 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl text-sm font-semibold transition">
                        + Tambah Anak (Gaji) (0/2)
                    </button>
                </div>
                <div id="container_anak_gaji" class="space-y-4"></div>
            </div>

            {{-- Bagian IV: Anak Tidak Masuk Daftar Gaji --}}
            <div class="border border-slate-200 rounded-xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
                    <h4 class="font-bold text-base text-slate-800">IV. ANAK TANGGUNGAN (TIDAK MASUK DAFTAR GAJI)</h4>
                    <button type="button" id="btn_add_anak_nongaji" onclick="addKeluargaRow('ANAK_TIDAK_MASUK_GAJI')" class="px-3.5 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-xl text-sm font-semibold transition">
                        + Tambah Anak (Non-Gaji)
                    </button>
                </div>
                <div id="container_anak_nongaji" class="space-y-4"></div>
            </div>

            {{-- Bagian V: Rute Approval Otomatis, TTE Pengaju & Lampiran --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 bg-slate-50 p-5 rounded-xl border border-slate-200">
                <div class="space-y-3">
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-indigo-50/80 border border-indigo-200 text-xs text-slate-700">
                        <span class="material-symbols-outlined text-indigo-600 mt-0.5 text-[18px]">account_tree</span>
                        <div>
                            <div class="font-bold text-slate-900">Alur TTE &amp; Approval Terpusat</div>
                            <p class="mt-0.5">Pengaju menandatangani dokumen terlebih dahulu, lalu tiket diteruskan ke <strong>Pusat Approval</strong>.</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Bukti Dukung (KK / Buku Nikah / Akta PDF)</label>
                        <input type="file" name="file_bukti" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-slate-600 py-1.5">
                    </div>
                </div>
                <div class="md:col-span-2 bg-white p-4 rounded-xl border border-slate-200 space-y-2">
                    <label class="block text-sm font-semibold text-slate-800">
                        Passphrase / Kata Sandi TTE Pengaju (Wajib jika memilih "Simpan &amp; Ajukan ke Pusat Approval")
                    </label>
                    <input type="password" name="passphrase_tte" id="dk_passphrase_tte" autocomplete="current-password"
                           placeholder="Masukkan kata sandi akun SIMPEG Anda untuk TTE pengaju..."
                           class="w-full rounded-xl border-slate-300 text-sm py-2.5 px-3.5">
                    <p class="text-xs text-slate-500">
                        Jika hanya menyimpan sebagai <strong>Draft</strong>, kata sandi TTE tidak diperlukan dan dapat diisi saat mengajukan dokumen.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <button type="button" onclick="closeModal('modalFormDk')" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-base font-medium">Batal</button>
                <button type="submit" name="aksi_submit" value="draft" class="px-5 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-base font-medium">Simpan Draft</button>
                <button type="submit" name="aksi_submit" value="ajukan" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-base font-semibold">TTE &amp; Ajukan ke Pusat Approval</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL PRATINJAU CETAK FORMAT MODEL DK (KERTAS LEGAL) --}}
<div id="modalPreviewDk" class="fixed inset-0 z-50 hidden bg-slate-900/60 overflow-y-auto p-4">
    <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-2xl overflow-hidden my-6">
        <div class="flex items-center justify-between px-6 py-3 bg-slate-800 text-white print:hidden">
            <span class="font-semibold text-sm">Pratinjau Dokumen Model DK (Ukuran Kertas Legal: 8,5" × 14")</span>
            <div class="space-x-2">
                <button type="button" onclick="window.print()" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 rounded-lg text-xs font-semibold">Cetak / Simpan PDF (Legal)</button>
                <button type="button" onclick="closeModal('modalPreviewDk')" class="px-3.5 py-1.5 bg-slate-600 hover:bg-slate-700 rounded-lg text-xs">Tutup</button>
            </div>
        </div>
        <div id="previewPrintArea" class="p-8 text-xs text-black space-y-4" style="font-family: Arial, Helvetica, sans-serif;"></div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
let rowIndex = 0;
let daftarKotaLokal = [];
let kotaWilayahLoaded = false;

const MAX_PASANGAN = 4;
const MAX_ANAK_GAJI = 2;
const CETAK_META = @json($cetakMeta);

function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
}

function openAjukanTteModal(actionUrl, namaPengaju, tahun) {
    document.getElementById('formAjukanTte').action = actionUrl;
    document.getElementById('ajukanTteSubtitle').innerText = `${namaPengaju} — Tahun Berlaku ${tahun}`;
    document.getElementById('modalAjukanTte').classList.remove('hidden');
}

function formatTanggalDmy(dateStr) {
    if (!dateStr) return '-';
    const clean = String(dateStr).substring(0, 10);
    const parts = clean.split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}-${parts[1]}-${parts[0]}`;
}

function formatTimestampWita(isoOrSqlStr) {
    if (!isoOrSqlStr) return null;
    const d = new Date(String(isoOrSqlStr).replace(' ', 'T'));
    if (isNaN(d.getTime())) return String(isoOrSqlStr);
    const formatted = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Makassar',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    }).format(d).replace(/\//g, '-').replace(',', '');
    return `${formatted} WITA`;
}

function setAutoLockField(elId, hasValidValue) {
    const el = document.getElementById(elId);
    if (!el) return;

    if (el.tagName === 'SELECT') {
        const oldProxy = document.getElementById(`${elId}_hidden_proxy`);
        if (oldProxy) oldProxy.remove();

        if (hasValidValue) {
            el.disabled = true;
            el.classList.add('bg-slate-100', 'text-slate-600', 'cursor-not-allowed');
            el.classList.remove('bg-white');
            const proxy = document.createElement('input');
            proxy.type = 'hidden';
            proxy.id = `${elId}_hidden_proxy`;
            proxy.name = el.name;
            proxy.value = el.value;
            el.parentNode.appendChild(proxy);
        } else {
            el.disabled = false;
            el.classList.remove('bg-slate-100', 'text-slate-600', 'cursor-not-allowed');
            el.classList.add('bg-white');
        }
    } else {
        if (hasValidValue) {
            el.readOnly = true;
            el.classList.add('bg-slate-100', 'text-slate-600', 'cursor-not-allowed');
            el.classList.remove('bg-white');
        } else {
            el.readOnly = false;
            el.classList.remove('bg-slate-100', 'text-slate-600', 'cursor-not-allowed');
            el.classList.add('bg-white');
        }
    }
}

function calculateMkg(tmtMasukStr, refDateStr) {
    if (!tmtMasukStr) return null;
    const start = new Date(tmtMasukStr);
    const end = refDateStr ? new Date(refDateStr) : new Date();
    if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return null;

    let years = end.getFullYear() - start.getFullYear();
    let months = end.getMonth() - start.getMonth();
    if (end.getDate() < start.getDate()) {
        months -= 1;
    }
    if (months < 0) {
        years -= 1;
        months += 12;
    }
    return { years: Math.max(0, years), months: Math.max(0, months) };
}

function recalculateMkgFromTmt() {
    const tmtMasuk = document.getElementById('dk_tmt_masuk').value;
    const tglSurat = document.getElementById('dk_tgl_pengajuan').value;
    const hasil = calculateMkg(tmtMasuk, tglSurat);
    const helper = document.getElementById('mkg_helper_info');

    if (hasil) {
        document.getElementById('dk_mkg_tahun').value = hasil.years;
        document.getElementById('dk_mkg_bulan').value = hasil.months;
        setAutoLockField('dk_mkg_tahun', true);
        setAutoLockField('dk_mkg_bulan', true);
        if (helper) {
            helper.innerText = `Dihitung otomatis dari TMT Masuk (${tmtMasuk})`;
            helper.classList.remove('hidden');
        }
    }
}

async function ensureKotaWilayahList() {
    if (kotaWilayahLoaded && daftarKotaLokal.length > 0) return;

    try {
        const resProv = await fetch('/data/wilayah/provinces.json');
        const jsonProv = await resProv.json();
        const provinces = Array.isArray(jsonProv) ? jsonProv : (jsonProv.data || []);

        const sortedProvs = [...provinces].sort((a, b) => {
            const idA = String(a.id || a.code);
            const idB = String(b.id || b.code);
            if (idA === '52') return -1;
            if (idB === '52') return 1;
            return idA.localeCompare(idB);
        });

        const kotaSet = new Set();
        for (const prov of sortedProvs) {
            const provId = prov.id || prov.code;
            try {
                const resReg = await fetch(`/data/wilayah/regencies/${provId}.json`);
                if (!resReg.ok) continue;
                const jsonReg = await resReg.json();
                const regencies = Array.isArray(jsonReg) ? jsonReg : (jsonReg.data || []);
                regencies.forEach(r => {
                    if (r.name) kotaSet.add(r.name);
                });
            } catch (_) {}
        }

        daftarKotaLokal = Array.from(kotaSet);
        kotaWilayahLoaded = true;
    } catch (e) {
        console.error('Gagal memuat daftar kota/kabupaten lokal:', e);
    }
}

async function filterKotaDropdown(inputEl) {
    if (inputEl.readOnly) return;
    await ensureKotaWilayahList();
    const wrap = inputEl.closest('.kota-autocomplete-wrap');
    const dropdown = wrap ? wrap.querySelector('.kota-dropdown-list') : null;
    if (!dropdown) return;

    const keyword = inputEl.value.trim().toLowerCase();
    const matches = keyword
        ? daftarKotaLokal.filter(nama => nama.toLowerCase().includes(keyword)).slice(0, 25)
        : daftarKotaLokal.slice(0, 20);

    if (matches.length === 0) {
        dropdown.classList.add('hidden');
        return;
    }

    dropdown.innerHTML = matches.map(nama => `
        <div onmousedown="selectKotaDropdown(this, '${nama.replace(/'/g, "\\'")}')"
             class="px-3.5 py-2 hover:bg-indigo-50 hover:text-indigo-700 cursor-pointer border-b border-slate-100 last:border-0">
            ${nama}
        </div>
    `).join('');
    dropdown.classList.remove('hidden');
}

function selectKotaDropdown(optionEl, namaKota) {
    const wrap = optionEl.closest('.kota-autocomplete-wrap');
    const input = wrap.querySelector('input[type="text"]');
    const dropdown = wrap.querySelector('.kota-dropdown-list');
    input.value = namaKota;
    dropdown.classList.add('hidden');
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.kota-autocomplete-wrap')) {
        document.querySelectorAll('.kota-dropdown-list').forEach(el => el.classList.add('hidden'));
    }
});

function updateKeluargaCounters() {
    const countPasangan = document.getElementById('container_pasangan').children.length;
    const countAnakGaji = document.getElementById('container_anak_gaji').children.length;

    const btnPasangan = document.getElementById('btn_add_pasangan');
    if (btnPasangan) {
        btnPasangan.innerText = `+ Tambah Pasangan (${countPasangan}/${MAX_PASANGAN})`;
        const isMaxP = countPasangan >= MAX_PASANGAN;
        btnPasangan.disabled = isMaxP;
        btnPasangan.classList.toggle('opacity-50', isMaxP);
        btnPasangan.classList.toggle('cursor-not-allowed', isMaxP);
    }

    const btnAnakGaji = document.getElementById('btn_add_anak_gaji');
    if (btnAnakGaji) {
        btnAnakGaji.innerText = `+ Tambah Anak (Gaji) (${countAnakGaji}/${MAX_ANAK_GAJI})`;
        const isMaxA = countAnakGaji >= MAX_ANAK_GAJI;
        btnAnakGaji.disabled = isMaxA;
        btnAnakGaji.classList.toggle('opacity-50', isMaxA);
        btnAnakGaji.classList.toggle('cursor-not-allowed', isMaxA);
    }
}

function removeKeluargaRow(btn) {
    btn.closest('.keluarga-item-card').remove();
    updateKeluargaCounters();
}

function updatePasanganStatusUI(idx) {
    const statusSel = document.getElementById(`pasangan_status_${idx}`);
    const tanggunganSel = document.getElementById(`pasangan_tanggungan_${idx}`);
    const wrapCerai = document.getElementById(`wrap_tgl_cerai_${idx}`);
    const wrapWafat = document.getElementById(`wrap_tgl_wafat_${idx}`);
    const badgeInfo = document.getElementById(`badge_tunjangan_${idx}`);

    if (!statusSel || !tanggunganSel) return;

    const statusVal = statusSel.value;
    if (wrapCerai) wrapCerai.classList.toggle('hidden', statusVal !== 'Cerai Hidup');
    if (wrapWafat) wrapWafat.classList.toggle('hidden', statusVal !== 'Cerai Mati');

    if (statusVal !== 'Kawin') {
        tanggunganSel.value = 'Ditanggung Pasangan';
        tanggunganSel.disabled = true;
    } else {
        tanggunganSel.disabled = false;
    }

    let proxy = document.getElementById(`pasangan_tanggungan_proxy_${idx}`);
    if (tanggunganSel.disabled) {
        if (!proxy) {
            proxy = document.createElement('input');
            proxy.type = 'hidden';
            proxy.id = `pasangan_tanggungan_proxy_${idx}`;
            proxy.name = tanggunganSel.name;
            tanggunganSel.parentNode.appendChild(proxy);
        }
        proxy.value = tanggunganSel.value;
    } else if (proxy) {
        proxy.remove();
    }

    if (badgeInfo) {
        const masukTunjangan = (statusVal === 'Kawin') && (tanggunganSel.value === 'Ditanggung Pegawai');
        if (masukTunjangan) {
            badgeInfo.className = 'mt-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1';
            badgeInfo.innerText = '✓ Masuk Tunjangan Pasangan';
        } else {
            badgeInfo.className = 'mt-1.5 text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1';
            badgeInfo.innerText = statusVal === 'Kawin'
                ? '✕ Tidak Masuk Tunjangan (Sudah ditanggung pihak pasangan)'
                : `✕ Tidak Masuk Tunjangan (${statusVal})`;
        }
    }
}

function openCreateModal() {
    document.getElementById('modalFormTitle').innerText = 'Buat Pengajuan Model DK Baru';
    document.getElementById('formModelDk').action = "{{ route('model-dk.store') }}";
    document.getElementById('formMethod').value = 'POST';
    document.getElementById('dk_passphrase_tte').value = '';
    document.getElementById('container_pasangan').innerHTML = '';
    document.getElementById('container_anak_gaji').innerHTML = '';
    document.getElementById('container_anak_nongaji').innerHTML = '';
    rowIndex = 0;
    updateKeluargaCounters();

    document.getElementById('modalFormDk').classList.remove('hidden');
    ensureKotaWilayahList();

    const selectPegawai = document.getElementById('select_pegawai_id');
    if (selectPegawai && selectPegawai.value) {
        fetchPegawaiAutoPull(selectPegawai.value);
    }
}

async function fetchPegawaiAutoPull(pegawaiId) {
    if (!pegawaiId) return;
    try {
        const res = await fetch(`/model-dk/auto-pull/${pegawaiId}`);
        const data = await res.json();
        const p = data.pegawai;

        document.getElementById('dk_nama_lengkap').value       = p.nama_lengkap || '';
        document.getElementById('dk_nip').value                = p.nip || '';

        const agamaVal = (p.agama || 'ISLAM').toUpperCase();
        const agamaSel = document.getElementById('dk_agama');
        agamaSel.value = ['ISLAM', 'KRISTEN', 'KATOLIK', 'HINDU', 'BUDDHA', 'KHONGHUCU'].includes(agamaVal) ? agamaVal : 'ISLAM';

        document.getElementById('dk_tempat_lahir').value       = p.tempat_lahir || '';
        document.getElementById('dk_tgl_lahir').value          = p.tgl_lahir || '';
        document.getElementById('dk_jenis_kelamin').value      = p.jenis_kelamin || 'L';
        document.getElementById('dk_pangkat_golongan').value   = p.pangkat_golongan || '-';
        document.getElementById('dk_tmt_pangkat').value        = p.tmt_pangkat || '';
        document.getElementById('dk_tmt_masuk').value          = p.tmt_masuk || '';
        document.getElementById('dk_status_kepegawaian').value = p.status_kepegawaian || '';
        document.getElementById('dk_jabatan').value            = p.jabatan || '-';
        document.getElementById('dk_gaji_pokok').value         = p.gaji_pokok || 0;
        document.getElementById('dk_eselon').value             = p.eselon || '-';
        document.getElementById('dk_tmt_kgb_berikutnya').value = p.tmt_kgb_berikutnya || '';
        document.getElementById('dk_alamat_domisili').value    = p.alamat_domisili || '';

        setAutoLockField('dk_nama_lengkap', Boolean(p.nama_lengkap));
        setAutoLockField('dk_nip', Boolean(p.nip));
        setAutoLockField('dk_agama', Boolean(p.agama));
        setAutoLockField('dk_tempat_lahir', Boolean(p.tempat_lahir && p.tempat_lahir !== '-'));
        setAutoLockField('dk_tgl_lahir', Boolean(p.tgl_lahir));
        setAutoLockField('dk_jenis_kelamin', Boolean(p.jenis_kelamin));
        setAutoLockField('dk_pangkat_golongan', Boolean(p.pangkat_golongan && p.pangkat_golongan !== '-'));
        setAutoLockField('dk_tmt_pangkat', Boolean(p.tmt_pangkat));
        setAutoLockField('dk_status_kepegawaian', Boolean(p.status_kepegawaian && p.status_kepegawaian !== '-'));
        setAutoLockField('dk_jabatan', Boolean(p.jabatan && p.jabatan !== '-'));
        setAutoLockField('dk_gaji_pokok', Number(p.gaji_pokok || 0) > 0);
        setAutoLockField('dk_eselon', Boolean(p.eselon && p.eselon !== '-'));
        setAutoLockField('dk_tmt_kgb_berikutnya', Boolean(p.tmt_kgb_berikutnya));
        setAutoLockField('dk_alamat_domisili', Boolean(p.alamat_domisili));

        const kgbHelper = document.getElementById('kgb_helper_info');
        if (kgbHelper) {
            kgbHelper.classList.toggle('hidden', !p.tmt_kgb_berikutnya);
        }

        const tglSurat = document.getElementById('dk_tgl_pengajuan').value;
        const mkgHitung = calculateMkg(p.tmt_masuk, tglSurat);
        const helper = document.getElementById('mkg_helper_info');

        if (mkgHitung) {
            document.getElementById('dk_mkg_tahun').value = mkgHitung.years;
            document.getElementById('dk_mkg_bulan').value = mkgHitung.months;
            setAutoLockField('dk_mkg_tahun', true);
            setAutoLockField('dk_mkg_bulan', true);
            if (helper) {
                helper.innerText = `Dihitung otomatis dari TMT Masuk (${p.tmt_masuk})`;
                helper.classList.remove('hidden');
            }
        } else {
            document.getElementById('dk_mkg_tahun').value = p.mkg_tahun ?? 0;
            document.getElementById('dk_mkg_bulan').value = p.mkg_bulan ?? 0;
            const hasDbMkg = (p.mkg_tahun !== null && Number(p.mkg_tahun) > 0) || (p.mkg_bulan !== null && Number(p.mkg_bulan) > 0);
            setAutoLockField('dk_mkg_tahun', hasDbMkg);
            setAutoLockField('dk_mkg_bulan', hasDbMkg);
            if (helper) helper.classList.add('hidden');
        }

        document.getElementById('container_pasangan').innerHTML = '';
        document.getElementById('container_anak_gaji').innerHTML = '';
        document.getElementById('container_anak_nongaji').innerHTML = '';
        rowIndex = 0;

        (data.pasangan || []).slice(0, MAX_PASANGAN).forEach(item => addKeluargaRow('PASANGAN', item));
        (data.anak_masuk_gaji || []).slice(0, MAX_ANAK_GAJI).forEach(item => addKeluargaRow('ANAK_MASUK_GAJI', item));
        (data.anak_non_gaji || []).forEach(item => addKeluargaRow('ANAK_TIDAK_MASUK_GAJI', item));
        updateKeluargaCounters();
    } catch (e) {
        console.error('Gagal menarik data pegawai:', e);
    }
}

function addKeluargaRow(kategori, item = {}) {
    const containerId = kategori === 'PASANGAN'
        ? 'container_pasangan'
        : (kategori === 'ANAK_MASUK_GAJI' ? 'container_anak_gaji' : 'container_anak_nongaji');
    const container = document.getElementById(containerId);

    if (kategori === 'PASANGAN' && container.children.length >= MAX_PASANGAN) {
        alert(`Jumlah data istri/suami maksimal ${MAX_PASANGAN} orang.`);
        return;
    }
    if (kategori === 'ANAK_MASUK_GAJI' && container.children.length >= MAX_ANAK_GAJI) {
        alert(`Jumlah anak tanggungan masuk daftar gaji maksimal ${MAX_ANAK_GAJI} anak.`);
        return;
    }

    const idx = rowIndex++;
    const kId = item.keluarga_id || item.id || '';
    const tglLahir = item.tgl_lahir ? item.tgl_lahir.substring(0, 10) : '';
    const tglKawin = item.tgl_perkawinan ? item.tgl_perkawinan.substring(0, 10) : '';
    const tglCerai = item.tgl_cerai ? item.tgl_cerai.substring(0, 10) : '';
    const tglWafat = item.tgl_wafat ? item.tgl_wafat.substring(0, 10) : '';

    let statusPasangan = item.status_pasangan || item.keterangan || 'Kawin';
    if (!item.status_pasangan) {
        if (tglCerai || (item.keterangan && item.keterangan.toLowerCase().includes('cerai hidup'))) {
            statusPasangan = 'Cerai Hidup';
        } else if (tglWafat || (item.keterangan && item.keterangan.toLowerCase().includes('cerai mati'))) {
            statusPasangan = 'Cerai Mati';
        } else {
            statusPasangan = 'Kawin';
        }
    }

    let ditanggungVal = 'Ditanggung Pegawai';
    if (item.ditanggung_oleh && item.ditanggung_oleh.toLowerCase().includes('pasangan')) {
        ditanggungVal = 'Ditanggung Pasangan';
    } else if (item.masuk_tunjangan === false) {
        ditanggungVal = 'Ditanggung Pasangan';
    }

    const statusKawinAnak = item.status_perkawinan_anak || 'Belum Kawin';
    const statusKerjaAnak = item.status_pekerjaan_anak || 'Tidak Bekerja';

    let html = `
    <div class="keluarga-item-card p-4 bg-slate-50 rounded-xl border border-slate-200 relative grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <input type="hidden" name="keluarga_items[${idx}][keluarga_id]" value="${kId}">
        <input type="hidden" name="keluarga_items[${idx}][kategori_tabel]" value="${kategori}">
        <button type="button" onclick="removeKeluargaRow(this)" class="absolute top-3 right-3 text-rose-600 hover:text-rose-800 text-sm font-bold px-2 py-0.5 rounded bg-rose-50">Hapus</button>
    `;

    if (kategori === 'PASANGAN') {
        html += `
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Hubungan</label>
            <select name="keluarga_items[${idx}][hubungan]" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Istri" ${item.hubungan === 'Istri' ? 'selected' : ''}>Istri</option>
                <option value="Suami" ${item.hubungan === 'Suami' ? 'selected' : ''}>Suami</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap *</label>
            <input type="text" name="keluarga_items[${idx}][nama]" value="${item.nama || ''}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">NIP Pasangan (Jika PNS)</label>
            <input type="text" name="keluarga_items[${idx}][nip_pasangan]" value="${item.nip_pasangan || ''}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" placeholder="-">
        </div>
        <div class="relative kota-autocomplete-wrap">
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tempat Lahir</label>
            <input type="text" name="keluarga_items[${idx}][tempat_lahir]" value="${item.tempat_lahir || ''}" autocomplete="off" oninput="filterKotaDropdown(this)" onfocus="filterKotaDropdown(this)" placeholder="Ketik kota/kabupaten..." class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
            <div class="kota-dropdown-list hidden absolute z-50 left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-lg text-sm"></div>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Lahir</label>
            <input type="date" name="keluarga_items[${idx}][tgl_lahir]" value="${tglLahir}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Perkawinan</label>
            <input type="date" name="keluarga_items[${idx}][tgl_perkawinan]" value="${tglKawin}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Pasangan</label>
            <select id="pasangan_status_${idx}" name="keluarga_items[${idx}][keterangan]" onchange="updatePasanganStatusUI(${idx})" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Kawin" ${statusPasangan === 'Kawin' ? 'selected' : ''}>Kawin (Aktif)</option>
                <option value="Cerai Hidup" ${statusPasangan === 'Cerai Hidup' ? 'selected' : ''}>Cerai Hidup</option>
                <option value="Cerai Mati" ${statusPasangan === 'Cerai Mati' ? 'selected' : ''}>Cerai Mati</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Tanggungan Gaji</label>
            <select id="pasangan_tanggungan_${idx}" name="keluarga_items[${idx}][ditanggung_oleh]" onchange="updatePasanganStatusUI(${idx})" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Ditanggung Pegawai" ${ditanggungVal === 'Ditanggung Pegawai' ? 'selected' : ''}>Ditanggung Pegawai (Masuk Tunjangan)</option>
                <option value="Ditanggung Pasangan" ${ditanggungVal === 'Ditanggung Pasangan' ? 'selected' : ''}>Ditanggung Pasangan (Tunjangan Tidak Masuk)</option>
            </select>
            <div id="badge_tunjangan_${idx}"></div>
        </div>
        <div id="wrap_tgl_cerai_${idx}" class="${statusPasangan === 'Cerai Hidup' ? '' : 'hidden'}">
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Cerai *</label>
            <input type="date" name="keluarga_items[${idx}][tgl_cerai]" value="${tglCerai}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        <div id="wrap_tgl_wafat_${idx}" class="${statusPasangan === 'Cerai Mati' ? '' : 'hidden'}">
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Wafat *</label>
            <input type="date" name="keluarga_items[${idx}][tgl_wafat]" value="${tglWafat}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        `;
    } else {
        html += `
        <input type="hidden" name="keluarga_items[${idx}][hubungan]" value="Anak">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap Anak *</label>
            <input type="text" name="keluarga_items[${idx}][nama]" value="${item.nama || ''}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white" required>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Status Anak</label>
            <select name="keluarga_items[${idx}][status_anak]" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Kandung" ${item.status_anak === 'Kandung' ? 'selected' : ''}>Kandung</option>
                <option value="Tiri" ${item.status_anak === 'Tiri' ? 'selected' : ''}>Tiri</option>
                <option value="Angkat" ${item.status_anak === 'Angkat' ? 'selected' : ''}>Angkat</option>
            </select>
        </div>
        <div class="relative kota-autocomplete-wrap">
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tempat Lahir</label>
            <input type="text" name="keluarga_items[${idx}][tempat_lahir]" value="${item.tempat_lahir || ''}" autocomplete="off" oninput="filterKotaDropdown(this)" onfocus="filterKotaDropdown(this)" placeholder="Ketik kota/kabupaten..." class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
            <div class="kota-dropdown-list hidden absolute z-50 left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white border border-slate-300 rounded-xl shadow-lg text-sm"></div>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Lahir</label>
            <input type="date" name="keluarga_items[${idx}][tgl_lahir]" value="${tglLahir}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Kelamin</label>
            <select name="keluarga_items[${idx}][jenis_kelamin]" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="L" ${item.jenis_kelamin === 'L' ? 'selected' : ''}>Laki-Laki</option>
                <option value="P" ${item.jenis_kelamin === 'P' ? 'selected' : ''}>Perempuan</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Sekolah / Kuliah Pada</label>
            <input type="text" name="keluarga_items[${idx}][nama_sekolah_kuliah]" value="${item.nama_sekolah_kuliah || '-'}" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Kawin / Belum Kawin</label>
            <select name="keluarga_items[${idx}][status_perkawinan_anak]" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Belum Kawin" ${statusKawinAnak === 'Belum Kawin' ? 'selected' : ''}>Belum Kawin</option>
                <option value="Kawin" ${statusKawinAnak === 'Kawin' ? 'selected' : ''}>Kawin</option>
                <option value="Cerai Hidup" ${statusKawinAnak === 'Cerai Hidup' ? 'selected' : ''}>Cerai Hidup</option>
                <option value="Cerai Mati" ${statusKawinAnak === 'Cerai Mati' ? 'selected' : ''}>Cerai Mati</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Bekerja / Tidak Bekerja</label>
            <select name="keluarga_items[${idx}][status_pekerjaan_anak]" class="w-full rounded-xl border-slate-300 text-base py-2.5 px-3.5 bg-white">
                <option value="Tidak Bekerja" ${statusKerjaAnak === 'Tidak Bekerja' ? 'selected' : ''}>Tidak Bekerja</option>
                <option value="Bekerja" ${statusKerjaAnak === 'Bekerja' ? 'selected' : ''}>Bekerja</option>
            </select>
        </div>
        `;
    }

    html += `</div>`;
    container.insertAdjacentHTML('beforeend', html);
    if (kategori === 'PASANGAN') {
        updatePasanganStatusUI(idx);
    }
    updateKeluargaCounters();
}

function openEditModal(row, details) {
    document.getElementById('modalFormTitle').innerText = 'Edit Pengajuan Model DK';
    document.getElementById('formModelDk').action = `/model-dk/${row.id}`;
    document.getElementById('formMethod').value = 'PUT';
    document.getElementById('dk_passphrase_tte').value = '';

    const s = row.snapshot_pegawai_json || {};
    document.getElementById('select_pegawai_id').value     = row.pegawai_id;
    document.getElementById('dk_tahun_berlaku').value      = row.tahun_berlaku;
    document.getElementById('dk_tgl_pengajuan').value      = row.tgl_pengajuan ? row.tgl_pengajuan.substring(0, 10) : '';
    document.getElementById('dk_nama_lengkap').value       = s.nama_lengkap || '';
    document.getElementById('dk_nip').value                = s.nip || '';

    const agamaVal = (s.agama || 'ISLAM').toUpperCase();
    document.getElementById('dk_agama').value = ['ISLAM', 'KRISTEN', 'KATOLIK', 'HINDU', 'BUDDHA', 'KHONGHUCU'].includes(agamaVal) ? agamaVal : 'ISLAM';

    document.getElementById('dk_tempat_lahir').value       = s.tempat_lahir || '';
    document.getElementById('dk_tgl_lahir').value          = s.tgl_lahir || '';
    document.getElementById('dk_jenis_kelamin').value      = s.jenis_kelamin || 'L';
    document.getElementById('dk_pangkat_golongan').value   = s.pangkat_golongan || '';
    document.getElementById('dk_tmt_pangkat').value        = s.tmt_pangkat || '';
    document.getElementById('dk_tmt_masuk').value          = s.tmt_masuk || '';
    document.getElementById('dk_status_kepegawaian').value = s.status_kepegawaian || '';
    document.getElementById('dk_jabatan').value            = s.jabatan || '';
    document.getElementById('dk_gaji_pokok').value         = s.gaji_pokok || 0;
    document.getElementById('dk_eselon').value             = s.eselon || '-';
    document.getElementById('dk_mkg_tahun').value          = s.mkg_tahun || 0;
    document.getElementById('dk_mkg_bulan').value          = s.mkg_bulan || 0;
    document.getElementById('dk_tmt_kgb_berikutnya').value = s.tmt_kgb_berikutnya || '';
    document.getElementById('dk_alamat_domisili').value    = s.alamat_domisili || '';

    setAutoLockField('dk_nama_lengkap', Boolean(s.nama_lengkap));
    setAutoLockField('dk_nip', Boolean(s.nip));
    setAutoLockField('dk_agama', Boolean(s.agama));
    setAutoLockField('dk_tempat_lahir', Boolean(s.tempat_lahir && s.tempat_lahir !== '-'));
    setAutoLockField('dk_tgl_lahir', Boolean(s.tgl_lahir));
    setAutoLockField('dk_jenis_kelamin', Boolean(s.jenis_kelamin));
    setAutoLockField('dk_pangkat_golongan', Boolean(s.pangkat_golongan && s.pangkat_golongan !== '-'));
    setAutoLockField('dk_tmt_pangkat', Boolean(s.tmt_pangkat));
    setAutoLockField('dk_status_kepegawaian', Boolean(s.status_kepegawaian && s.status_kepegawaian !== '-'));
    setAutoLockField('dk_jabatan', Boolean(s.jabatan && s.jabatan !== '-'));
    setAutoLockField('dk_gaji_pokok', Number(s.gaji_pokok || 0) > 0);
    setAutoLockField('dk_eselon', Boolean(s.eselon && s.eselon !== '-'));
    setAutoLockField('dk_mkg_tahun', Number(s.mkg_tahun || 0) > 0);
    setAutoLockField('dk_mkg_bulan', Number(s.mkg_bulan || 0) > 0);
    setAutoLockField('dk_tmt_kgb_berikutnya', Boolean(s.tmt_kgb_berikutnya));
    setAutoLockField('dk_alamat_domisili', Boolean(s.alamat_domisili));

    document.getElementById('container_pasangan').innerHTML = '';
    document.getElementById('container_anak_gaji').innerHTML = '';
    document.getElementById('container_anak_nongaji').innerHTML = '';
    rowIndex = 0;

    (details || []).forEach(item => addKeluargaRow(item.kategori_tabel, item));
    updateKeluargaCounters();
    ensureKotaWilayahList();
    document.getElementById('modalFormDk').classList.remove('hidden');
}

async function toggleWilayahHelper() {
    const box = document.getElementById('wilayahHelperBox');
    box.classList.toggle('hidden');
    if (!box.classList.contains('hidden') && document.getElementById('wil_prov').options.length === 0) {
        const res = await fetch('/data/wilayah/provinces.json');
        const json = await res.json();
        const items = Array.isArray(json) ? json : (json.data || []);
        const provSelect = document.getElementById('wil_prov');
        provSelect.innerHTML = '<option value="">-- Provinsi --</option>' +
            items.map(i => `<option value="${i.id || i.code}" ${(i.id || i.code) == '52' ? 'selected' : ''}>${i.name}</option>`).join('');
        loadRegencies('52');
    }
}

async function loadRegencies(provId) {
    if (!provId) return;
    const res = await fetch(`/data/wilayah/regencies/${provId}.json`);
    const json = await res.json();
    const items = Array.isArray(json) ? json : (json.data || []);
    const kotaSelect = document.getElementById('wil_kota');
    kotaSelect.innerHTML = '<option value="">-- Kab/Kota --</option>' +
        items.map(i => `<option value="${i.id || i.code}" ${(i.id || i.code) == '52.71' ? 'selected' : ''}>${i.name}</option>`).join('');
    loadDistricts('52.71');
}

async function loadDistricts(kotaId) {
    if (!kotaId) return;
    const res = await fetch(`/data/wilayah/districts/${kotaId}.json`);
    const json = await res.json();
    const items = Array.isArray(json) ? json : (json.data || []);
    document.getElementById('wil_kec').innerHTML = '<option value="">-- Kecamatan --</option>' +
        items.map(i => `<option value="${i.id || i.code}">${i.name}</option>`).join('');
}

async function loadVillages(kecId) {
    if (!kecId) return;
    const res = await fetch(`/data/wilayah/villages/${kecId}.json`);
    const json = await res.json();
    const items = Array.isArray(json) ? json : (json.data || []);
    document.getElementById('wil_kel').innerHTML = '<option value="">-- Kelurahan/Desa --</option>' +
        items.map(i => `<option value="${i.name}" data-pos="${i.postal_code || ''}">${i.name}</option>`).join('');
}

function applyWilayahToAlamat() {
    const prov = document.getElementById('wil_prov').selectedOptions[0]?.text || '';
    const kota = document.getElementById('wil_kota').selectedOptions[0]?.text || '';
    const kec  = document.getElementById('wil_kec').selectedOptions[0]?.text || '';
    const kelOpt = document.getElementById('wil_kel').selectedOptions[0];
    const kel  = kelOpt?.value || '';
    const pos  = kelOpt?.dataset.pos ? ` (${kelOpt.dataset.pos})` : '';
    const current = document.getElementById('dk_alamat_domisili').value.split(',')[0] || 'Jalan / Perumahan';
    const alamatEl = document.getElementById('dk_alamat_domisili');
    alamatEl.readOnly = false;
    alamatEl.classList.remove('bg-slate-100', 'text-slate-600', 'cursor-not-allowed');
    alamatEl.value = `${current}, Kel/Desa ${kel}, Kec. ${kec}, ${kota}, ${prov}${pos}`;
}

function openPreviewModal(row, details, apr = null, verifyUrl = null) {
    const s = row.snapshot_pegawai_json || {};
    const pasangan = details.filter(d => d.kategori_tabel === 'PASANGAN');
    const anakGaji = details.filter(d => d.kategori_tabel === 'ANAK_MASUK_GAJI');
    const anakNonGaji = details.filter(d => d.kategori_tabel === 'ANAK_TIDAK_MASUK_GAJI');
    const nipPasangan = pasangan.length > 0 ? (pasangan[0].nip_pasangan || '-') : '-';

    const hasVerifyQr = Boolean(apr && apr.qr_token && verifyUrl);
    const isFinalSigned = Boolean(apr && apr.status === 'DISETUJUI' && verifyUrl);
    const finalSignerObj = isFinalSigned && apr.final_signer ? apr.final_signer : row.penyetuju_eselon3;
    const signerNama = finalSignerObj?.nama_lengkap || finalSignerObj?.nama || '........................................';

    const steps = (apr && Array.isArray(apr.steps)) ? apr.steps : [];
    const parafSteps = steps.filter(st => st.status === 'APPROVED' && st.tipe_aksi === 'PARAF');
    const lastParaf = parafSteps.length > 0 ? parafSteps[parafSteps.length - 1] : null;
    const parafNama = lastParaf?.approver?.nama_lengkap || lastParaf?.approver?.nama || row.pemaraf_eselon4?.nama_lengkap || null;
    const waktuParaf = lastParaf?.acted_at
        ? formatTimestampWita(lastParaf.acted_at)
        : (row.paraf_eselon4_at ? formatTimestampWita(row.paraf_eselon4_at) : null);

    const waktuTtd = isFinalSigned
        ? formatTimestampWita(apr.final_signed_at || row.approve_eselon3_at)
        : null;

    const jabatanHeaderHtml = isFinalSigned && apr.prefix_atas_nama
        ? `<div class="font-semibold">${apr.prefix_atas_nama}</div><div class="font-bold">Sekretaris Badan Keuangan Daerah,</div>`
        : `<div class="font-bold">Sekretaris Badan Keuangan Daerah</div><div class="font-bold">Kota Mataram,</div>`;

    let approveStatus = '';
    if (isFinalSigned) {
        approveStatus = `
            <div class="my-1.5 flex flex-col items-center justify-center">
                <div id="qr-tte-model-dk" class="p-1 bg-white border border-black inline-block"></div>
                <div class="text-[7.5pt] mt-0.5">Scan QR untuk validitas dokumen</div>
            </div>
            <div class="font-bold underline uppercase">${signerNama}</div>
        `;
    } else if (lastParaf || row.paraf_eselon4_at) {
        approveStatus = `
            ${hasVerifyQr ? '<div class="my-1.5 flex flex-col items-center justify-center"><div id="qr-paraf-model-dk" class="p-1 bg-white border border-black inline-block"></div><div class="text-[7.5pt] mt-0.5">Diparaf Elektronik — Scan QR Validitas</div></div>' : '<div class="h-10"></div>'}
            <div class="font-bold underline">${parafNama || '........................................'}</div>
            ${waktuParaf ? `<div class="text-[7.5pt] mt-0.5">Diparaf: ${waktuParaf}</div>` : ''}
        `;
    } else {
        approveStatus = `
            <div class="h-14 flex items-center justify-center text-[8.5pt] italic text-slate-500">
                [Menunggu Paraf &amp; Tanda Tangan Elektronik]
            </div>
            <div class="font-bold underline">${signerNama}</div>
        `;
    }

    const pengajuTteHtml = hasVerifyQr
        ? `
            <div class="my-1.5 flex flex-col items-center justify-center">
                <div id="qr-pengaju-model-dk" class="p-1 bg-white border border-black inline-block"></div>
                <div class="text-[7.5pt] mt-0.5">Scan QR untuk validitas dokumen</div>
            </div>
            <div class="font-bold underline uppercase">${s.nama_lengkap || '-'}</div>
        `
        : `
            <div class="h-14 flex items-center justify-center text-[8.5pt] italic text-slate-500">
                ${s.tte_pengaju_verified_at ? '[TTE Pengaju Tercatat]' : '[Menunggu TTE Pengaju]'}
            </div>
            <div class="font-bold underline uppercase">${s.nama_lengkap || '-'}</div>
        `;

    const bsreAndFooterHtml = `
        <div class="mt-4 pt-1">
            ${isFinalSigned ? `<div class="text-[8pt] italic text-black mb-1">Dokumen ini telah ditandatangani secara elektronik menggunakan sertifikat elektronik yang telah diterbitkan oleh BSrE BSSN.</div>` : ''}
            <div class="pt-1.5 border-t border-dashed border-slate-500 flex items-center justify-between text-[7.5pt] text-slate-700 gap-2">
                <span>Dicetak melalui SIMPEG BKD Kota Mataram pada <strong>${CETAK_META.waktu_cetak}</strong></span>
                <span>Dicetak oleh: <strong>${CETAK_META.dicetak_oleh}</strong> (NIP/ID: ${CETAK_META.nip_pencetak})</span>
            </div>
        </div>
    `;

    document.getElementById('previewPrintArea').innerHTML = `
        <div class="text-center font-bold text-sm underline mb-1">LAMPIRAN DATA PEGAWAI NEGERI SIPIL (MODEL DK)</div>
        ${row.nomor_dokumen ? `<div class="text-center text-[9.5pt] mb-3">Nomor: ${row.nomor_dokumen}</div>` : '<div class="mb-3"></div>'}
        <div class="font-bold mb-1">DATA PEGAWAI</div>
        <table class="w-full border-collapse mb-3">
            <tr><td class="w-6">1.</td><td class="w-52">Nama Lengkap</td><td class="w-4">:</td><td>${s.nama_lengkap || '-'}</td><td>NIP. ${s.nip || '-'}</td></tr>
            <tr><td>2.</td><td>Tempat/Tgl. Lahir</td><td>:</td><td colspan="2">${s.tempat_lahir || '-'}, ${formatTanggalDmy(s.tgl_lahir)}</td></tr>
            <tr><td>3.</td><td>Jenis Kelamin</td><td>:</td><td colspan="2">${s.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-Laki'}</td></tr>
            <tr><td>4.</td><td>Agama</td><td>:</td><td colspan="2">${s.agama || '-'}</td></tr>
            <tr><td>5.</td><td>Pangkat/Golongan</td><td>:</td><td>${s.pangkat_golongan || '-'}</td><td>TMT ${formatTanggalDmy(s.tmt_pangkat)}</td></tr>
            <tr><td>6.</td><td>Jabatan</td><td>:</td><td>${s.jabatan || '-'}</td><td>Gaji Pokok Baru Rp. ${Number(s.gaji_pokok || 0).toLocaleString('id-ID')}</td></tr>
            <tr><td>7.</td><td>Status Kepegawaian</td><td>:</td><td colspan="2">${s.status_kepegawaian || '-'}</td></tr>
            <tr><td>8.</td><td>Eselon</td><td>:</td><td>${s.eselon || '-'}</td><td>TMT Eselon Sesuai SK Pelantikan</td></tr>
            <tr><td>9.</td><td>Masa Kerja Golongan</td><td>:</td><td colspan="2">${s.mkg_tahun || 0} Tahun ${s.mkg_bulan || 0} Bulan</td></tr>
            <tr><td>10.</td><td>TMT Berkala yang akan datang</td><td>:</td><td colspan="2">${formatTanggalDmy(s.tmt_kgb_berikutnya)}</td></tr>
            <tr><td>11.</td><td>Alamat/Tempat Tinggal</td><td>:</td><td colspan="2">${s.alamat_domisili || '-'}</td></tr>
            <tr><td>12.</td><td>NIP Istri/Suami (Jika PNS)</td><td>:</td><td colspan="2">${nipPasangan}</td></tr>
        </table>

        <div class="font-bold mb-1">DATA ISTRI/SUAMI</div>
        <table class="w-full border border-black border-collapse text-center mb-3">
            <tr class="bg-gray-100 font-bold">
                <th class="border border-black p-1">No.</th>
                <th class="border border-black p-1">Nama Istri/Suami</th>
                <th class="border border-black p-1">Tempat Lahir</th>
                <th class="border border-black p-1">Tgl Lahir</th>
                <th class="border border-black p-1">Tgl Kawin</th>
                <th class="border border-black p-1">Status &amp; Keterangan Tanggungan</th>
            </tr>
            ${pasangan.length ? pasangan.map((p, i) => {
                let ketStatus = p.keterangan && p.keterangan !== 'Kawin' ? ` (${p.keterangan}` : '';
                if (p.keterangan === 'Cerai Hidup' && p.tgl_cerai) ketStatus += ` Tgl. ${formatTanggalDmy(p.tgl_cerai)}`;
                if (p.keterangan === 'Cerai Mati' && p.tgl_wafat) ketStatus += ` Tgl. ${formatTanggalDmy(p.tgl_wafat)}`;
                if (ketStatus) ketStatus += ')';
                const statusTunjanganCetak = p.masuk_tunjangan ? 'Ditanggung Pegawai (Masuk Tunjangan)' : 'Ditanggung Pasangan / Tidak Masuk Tunjangan';
                return `
                <tr>
                    <td class="border border-black p-1">${i + 1}</td>
                    <td class="border border-black p-1 text-left">${p.nama}</td>
                    <td class="border border-black p-1">${p.tempat_lahir || '-'}</td>
                    <td class="border border-black p-1">${formatTanggalDmy(p.tgl_lahir)}</td>
                    <td class="border border-black p-1">${formatTanggalDmy(p.tgl_perkawinan)}</td>
                    <td class="border border-black p-1">${statusTunjanganCetak}${ketStatus}</td>
                </tr>`;
            }).join('') : '<tr><td colspan="6" class="border border-black p-1.5">-</td></tr>'}
        </table>

        <div class="font-bold mb-1">ANAK MASIH MENJADI TANGGUNGAN (YANG MASUK DALAM DAFTAR GAJI)</div>
        <table class="w-full border border-black border-collapse text-center mb-3">
            <tr class="bg-gray-100 font-bold">
                <th class="border border-black p-1">No</th>
                <th class="border border-black p-1">Nama Lengkap</th>
                <th class="border border-black p-1">Status</th>
                <th class="border border-black p-1">Tempat/Tgl Lahir</th>
                <th class="border border-black p-1">JK</th>
                <th class="border border-black p-1">Sekolah/Kuliah</th>
                <th class="border border-black p-1">Kawin</th>
                <th class="border border-black p-1">Bekerja</th>
            </tr>
            ${anakGaji.length ? anakGaji.map((a, i) => `
                <tr>
                    <td class="border border-black p-1">${i + 1}</td>
                    <td class="border border-black p-1 text-left">${a.nama}</td>
                    <td class="border border-black p-1">${a.status_anak || 'Kandung'}</td>
                    <td class="border border-black p-1">${a.tempat_lahir || '-'}, ${formatTanggalDmy(a.tgl_lahir)}</td>
                    <td class="border border-black p-1">${a.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-Laki'}</td>
                    <td class="border border-black p-1">${a.nama_sekolah_kuliah || '-'}</td>
                    <td class="border border-black p-1">${a.status_perkawinan_anak || '-'}</td>
                    <td class="border border-black p-1">${a.status_pekerjaan_anak || '-'}</td>
                </tr>
            `).join('') : '<tr><td colspan="8" class="border border-black p-1.5">-</td></tr>'}
        </table>

        <div class="font-bold mb-1">ANAK MASIH MENJADI TANGGUNGAN TETAPI TIDAK MASUK DALAM DAFTAR GAJI</div>
        <table class="w-full border border-black border-collapse text-center mb-4">
            <tr class="bg-gray-100 font-bold">
                <th class="border border-black p-1">No</th>
                <th class="border border-black p-1">Nama Lengkap</th>
                <th class="border border-black p-1">Status</th>
                <th class="border border-black p-1">Tempat/Tgl Lahir</th>
                <th class="border border-black p-1">JK</th>
                <th class="border border-black p-1">Sekolah/Kuliah</th>
                <th class="border border-black p-1">Kawin</th>
                <th class="border border-black p-1">Bekerja</th>
            </tr>
            ${anakNonGaji.length ? anakNonGaji.map((a, i) => `
                <tr>
                    <td class="border border-black p-1">${i + 1}</td>
                    <td class="border border-black p-1 text-left">${a.nama}</td>
                    <td class="border border-black p-1">${a.status_anak || 'Kandung'}</td>
                    <td class="border border-black p-1">${a.tempat_lahir || '-'}, ${formatTanggalDmy(a.tgl_lahir)}</td>
                    <td class="border border-black p-1">${a.jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-Laki'}</td>
                    <td class="border border-black p-1">${a.nama_sekolah_kuliah || '-'}</td>
                    <td class="border border-black p-1">${a.status_perkawinan_anak || '-'}</td>
                    <td class="border border-black p-1">${a.status_pekerjaan_anak || '-'}</td>
                </tr>
            `).join('') : '<tr><td colspan="8" class="border border-black p-1.5">-</td></tr>'}
        </table>

        <div class="grid grid-cols-2 gap-8 pt-2 text-center">
            <div>
                <div>Mengetahui / Mengesahkan,</div>
                ${jabatanHeaderHtml}
                ${approveStatus}
                ${waktuTtd ? `<div class="text-[7.5pt] mt-1">Ditandatangani: ${waktuTtd}</div>` : ''}
            </div>
            <div>
                <div>Mataram, ${formatTanggalDmy(row.tgl_pengajuan)}</div>
                <div class="font-bold">Yang Menerangkan,</div>
                ${pengajuTteHtml}
            </div>
        </div>

        ${bsreAndFooterHtml}
    `;

    document.getElementById('modalPreviewDk').classList.remove('hidden');

    if (hasVerifyQr && typeof QRCode !== 'undefined') {
        const qrConfig = {
            text: verifyUrl,
            width: 66,
            height: 66,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        };

        const qrPengaju = document.getElementById('qr-pengaju-model-dk');
        if (qrPengaju) {
            qrPengaju.innerHTML = '';
            new QRCode(qrPengaju, qrConfig);
        }

        const qrParaf = document.getElementById('qr-paraf-model-dk');
        if (qrParaf) {
            qrParaf.innerHTML = '';
            new QRCode(qrParaf, qrConfig);
        }

        const qrFinal = document.getElementById('qr-tte-model-dk');
        if (qrFinal) {
            qrFinal.innerHTML = '';
            new QRCode(qrFinal, { ...qrConfig, width: 74, height: 74 });
        }
    }
}
</script>
@endsection