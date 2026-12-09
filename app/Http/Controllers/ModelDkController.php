<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDokumen;
use App\Models\Pegawai;
use App\Models\Keluarga;
use App\Models\PengajuanModelDk;
use App\Models\PengajuanModelDkDetail;
use App\Services\ApprovalRoutingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ModelDkController extends Controller
{
    private function getNormalizedRole(): string
    {
        $user = Auth::user();
        $rawRole = $user->role->nama_role ?? ($user->role_name ?? ($user->role ?? ''));
        return strtolower(str_replace([' ', '_'], '', is_string($rawRole) ? $rawRole : ''));
    }

    private function canModify(): bool
    {
        return in_array($this->getNormalizedRole(), ['superadmin', 'operatorkepegawaian', 'pegawai']);
    }

    private function verifyPengajuTte(Request $request, ?string $passphrase): void
    {
        if (empty($passphrase)) {
            throw ValidationException::withMessages([
                'passphrase_tte' => 'Passphrase / Kata Sandi TTE pengaju wajib diisi sebelum mengajukan dokumen.',
            ]);
        }

        $user = Auth::user();
        $valid = false;
        if (!empty($user->pin_tte) && Hash::check($passphrase, $user->pin_tte)) {
            $valid = true;
        } elseif (!empty($user->password) && Hash::check($passphrase, $user->password)) {
            $valid = true;
        }

        if (!$valid) {
            throw ValidationException::withMessages([
                'passphrase_tte' => 'Passphrase / Kata Sandi TTE pengaju tidak sesuai dengan akun login Anda.',
            ]);
        }
    }

    private function validateModelDkRequest(Request $request): void
    {
        $rules = [
            'tahun_berlaku'      => 'required|integer|min:2020|max:2100',
            'tgl_pengajuan'      => 'required|date',
            'agama'              => 'required|in:ISLAM,KRISTEN,KATOLIK,HINDU,BUDDHA,KHONGHUCU',
            'paraf_eselon4_id'   => 'nullable|exists:pegawai,id',
            'approve_eselon3_id' => 'nullable|exists:pegawai,id',
            'file_bukti'         => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'keluarga_items'     => 'nullable|array',
            'keluarga_items.*.kategori_tabel' => 'required_with:keluarga_items|in:PASANGAN,ANAK_MASUK_GAJI,ANAK_TIDAK_MASUK_GAJI',
            'keluarga_items.*.nama'           => 'required_with:keluarga_items|string|max:150',
            'keluarga_items.*.tgl_lahir'      => 'nullable|date',
            'keluarga_items.*.tgl_perkawinan' => 'nullable|date',
            'keluarga_items.*.tgl_cerai'      => 'nullable|date',
            'keluarga_items.*.tgl_wafat'      => 'nullable|date',
        ];

        if ($request->input('aksi_submit') === 'ajukan') {
            $rules['passphrase_tte'] = 'required|string|min:6';
        }

        $request->validate($rules, [
            'passphrase_tte.required' => 'Passphrase / Kata Sandi TTE pengaju wajib diisi untuk menandatangani dokumen sebelum masuk approval.',
            'passphrase_tte.min'      => 'Passphrase / Kata Sandi TTE minimal 6 karakter.',
        ]);

        $items = collect($request->input('keluarga_items', []))
            ->filter(fn ($item) => !empty($item['nama']));

        if ($items->where('kategori_tabel', 'PASANGAN')->count() > 4) {
            throw ValidationException::withMessages([
                'keluarga_items' => 'Jumlah data istri/suami maksimal 4 orang.',
            ]);
        }

        if ($items->where('kategori_tabel', 'ANAK_MASUK_GAJI')->count() > 2) {
            throw ValidationException::withMessages([
                'keluarga_items' => 'Jumlah anak tanggungan masuk daftar gaji maksimal 2 anak.',
            ]);
        }

        foreach ($items as $item) {
            if (($item['kategori_tabel'] ?? '') === 'PASANGAN') {
                $statusPasangan = $item['keterangan'] ?? 'Kawin';
                if ($statusPasangan === 'Cerai Hidup' && empty($item['tgl_cerai'])) {
                    throw ValidationException::withMessages([
                        'keluarga_items' => "Tanggal cerai wajib diisi untuk pasangan ({$item['nama']}) dengan status Cerai Hidup.",
                    ]);
                }
                if ($statusPasangan === 'Cerai Mati' && empty($item['tgl_wafat'])) {
                    throw ValidationException::withMessages([
                        'keluarga_items' => "Tanggal wafat wajib diisi untuk pasangan ({$item['nama']}) dengan status Cerai Mati.",
                    ]);
                }
            }
        }
    }

    private function dispatchToUnifiedApproval(PengajuanModelDk $pengajuan, Pegawai $pegawai, ApprovalRoutingService $routingService): ApprovalDokumen
    {
        $existing = ApprovalDokumen::where('modul', 'MODEL_DK')
            ->where('referensi_id', $pengajuan->id)
            ->whereIn('status', ['MENUNGGU', 'DIPROSES', 'DISETUJUI'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $namaPegawai = $pegawai->nama_lengkap ?? 'Pegawai';
        $nipPegawai  = $pegawai->nomor_induk ?? '-';

        return $routingService->initiateApproval([
            'modul'              => 'MODEL_DK',
            'referensi_tabel'    => 'pengajuan_model_dk',
            'referensi_id'       => $pengajuan->id,
            'judul_dokumen'      => "Daftar Keluarga (Model DK) Th. {$pengajuan->tahun_berlaku} - {$namaPegawai} (NIP. {$nipPegawai})",
            'pemohon_pegawai_id' => $pegawai->id,
            'tanggal_dokumen'    => $pengajuan->tgl_pengajuan ? Carbon::parse($pengajuan->tgl_pengajuan)->toDateString() : now()->toDateString(),
        ]);
    }

    public function index(Request $request)
    {
        $role = $this->getNormalizedRole();
        $user = Auth::user();
        $currentPegawai = Pegawai::with('jabatanAktif')->where('user_id', $user->id)->first();

        $query = PengajuanModelDk::with([
            'pegawai.jabatanAktif',
            'pegawai.unitKerjaAktif',
            'pemarafEselon4',
            'penyetujuEselon3',
            'details',
            'approvalDokumen.finalSigner',
            'approvalDokumen.steps.approver',
        ])->orderByDesc('created_at');

        if ($role === 'pegawai' && $currentPegawai) {
            $query->where(function ($q) use ($currentPegawai) {
                $q->where('pegawai_id', $currentPegawai->id)
                  ->orWhere('paraf_eselon4_id', $currentPegawai->id)
                  ->orWhere('approve_eselon3_id', $currentPegawai->id);
            });
        }

        if ($request->filled('tahun')) {
            $query->where('tahun_berlaku', $request->tahun);
        }

        if ($request->filled('status')) {
            $query->where('status_approval', $request->status);
        }

        $daftarModelDk = $query->paginate(15)->withQueryString();

        $pegawaiList = Pegawai::where('is_aktif', true)
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap')
            ->get();

        $pejabatEselon4 = Pegawai::with('jabatanAktif')
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->whereHas('jabatanAktif', function ($q) {
                $q->where('eselon', 'ILIKE', '%IV%');
            })->get();

        $pejabatEselon3 = Pegawai::with('jabatanAktif')
            ->where('is_aktif', true)
            ->whereNull('deleted_at')
            ->whereHas('jabatanAktif', function ($q) {
                $q->where('eselon', 'ILIKE', '%III%');
            })->get();

        $cetakMeta = [
            'dicetak_oleh'  => optional($user->pegawai)->nama_lengkap ?? ($user->name ?? $user->username ?? 'Sistem'),
            'nip_pencetak'  => optional($user->pegawai)->nomor_induk ?? ($user->username ?? '-'),
            'waktu_cetak'   => now()->timezone('Asia/Makassar')->format('d-m-Y H:i:s') . ' WITA',
        ];

        return view('model_dk.index', compact(
            'daftarModelDk',
            'pegawaiList',
            'currentPegawai',
            'pejabatEselon4',
            'pejabatEselon3',
            'cetakMeta'
        ));
    }

    public function autoPull($pegawaiId)
    {
        $pegawai = Pegawai::with([
            'unitKerjaAktif',
            'jabatanAktif',
            'riwayatPangkat' => function ($q) {
                $q->where('is_aktif', true)->with('golongan')->orderByDesc('tmt_pangkat');
            },
            'riwayatKgb' => function ($q) {
                $q->orderByDesc('tmt_kgb')->orderByDesc('id');
            },
            'keluarga'
        ])->findOrFail($pegawaiId);

        $pangkatAktif = $pegawai->riwayatPangkat->first();
        $kgbTerbaru   = $pegawai->riwayatKgb->where('is_aktif', true)->first() ?? $pegawai->riwayatKgb->first();

        $gelarDepan    = $pegawai->gelar_depan ? trim($pegawai->gelar_depan) . ' ' : '';
        $gelarBelakang = $pegawai->gelar_belakang ? ', ' . trim($pegawai->gelar_belakang) : '';
        $namaGelar     = $gelarDepan . $pegawai->nama_lengkap . $gelarBelakang;

        $pangkatText = '-';
        $tmtPangkat  = null;
        if ($pangkatAktif && $pangkatAktif->golongan) {
            $pangkatText = $pangkatAktif->golongan->nama_pangkat . ' (' . $pangkatAktif->golongan->kode_golongan . ')';
            $tmtPangkat  = optional($pangkatAktif->tmt_pangkat)->format('Y-m-d');
        }

        $rawTmtMasuk = $pegawai->tmt_awal_masuk ?? $pegawai->tmt_cpns ?? $tmtPangkat;
        $tmtMasukStr = $rawTmtMasuk ? Carbon::parse($rawTmtMasuk)->format('Y-m-d') : null;

        $tmtKgbBerikutnya = null;
        if ($kgbTerbaru) {
            if (!empty($kgbTerbaru->tmt_kgb_berikutnya)) {
                $tmtKgbBerikutnya = Carbon::parse($kgbTerbaru->tmt_kgb_berikutnya)->format('Y-m-d');
            } elseif (!empty($kgbTerbaru->tmt_kgb)) {
                $tmtKgbBerikutnya = Carbon::parse($kgbTerbaru->tmt_kgb)->addYears(2)->format('Y-m-d');
            }
        } elseif (!empty($pegawai->tmt_kgb_berikutnya)) {
            $tmtKgbBerikutnya = Carbon::parse($pegawai->tmt_kgb_berikutnya)->format('Y-m-d');
        } elseif (!empty($tmtPangkat)) {
            $tmtKgbBerikutnya = Carbon::parse($tmtPangkat)->addYears(2)->format('Y-m-d');
        } elseif (!empty($tmtMasukStr)) {
            $tmtKgbBerikutnya = Carbon::parse($tmtMasukStr)->addYears(2)->format('Y-m-d');
        }

        $statusLabel = $pegawai->status_kepegawaian === 'PNS' ? 'PNSD' : $pegawai->status_kepegawaian;

        return response()->json([
            'pegawai' => [
                'pegawai_id'         => $pegawai->id,
                'nama_lengkap'       => $namaGelar,
                'nip'                => $pegawai->nomor_induk,
                'tempat_lahir'       => $pegawai->tempat_lahir,
                'tgl_lahir'          => optional($pegawai->tgl_lahir)->format('Y-m-d'),
                'jenis_kelamin'      => $pegawai->jenis_kelamin,
                'agama'              => strtoupper($pegawai->agama ?? 'ISLAM'),
                'pangkat_golongan'   => $pangkatText,
                'tmt_pangkat'        => $tmtPangkat,
                'tmt_masuk'          => $tmtMasukStr,
                'jabatan'            => optional($pegawai->jabatanAktif)->nama_jabatan ?? '-',
                'gaji_pokok'         => $kgbTerbaru ? (float) $kgbTerbaru->gaji_pokok_baru : 0,
                'status_kepegawaian' => $statusLabel,
                'eselon'             => optional($pegawai->jabatanAktif)->eselon ?? '-',
                'tmt_eselon'         => '-',
                'mkg_tahun'          => $kgbTerbaru->mkg_tahun ?? null,
                'mkg_bulan'          => $kgbTerbaru->mkg_bulan ?? null,
                'tmt_kgb_berikutnya' => $tmtKgbBerikutnya,
                'alamat_domisili'    => $pegawai->alamat_domisili ?? '',
            ],
            'pasangan'        => $pegawai->keluarga->whereIn('hubungan', ['Suami', 'Istri'])->take(4)->values(),
            'anak_masuk_gaji' => $pegawai->keluarga->where('hubungan', 'Anak')->where('masuk_tunjangan', true)->take(2)->values(),
            'anak_non_gaji'   => $pegawai->keluarga->where('hubungan', 'Anak')->where('masuk_tunjangan', false)->values(),
        ]);
    }

    public function store(Request $request, ApprovalRoutingService $routingService)
    {
        if (!$this->canModify()) {
            abort(403, 'Role Anda hanya memiliki akses melihat data.');
        }

        $role = $this->getNormalizedRole();
        $user = Auth::user();

        if ($role === 'pegawai') {
            $pegawaiLogin = Pegawai::where('user_id', $user->id)->firstOrFail();
            $pegawaiId = $pegawaiLogin->id;
        } else {
            $pegawaiId = $request->input('pegawai_id');
        }

        $this->validateModelDkRequest($request);

        $isAjukan = $request->input('aksi_submit') === 'ajukan';
        if ($isAjukan) {
            $this->verifyPengajuTte($request, $request->input('passphrase_tte'));
        }

        $tiketCreated = null;

        DB::transaction(function () use ($request, $pegawaiId, $user, $routingService, $isAjukan, &$tiketCreated) {
            $pegawai = Pegawai::findOrFail($pegawaiId);

            $pegawai->update([
                'tempat_lahir'    => $request->input('tempat_lahir', $pegawai->tempat_lahir),
                'tgl_lahir'       => $request->input('tgl_lahir', $pegawai->tgl_lahir),
                'agama'           => $request->input('agama', $pegawai->agama),
                'alamat_domisili' => $request->input('alamat_domisili', $pegawai->alamat_domisili),
            ]);

            $filePath = null;
            if ($request->hasFile('file_bukti')) {
                $filePath = $request->file('file_bukti')->store('dokumen_model_dk', 'public');
            }

            $ttePengajuMeta = $isAjukan ? [
                'tte_pengaju_verified_at' => now()->timezone('Asia/Makassar')->toDateTimeString(),
                'tte_pengaju_oleh'        => $user->id,
                'tte_pengaju_hash'        => substr(hash('sha256', $user->id . '|' . $pegawai->id . '|' . now()->timestamp), 0, 16),
            ] : [];

            $snapshot = array_merge([
                'nama_lengkap'       => $request->input('nama_lengkap'),
                'nip'                => $request->input('nip'),
                'tempat_lahir'       => $request->input('tempat_lahir'),
                'tgl_lahir'          => $request->input('tgl_lahir'),
                'jenis_kelamin'      => $request->input('jenis_kelamin'),
                'agama'              => $request->input('agama'),
                'pangkat_golongan'   => $request->input('pangkat_golongan'),
                'tmt_pangkat'        => $request->input('tmt_pangkat'),
                'tmt_masuk'          => $request->input('tmt_masuk'),
                'jabatan'            => $request->input('jabatan'),
                'gaji_pokok'         => $request->input('gaji_pokok'),
                'status_kepegawaian' => $request->input('status_kepegawaian'),
                'eselon'             => $request->input('eselon'),
                'tmt_eselon'         => $request->input('tmt_eselon'),
                'mkg_tahun'          => $request->input('mkg_tahun'),
                'mkg_bulan'          => $request->input('mkg_bulan'),
                'tmt_kgb_berikutnya' => $request->input('tmt_kgb_berikutnya'),
                'alamat_domisili'    => $request->input('alamat_domisili'),
                'nip_pasangan'       => $request->input('nip_pasangan_utama'),
            ], $ttePengajuMeta);

            $statusAwal = $isAjukan ? 'Diajukan' : 'Draft';

            $pengajuan = PengajuanModelDk::create([
                'pegawai_id'            => $pegawaiId,
                'tahun_berlaku'         => $request->tahun_berlaku,
                'tgl_pengajuan'         => $request->tgl_pengajuan,
                'snapshot_pegawai_json' => $snapshot,
                'status_approval'       => $statusAwal,
                'paraf_eselon4_id'      => $request->paraf_eselon4_id,
                'approve_eselon3_id'    => $request->approve_eselon3_id,
                'file_bukti_path'       => $filePath,
                'created_by'            => $user->id,
            ]);

            $this->syncKeluargaDanDetail($pengajuan, $pegawaiId, $request);

            if ($isAjukan) {
                $tiketCreated = $this->dispatchToUnifiedApproval($pengajuan, $pegawai, $routingService);
            }
        });

        $pesan = $tiketCreated
            ? "Dokumen Model DK berhasil ditandatangani pengaju & diajukan ke Pusat Approval (Tiket: {$tiketCreated->nomor_tiket})."
            : 'Dokumen Model DK berhasil disimpan sebagai Draft.';

        return redirect()->route('model-dk.index')->with('success', $pesan);
    }

    public function update(Request $request, $id, ApprovalRoutingService $routingService)
    {
        if (!$this->canModify()) {
            abort(403, 'Akses ditolak.');
        }

        $pengajuan = PengajuanModelDk::findOrFail($id);
        $role = $this->getNormalizedRole();

        if ($role === 'pegawai') {
            $pegawaiLogin = Pegawai::where('user_id', Auth::id())->firstOrFail();
            if ($pengajuan->pegawai_id !== $pegawaiLogin->id || !in_array($pengajuan->status_approval, ['Draft', 'Ditolak'])) {
                abort(403, 'Dokumen yang sedang diproses atau sudah disetujui tidak dapat diubah oleh pegawai.');
            }
        }

        $this->validateModelDkRequest($request);

        $isAjukan = $request->input('aksi_submit') === 'ajukan';
        if ($isAjukan) {
            $this->verifyPengajuTte($request, $request->input('passphrase_tte'));
        }

        $tiketCreated = null;

        DB::transaction(function () use ($request, $pengajuan, $routingService, $isAjukan, &$tiketCreated) {
            $pegawai = Pegawai::findOrFail($pengajuan->pegawai_id);

            $pegawai->update([
                'tempat_lahir'    => $request->input('tempat_lahir', $pegawai->tempat_lahir),
                'tgl_lahir'       => $request->input('tgl_lahir', $pegawai->tgl_lahir),
                'agama'           => $request->input('agama', $pegawai->agama),
                'alamat_domisili' => $request->input('alamat_domisili', $pegawai->alamat_domisili),
            ]);

            if ($request->hasFile('file_bukti')) {
                if ($pengajuan->file_bukti_path) {
                    Storage::disk('public')->delete($pengajuan->file_bukti_path);
                }
                $pengajuan->file_bukti_path = $request->file('file_bukti')->store('dokumen_model_dk', 'public');
            }

            $ttePengajuMeta = $isAjukan ? [
                'tte_pengaju_verified_at' => now()->timezone('Asia/Makassar')->toDateTimeString(),
                'tte_pengaju_oleh'        => Auth::id(),
                'tte_pengaju_hash'        => substr(hash('sha256', Auth::id() . '|' . $pegawai->id . '|' . now()->timestamp), 0, 16),
            ] : [];

            $snapshot = array_merge($pengajuan->snapshot_pegawai_json ?? [], [
                'nama_lengkap'       => $request->input('nama_lengkap'),
                'nip'                => $request->input('nip'),
                'tempat_lahir'       => $request->input('tempat_lahir'),
                'tgl_lahir'          => $request->input('tgl_lahir'),
                'jenis_kelamin'      => $request->input('jenis_kelamin'),
                'agama'              => $request->input('agama'),
                'pangkat_golongan'   => $request->input('pangkat_golongan'),
                'tmt_pangkat'        => $request->input('tmt_pangkat'),
                'tmt_masuk'          => $request->input('tmt_masuk'),
                'jabatan'            => $request->input('jabatan'),
                'gaji_pokok'         => $request->input('gaji_pokok'),
                'status_kepegawaian' => $request->input('status_kepegawaian'),
                'eselon'             => $request->input('eselon'),
                'tmt_eselon'         => $request->input('tmt_eselon'),
                'mkg_tahun'          => $request->input('mkg_tahun'),
                'mkg_bulan'          => $request->input('mkg_bulan'),
                'tmt_kgb_berikutnya' => $request->input('tmt_kgb_berikutnya'),
                'alamat_domisili'    => $request->input('alamat_domisili'),
                'nip_pasangan'       => $request->input('nip_pasangan_utama'),
            ], $ttePengajuMeta);

            $statusBaru = $isAjukan ? 'Diajukan' : $pengajuan->status_approval;

            $pengajuan->update([
                'tahun_berlaku'         => $request->tahun_berlaku,
                'tgl_pengajuan'         => $request->tgl_pengajuan,
                'snapshot_pegawai_json' => $snapshot,
                'status_approval'       => $statusBaru,
                'paraf_eselon4_id'      => $request->paraf_eselon4_id,
                'approve_eselon3_id'    => $request->approve_eselon3_id,
                'catatan_penolakan'     => null,
            ]);

            $pengajuan->details()->delete();
            $this->syncKeluargaDanDetail($pengajuan, $pengajuan->pegawai_id, $request);

            if ($isAjukan) {
                $tiketCreated = $this->dispatchToUnifiedApproval($pengajuan, $pegawai, $routingService);
            }
        });

        $pesan = $tiketCreated
            ? "Perubahan Model DK berhasil ditandatangani pengaju & diajukan ke Pusat Approval (Tiket: {$tiketCreated->nomor_tiket})."
            : 'Perubahan Model DK berhasil disimpan.';

        return redirect()->route('model-dk.index')->with('success', $pesan);
    }

    public function ajukanApproval(Request $request, $id, ApprovalRoutingService $routingService)
    {
        if (!$this->canModify()) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'passphrase_tte' => 'required|string|min:6',
        ], [
            'passphrase_tte.required' => 'Passphrase / Kata Sandi TTE pengaju wajib diisi sebelum mengajukan approval.',
            'passphrase_tte.min'      => 'Passphrase / Kata Sandi TTE minimal 6 karakter.',
        ]);

        $this->verifyPengajuTte($request, $request->input('passphrase_tte'));

        $pengajuan = PengajuanModelDk::with('pegawai')->findOrFail($id);

        if (!in_array($pengajuan->status_approval, ['Draft', 'Ditolak'])) {
            return back()->with('error', 'Dokumen ini sedang diproses atau sudah disetujui.');
        }

        $snapshot = array_merge($pengajuan->snapshot_pegawai_json ?? [], [
            'tte_pengaju_verified_at' => now()->timezone('Asia/Makassar')->toDateTimeString(),
            'tte_pengaju_oleh'        => Auth::id(),
            'tte_pengaju_hash'        => substr(hash('sha256', Auth::id() . '|' . $pengajuan->id . '|' . now()->timestamp), 0, 16),
        ]);

        $tiket = $this->dispatchToUnifiedApproval($pengajuan, $pengajuan->pegawai, $routingService);

        $pengajuan->update([
            'snapshot_pegawai_json' => $snapshot,
            'status_approval'       => 'Diajukan',
            'catatan_penolakan'     => null,
        ]);

        return back()->with('success', "Dokumen Model DK berhasil ditandatangani pengaju & diteruskan ke Pusat Approval (Tiket: {$tiket->nomor_tiket}).");
    }

    private function syncKeluargaDanDetail(PengajuanModelDk $pengajuan, int $pegawaiId, Request $request)
    {
        $items = $request->input('keluarga_items', []);

        foreach ($items as $item) {
            if (empty($item['nama'])) {
                continue;
            }

            $kategori = $item['kategori_tabel'];
            $statusPasangan = $item['keterangan'] ?? 'Kawin';
            $ditanggungOleh = $item['ditanggung_oleh'] ?? 'Ditanggung Pegawai';

            $tglCerai = ($kategori === 'PASANGAN' && $statusPasangan === 'Cerai Hidup' && !empty($item['tgl_cerai']))
                ? $item['tgl_cerai']
                : null;
            $tglWafat = ($kategori === 'PASANGAN' && $statusPasangan === 'Cerai Mati' && !empty($item['tgl_wafat']))
                ? $item['tgl_wafat']
                : null;

            if ($kategori === 'PASANGAN') {
                $masukTunjangan = ($statusPasangan === 'Kawin') && ($ditanggungOleh === 'Ditanggung Pegawai');
            } else {
                $masukTunjangan = ($kategori === 'ANAK_MASUK_GAJI');
            }

            $keluargaData = [
                'pegawai_id'             => $pegawaiId,
                'hubungan'               => $item['hubungan'],
                'nama'                   => $item['nama'],
                'nik'                    => $item['nik'] ?? null,
                'nip_pasangan'           => $item['nip_pasangan'] ?? null,
                'tempat_lahir'           => $item['tempat_lahir'] ?? null,
                'tgl_lahir'              => !empty($item['tgl_lahir']) ? $item['tgl_lahir'] : null,
                'jenis_kelamin'          => $item['jenis_kelamin'] ?? null,
                'tgl_perkawinan'         => !empty($item['tgl_perkawinan']) ? $item['tgl_perkawinan'] : null,
                'tgl_cerai'              => $tglCerai,
                'tgl_wafat'              => $tglWafat,
                'ditanggung_oleh'        => $ditanggungOleh,
                'status_anak'            => $item['status_anak'] ?? 'Kandung',
                'nama_sekolah_kuliah'    => $item['nama_sekolah_kuliah'] ?? null,
                'status_perkawinan_anak' => $item['status_perkawinan_anak'] ?? 'Belum Kawin',
                'status_pekerjaan_anak'  => $item['status_pekerjaan_anak'] ?? 'Tidak Bekerja',
                'keterangan'             => $kategori === 'PASANGAN' ? $statusPasangan : ($item['keterangan'] ?? null),
                'masuk_tunjangan'        => $masukTunjangan,
            ];

            if (!empty($item['keluarga_id'])) {
                $keluarga = Keluarga::where('pegawai_id', $pegawaiId)->find($item['keluarga_id']);
                if ($keluarga) {
                    $keluarga->update($keluargaData);
                } else {
                    $keluarga = Keluarga::create($keluargaData);
                }
            } else {
                $keluarga = Keluarga::create($keluargaData);
            }

            PengajuanModelDkDetail::create(array_merge($keluargaData, [
                'pengajuan_dk_id' => $pengajuan->id,
                'keluarga_id'     => $keluarga->id,
                'kategori_tabel'  => $kategori,
            ]));
        }
    }

    public function prosesApproval(Request $request, $id)
    {
        return redirect()->route('approval.index', ['modul' => 'MODEL_DK'])
            ->with('success', 'Proses paraf dan tanda tangan Model DK kini terpusat di menu Pusat Approval.');
    }

    public function destroy($id)
    {
        if ($this->getNormalizedRole() !== 'superadmin') {
            abort(403, 'Hanya SuperAdmin yang diizinkan menghapus data Model DK.');
        }

        DB::transaction(function () use ($id) {
            $pengajuan = PengajuanModelDk::findOrFail($id);

            if ($pengajuan->file_bukti_path) {
                Storage::disk('public')->delete($pengajuan->file_bukti_path);
            }

            $pengajuan->details()->delete();

            ApprovalDokumen::where('modul', 'MODEL_DK')
                ->where('referensi_id', $pengajuan->id)
                ->delete();

            $pengajuan->delete();
        });

        return back()->with('success', 'Data pengajuan Model DK berhasil dihapus.');
    }
}