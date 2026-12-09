<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\User;
use App\Models\Role;
use App\Models\DokumenEfile;
use App\Models\RiwayatPendidikan;
use App\Models\AuditLog;
use App\Services\RekapPegawaiExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PegawaiController extends Controller
{
    public const KATEGORI_EFILE_LIST = [
        'SK CPNS / Pengangkatan Awal',
        'SK PNS / SK PPPK / SPK Kontrak',
        'Ijazah Terakhir',
        'Transkrip Nilai Terakhir',
        'KTP',
        'Kartu Keluarga',
        'Buku Rekening Gaji',
        'Dokumen Pendukung Lainnya',
    ];

    private function catatAudit(string $aksi, string $namaTabel, int $recordId, ?array $dataLama, ?array $dataBaru, Request $request): void
    {
        AuditLog::create([
            'user_id'        => Auth::id(),
            'aksi'           => $aksi,
            'nama_tabel'     => $namaTabel,
            'record_id'      => $recordId,
            'data_lama_json' => $dataLama,
            'data_baru_json' => $dataBaru,
            'ip_address'     => $request->ip(),
            'created_at'     => now(),
        ]);
    }

    private function tentukanUsiaBup(?string $namaJabatan, ?string $jenisJabatan): int
    {
        $teks = strtolower(trim(($namaJabatan ?? '') . ' ' . ($jenisJabatan ?? '')));
        $isBup60 =
            str_contains($teks, 'fungsional') ||
            preg_match('/\beselon\s*(ii|2)\b/i', $teks) ||
            str_contains($teks, 'jpt pratama') ||
            str_contains($teks, 'pimpinan tinggi pratama') ||
            str_contains($teks, 'kepala badan') ||
            str_contains($teks, 'sekretaris');

        return $isBup60 ? 60 : 58;
    }

    public function index()
    {
        $pegawaiList = DB::table('pegawai as p')
            ->leftJoin('master_unit_kerja as u', 'p.unit_kerja_aktif_id', '=', 'u.id')
            ->leftJoin('master_jabatan as j', 'p.jabatan_aktif_id', '=', 'j.id')
            ->leftJoin('master_pola_kerja as pk', 'p.pola_kerja_id', '=', 'pk.id')
            ->select(
                'p.*',
                DB::raw('CAST(p.status_kepegawaian AS TEXT) AS status_teks'),
                DB::raw('CAST(p.jenis_kelamin AS TEXT) AS gender_teks'),
                'u.nama_unit',
                'j.nama_jabatan',
                DB::raw('CAST(j.jenis_jabatan AS TEXT) AS jenis_jabatan_teks'),
                'j.kelas_jabatan',
                'j.pagu_tpp_dasar',
                'pk.nama_pola',
                'pk.target_jam_mingguan'
            )
            ->where('p.is_aktif', true)
            ->whereNull('p.deleted_at')
            ->orderBy('p.nama_lengkap', 'asc')
            ->get();

        $arsipPegawaiList = DB::table('pegawai as p')
            ->leftJoin('master_unit_kerja as u', 'p.unit_kerja_aktif_id', '=', 'u.id')
            ->leftJoin('master_jabatan as j', 'p.jabatan_aktif_id', '=', 'j.id')
            ->leftJoin('users as del_user', 'p.deleted_by', '=', 'del_user.id')
            ->select(
                'p.*',
                DB::raw('CAST(p.status_kepegawaian AS TEXT) AS status_teks'),
                'u.nama_unit',
                'j.nama_jabatan',
                'del_user.username_login as diarsipkan_oleh'
            )
            ->whereNotNull('p.deleted_at')
            ->orderBy('p.deleted_at', 'desc')
            ->get();

        $allDokumen = DB::table('dokumen_efile as d')
            ->leftJoin('users as u', 'd.verified_by', '=', 'u.id')
            ->leftJoin('pegawai as vp', 'u.id', '=', 'vp.user_id')
            ->select(
                'd.id',
                'd.pegawai_id',
                'd.kategori_dokumen',
                'd.nama_file',
                'd.file_path',
                DB::raw('CAST(d.status_verifikasi AS TEXT) AS status_verifikasi'),
                'd.catatan_operator',
                'd.uploaded_at',
                DB::raw("COALESCE(vp.nama_lengkap, u.username_login, '-') AS verifier_nama")
            )
            ->orderBy('d.uploaded_at', 'desc')
            ->get()
            ->map(function ($doc) {
                $doc->file_url = asset('storage/' . $doc->file_path);
                return $doc;
            });

        $dokumenByPegawai = $allDokumen->groupBy('pegawai_id');
        $dokumenCounts    = $allDokumen->groupBy('pegawai_id')->map->count();

        $pendidikanQuery = DB::table('riwayat_pendidikan');

        if (Schema::hasColumn('riwayat_pendidikan', 'deleted_at')) {
            $pendidikanQuery->whereNull('deleted_at');
        }
        if (Schema::hasColumn('riwayat_pendidikan', 'is_pendidikan_terakhir')) {
            $pendidikanQuery->orderByDesc('is_pendidikan_terakhir');
        }
        if (Schema::hasColumn('riwayat_pendidikan', 'tahun_lulus')) {
            $pendidikanQuery->orderByDesc('tahun_lulus');
        }

        $allPendidikan = $pendidikanQuery
            ->get()
            ->map(function ($rp) {
                $rp->ijazah_url    = !empty($rp->file_ijazah_path) ? asset('storage/' . $rp->file_ijazah_path) : null;
                $rp->transkrip_url = !empty($rp->file_transkrip_path) ? asset('storage/' . $rp->file_transkrip_path) : null;
                return $rp;
            });

        $pendidikanByPegawai = $allPendidikan->groupBy('pegawai_id');
        $pendidikanTerakhirMap = $allPendidikan
            ->filter(fn($rp) => !empty($rp->is_pendidikan_terakhir))
            ->keyBy('pegawai_id');

        // Ambil tanggal akhir kontrak dari tabel riwayat_kontrak_kerja (jika ada)
        $kontrakAkhirMap = [];
        if (Schema::hasTable('riwayat_kontrak_kerja')) {
            $rkCols = Schema::getColumnListing('riwayat_kontrak_kerja');
            $tglSelesaiCol = collect(['tanggal_selesai', 'tanggal_berakhir', 'tgl_selesai', 'akhir_kontrak'])
                ->first(fn($c) => in_array($c, $rkCols, true));
            if ($tglSelesaiCol && in_array('pegawai_id', $rkCols, true)) {
                $rowsKontrak = DB::table('riwayat_kontrak_kerja')
                    ->select('pegawai_id', "{$tglSelesaiCol} as tgl_selesai")
                    ->whereNotNull($tglSelesaiCol)
                    ->orderByDesc($tglSelesaiCol)
                    ->get();
                foreach ($rowsKontrak as $rk) {
                    if (!isset($kontrakAkhirMap[$rk->pegawai_id])) {
                        $kontrakAkhirMap[$rk->pegawai_id] = $rk->tgl_selesai;
                    }
                }
            }
        }

        $sekarang = Carbon::now();
        $batas1Thn = Carbon::now()->addYear()->endOfDay();
        $batas5Thn = Carbon::now()->addYears(5)->endOfDay();

        $pensiunInfoMap = [];
        $akanPensiunCount = 0;

        foreach ($pegawaiList as $peg) {
            $status = strtoupper(trim((string) ($peg->status_teks ?? '')));
            $isPnsOrCpns = in_array($status, ['PNS', 'CPNS'], true);
            $isKontrakType = !$isPnsOrCpns;

            $info = [
                'status_bup'     => 'normal', // 'segera' (<=1 thn), 'mendekati' (1-5 thn), 'normal'
                'badge_label'    => null,
                'usia_bup'       => null,
                'tgl_bup_fmt'    => '-',
                'kontrak_alert'  => false,
                'kontrak_label'  => null,
                'tgl_kontrak_fmt'=> '-',
            ];

            if ($isPnsOrCpns && !empty($peg->tgl_lahir)) {
                $usiaBup = $this->tentukanUsiaBup($peg->nama_jabatan ?? null, $peg->jenis_jabatan_teks ?? null);
                $tglBup = Carbon::parse($peg->tgl_lahir)->addYears($usiaBup);
                $sisaBulan = (int) $sekarang->diffInMonths($tglBup, false);

                $info['usia_bup']    = $usiaBup;
                $info['tgl_bup_fmt'] = $tglBup->format('d/m/Y');

                if ($tglBup->lte($batas1Thn)) {
                    $info['status_bup']  = 'segera';
                    $info['badge_label'] = $sisaBulan <= 0 ? "Masuk BUP ({$usiaBup}th)" : "BUP ≤ 1 Thn ({$usiaBup}th)";
                    $akanPensiunCount++;
                } elseif ($tglBup->lte($batas5Thn)) {
                    $info['status_bup']  = 'mendekati';
                    $info['badge_label'] = "BUP ≤ 5 Thn ({$usiaBup}th)";
                }
            } elseif ($isKontrakType) {
                $tglKontrakRaw = $peg->tanggal_selesai_kontrak
                    ?? $peg->tanggal_berakhir_kontrak
                    ?? $peg->tmt_akhir_kontrak
                    ?? ($kontrakAkhirMap[$peg->id] ?? null);

                if (!empty($tglKontrakRaw)) {
                    $tglKontrak = Carbon::parse($tglKontrakRaw);
                    $info['tgl_kontrak_fmt'] = $tglKontrak->format('d/m/Y');
                    if ($tglKontrak->lte($batas1Thn)) {
                        $info['kontrak_alert'] = true;
                        $info['kontrak_label'] = 'Kontrak Akan Selesai';
                    }
                }
            }

            $pensiunInfoMap[$peg->id] = $info;
        }

        $statistik = [
            'total'        => $pegawaiList->count(),
            'pns'          => $pegawaiList->filter(fn($p) => in_array($p->status_teks, ['PNS', 'CPNS']))->count(),
            'pppk_penuh'   => $pegawaiList->filter(fn($p) => str_contains($p->status_teks, 'Penuh') || $p->status_teks === 'PPPK_PENUH')->count(),
            'pppk_paruh'   => $pegawaiList->filter(fn($p) => str_contains($p->status_teks, 'Paruh') || $p->status_teks === 'PPPK_PARUH')->count(),
            'kontrak'      => $pegawaiList->filter(fn($p) => !in_array($p->status_teks, ['PNS', 'CPNS']) && !str_contains($p->status_teks, 'PPPK'))->count(),
            'akan_pensiun' => $akanPensiunCount,
            'arsip'        => $arsipPegawaiList->count(),
        ];

        $unitKerjaList = DB::table('master_unit_kerja')->orderBy('nama_unit')->get();

        $jabatanList = DB::table('master_jabatan')
            ->select('*', DB::raw('CAST(jenis_jabatan AS TEXT) AS jenis_jabatan_teks'))
            ->orderByRaw("
                CASE CAST(jenis_jabatan AS TEXT)
                    WHEN 'Struktural' THEN 1
                    WHEN 'Fungsional' THEN 2
                    WHEN 'Pelaksana'  THEN 3
                    WHEN 'Non-ASN'    THEN 4
                    ELSE 5
                END
            ")
            ->orderByDesc('kelas_jabatan')
            ->orderBy('nama_jabatan')
            ->get();

        $jabatanGrouped = $jabatanList->groupBy(fn($j) => $j->jenis_jabatan_teks ?: 'Lainnya');

        $polaKerjaList = DB::table('master_pola_kerja')->orderBy('nama_pola')->get();

        return view('pegawai.index', compact(
            'pegawaiList',
            'arsipPegawaiList',
            'dokumenCounts',
            'dokumenByPegawai',
            'pendidikanByPegawai',
            'pendidikanTerakhirMap',
            'pensiunInfoMap',
            'statistik',
            'unitKerjaList',
            'jabatanList',
            'jabatanGrouped',
            'polaKerjaList'
        ));
    }

    public function exportRekapMaster(Request $request, RekapPegawaiExportService $exportService)
    {
        try {
            $spreadsheet = $exportService->buildSpreadsheet();
            $filename    = 'Rekap_Master_Pegawai_BKD_Mataram_' . now()->format('Y-m-d_His') . '.xlsx';

            $this->catatAudit(
                'EXPORT_REKAP_MASTER_EXCEL',
                'pegawai',
                0,
                null,
                ['filename' => $filename],
                $request
            );

            return response()->streamDownload(function () use ($spreadsheet) {
                if (ob_get_length()) {
                    ob_end_clean();
                }
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control'       => 'max-age=0',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengekspor Rekap Master Excel: ' . $e->getMessage());
        }
    }

    public function profilSaya()
    {
        $user = Auth::user();
        if (!$user || !$user->pegawai) {
            return redirect()
                ->route('cuti-presensi.index')
                ->with('error', 'Akun pengguna Anda belum terhubung dengan data induk pegawai.');
        }

        $pegawaiId = $user->pegawai->id;

        $pegawai = DB::table('pegawai as p')
            ->leftJoin('master_unit_kerja as u', 'p.unit_kerja_aktif_id', '=', 'u.id')
            ->leftJoin('master_jabatan as j', 'p.jabatan_aktif_id', '=', 'j.id')
            ->leftJoin('master_pola_kerja as pk', 'p.pola_kerja_id', '=', 'pk.id')
            ->select(
                'p.*',
                DB::raw('CAST(p.status_kepegawaian AS TEXT) AS status_teks'),
                DB::raw('CAST(p.jenis_kelamin AS TEXT) AS gender_teks'),
                'u.nama_unit',
                'j.nama_jabatan',
                'j.kelas_jabatan',
                'j.pagu_tpp_dasar',
                'pk.nama_pola',
                'pk.target_jam_mingguan'
            )
            ->where('p.id', $pegawaiId)
            ->first();

        $dokumenList = DB::table('dokumen_efile as d')
            ->leftJoin('users as u', 'd.verified_by', '=', 'u.id')
            ->leftJoin('pegawai as vp', 'u.id', '=', 'vp.user_id')
            ->select(
                'd.id',
                'd.pegawai_id',
                'd.kategori_dokumen',
                'd.nama_file',
                'd.file_path',
                DB::raw('CAST(d.status_verifikasi AS TEXT) AS status_verifikasi'),
                'd.catatan_operator',
                'd.uploaded_at',
                DB::raw("COALESCE(vp.nama_lengkap, u.username_login, '-') AS verifier_nama")
            )
            ->where('d.pegawai_id', $pegawaiId)
            ->orderBy('d.uploaded_at', 'desc')
            ->get()
            ->map(function ($doc) {
                $doc->file_url = asset('storage/' . $doc->file_path);
                return $doc;
            });

        $riwayatPendidikan = DB::table('riwayat_pendidikan')
            ->where('pegawai_id', $pegawaiId)
            ->orderByDesc('is_pendidikan_terakhir')
            ->orderByDesc('tahun_lulus')
            ->get()
            ->map(function ($rp) {
                $rp->ijazah_url = !empty($rp->file_ijazah_path) ? asset('storage/' . $rp->file_ijazah_path) : null;
                return $rp;
            });

        return view('pegawai.profil-saya', compact(
            'pegawai',
            'dokumenList',
            'riwayatPendidikan'
        ));
    }

    public function updateProfilSaya(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->pegawai) {
            return redirect()->route('cuti-presensi.index')->with('error', 'Data pegawai tidak ditemukan.');
        }

        $pegawai = Pegawai::with('pendidikanTerakhir')->findOrFail($user->pegawai->id);

        $validated = $request->validate([
            'gelar_depan'     => 'nullable|string|max:30',
            'gelar_belakang'  => 'nullable|string|max:50',
            'npwp'            => 'nullable|string|max:25',
            'tempat_lahir'    => 'required|string|max:100',
            'tgl_lahir'       => 'required|date',
            'jenis_kelamin'   => 'required|in:L,P',
            'no_hp'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:100',
            'alamat_domisili' => 'nullable|string|max:1000',

            'jenjang'         => 'nullable|in:SD,SMP,SMA/SMK,D-I,D-II,D-III,D-IV,S-1,S-2,S-3',
            'nama_institusi'  => 'nullable|required_with:jenjang|string|max:150',
            'jurusan_prodi'   => 'nullable|string|max:150',
            'tahun_lulus'     => 'nullable|required_with:jenjang|integer|min:1960|max:' . (date('Y') + 1),
            'nomor_ijazah'    => 'nullable|string|max:100',
            'tanggal_ijazah'  => 'nullable|date',
            'file_ijazah'     => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'nama_institusi.required_with' => 'Nama Universitas / Sekolah wajib diisi jika jenjang pendidikan dipilih.',
            'tahun_lulus.required_with'    => 'Tahun lulus wajib diisi jika jenjang pendidikan dipilih.',
            'file_ijazah.mimes'            => 'Scan ijazah harus berformat PDF.',
            'file_ijazah.max'              => 'Ukuran scan ijazah maksimal 5 MB.',
        ]);

        if (!empty($validated['jenjang']) && !in_array($validated['jenjang'], ['SD', 'SMP']) && empty($validated['jurusan_prodi'])) {
            return back()
                ->withInput()
                ->withErrors(['jurusan_prodi' => 'Jurusan / Program Studi wajib diisi untuk jenjang SMA/SMK hingga S-3.']);
        }

        $pendidikanFields = ['jenjang', 'nama_institusi', 'jurusan_prodi', 'tahun_lulus', 'nomor_ijazah', 'tanggal_ijazah', 'file_ijazah'];
        $dataPegawai      = Arr::except($validated, $pendidikanFields);

        try {
            DB::transaction(function () use ($pegawai, $dataPegawai, $validated, $request) {
                $dataLama = $pegawai->toArray();
                $pegawai->update($dataPegawai);

                $this->catatAudit('UPDATE_PROFIL_MANDIRI', 'pegawai', $pegawai->id, $dataLama, $pegawai->fresh()->toArray(), $request);

                if (!empty($validated['jenjang'])) {
                    $pendidikanEksisting = $pegawai->pendidikanTerakhir;
                    $ijazahPath          = $pendidikanEksisting ? $pendidikanEksisting->file_ijazah_path : null;

                    if ($request->hasFile('file_ijazah')) {
                        if ($ijazahPath && Storage::disk('public')->exists($ijazahPath)) {
                            Storage::disk('public')->delete($ijazahPath);
                        }

                        $file       = $request->file('file_ijazah');
                        $ijazahPath = $file->store('efile/' . ($pegawai->nomor_induk ?: $pegawai->nik) . '/pendidikan', 'public');

                        DokumenEfile::create([
                            'pegawai_id'        => $pegawai->id,
                            'kategori_dokumen'  => 'Ijazah ' . $validated['jenjang'],
                            'nama_file'         => $file->getClientOriginalName(),
                            'file_path'         => $ijazahPath,
                            'status_verifikasi' => 'Pending',
                            'uploaded_at'       => now(),
                        ]);
                    }

                    $riwayatLama = $pendidikanEksisting ? $pendidikanEksisting->toArray() : null;

                    $riwayat = RiwayatPendidikan::updateOrCreate(
                        [
                            'pegawai_id'             => $pegawai->id,
                            'is_pendidikan_terakhir' => true,
                        ],
                        [
                            'jenjang'           => $validated['jenjang'],
                            'nama_institusi'    => $validated['nama_institusi'],
                            'jurusan_prodi'     => in_array($validated['jenjang'], ['SD', 'SMP']) ? null : ($validated['jurusan_prodi'] ?? null),
                            'tahun_lulus'       => $validated['tahun_lulus'],
                            'nomor_ijazah'      => $validated['nomor_ijazah'] ?? null,
                            'tanggal_ijazah'    => $validated['tanggal_ijazah'] ?? null,
                            'gelar_depan'       => $pegawai->gelar_depan,
                            'gelar_belakang'    => $pegawai->gelar_belakang,
                            'file_ijazah_path'  => $ijazahPath,
                            'status_verifikasi' => 'Menunggu',
                            'created_by'        => $pendidikanEksisting ? $pendidikanEksisting->created_by : Auth::id(),
                        ]
                    );

                    $this->catatAudit(
                        $riwayatLama ? 'UPDATE_PENDIDIKAN_MANDIRI' : 'CREATE_PENDIDIKAN_MANDIRI',
                        'riwayat_pendidikan',
                        $riwayat->id,
                        $riwayatLama,
                        $riwayat->fresh()->toArray(),
                        $request
                    );
                }
            });

            return redirect()
                ->route('pegawai.profil-saya')
                ->with('success', 'Profil pribadi dan riwayat pendidikan terakhir Anda berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui profil pribadi: ' . $e->getMessage());
        }
    }

    public function uploadEfileSaya(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->pegawai) {
            return redirect()->route('cuti-presensi.index')->with('error', 'Data pegawai tidak ditemukan.');
        }

        $pegawai = Pegawai::findOrFail($user->pegawai->id);

        $request->validate([
            'kategori_dokumen' => ['required', 'string', 'max:50', Rule::in(self::KATEGORI_EFILE_LIST)],
            'file_pdf'         => 'required|file|mimes:pdf|max:5120',
        ], [
            'kategori_dokumen.in' => 'Kategori dokumen e-File tidak valid.',
            'file_pdf.mimes'      => 'Berkas e-File harus berformat PDF.',
            'file_pdf.max'        => 'Ukuran berkas PDF maksimal 5 MB.',
        ]);

        try {
            $file     = $request->file('file_pdf');
            $namaAsli = $file->getClientOriginalName();
            $path     = $file->store('efile/' . ($pegawai->nomor_induk ?: $pegawai->nik), 'public');

            $dokumen = DokumenEfile::create([
                'pegawai_id'        => $pegawai->id,
                'kategori_dokumen'  => $request->kategori_dokumen,
                'nama_file'         => $namaAsli,
                'file_path'         => $path,
                'status_verifikasi' => 'Pending',
                'uploaded_at'       => now(),
            ]);

            $this->catatAudit('UPLOAD_EFILE_MANDIRI', 'dokumen_efile', $dokumen->id, null, $dokumen->toArray(), $request);

            return redirect()
                ->route('pegawai.profil-saya')
                ->with('success', 'Dokumen "' . $namaAsli . '" berhasil diunggah dan menunggu verifikasi Operator Kepegawaian.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengunggah dokumen e-File: ' . $e->getMessage());
        }
    }

    public function destroyEfileSaya(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !$user->pegawai) {
            abort(403);
        }

        $dokumen = DokumenEfile::where('id', $id)
            ->where('pegawai_id', $user->pegawai->id)
            ->firstOrFail();

        if ($dokumen->status_verifikasi === 'Valid') {
            return back()->with('error', 'Dokumen yang sudah berstatus VALID tidak dapat dihapus sendiri. Hubungi Operator Kepegawaian.');
        }

        try {
            $dataLama = $dokumen->toArray();
            $filePath = $dokumen->file_path;

            $dokumen->delete();

            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            $this->catatAudit('DELETE_EFILE_MANDIRI', 'dokumen_efile', $dataLama['id'], $dataLama, null, $request);

            return redirect()
                ->route('pegawai.profil-saya')
                ->with('success', 'Berkas e-File "' . $dataLama['nama_file'] . '" berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus dokumen e-File: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $isKontrak = $request->input('status_kepegawaian') === 'KONTRAK';

        if ($isKontrak && blank($request->input('nomor_induk')) && filled($request->input('nik'))) {
            $request->merge(['nomor_induk' => trim($request->input('nik'))]);
        }

        $validated = $request->validate([
            'nomor_induk'          => 'required|string|max:30|unique:pegawai,nomor_induk|unique:users,username_login',
            'nama_lengkap'         => 'required|string|max:150',
            'gelar_depan'          => 'nullable|string|max:30',
            'gelar_belakang'       => 'nullable|string|max:50',
            'nik'                  => 'required|string|size:16|unique:pegawai,nik',
            'npwp'                 => 'nullable|string|max:25',
            'tempat_lahir'         => 'required|string|max:100',
            'tgl_lahir'            => 'required|date',
            'tmt_awal_masuk'       => 'required|date',
            'jenis_kelamin'        => 'required|in:L,P',
            'status_kepegawaian'   => 'required|in:PNS,CPNS,PPPK_PENUH,PPPK_PARUH,KONTRAK',
            'kategori_non_asn'     => [Rule::requiredIf($isKontrak), 'nullable', 'in:Teknis,Kesehatan,Pendidikan'],
            'sumber_pembiayaan'    => 'nullable|string|max:50',
            'unit_kerja_aktif_id'  => 'required|exists:master_unit_kerja,id',
            'jabatan_aktif_id'     => [Rule::requiredIf(!$isKontrak), 'nullable', 'exists:master_jabatan,id'],
            'pola_kerja_id'        => 'required|exists:master_pola_kerja,id',
            'no_hp'                => 'nullable|string|max:20',
            'email'                => 'nullable|email|max:100',
            'alamat_domisili'      => 'nullable|string',

            'jenjang'              => 'required|in:SD,SMP,SMA/SMK,D-I,D-II,D-III,D-IV,S-1,S-2,S-3',
            'nama_institusi'       => 'required|string|max:150',
            'jurusan_prodi'        => 'nullable|required_unless:jenjang,SD,SMP|string|max:150',
            'tahun_lulus'          => 'required|integer|min:1960|max:' . (date('Y') + 1),
            'nomor_ijazah'         => 'nullable|string|max:100',
            'tanggal_ijazah'       => 'nullable|date',
            'file_ijazah'          => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'nomor_induk.unique'            => 'NIP / Nomor Induk / NIK sudah terdaftar pada data pegawai atau akun pengguna.',
            'nik.unique'                    => 'NIK 16 digit sudah terdaftar pada data pegawai lain.',
            'kategori_non_asn.required'     => 'Kategori Non-ASN (Teknis / Kesehatan / Pendidikan) wajib dipilih untuk Tenaga Kontrak / PJLP.',
            'jabatan_aktif_id.required'     => 'Jabatan wajib dipilih untuk status PNS, CPNS, dan PPPK.',
            'jurusan_prodi.required_unless' => 'Jurusan / Program Studi wajib diisi untuk jenjang SMA/SMK hingga S-3.',
            'file_ijazah.mimes'             => 'Scan ijazah harus berformat PDF.',
            'file_ijazah.max'               => 'Ukuran scan ijazah maksimal 5 MB.',
        ]);

        if (!$isKontrak) {
            $validated['kategori_non_asn']  = null;
            $validated['sumber_pembiayaan'] = null;
        } else {
            $validated['sumber_pembiayaan'] = $validated['sumber_pembiayaan'] ?: 'APBD';
        }

        $pendidikanFields = ['jenjang', 'nama_institusi', 'jurusan_prodi', 'tahun_lulus', 'nomor_ijazah', 'tanggal_ijazah', 'file_ijazah'];
        $dataPegawai      = Arr::except($validated, $pendidikanFields);

        try {
            DB::transaction(function () use ($dataPegawai, $validated, $request) {
                $rolePegawai = Role::where('nama_role', 'Pegawai')->firstOrFail();

                $user = User::create([
                    'username_login' => $dataPegawai['nomor_induk'],
                    'password'       => Hash::make($dataPegawai['nomor_induk']),
                    'role_id'        => $rolePegawai->id,
                    'is_active'      => true,
                ]);

                $dataPegawai['user_id']  = $user->id;
                $dataPegawai['is_aktif'] = true;

                $pegawai = Pegawai::create($dataPegawai);

                $ijazahPath = null;
                if ($request->hasFile('file_ijazah')) {
                    $file       = $request->file('file_ijazah');
                    $ijazahPath = $file->store('efile/' . $pegawai->nomor_induk . '/pendidikan', 'public');

                    DokumenEfile::create([
                        'pegawai_id'        => $pegawai->id,
                        'kategori_dokumen'  => 'Ijazah ' . $validated['jenjang'],
                        'nama_file'         => $file->getClientOriginalName(),
                        'file_path'         => $ijazahPath,
                        'status_verifikasi' => 'Valid',
                        'verified_by'       => Auth::id(),
                        'uploaded_at'       => now(),
                    ]);
                }

                $riwayat = RiwayatPendidikan::create([
                    'pegawai_id'             => $pegawai->id,
                    'jenjang'                => $validated['jenjang'],
                    'nama_institusi'         => $validated['nama_institusi'],
                    'jurusan_prodi'          => in_array($validated['jenjang'], ['SD', 'SMP']) ? null : ($validated['jurusan_prodi'] ?? null),
                    'tahun_lulus'            => $validated['tahun_lulus'],
                    'nomor_ijazah'           => $validated['nomor_ijazah'] ?? null,
                    'tanggal_ijazah'         => $validated['tanggal_ijazah'] ?? null,
                    'gelar_depan'            => $pegawai->gelar_depan,
                    'gelar_belakang'         => $pegawai->gelar_belakang,
                    'file_ijazah_path'       => $ijazahPath,
                    'is_pendidikan_terakhir' => true,
                    'status_verifikasi'      => 'Terverifikasi',
                    'created_by'             => Auth::id(),
                    'verified_by'            => Auth::id(),
                    'verified_at'            => now(),
                ]);

                $this->catatAudit('CREATE_PEGAWAI', 'pegawai', $pegawai->id, null, $pegawai->fresh()->toArray(), $request);
                $this->catatAudit('CREATE_RIWAYAT_PENDIDIKAN', 'riwayat_pendidikan', $riwayat->id, null, $riwayat->toArray(), $request);
            });

            return redirect()
                ->route('pegawai.index')
                ->with('success', 'Data pegawai baru, riwayat pendidikan terakhir, dan akun login (password default: NIP/NIK) berhasil dibuat.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data pegawai: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        return redirect()
            ->route('pegawai.index')
            ->with('open_edit_id', (int) $id);
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::with('pendidikanTerakhir')->findOrFail($id);
        $isKontrak = $request->input('status_kepegawaian') === 'KONTRAK';

        if ($isKontrak && blank($request->input('nomor_induk')) && filled($request->input('nik'))) {
            $request->merge(['nomor_induk' => trim($request->input('nik'))]);
        }

        $validated = $request->validate([
            'nomor_induk'          => 'required|string|max:30|unique:pegawai,nomor_induk,' . $pegawai->id . '|unique:users,username_login,' . $pegawai->user_id,
            'nama_lengkap'         => 'required|string|max:150',
            'gelar_depan'          => 'nullable|string|max:30',
            'gelar_belakang'       => 'nullable|string|max:50',
            'nik'                  => 'required|string|size:16|unique:pegawai,nik,' . $pegawai->id,
            'npwp'                 => 'nullable|string|max:25',
            'tempat_lahir'         => 'required|string|max:100',
            'tgl_lahir'            => 'required|date',
            'tmt_awal_masuk'       => 'required|date',
            'jenis_kelamin'        => 'required|in:L,P',
            'status_kepegawaian'   => 'required|in:PNS,CPNS,PPPK_PENUH,PPPK_PARUH,KONTRAK',
            'kategori_non_asn'     => [Rule::requiredIf($isKontrak), 'nullable', 'in:Teknis,Kesehatan,Pendidikan'],
            'sumber_pembiayaan'    => 'nullable|string|max:50',
            'unit_kerja_aktif_id'  => 'required|exists:master_unit_kerja,id',
            'jabatan_aktif_id'     => [Rule::requiredIf(!$isKontrak), 'nullable', 'exists:master_jabatan,id'],
            'pola_kerja_id'        => 'required|exists:master_pola_kerja,id',
            'no_hp'                => 'nullable|string|max:20',
            'email'                => 'nullable|email|max:100',
            'alamat_domisili'      => 'nullable|string',

            'jenjang'              => 'nullable|in:SD,SMP,SMA/SMK,D-I,D-II,D-III,D-IV,S-1,S-2,S-3',
            'nama_institusi'       => 'nullable|required_with:jenjang|string|max:150',
            'jurusan_prodi'        => 'nullable|string|max:150',
            'tahun_lulus'          => 'nullable|required_with:jenjang|integer|min:1960|max:' . (date('Y') + 1),
            'nomor_ijazah'         => 'nullable|string|max:100',
            'tanggal_ijazah'       => 'nullable|date',
            'file_ijazah'          => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'nomor_induk.unique'           => 'NIP / Nomor Induk / NIK tersebut sudah digunakan oleh pegawai lain.',
            'nik.unique'                   => 'NIK 16 digit tersebut sudah digunakan oleh pegawai lain.',
            'kategori_non_asn.required'    => 'Kategori Non-ASN (Teknis / Kesehatan / Pendidikan) wajib dipilih untuk Tenaga Kontrak / PJLP.',
            'jabatan_aktif_id.required'    => 'Jabatan wajib dipilih untuk status PNS, CPNS, dan PPPK.',
            'nama_institusi.required_with' => 'Nama Universitas / Sekolah wajib diisi jika jenjang pendidikan dipilih.',
            'tahun_lulus.required_with'    => 'Tahun lulus wajib diisi jika jenjang pendidikan dipilih.',
            'file_ijazah.mimes'            => 'Scan ijazah harus berformat PDF.',
            'file_ijazah.max'              => 'Ukuran scan ijazah maksimal 5 MB.',
        ]);

        if (!$isKontrak) {
            $validated['kategori_non_asn']  = null;
            $validated['sumber_pembiayaan'] = null;
        } else {
            $validated['sumber_pembiayaan'] = $validated['sumber_pembiayaan'] ?: 'APBD';
        }

        $pendidikanFields = ['jenjang', 'nama_institusi', 'jurusan_prodi', 'tahun_lulus', 'nomor_ijazah', 'tanggal_ijazah', 'file_ijazah'];
        $dataPegawai      = Arr::except($validated, $pendidikanFields);

        try {
            DB::transaction(function () use ($pegawai, $dataPegawai, $validated, $request) {
                $dataLama = $pegawai->toArray();
                $pegawai->update($dataPegawai);

                if ($pegawai->user && $pegawai->user->username_login !== $dataPegawai['nomor_induk']) {
                    $pegawai->user->update([
                        'username_login' => $dataPegawai['nomor_induk'],
                    ]);
                }

                $this->catatAudit('UPDATE_PEGAWAI', 'pegawai', $pegawai->id, $dataLama, $pegawai->fresh()->toArray(), $request);

                if (!empty($validated['jenjang'])) {
                    $pendidikanEksisting = $pegawai->pendidikanTerakhir;
                    $ijazahPath          = $pendidikanEksisting ? $pendidikanEksisting->file_ijazah_path : null;

                    if ($request->hasFile('file_ijazah')) {
                        if ($ijazahPath && Storage::disk('public')->exists($ijazahPath)) {
                            Storage::disk('public')->delete($ijazahPath);
                        }

                        $file       = $request->file('file_ijazah');
                        $ijazahPath = $file->store('efile/' . $pegawai->nomor_induk . '/pendidikan', 'public');

                        DokumenEfile::create([
                            'pegawai_id'        => $pegawai->id,
                            'kategori_dokumen'  => 'Ijazah ' . $validated['jenjang'],
                            'nama_file'         => $file->getClientOriginalName(),
                            'file_path'         => $ijazahPath,
                            'status_verifikasi' => 'Valid',
                            'verified_by'       => Auth::id(),
                            'uploaded_at'       => now(),
                        ]);
                    }

                    $riwayatLama = $pendidikanEksisting ? $pendidikanEksisting->toArray() : null;

                    $riwayat = RiwayatPendidikan::updateOrCreate(
                        [
                            'pegawai_id'             => $pegawai->id,
                            'is_pendidikan_terakhir' => true,
                        ],
                        [
                            'jenjang'           => $validated['jenjang'],
                            'nama_institusi'    => $validated['nama_institusi'],
                            'jurusan_prodi'     => in_array($validated['jenjang'], ['SD', 'SMP']) ? null : ($validated['jurusan_prodi'] ?? null),
                            'tahun_lulus'       => $validated['tahun_lulus'],
                            'nomor_ijazah'      => $validated['nomor_ijazah'] ?? null,
                            'tanggal_ijazah'    => $validated['tanggal_ijazah'] ?? null,
                            'gelar_depan'       => $pegawai->gelar_depan,
                            'gelar_belakang'    => $pegawai->gelar_belakang,
                            'file_ijazah_path'  => $ijazahPath,
                            'status_verifikasi' => 'Terverifikasi',
                            'created_by'        => $pendidikanEksisting ? $pendidikanEksisting->created_by : Auth::id(),
                            'verified_by'       => Auth::id(),
                            'verified_at'       => now(),
                        ]
                    );

                    $this->catatAudit(
                        $riwayatLama ? 'UPDATE_RIWAYAT_PENDIDIKAN' : 'CREATE_RIWAYAT_PENDIDIKAN',
                        'riwayat_pendidikan',
                        $riwayat->id,
                        $riwayatLama,
                        $riwayat->fresh()->toArray(),
                        $request
                    );
                }
            });

            return redirect()
                ->route('pegawai.index')
                ->with('success', 'Profil pegawai dan pendidikan terakhir berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui profil pegawai: ' . $e->getMessage());
        }
    }

    public function archive(Request $request, $id)
    {
        $request->validate([
            'alasan_nonaktif' => 'required|string|min:5|max:500',
        ]);

        $pegawai = Pegawai::with('user')->findOrFail($id);
        $this->authorize('softDelete', $pegawai);

        try {
            DB::transaction(function () use ($pegawai, $request) {
                $dataLama = $pegawai->toArray();

                $pegawai->update([
                    'is_aktif'        => false,
                    'deleted_at'      => now(),
                    'deleted_by'      => Auth::id(),
                    'alasan_nonaktif' => $request->alasan_nonaktif,
                ]);

                if ($pegawai->user) {
                    $pegawai->user->update(['is_active' => false]);
                }

                $this->catatAudit('ARCHIVE_PEGAWAI', 'pegawai', $pegawai->id, $dataLama, $pegawai->fresh()->toArray(), $request);
            });

            return redirect()
                ->route('pegawai.index')
                ->with('success', "Data pegawai {$pegawai->nama_lengkap} berhasil diarsipkan (Non-Aktif).");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengarsipkan data pegawai: ' . $e->getMessage());
        }
    }

    public function restore(Request $request, $id)
    {
        $pegawai = Pegawai::withTrashed()->with('user')->findOrFail($id);
        $this->authorize('restore', $pegawai);

        try {
            DB::transaction(function () use ($pegawai, $request) {
                $dataLama = $pegawai->toArray();

                $pegawai->update([
                    'is_aktif'        => true,
                    'deleted_at'      => null,
                    'deleted_by'      => null,
                    'alasan_nonaktif' => null,
                ]);

                if ($pegawai->user) {
                    $pegawai->user->update(['is_active' => true]);
                }

                $this->catatAudit('RESTORE_PEGAWAI', 'pegawai', $pegawai->id, $dataLama, $pegawai->fresh()->toArray(), $request);
            });

            return redirect()
                ->route('pegawai.index')
                ->with('success', "Data pegawai {$pegawai->nama_lengkap} berhasil diaktifkan kembali.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan data pegawai: ' . $e->getMessage());
        }
    }

    public function forceDestroy(Request $request, $id)
    {
        $request->validate([
            'konfirmasi_nip' => 'required|string',
            'alasan_hapus'   => 'required|string|min:5|max:500',
        ]);

        $pegawai = Pegawai::withTrashed()
            ->with(['user', 'dokumenEfile'])
            ->findOrFail($id);

        $this->authorize('forceDelete', $pegawai);

        if ($request->konfirmasi_nip !== $pegawai->nomor_induk) {
            return back()->with('error', 'Nomor Induk / NIP konfirmasi tidak sesuai! Penghapusan permanen dibatalkan.');
        }

        $filesToDelete = array_filter([
            $pegawai->foto_profil,
            ...$pegawai->dokumenEfile->pluck('file_path')->toArray(),
            ...DB::table('riwayat_pangkat')->where('pegawai_id', $pegawai->id)->pluck('file_sk_path')->toArray(),
            ...DB::table('riwayat_jabatan')->where('pegawai_id', $pegawai->id)->pluck('file_sk_path')->toArray(),
            ...DB::table('riwayat_kgb')->where('pegawai_id', $pegawai->id)->pluck('file_sk_path')->toArray(),
            ...DB::table('riwayat_kontrak_kerja')->where('pegawai_id', $pegawai->id)->pluck('file_kontrak_path')->toArray(),
            ...DB::table('riwayat_pendidikan')->where('pegawai_id', $pegawai->id)->pluck('file_ijazah_path')->toArray(),
            ...DB::table('riwayat_pendidikan')->where('pegawai_id', $pegawai->id)->pluck('file_transkrip_path')->toArray(),
            ...DB::table('pengajuan_cuti_izin')->where('pegawai_id', $pegawai->id)->pluck('lampiran_bukti_path')->toArray(),
            ...DB::table('pengajuan_cuti_izin')->where('pegawai_id', $pegawai->id)->pluck('file_surat_tte_path')->toArray(),
        ]);

        try {
            DB::transaction(function () use ($pegawai, $request) {
                $this->catatAudit(
                    'HARD_DELETE_PEGAWAI',
                    'pegawai',
                    $pegawai->id,
                    [
                        'profil'       => $pegawai->toArray(),
                        'alasan_hapus' => $request->alasan_hapus,
                    ],
                    null,
                    $request
                );

                if ($pegawai->user) {
                    $pegawai->user->delete();
                } else {
                    $pegawai->forceDelete();
                }
            });

            foreach ($filesToDelete as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return redirect()
                ->route('pegawai.index')
                ->with('success', "Data pegawai {$pegawai->nama_lengkap} beserta seluruh riwayat dan berkasnya telah dihapus permanen.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen data pegawai: ' . $e->getMessage());
        }
    }

    public function uploadEfile(Request $request, $pegawai_id)
    {
        $pegawai = Pegawai::findOrFail($pegawai_id);

        $request->validate([
            'kategori_dokumen' => ['required', 'string', 'max:50', Rule::in(self::KATEGORI_EFILE_LIST)],
            'file_pdf'         => 'required|file|mimes:pdf|max:5120',
        ], [
            'kategori_dokumen.in' => 'Kategori dokumen e-File tidak valid.',
            'file_pdf.mimes'      => 'Berkas e-File harus berformat PDF.',
            'file_pdf.max'        => 'Ukuran berkas PDF maksimal 5 MB.',
        ]);

        try {
            $file = $request->file('file_pdf');
            $namaAsli = $file->getClientOriginalName();
            $path = $file->store('efile/' . $pegawai->nomor_induk, 'public');

            $dokumen = DokumenEfile::create([
                'pegawai_id'        => $pegawai->id,
                'kategori_dokumen'  => $request->kategori_dokumen,
                'nama_file'         => $namaAsli,
                'file_path'         => $path,
                'status_verifikasi' => 'Pending',
                'uploaded_at'       => now(),
            ]);

            $this->catatAudit('UPLOAD_EFILE', 'dokumen_efile', $dokumen->id, null, $dokumen->toArray(), $request);

            return redirect()
                ->route('pegawai.index')
                ->with('success', 'Dokumen "' . $namaAsli . '" berhasil diunggah dan menunggu verifikasi.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengunggah dokumen e-File: ' . $e->getMessage());
        }
    }

    public function verifikasiEfile(Request $request, $id)
    {
        $dokumen = DokumenEfile::findOrFail($id);

        $request->validate([
            'status_verifikasi' => 'required|in:Valid,Ditolak,Pending',
            'catatan_operator'  => 'nullable|string|max:500',
        ]);

        try {
            $dataLama = $dokumen->toArray();

            $dokumen->update([
                'status_verifikasi' => $request->status_verifikasi,
                'catatan_operator'  => $request->catatan_operator,
                'verified_by'       => Auth::id(),
            ]);

            $this->catatAudit('VERIFIKASI_EFILE', 'dokumen_efile', $dokumen->id, $dataLama, $dokumen->fresh()->toArray(), $request);

            return redirect()
                ->route('pegawai.index')
                ->with('success', 'Status dokumen "' . $dokumen->kategori_dokumen . '" diperbarui menjadi ' . $request->status_verifikasi . '.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memperbarui status verifikasi: ' . $e->getMessage());
        }
    }
}