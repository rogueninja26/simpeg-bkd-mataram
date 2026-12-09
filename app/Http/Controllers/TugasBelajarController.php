<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDokumen;
use App\Models\Pegawai;
use App\Models\PejabatStrukturalBkd;
use App\Models\RiwayatTugasBelajar;
use App\Services\TugasBelajarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Exception;

class TugasBelajarController extends Controller
{
    protected $tubelService;

    public function __construct(TugasBelajarService $tubelService)
    {
        $this->tubelService = $tubelService;
    }

    private function loadMasterPendidikan(): array
    {
        $path = public_path('data/pendidikan.json');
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
            return $default;
        }

        $decoded = json_decode(File::get($path), true);
        return is_array($decoded) ? array_merge($default, $decoded) : $default;
    }

    public function index(Request $request)
    {
        $query = RiwayatTugasBelajar::with(['pegawai.unitKerjaAktif', 'pegawai.jabatanAktif', 'riwayatPangkat'])
            ->orderByDesc('created_at');

        if ($request->filled('jenis_tubel')) {
            $query->where('jenis_tubel', $request->jenis_tubel);
        }

        if ($request->filled('status_tubel')) {
            $query->where('status_tubel', $request->status_tubel);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($sub) use ($search) {
                $sub->whereHas('pegawai', function ($q) use ($search) {
                    $q->where('nama_lengkap', 'ilike', "%{$search}%")
                      ->orWhere('nip_baru', 'ilike', "%{$search}%")
                      ->orWhere('nomor_induk', 'ilike', "%{$search}%")
                      ->orWhere('nip', 'ilike', "%{$search}%");
                })->orWhere('program_studi', 'ilike', "%{$search}%")
                  ->orWhere('institusi_pendidikan', 'ilike', "%{$search}%");
            });
        }

        $daftarTubel = $query->paginate(15)->withQueryString();

        $statistik = [
            'total'            => RiwayatTugasBelajar::count(),
            'aktif_kuliah'     => RiwayatTugasBelajar::whereIn('status_tubel', ['DISETUJUI', 'AKTIF_KULIAH'])->count(),
            'dibebaskan'       => RiwayatTugasBelajar::where('jenis_tubel', 'DIBEBASKAN')->whereIn('status_tubel', ['DISETUJUI', 'AKTIF_KULIAH'])->count(),
            'menunggu_pg'      => RiwayatTugasBelajar::where('status_tubel', 'LULUS_MENUNGGU_PG')->count(),
            'selesai_pg'       => RiwayatTugasBelajar::where('status_tubel', 'SELESAI_PG')->count(),
        ];

        $pegawaiList = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->orderBy('nama_lengkap')
            ->get();

        $masterPendidikan = $this->loadMasterPendidikan();
        $masterInstitusi  = $masterPendidikan['institusi'] ?? [];
        $masterJurusan    = $masterPendidikan['jurusan'] ?? [];

        return view('pengembangan.tugas_belajar.index', compact(
            'daftarTubel',
            'statistik',
            'pegawaiList',
            'masterInstitusi',
            'masterJurusan'
        ));
    }

    /**
     * Endpoint JSON untuk auto-deteksi status PNS/PPPK & estimasi 25% AK JF di modal
     */
    public function cekKelayakan($pegawaiId)
    {
        $pegawai = Pegawai::with(['jabatanAktif', 'riwayatPangkat'])->findOrFail($pegawaiId);
        return response()->json($this->tubelService->deteksiKelayakanPegawai($pegawai));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id'              => 'required|exists:pegawai,id',
            'jenis_tubel'             => 'required|in:DIBEBASKAN,TIDAK_DIBEBASKAN,IZIN_KULIAH_MANDIRI',
            'sumber_biaya'            => 'required|in:APBD_PEMKOT,BEASISWA_EKSTERNAL,MANDIRI',
            'nama_sponsor_beasiswa'   => 'nullable|string|max:150',
            'jenjang_pendidikan'      => 'required|in:D3,D4,S1,S2,S3,PROFESI,SPESIALIS',
            'program_studi'           => 'required|string|max:150',
            'institusi_pendidikan'    => 'required|string|max:180',
            'akreditasi_prodi'        => 'required|in:UNGGUL,A,BAIK_SEKALI,B,BAIK,C',
            'nomor_sk_akreditasi'     => 'nullable|string|max:100',
            'is_linier_jabatan'       => 'nullable|boolean',
            'tanggal_mulai'           => 'required|date',
            'tanggal_selesai_rencana' => 'required|date|after:tanggal_mulai',
            'nomor_sk_tubel'          => 'nullable|string|max:100',
            'tanggal_sk_tubel'        => 'nullable|date',
            'keterangan'              => 'nullable|string',
        ]);

        try {
            $this->tubelService->ajukanTugasBelajar($validated, Auth::id() ?? 1);
            return redirect()->route('pengembangan.tubel.index')
                ->with('success', 'Pengajuan Tugas Belajar / Studi Lanjut berhasil disimpan.');
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function terbitkanSk(Request $request, $id)
    {
        $tubel = RiwayatTugasBelajar::with('pegawai')->findOrFail($id);

        $validated = $request->validate([
            'nomor_sk_tubel'   => 'required|string|max:100',
            'tanggal_sk_tubel' => 'required|date',
            'file_sk_tubel'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'file_sk_tubel.mimes' => 'File scan SK harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_sk_tubel.max'   => 'Ukuran file scan SK maksimal 5 MB.',
        ]);

        $updateData = [
            'nomor_sk_tubel'   => $validated['nomor_sk_tubel'],
            'tanggal_sk_tubel' => $validated['tanggal_sk_tubel'],
            'status_tubel'     => 'AKTIF_KULIAH',
        ];

        if ($request->hasFile('file_sk_tubel')) {
            $nipFolder = optional($tubel->pegawai)->nomor_induk
                ?? optional($tubel->pegawai)->nip_baru
                ?? optional($tubel->pegawai)->nip
                ?? 'umum';

            if (!empty($tubel->file_sk_path) && Storage::disk('public')->exists($tubel->file_sk_path)) {
                Storage::disk('public')->delete($tubel->file_sk_path);
            }

            $storedPath = $request->file('file_sk_tubel')->store("efile/{$nipFolder}/tugas_belajar", 'public');

            if (Schema::hasColumn('riwayat_tugas_belajar', 'file_sk_path')) {
                $updateData['file_sk_path'] = $storedPath;
            } elseif (Schema::hasColumn('riwayat_tugas_belajar', 'file_sk_tubel_path')) {
                $updateData['file_sk_tubel_path'] = $storedPath;
            }
        }

        $tubel->update($updateData);

        return back()->with('success', 'Nomor SK Tugas Belajar (BKPSDM / Sekda) & scan dokumen berhasil dicatat.');
    }

    public function pencantumanGelar(Request $request, $id)
    {
        $tubel = RiwayatTugasBelajar::with('pegawai')->findOrFail($id);

        $validated = $request->validate([
            'tanggal_lulus_aktual'  => 'required|date',
            'nomor_ijazah'          => 'required|string|max:100',
            'tanggal_ijazah'        => 'required|date',
            'nomor_pertek_pg_bkn'   => 'nullable|string|max:100',
            'tanggal_pertek_pg_bkn' => 'nullable|date',
            'gelar_depan_baru'      => 'nullable|string|max:30',
            'gelar_belakang_baru'   => 'nullable|string|max:50',
            'klaim_ak_25_jf'        => 'nullable|boolean',
        ]);

        $this->tubelService->prosesLulusDanPencantumanGelar($tubel, $validated);

        return back()->with('success', 'Data kelulusan & Pencantuman Gelar berhasil diproses.');
    }

    public function cetakSk($id)
    {
        $tubel = RiwayatTugasBelajar::with(['pegawai.jabatanAktif', 'pegawai.unitKerjaAktif', 'riwayatPangkat'])
            ->findOrFail($id);

        $approvalDokumen = Schema::hasTable('approval_dokumen')
            ? ApprovalDokumen::with(['finalSigner', 'steps.approver'])
                ->where('modul', 'TUGAS_BELAJAR')
                ->where('referensi_id', $tubel->id)
                ->latest()
                ->first()
            : null;

        $pejabatKaban = Schema::hasTable('pejabat_struktural_bkd')
            ? PejabatStrukturalBkd::with('pegawai')->where('kode_posisi', 'KEPALA_BADAN')->first()
            : null;

        return view('pengembangan.tugas_belajar.cetak_sk', compact('tubel', 'approvalDokumen', 'pejabatKaban'));
    }
}