@extends('layouts.app')

@section('title', 'Pusat Approval Terpadu - SIMPEG BKD Kota Mataram')

@section('content')
<div class="space-y-6" x-data="{
    modalOpen: false,
    modalMode: 'approve',
    actionUrl: '',
    docTitle: '',
    docNomor: '',
    tipeAksi: 'PARAF',
    openModal(mode, url, nomor, title, tipe) {
        this.modalMode = mode;
        this.actionUrl = url;
        this.docNomor = nomor;
        this.docTitle = title;
        this.tipeAksi = tipe;
        this.modalOpen = true;
    }
}">
    {{-- HEADER HALAMAN --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="font-headline-sm text-2xl font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[28px]">approval_delegation</span>
                Pusat Approval &amp; TTE Elektronik
            </h1>
            <p class="font-body-sm text-sm text-on-surface-variant mt-1">
                Otorisasi paraf berjenjang dan tanda tangan elektronik berbasis password &amp; verifikasi QR Code.
            </p>
        </div>

        {{-- Filter Modul --}}
        <form method="GET" class="flex items-center gap-2">
            <select name="modul" onchange="this.form.submit()" class="rounded-xl border border-outline-variant bg-surface-container-lowest text-sm py-2 px-3 text-on-surface">
                <option value="">Semua Jenis Dokumen</option>
                <option value="MODEL_DK" {{ request('modul') === 'MODEL_DK' ? 'selected' : '' }}>Daftar Keluarga (Model DK)</option>
                <option value="CUTI" {{ request('modul') === 'CUTI' ? 'selected' : '' }}>Pengajuan Cuti</option>
                <option value="SPPD_DALAM" {{ request('modul') === 'SPPD_DALAM' ? 'selected' : '' }}>SPPD Dalam Daerah</option>
                <option value="SPPD_LUAR" {{ request('modul') === 'SPPD_LUAR' ? 'selected' : '' }}>SPPD Luar Daerah</option>
                <option value="REKAP_TPP" {{ request('modul') === 'REKAP_TPP' ? 'selected' : '' }}>Rekap TPP per Bidang</option>
            </select>
        </form>
    </div>

    {{-- NOTIFIKASI SUKSES / ERROR OTORISASI --}}
    @if(session('success'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 font-bold">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TABEL ANTREAN MENUNGGU PARAF / TTD --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30 flex items-center justify-between">
            <h2 class="font-label-lg text-base font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">pending_actions</span>
                Antrean Menunggu Persetujuan
            </h2>
            <span class="px-3 py-1 rounded-full bg-primary-container text-on-primary font-label-sm text-xs font-bold">
                {{ $inbox->total() }} Dokumen
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant/40 text-xs uppercase text-on-surface-variant bg-surface-container-low/50">
                        <th class="py-3.5 px-5">Tiket &amp; Dokumen</th>
                        <th class="py-3.5 px-5">Pemohon</th>
                        <th class="py-3.5 px-5">Alur Paraf &amp; TTD</th>
                        <th class="py-3.5 px-5 text-right">Otorisasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse($inbox as $doc)
                        @php
                            $activeStep = $doc->steps->firstWhere('status', 'ACTIVE');
                            $isMyTurn = $activeStep && $userPegawaiId && ((int) $activeStep->approver_pegawai_id === (int) $userPegawaiId);
                        @endphp
                        <tr class="hover:bg-surface-container-high/40 transition-colors">
                            <td class="py-4 px-5 align-top">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-secondary-container text-on-secondary-container font-label-sm text-[10px] font-bold mb-1">
                                    {{ str_replace('_', ' ', $doc->modul) }}
                                </span>
                                <div class="font-semibold text-on-surface">{{ $doc->judul_dokumen }}</div>
                                <div class="text-xs text-on-surface-variant font-tabular-data mt-0.5">
                                    Tiket: {{ $doc->nomor_tiket }} • {{ $doc->created_at->format('d M Y H:i') }}
                                </div>
                                @if($doc->prefix_atas_nama)
                                    <div class="mt-1 text-[11px] font-medium text-primary">
                                        Keterangan TTD: {{ $doc->prefix_atas_nama }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-5 align-top">
                                <div class="font-medium text-on-surface">{{ $doc->pemohon->nama_lengkap ?? $doc->pemohon->nama ?? '-' }}</div>
                                <div class="text-xs text-on-surface-variant font-tabular-data">NIP. {{ $doc->pemohon->nomor_induk ?? $doc->pemohon->nip ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-5 align-top">
                                <div class="flex flex-col gap-1.5">
                                    @foreach($doc->steps as $st)
                                        <div class="flex items-center gap-2 text-xs">
                                            @if($st->status === 'APPROVED')
                                                <span class="material-symbols-outlined text-emerald-600 text-[16px]">check_circle</span>
                                            @elseif($st->status === 'ACTIVE')
                                                <span class="material-symbols-outlined text-amber-600 text-[16px]">radio_button_checked</span>
                                            @elseif($st->status === 'SKIPPED')
                                                <span class="material-symbols-outlined text-slate-400 text-[16px]">skip_next</span>
                                            @else
                                                <span class="material-symbols-outlined text-outline text-[16px]">schedule</span>
                                            @endif

                                            <span class="{{ $st->status === 'SKIPPED' ? 'line-through text-outline' : 'text-on-surface' }}">
                                                <strong>{{ $st->peran_label }}:</strong>
                                                {{ $st->approver->nama_lengkap ?? $st->approver->nama ?? 'Belum diatur' }}
                                            </span>

                                            @if($st->status === 'SKIPPED' && $st->alasan_skip)
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">
                                                    Diloncat: {{ $st->alasan_skip }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-4 px-5 align-top text-right">
                                @if($isMyTurn)
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="openModal('approve', '{{ route('approval.approve', $doc->id) }}', '{{ $doc->nomor_tiket }}', '{{ addslashes($doc->judul_dokumen) }}', '{{ $activeStep->tipe_aksi }}')"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:opacity-90 shadow-sm">
                                            <span class="material-symbols-outlined text-[16px]">draw</span>
                                            {{ $activeStep->tipe_aksi === 'TTD_FINAL' ? 'Tanda Tangani & Terbitkan QR' : 'Bubuhkan Paraf' }}
                                        </button>

                                        <button type="button"
                                                @click="openModal('reject', '{{ route('approval.reject', $doc->id) }}', '{{ $doc->nomor_tiket }}', '{{ addslashes($doc->judul_dokumen) }}', '{{ $activeStep->tipe_aksi }}')"
                                                class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-error-container text-on-error-container text-xs font-semibold hover:opacity-90">
                                            <span class="material-symbols-outlined text-[16px]">close</span>
                                            Tolak
                                        </button>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-high text-on-surface-variant text-xs">
                                        Menunggu: {{ $activeStep->peran_label ?? '-' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center">
                                <span class="material-symbols-outlined text-4xl text-outline">task_alt</span>
                                <p class="mt-2 font-medium text-on-surface">Tidak ada dokumen menunggu persetujuan</p>
                                <p class="text-xs text-on-surface-variant">Semua pengajuan Model DK, Cuti, SPPD, atau TPP pada antrean Anda telah selesai diproses.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inbox->hasPages())
            <div class="px-6 py-4 border-t border-outline-variant/30">
                {{ $inbox->links() }}
            </div>
        @endif
    </div>

    {{-- RIWAYAT DOKUMEN SELESAI & LINK VERIFIKASI QR --}}
    <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/30">
            <h2 class="font-label-lg text-base font-bold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-[20px]">verified</span>
                Riwayat Dokumen Tervalidasi / Ditolak
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant/40 text-xs uppercase text-on-surface-variant bg-surface-container-low/50">
                        <th class="py-3 px-5">Dokumen</th>
                        <th class="py-3 px-5">Pemohon</th>
                        <th class="py-3 px-5">Penandatangan Akhir</th>
                        <th class="py-3 px-5 text-right">Status &amp; QR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30">
                    @forelse($riwayat as $rw)
                        <tr>
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-on-surface">{{ $rw->judul_dokumen }}</div>
                                <div class="text-xs text-on-surface-variant font-tabular-data">{{ $rw->nomor_tiket }}</div>
                            </td>
                            <td class="py-3.5 px-5 text-on-surface">
                                {{ $rw->pemohon->nama_lengkap ?? $rw->pemohon->nama ?? '-' }}
                            </td>
                            <td class="py-3.5 px-5">
                                @if($rw->status === 'DISETUJUI')
                                    @if($rw->prefix_atas_nama)
                                        <div class="text-[11px] font-semibold text-primary">{{ $rw->prefix_atas_nama }}</div>
                                    @endif
                                    <div class="text-xs font-medium text-on-surface">
                                        {{ $rw->finalSigner->nama_lengkap ?? $rw->finalSigner->nama ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-on-surface-variant">
                                        {{ optional($rw->final_signed_at)->format('d M Y H:i') }}
                                    </div>
                                @else
                                    <span class="text-xs text-error">{{ $rw->catatan_penolakan }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right">
                                @if($rw->status === 'DISETUJUI' && $rw->qr_token)
                                    <a href="{{ route('approval.verify-qr', $rw->qr_token) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-secondary-container text-on-secondary-container text-xs font-semibold hover:opacity-90">
                                        <span class="material-symbols-outlined text-[16px]">qr_code_2</span>
                                        Lihat Halaman QR
                                    </a>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-error-container text-on-error-container text-xs font-bold">
                                        {{ $rw->status }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-xs text-on-surface-variant">Belum ada riwayat approval.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL KONFIRMASI PASSWORD UNTUK PARAF / TTD / TOLAK --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.away="modalOpen = false" class="bg-surface-container-lowest rounded-2xl border border-outline-variant shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-surface-container-low border-b border-outline-variant/40 flex items-center justify-between">
                <h3 class="font-bold text-base text-on-surface"
                    x-text="modalMode === 'approve' ? (tipeAksi === 'TTD_FINAL' ? 'Konfirmasi Tanda Tangan Akhir (TTE)' : 'Konfirmasi Paraf Berjenjang') : 'Tolak Pengajuan Dokumen'">
                </h3>
                <button type="button" @click="modalOpen = false" class="text-on-surface-variant hover:text-on-surface">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form :action="actionUrl" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="p-3 rounded-xl bg-surface-container-low border border-outline-variant/40 text-xs space-y-1">
                    <div class="text-on-surface-variant">Nomor Tiket: <strong class="text-on-surface" x-text="docNomor"></strong></div>
                    <div class="text-on-surface font-semibold" x-text="docTitle"></div>
                </div>

                <template x-if="modalMode === 'approve'">
                    <div>
                        <label class="block text-xs font-medium text-on-surface-variant mb-1">Catatan Paraf / TTD (Opsional)</label>
                        <textarea name="catatan" rows="2" placeholder="Contoh: Data telah sesuai ketentuan..."
                                  class="w-full rounded-xl border border-outline-variant bg-surface text-sm p-2.5"></textarea>
                    </div>
                </template>

                <template x-if="modalMode === 'reject'">
                    <div>
                        <label class="block text-xs font-medium text-error mb-1">Alasan Penolakan (Wajib Diisi)</label>
                        <textarea name="catatan_penolakan" rows="3" required placeholder="Jelaskan bagian yang perlu diperbaiki pemohon..."
                                  class="w-full rounded-xl border border-error bg-surface text-sm p-2.5"></textarea>
                    </div>
                </template>

                <div>
                    <label class="block text-xs font-semibold text-on-surface mb-1">
                        Masukkan Password Akun Anda untuk Otorisasi <span class="text-error">*</span>
                    </label>
                    <input type="password" name="password" required autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-outline bg-surface text-sm py-2.5 px-3">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 rounded-xl border border-outline-variant text-xs font-semibold text-on-surface-variant hover:bg-surface-container-high">
                        Batal
                    </button>
                    <button type="submit"
                            :class="modalMode === 'approve' ? 'bg-primary text-on-primary' : 'bg-error text-on-error'"
                            class="px-5 py-2 rounded-xl text-xs font-semibold shadow-sm hover:opacity-90"
                            x-text="modalMode === 'approve' ? 'Verifikasi &amp; Proses' : 'Tolak Dokumen'">
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection