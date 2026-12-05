<?php

namespace App\Http\Controllers;

use App\Models\MasterUnitKerja;
use App\Models\Pegawai;
use App\Models\PejabatStrukturalBkd;
use App\Models\RiwayatPelatihanJp;
use App\Services\PelatihanJpService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PelatihanJpController extends Controller
{
    protected $jpService;

    public function __construct(PelatihanJpService $jpService)
    {
        $this->jpService = $jpService;
    }

    public function index(Request $request)
    {
        $tahun = (int) ($request->get('tahun') ?: date('Y'));
        $tab = $request->get('tab', 'logbook'); // 'logbook' atau 'rekap-ip-asn'

        // 1. Query Logbook Sertifikat Pelatihan
        $query = RiwayatPelatihanJp::with(['pegawai.unitKerjaAktif', 'pegawai.jabatanAktif'])
            ->where('tahun_pelatihan', $tahun)
            ->orderByDesc('tanggal_selesai');

        if ($request->filled('status_verifikasi')) {
            $query->where('status_verifikasi', $request->status_verifikasi);
        }

        if ($request->filled('kategori_ip_asn')) {
            $query->where('kategori_ip_asn', $request->kategori_ip_asn);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_kegiatan', 'ilike', "%{$search}%")
                    ->orWhere('penyelenggara', 'ilike', "%{$search}%")
                    ->orWhere('nomor_sertifikat', 'ilike', "%{$search}%")
                    ->orWhereHas('pegawai', function ($p) use ($search) {
                        $p->where('nama_lengkap', 'ilike', "%{$search}%")
                          ->orWhere('nip_baru', 'ilike', "%{$search}%")
                          ->orWhere('nomor_induk', 'ilike', "%{$search}%")
                          ->orWhere('nip', 'ilike', "%{$search}%");
                    });
            });
        }

        $daftarPelatihan = $query->paginate(15)->withQueryString();

        // 2. Rekap Pemenuhan 20 JP & Skor Kompetensi IP ASN per Pegawai
        $rekapPegawai = $this->jpService->getRekapUnitKerja($tahun);
        $totalPegawai = $rekapPegawai->count();
        $pegawaiMemenuhi20Jp = $rekapPegawai->filter(function ($p) {
            return $p->analisa_jp['terpenuhi'];
        })->count();

        $statistik = [
            'tahun'               => $tahun,
            'total_sertifikat'    => RiwayatPelatihanJp::where('tahun_pelatihan', $tahun)->count(),
            'menunggu_verifikasi' => RiwayatPelatihanJp::where('tahun_pelatihan', $tahun)->where('status_verifikasi', 'MENUNGGU')->count(),
            'total_jp_sah'        => RiwayatPelatihanJp::where('tahun_pelatihan', $tahun)->where('status_verifikasi', 'TERVERIFIKASI')->sum('jumlah_jp'),
            'pegawai_terpenuhi'   => $pegawaiMemenuhi20Jp,
            'total_pegawai'       => $totalPegawai,
            'persen_kepatuhan'    => $totalPegawai > 0 ? round(($pegawaiMemenuhi20Jp / $totalPegawai) * 100, 1) : 0,
            'rata_skor_ip_asn'    => $totalPegawai > 0 ? round($rekapPegawai->avg('analisa_jp.skor_kompetensi_ip_asn'), 2) : 0,
        ];

        $pegawaiList = Pegawai::orderBy('nama_lengkap')->get();

        return view('pengembangan.pelatihan_jp.index', compact(
            'daftarPelatihan',
            'rekapPegawai',
            'statistik',
            'pegawaiList',
            'tahun',
            'tab'
        ));
    }

    public function cetakNominatif(Request $request)
    {
        $tahun = (int) ($request->get('tahun') ?: date('Y'));
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->unit_kerja_id : null;

        $rekapPegawai = $this->jpService->getRekapUnitKerja($tahun, $unitKerjaId);
        $unitKerja = ($unitKerjaId && Schema::hasTable('master_unit_kerja'))
            ? MasterUnitKerja::find($unitKerjaId)
            : null;

        $pejabatKaban = Schema::hasTable('pejabat_struktural_bkd')
            ? PejabatStrukturalBkd::with('pegawai')->where('kode_posisi', 'KEPALA_BADAN')->first()
            : null;

        $pejabatKasubag = Schema::hasTable('pejabat_struktural_bkd')
            ? PejabatStrukturalBkd::with('pegawai')->where('kode_posisi', 'KASUBAG_UMPEG')->first()
            : null;

        return view('pengembangan.pelatihan_jp.cetak_nominatif', compact(
            'rekapPegawai',
            'tahun',
            'unitKerja',
            'pejabatKaban',
            'pejabatKasubag'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id'          => 'required|exists:pegawai,id',
            'kategori_ip_asn'     => 'required|in:DIKLAT_STRUKTURAL,DIKLAT_FUNGSIONAL,DIKLAT_TEKNIS_20JP,SEMINAR_WORKSHOP',
            'bentuk_pengembangan' => 'required|in:KLASIKAL_DIKLAT,WORKSHOP_BIMTEK,SEMINAR_WEBINAR,ELEARNING_MOOC,COACHING_MENTORING,MAGANG_PATOK_BANDING',
            'nama_kegiatan'       => 'required|string|max:220',
            'penyelenggara'       => 'required|string|max:180',
            'tanggal_mulai'       => 'required|date',
            'tanggal_selesai'     => 'required|date|after_or_equal:tanggal_mulai',
            'jumlah_jp'           => 'required|numeric|min:0.5|max:500',
            'nomor_sertifikat'    => 'required|string|max:120',
            'tanggal_sertifikat'  => 'nullable|date',
            'file_sertifikat'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $filePath = null;
        if ($request->hasFile('file_sertifikat')) {
            $filePath = $request->file('file_sertifikat')->store('sertifikat-jp/' . date('Y'), 'public');
        }

        $tahunPelatihan = Carbon::parse($validated['tanggal_selesai'])->year;
        $role = Auth::user()->role->nama_role ?? '';
        $autoVerify = in_array($role, ['SuperAdmin', 'Operator_Kepegawaian']);

        RiwayatPelatihanJp::create([
            'pegawai_id'           => $validated['pegawai_id'],
            'tahun_pelatihan'      => $tahunPelatihan,
            'kategori_ip_asn'      => $validated['kategori_ip_asn'],
            'bentuk_pengembangan'  => $validated['bentuk_pengembangan'],
            'nama_kegiatan'        => $validated['nama_kegiatan'],
            'penyelenggara'        => $validated['penyelenggara'],
            'tanggal_mulai'        => $validated['tanggal_mulai'],
            'tanggal_selesai'      => $validated['tanggal_selesai'],
            'jumlah_jp'            => $validated['jumlah_jp'],
            'nomor_sertifikat'     => $validated['nomor_sertifikat'],
            'tanggal_sertifikat'   => $validated['tanggal_sertifikat'] ?? $validated['tanggal_selesai'],
            'file_sertifikat_path' => $filePath,
            'status_verifikasi'    => $autoVerify ? 'TERVERIFIKASI' : 'MENUNGGU',
            'verified_by'          => $autoVerify ? Auth::id() : null,
            'verified_at'          => $autoVerify ? now() : null,
            'created_by'           => Auth::id(),
        ]);

        return back()->with('success', 'Riwayat pelatihan & klaim JP berhasil ditambahkan.');
    }

    public function verifikasi(Request $request, $id)
    {
        $pelatihan = RiwayatPelatihanJp::findOrFail($id);

        $validated = $request->validate([
            'status_verifikasi'  => 'required|in:TERVERIFIKASI,DITOLAK',
            'catatan_verifikasi' => 'nullable|string|max:500',
        ]);

        $pelatihan->update([
            'status_verifikasi'  => $validated['status_verifikasi'],
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            'verified_by'        => Auth::id(),
            'verified_at'        => now(),
        ]);

        return back()->with('success', 'Status verifikasi sertifikat JP berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pelatihan = RiwayatPelatihanJp::findOrFail($id);
        if ($pelatihan->file_sertifikat_path) {
            Storage::disk('public')->delete($pelatihan->file_sertifikat_path);
        }
        $pelatihan->delete();

        return back()->with('success', 'Data pelatihan JP berhasil dihapus.');
    }
}