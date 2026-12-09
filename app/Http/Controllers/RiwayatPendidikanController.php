<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DokumenEfile;
use App\Models\Pegawai;
use App\Models\RiwayatPendidikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class RiwayatPendidikanController extends Controller
{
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

    private function getMasterPendidikanPath(): string
    {
        return public_path('data/pendidikan.json');
    }

    private function loadMasterPendidikan(): array
    {
        $path = $this->getMasterPendidikanPath();
        $default = [
            'institusi' => [],
            'jurusan'   => [
                'SMA/SMK'      => [],
                'DIPLOMA'      => [],
                'SARJANA'      => [],
                'PASCASARJANA' => [],
            ],
        ];

        if (!File::exists($path)) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return $default;
        }

        $decoded = json_decode(File::get($path), true);
        return is_array($decoded) ? array_merge($default, $decoded) : $default;
    }

    private function saveMasterPendidikan(array $data): void
    {
        $path = $this->getMasterPendidikanPath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Pastikan setiap pegawai yang punya riwayat pendidikan memiliki tepat 1 record
     * bertanda is_pendidikan_terakhir = true (mengambil jenjang tertinggi, lalu tahun lulus terbaru).
     */
    private function sinkronkanPendidikanTerakhirPegawai(int $pegawaiId): void
    {
        $urutanJenjang = [
            'S-3'     => 10,
            'S-2'     => 9,
            'S-1'     => 8,
            'D-IV'    => 7,
            'D-III'   => 6,
            'D-II'    => 5,
            'D-I'     => 4,
            'SMA/SMK' => 3,
            'SMP'     => 2,
            'SD'      => 1,
        ];

        $semua = RiwayatPendidikan::where('pegawai_id', $pegawaiId)->get();

        if ($semua->isEmpty()) {
            return;
        }

        $tertinggi = $semua->sort(function ($a, $b) use ($urutanJenjang) {
            $skorA = $urutanJenjang[$a->jenjang] ?? 0;
            $skorB = $urutanJenjang[$b->jenjang] ?? 0;
            if ($skorA === $skorB) {
                return ($b->tahun_lulus ?? 0) <=> ($a->tahun_lulus ?? 0);
            }
            return $skorB <=> $skorA;
        })->first();

        RiwayatPendidikan::where('pegawai_id', $pegawaiId)
            ->where('id', '!=', $tertinggi->id)
            ->where('is_pendidikan_terakhir', true)
            ->update(['is_pendidikan_terakhir' => false]);

        if (!$tertinggi->is_pendidikan_terakhir) {
            $tertinggi->update(['is_pendidikan_terakhir' => true]);
        } else {
            // Pemicu event saved() pada model RiwayatPendidikan agar snapshot di tabel pegawai ikut terbarui
            $tertinggi->touch();
        }
    }

    public function index(Request $request)
    {
        $user     = Auth::user();
        $userRole = $user->role->nama_role ?? 'Pegawai';
        $isAdmin  = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']);

        $query = DB::table('riwayat_pendidikan as rp')
            ->join('pegawai as p', 'rp.pegawai_id', '=', 'p.id')
            ->leftJoin('master_unit_kerja as u', 'p.unit_kerja_aktif_id', '=', 'u.id')
            ->leftJoin('master_jabatan as j', 'p.jabatan_aktif_id', '=', 'j.id')
            ->select(
                'rp.*',
                'p.nama_lengkap',
                'p.gelar_depan',
                'p.gelar_belakang',
                'p.nomor_induk',
                DB::raw('CAST(p.status_kepegawaian AS TEXT) AS status_kepegawaian'),
                'u.nama_unit',
                'j.nama_jabatan'
            )
            ->whereNull('p.deleted_at');

        // Jika peran Pegawai biasa, tampilkan riwayat miliknya sendiri
        if (!$isAdmin && $user->pegawai) {
            $query->where('rp.pegawai_id', $user->pegawai->id);
        }

        if ($request->filled('search')) {
            $kw = '%' . strtolower(trim($request->search)) . '%';
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('LOWER(p.nama_lengkap) LIKE ?', [$kw])
                  ->orWhereRaw('LOWER(p.nomor_induk) LIKE ?', [$kw])
                  ->orWhereRaw('LOWER(rp.nama_institusi) LIKE ?', [$kw])
                  ->orWhereRaw('LOWER(COALESCE(rp.jurusan_prodi, \'\')) LIKE ?', [$kw]);
            });
        }

        if ($request->filled('jenjang')) {
            $query->where('rp.jenjang', $request->jenjang);
        }

        if ($request->filled('pegawai_id')) {
            $query->where('rp.pegawai_id', (int) $request->pegawai_id);
        }

        if ($request->filled('kelengkapan_ijazah')) {
            if ($request->kelengkapan_ijazah === 'ada') {
                $query->whereNotNull('rp.file_ijazah_path');
            } elseif ($request->kelengkapan_ijazah === 'belum') {
                $query->whereNull('rp.file_ijazah_path');
            }
        }

        $riwayatList = $query
            ->orderBy('p.nama_lengkap', 'asc')
            ->orderByDesc('rp.is_pendidikan_terakhir')
            ->orderByDesc('rp.tahun_lulus')
            ->get()
            ->map(function ($item) {
                $item->nama_pegawai_gelar = trim(
                    ($item->gelar_depan ? $item->gelar_depan . ' ' : '') .
                    $item->nama_lengkap .
                    ($item->gelar_belakang ? ', ' . $item->gelar_belakang : '')
                );
                $item->ijazah_url = !empty($item->file_ijazah_path) ? asset('storage/' . $item->file_ijazah_path) : null;
                return $item;
            });

        // Statistik ringkas
        $statistik = [
            'total'       => $riwayatList->count(),
            'pascasarjana'=> $riwayatList->whereIn('jenjang', ['S-2', 'S-3'])->count(),
            'sarjana'     => $riwayatList->whereIn('jenjang', ['S-1', 'D-IV'])->count(),
            'diploma'     => $riwayatList->whereIn('jenjang', ['D-I', 'D-II', 'D-III'])->count(),
            'menengah'    => $riwayatList->whereIn('jenjang', ['SD', 'SMP', 'SMA/SMK'])->count(),
            'berijazah'   => $riwayatList->whereNotNull('file_ijazah_path')->count(),
        ];

        $pegawaiOptions = Pegawai::where('is_aktif', true)
            ->whereNull('deleted_at')
            ->when(!$isAdmin && $user->pegawai, fn($q) => $q->where('id', $user->pegawai->id))
            ->orderBy('nama_lengkap')
            ->get();

        $masterPendidikan = $this->loadMasterPendidikan();

        return view('pengembangan.riwayat-pendidikan.index', compact(
            'riwayatList',
            'statistik',
            'pegawaiOptions',
            'masterPendidikan',
            'isAdmin'
        ));
    }

    public function store(Request $request)
    {
        $user     = Auth::user();
        $userRole = $user->role->nama_role ?? 'Pegawai';
        $isAdmin  = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']);

        if (!$isAdmin && $user->pegawai) {
            $request->merge(['pegawai_id' => $user->pegawai->id]);
        }

        $validated = $request->validate([
            'pegawai_id'             => 'required|exists:pegawai,id',
            'jenjang'                => 'required|in:SD,SMP,SMA/SMK,D-I,D-II,D-III,D-IV,S-1,S-2,S-3',
            'nama_institusi'         => 'required|string|max:150',
            'jurusan_prodi'          => 'nullable|required_unless:jenjang,SD,SMP|string|max:150',
            'tahun_lulus'            => 'required|integer|min:1960|max:' . (date('Y') + 1),
            'nomor_ijazah'           => 'nullable|string|max:100',
            'tanggal_ijazah'         => 'nullable|date',
            'is_pendidikan_terakhir' => 'nullable|boolean',
            'file_ijazah'            => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'jurusan_prodi.required_unless' => 'Jurusan / Program Studi wajib diisi untuk jenjang SMA/SMK hingga S-3.',
            'file_ijazah.mimes'             => 'Scan ijazah harus berformat PDF.',
            'file_ijazah.max'               => 'Ukuran scan ijazah maksimal 5 MB.',
        ]);

        try {
            DB::transaction(function () use ($validated, $request, $isAdmin) {
                $pegawai = Pegawai::findOrFail($validated['pegawai_id']);

                $ijazahPath = null;
                if ($request->hasFile('file_ijazah')) {
                    $file       = $request->file('file_ijazah');
                    $ijazahPath = $file->store('efile/' . $pegawai->nomor_induk . '/pendidikan', 'public');

                    DokumenEfile::create([
                        'pegawai_id'        => $pegawai->id,
                        'kategori_dokumen'  => 'Ijazah ' . $validated['jenjang'],
                        'nama_file'         => $file->getClientOriginalName(),
                        'file_path'         => $ijazahPath,
                        'status_verifikasi' => $isAdmin ? 'Valid' : 'Pending',
                        'verified_by'       => $isAdmin ? Auth::id() : null,
                        'uploaded_at'       => now(),
                    ]);
                }

                $setTerakhir = $request->boolean('is_pendidikan_terakhir');
                if ($setTerakhir) {
                    RiwayatPendidikan::where('pegawai_id', $pegawai->id)
                        ->update(['is_pendidikan_terakhir' => false]);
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
                    'is_pendidikan_terakhir' => $setTerakhir,
                    'status_verifikasi'      => $isAdmin ? 'Terverifikasi' : 'Menunggu Verifikasi',
                    'created_by'             => Auth::id(),
                    'verified_by'            => $isAdmin ? Auth::id() : null,
                    'verified_at'            => $isAdmin ? now() : null,
                ]);

                if (!$setTerakhir) {
                    $this->sinkronkanPendidikanTerakhirPegawai($pegawai->id);
                }

                $this->catatAudit('CREATE_RIWAYAT_PENDIDIKAN', 'riwayat_pendidikan', $riwayat->id, null, $riwayat->fresh()->toArray(), $request);
            });

            return redirect()
                ->route('pengembangan.pendidikan.index')
                ->with('success', 'Riwayat pendidikan berhasil ditambahkan dan disinkronkan dengan profil pegawai.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal menyimpan riwayat pendidikan: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $riwayat  = RiwayatPendidikan::findOrFail($id);
        $user     = Auth::user();
        $userRole = $user->role->nama_role ?? 'Pegawai';
        $isAdmin  = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']);

        if (!$isAdmin && (!$user->pegawai || $user->pegawai->id !== $riwayat->pegawai_id)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data pendidikan ini.');
        }

        $validated = $request->validate([
            'jenjang'                => 'required|in:SD,SMP,SMA/SMK,D-I,D-II,D-III,D-IV,S-1,S-2,S-3',
            'nama_institusi'         => 'required|string|max:150',
            'jurusan_prodi'          => 'nullable|required_unless:jenjang,SD,SMP|string|max:150',
            'tahun_lulus'            => 'required|integer|min:1960|max:' . (date('Y') + 1),
            'nomor_ijazah'           => 'nullable|string|max:100',
            'tanggal_ijazah'         => 'nullable|date',
            'is_pendidikan_terakhir' => 'nullable|boolean',
            'file_ijazah'            => 'nullable|file|mimes:pdf|max:5120',
        ]);

        try {
            DB::transaction(function () use ($riwayat, $validated, $request, $isAdmin) {
                $dataLama   = $riwayat->toArray();
                $pegawai    = Pegawai::findOrFail($riwayat->pegawai_id);
                $ijazahPath = $riwayat->file_ijazah_path;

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
                        'status_verifikasi' => $isAdmin ? 'Valid' : 'Pending',
                        'verified_by'       => $isAdmin ? Auth::id() : null,
                        'uploaded_at'       => now(),
                    ]);
                }

                $setTerakhir = $request->boolean('is_pendidikan_terakhir');
                if ($setTerakhir) {
                    RiwayatPendidikan::where('pegawai_id', $pegawai->id)
                        ->where('id', '!=', $riwayat->id)
                        ->update(['is_pendidikan_terakhir' => false]);
                }

                $riwayat->update([
                    'jenjang'                => $validated['jenjang'],
                    'nama_institusi'         => $validated['nama_institusi'],
                    'jurusan_prodi'          => in_array($validated['jenjang'], ['SD', 'SMP']) ? null : ($validated['jurusan_prodi'] ?? null),
                    'tahun_lulus'            => $validated['tahun_lulus'],
                    'nomor_ijazah'           => $validated['nomor_ijazah'] ?? null,
                    'tanggal_ijazah'         => $validated['tanggal_ijazah'] ?? null,
                    'file_ijazah_path'       => $ijazahPath,
                    'is_pendidikan_terakhir' => $setTerakhir,
                ]);

                if (!$setTerakhir) {
                    $this->sinkronkanPendidikanTerakhirPegawai($pegawai->id);
                }

                $this->catatAudit('UPDATE_RIWAYAT_PENDIDIKAN', 'riwayat_pendidikan', $riwayat->id, $dataLama, $riwayat->fresh()->toArray(), $request);
            });

            return redirect()
                ->route('pengembangan.pendidikan.index')
                ->with('success', 'Data riwayat pendidikan berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui riwayat pendidikan: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, $id)
    {
        $riwayat  = RiwayatPendidikan::findOrFail($id);
        $user     = Auth::user();
        $userRole = $user->role->nama_role ?? 'Pegawai';
        $isAdmin  = in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian']);

        if (!$isAdmin && (!$user->pegawai || $user->pegawai->id !== $riwayat->pegawai_id)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus data pendidikan ini.');
        }

        $jumlahRiwayat = RiwayatPendidikan::where('pegawai_id', $riwayat->pegawai_id)->count();
        if ($jumlahRiwayat <= 1) {
            return back()->with('error', 'Tidak dapat menghapus satu-satunya riwayat pendidikan pegawai. Ubah datanya atau tambahkan jenjang lain terlebih dahulu.');
        }

        try {
            DB::transaction(function () use ($riwayat, $request) {
                $pegawaiId = $riwayat->pegawai_id;
                $dataLama  = $riwayat->toArray();
                $filePath  = $riwayat->file_ijazah_path;

                $riwayat->delete();

                if ($filePath && Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }

                $this->sinkronkanPendidikanTerakhirPegawai($pegawaiId);
                $this->catatAudit('DELETE_RIWAYAT_PENDIDIKAN', 'riwayat_pendidikan', $dataLama['id'], $dataLama, null, $request);
            });

            return redirect()
                ->route('pengembangan.pendidikan.index')
                ->with('success', 'Riwayat pendidikan berhasil dihapus dan pendidikan terakhir otomatis disesuaikan.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus riwayat pendidikan: ' . $e->getMessage());
        }
    }

    /**
     * Halaman Khusus Master Referensi Kampus & Jurusan (Menu Master Referensi BKN)
     */
    public function masterIndex()
    {
        $masterPendidikan = $this->loadMasterPendidikan();

        return view('referensi.pendidikan.index', compact('masterPendidikan'));
    }

    /**
     * Kelola Master Referensi Pendidikan (public/data/pendidikan.json) dari UI
     */
    public function storeMasterItem(Request $request)
    {
        $request->validate([
            'tipe'     => 'required|in:institusi,jurusan',
            'kategori' => 'nullable|required_if:tipe,jurusan|in:SMA/SMK,DIPLOMA,SARJANA,PASCASARJANA',
            'nama'     => 'required|string|min:2|max:150',
        ]);

        $master = $this->loadMasterPendidikan();
        $nama   = trim($request->nama);

        if ($request->tipe === 'institusi') {
            if (!in_array($nama, $master['institusi'], true)) {
                $master['institusi'][] = $nama;
                sort($master['institusi'], SORT_NATURAL | SORT_FLAG_CASE);
            }
        } else {
            $kat = $request->kategori;
            if (!in_array($nama, $master['jurusan'][$kat] ?? [], true)) {
                $master['jurusan'][$kat][] = $nama;
                sort($master['jurusan'][$kat], SORT_NATURAL | SORT_FLAG_CASE);
            }
        }

        $this->saveMasterPendidikan($master);

        return redirect()
            ->route('referensi.pendidikan.index')
            ->with('success', "Master referensi \"{$nama}\" berhasil ditambahkan ke kamus autocomplete.");
    }

    public function destroyMasterItem(Request $request)
    {
        $request->validate([
            'tipe'     => 'required|in:institusi,jurusan',
            'kategori' => 'nullable|required_if:tipe,jurusan|in:SMA/SMK,DIPLOMA,SARJANA,PASCASARJANA',
            'nama'     => 'required|string',
        ]);

        $master = $this->loadMasterPendidikan();
        $nama   = $request->nama;

        if ($request->tipe === 'institusi') {
            $master['institusi'] = array_values(array_filter(
                $master['institusi'],
                fn($item) => $item !== $nama
            ));
        } else {
            $kat = $request->kategori;
            $master['jurusan'][$kat] = array_values(array_filter(
                $master['jurusan'][$kat] ?? [],
                fn($item) => $item !== $nama
            ));
        }

        $this->saveMasterPendidikan($master);

        return redirect()
            ->route('referensi.pendidikan.index')
            ->with('success', "Item \"{$nama}\" berhasil dihapus dari master pendidikan.");
    }
}