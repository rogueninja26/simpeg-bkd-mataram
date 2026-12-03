<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verifikasi Keaslian Dokumen - BKD Kota Mataram</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-xl w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-emerald-700 text-white p-6 flex items-center gap-3">
            <span class="material-symbols-outlined text-4xl">verified</span>
            <div>
                <h1 class="text-lg font-bold">DOKUMEN TERVERIFIKASI SAH</h1>
                <p class="text-xs text-emerald-100">Sistem Informasi Kepegawaian — BKD Kota Mataram</p>
            </div>
        </div>

        <div class="p-6 space-y-5 text-sm">
            <div class="grid grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <div class="text-xs text-slate-500">Nomor Tiket</div>
                    <div class="font-bold font-mono">{{ $dokumen->nomor_tiket }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">Jenis Modul</div>
                    <div class="font-bold">{{ str_replace('_', ' ', $dokumen->modul) }}</div>
                </div>
                <div class="col-span-2">
                    <div class="text-xs text-slate-500">Judul Dokumen</div>
                    <div class="font-semibold">{{ $dokumen->judul_dokumen }}</div>
                </div>
                <div class="col-span-2">
                    <div class="text-xs text-slate-500">Pemohon</div>
                    <div class="font-semibold">
                        {{ $dokumen->pemohon->nama_lengkap ?? $dokumen->pemohon->nama ?? '-' }}
                        (NIP. {{ $dokumen->pemohon->nip ?? '-' }})
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                    Jejak Paraf & Tanda Tangan Elektronik
                </h2>
                <div class="space-y-2.5">
                    @foreach($dokumen->steps as $st)
                        <div class="p-3 rounded-xl border {{ $st->status === 'APPROVED' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-xs text-slate-700">
                                    {{ $st->step_order }}. {{ $st->peran_label }} ({{ $st->tipe_aksi === 'TTD_FINAL' ? 'Tanda Tangan Akhir' : 'Paraf' }})
                                </span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full
                                    {{ $st->status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : ($st->status === 'SKIPPED' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600') }}">
                                    {{ $st->status }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-800 mt-1">
                                Pejabat: <strong>{{ $st->approver->nama_lengkap ?? $st->approver->nama ?? '-' }}</strong>
                            </div>
                            @if($st->status === 'APPROVED' && $st->acted_at)
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Waktu Otorisasi: {{ $st->acted_at->format('d M Y, H:i:s') }} WITA
                                </div>
                            @elseif($st->status === 'SKIPPED')
                                <div class="text-[11px] text-amber-700 mt-0.5">
                                    Keterangan: {{ $st->alasan_skip }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if($dokumen->status === 'DISETUJUI')
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-xs space-y-1">
                    <div class="font-bold text-blue-900">Penandatangan Sah Dokumen:</div>
                    @if($dokumen->prefix_atas_nama)
                        <div class="font-semibold text-blue-800">{{ $dokumen->prefix_atas_nama }}</div>
                    @endif
                    <div class="font-bold text-slate-900 text-sm">
                        {{ $dokumen->finalSigner->nama_lengkap ?? $dokumen->finalSigner->nama ?? '-' }}
                    </div>
                    <div class="text-[11px] text-slate-500 break-all font-mono pt-1">
                        SHA-256: {{ $dokumen->signature_hash }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</body>
</html>