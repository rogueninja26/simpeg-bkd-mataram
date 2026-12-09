<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRekapPenghasilanRequest;
use App\Models\ApprovalDokumen;
use App\Models\AuditLog;
use App\Models\MasterUnitKerja;
use App\Models\Pegawai;
use App\Models\RekapPenghasilanBulanan;
use App\Services\ApprovalRoutingService;
use App\Services\PenghasilanService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenghasilanController extends Controller
{
    protected PenghasilanService $penghasilanService;

    public function __construct(PenghasilanService $penghasilanService)
    {
        $this->penghasilanService = $penghasilanService;
    }

    /**
     * Daftar Rekap TPP & Honorarium Bulanan (Admin/Operator/Pimpinan)
     */
    public function index(Request $request)
    {
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $jenis = $request->input('jenis_pembayaran');
        $status = $request->input('status_pencairan');
        $unitId = $request->input('unit_kerja_id');
        $search = $request->input('q');

        $query = RekapPenghasilanBulanan::with([
            'pegawai.jabatanAktif',
            'pegawai.unitKerjaAktif',
        ])
            ->where('bulan', $bulan)
            ->where('tahun', $tahun);

        if ($jenis) {
            $query->where('jenis_pembayaran', $jenis);
        }

        if ($status) {
            $query->where('status_pencairan', $status);
        }

        if ($unitId) {
            $query->whereHas('pegawai', function ($q) use ($unitId) {
                $q->where('unit_kerja_aktif_id', $unitId);
            });
        }

        if ($search) {
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('nama_lengkap', 'ILIKE', "%{$search}%")
                  ->orWhere('nomor_induk', 'ILIKE', "%{$search}%");
            });
        }

        $rekapList = $query->orderBy('id', 'asc')->paginate(20)->withQueryString();

        // Ringkasan KPI periode aktif (mengikuti filter bidang jika dipilih)
        $summaryQuery = RekapPenghasilanBulanan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->when($unitId, function ($q) use ($unitId) {
                $q->whereHas('pegawai', fn($pq) => $pq->where('unit_kerja_aktif_id', $unitId));
            });

        $kpi = [
            'total_pegawai' => (clone $summaryQuery)->count(),
            'total_pagu' => (clone $summaryQuery)->sum('pagu_dasar'),
            'total_potongan' => (clone $summaryQuery)->sum('potongan_absensi') + (clone $summaryQuery)->sum('potongan_pajak_pph21'),
            'total_bersih' => (clone $summaryQuery)->sum('nominal_bersih_cair'),
            'count_draft' => (clone $summaryQuery)->where('status_pencairan', 'Draft')->count(),
            'count_verif' => (clone $summaryQuery)->where('status_pencairan', 'Diverifikasi_Kepegawaian')->count(),
            'count_siap' => (clone $summaryQuery)->where('status_pencairan', 'Siap_Bayar_Bendahara')->count(),
            'count_cair' => (clone $summaryQuery)->where('status_pencairan', 'Cair')->count(),
        ];

        $unitKerjaList = MasterUnitKerja::orderBy('nama_unit')->get();

        $namaBulanPeriode = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$bulan] ?? (string) $bulan;

        // Status tiket approval REKAP_TPP per Bidang untuk periode bulan & tahun aktif
        $approvalPerBidang = ApprovalDokumen::with(['finalSigner', 'steps.approver'])
            ->where('modul', 'REKAP_TPP')
            ->where('referensi_tabel', 'master_unit_kerja')
            ->where('judul_dokumen', 'ILIKE', "%{$namaBulanPeriode} {$tahun}%")
            ->latest()
            ->get()
            ->unique('referensi_id')
            ->keyBy('referensi_id');

        return view('penghasilan.index', compact(
            'rekapList',
            'bulan',
            'tahun',
            'jenis',
            'status',
            'unitId',
            'search',
            'kpi',
            'unitKerjaList',
            'approvalPerBidang'
        ));
    }

    /**
     * Halaman Riwayat Slip TPP / Honorarium Pribadi untuk Role Pegawai
     */
    public function slipSaya(Request $request)
    {
        $user = Auth::user();
        $pegawai = $user->pegawai;

        abort_if(!$pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $tahun = (int) $request->input('tahun', date('Y'));

        $riwayatSlip = RekapPenghasilanBulanan::where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->orderBy('bulan', 'desc')
            ->get();

        return view('penghasilan.slip_saya', compact('pegawai', 'riwayatSlip', 'tahun'));
    }

    /**
     * Detail Rincian + Jejak Audit JSONB per Record
     */
    public function show(RekapPenghasilanBulanan $rekap)
    {
        $user = Auth::user();
        $role = $user->role->nama_role;

        if ($role === 'Pegawai') {
            abort_if(!$user->pegawai || $user->pegawai->id !== $rekap->pegawai_id, 403);
        }

        $rekap->load([
            'pegawai.jabatanAktif',
            'pegawai.unitKerjaAktif',
            'pegawai.riwayatPangkat' => function ($q) {
                $q->where('is_aktif', true)->with('golongan');
            },
            'pegawai.riwayatKontrak' => function ($q) {
                $q->where('is_aktif', true)->with('golonganPppk');
            },
        ]);

        $auditLogs = AuditLog::with('user')
            ->where('nama_tabel', 'rekap_penghasilan_bulanan')
            ->where('record_id', $rekap->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('penghasilan.show', compact('rekap', 'auditLogs'));
    }

    /**
     * Generate / Sinkronisasi Massal dari Master Jabatan, Kontrak Kerja & Rekap Presensi
     */
    public function generate(Request $request)
    {
        $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $bulan = (int) $request->input('bulan');
        $tahun = (int) $request->input('tahun');

        try {
            $hasil = $this->penghasilanService->generateBulanan($bulan, $tahun);

            return redirect()
                ->route('penghasilan.index', ['bulan' => $bulan, 'tahun' => $tahun])
                ->with('success', "Sinkronisasi selesai: {$hasil['created']} data baru dibuat, {$hasil['updated']} draft diperbarui, {$hasil['skipped']} data terkunci dilewati.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal melakukan generate penghasilan: ' . $e->getMessage());
        }
    }

    /**
     * Simpan penyesuaian skor kinerja / pajak PPh 21
     */
    public function update(UpdateRekapPenghasilanRequest $request, RekapPenghasilanBulanan $rekap)
    {
        try {
            $this->penghasilanService->updateKomponen($rekap, $request->validated());

            return redirect()
                ->route('penghasilan.show', $rekap->id)
                ->with('success', 'Komponen perhitungan penghasilan berhasil diperbarui dan dicatat dalam audit log.');
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Ajukan Rekap TPP per Bidang ke Pusat Approval (Paraf Kasubag -> Kabid -> Sekretaris/Kaban)
     */
    public function ajukanApprovalBidang(Request $request, ApprovalRoutingService $routingService)
    {
        $role = Auth::user()->role->nama_role ?? '';
        abort_unless(in_array($role, ['SuperAdmin', 'Operator_Kepegawaian'], true), 403);

        $validated = $request->validate([
            'bulan'         => ['required', 'integer', 'between:1,12'],
            'tahun'         => ['required', 'integer', 'min:2020', 'max:2100'],
            'unit_kerja_id' => ['required', 'exists:master_unit_kerja,id'],
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];
        $unitId = (int) $validated['unit_kerja_id'];
        $unitKerja = MasterUnitKerja::findOrFail($unitId);

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$bulan] ?? (string) $bulan;

        // Cegah pengajuan ganda jika tiket bidang pada periode ini masih aktif atau sudah disetujui
        $existingTiket = ApprovalDokumen::where('modul', 'REKAP_TPP')
            ->where('referensi_tabel', 'master_unit_kerja')
            ->where('referensi_id', $unitId)
            ->where('judul_dokumen', 'ILIKE', "%{$namaBulan} {$tahun}%")
            ->whereIn('status', ['MENUNGGU', 'DIPROSES', 'DISETUJUI'])
            ->first();

        if ($existingTiket) {
            return back()->with('error', "Rekap TPP {$unitKerja->nama_unit} periode {$bulan}/{$tahun} sudah memiliki tiket approval ({$existingTiket->nomor_tiket} - {$existingTiket->status}).");
        }

        // Ambil daftar rekap bidang tersebut
        $recordsBidang = RekapPenghasilanBulanan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->whereHas('pegawai', fn($q) => $q->where('unit_kerja_aktif_id', $unitId))
            ->get();

        if ($recordsBidang->isEmpty()) {
            return back()->with('error', "Belum ada data Rekap TPP untuk {$unitKerja->nama_unit} pada periode {$bulan}/{$tahun}. Silakan klik Generate terlebih dahulu.");
        }

        // Pastikan tidak ada baris yang masih berstatus Draft (harus sudah Diverifikasi_Kepegawaian)
        $masihDraft = $recordsBidang->where('status_pencairan', 'Draft')->count();
        if ($masihDraft > 0) {
            return back()->with('error', "Masih terdapat {$masihDraft} pegawai berstatus Draft pada {$unitKerja->nama_unit}. Ubah status menjadi Diverifikasi Kepegawaian terlebih dahulu.");
        }

        // Tentukan perwakilan pemohon dari unit kerja tersebut untuk pencarian hierarki struktural bidang
        $perwakilanPegawai = Pegawai::where('unit_kerja_aktif_id', $unitId)
            ->where('is_aktif', true)
            ->orderByRaw("CASE WHEN jabatan_aktif_id IS NOT NULL THEN 0 ELSE 1 END")
            ->first();

        $pemohonId = $perwakilanPegawai->id ?? (Auth::user()->pegawai_id ?? Pegawai::value('id'));

        $totalPegawai = $recordsBidang->count();
        $totalBersih = number_format((float) $recordsBidang->sum('nominal_bersih_cair'), 0, ',', '.');

        $tiket = $routingService->initiateApproval([
            'modul'              => 'REKAP_TPP',
            'referensi_tabel'    => 'master_unit_kerja',
            'referensi_id'       => $unitId,
            'judul_dokumen'      => "Rekap TPP {$unitKerja->nama_unit} - {$namaBulan} {$tahun} ({$totalPegawai} Pegawai • Rp {$totalBersih})",
            'pemohon_pegawai_id' => $pemohonId,
        ]);

        return redirect()
            ->route('penghasilan.index', ['bulan' => $bulan, 'tahun' => $tahun, 'unit_kerja_id' => $unitId])
            ->with('success', "Rekap TPP {$unitKerja->nama_unit} periode {$namaBulan} {$tahun} berhasil dikirim ke Pusat Approval (Tiket: {$tiket->nomor_tiket}).");
    }

    /**
     * Transisi status pencairan satuan
     */
    public function ubahStatus(Request $request, RekapPenghasilanBulanan $rekap)
    {
        $request->validate([
            'status_pencairan' => ['required', 'in:Draft,Diverifikasi_Kepegawaian,Siap_Bayar_Bendahara,Cair'],
            'catatan_proses' => ['nullable', 'string', 'max:255'],
        ]);

        $role = Auth::user()->role->nama_role;
        $targetStatus = $request->input('status_pencairan');

        if (in_array($targetStatus, ['Diverifikasi_Kepegawaian', 'Draft'], true)
            && !in_array($role, ['SuperAdmin', 'Operator_Kepegawaian'], true)) {
            abort(403, 'Hanya Operator Kepegawaian atau SuperAdmin yang dapat melakukan verifikasi kepegawaian.');
        }

        if (in_array($targetStatus, ['Siap_Bayar_Bendahara', 'Cair'], true)
            && !in_array($role, ['SuperAdmin', 'Pimpinan', 'Operator_Kepegawaian'], true)) {
            abort(403, 'Anda tidak memiliki otoritas untuk menyetujui pembayaran atau pencairan.');
        }

        try {
            $this->penghasilanService->ubahStatusPencairan(
                $rekap,
                $targetStatus,
                $request->input('catatan_proses')
            );

            return back()->with('success', "Status pencairan berhasil diperbarui menjadi {$targetStatus}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Transisi status pencairan massal satu periode bulan/tahun
     */
    public function ubahStatusMassal(Request $request)
    {
        $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer'],
            'status_asal' => ['required', 'in:Draft,Diverifikasi_Kepegawaian,Siap_Bayar_Bendahara'],
            'status_tujuan' => ['required', 'in:Diverifikasi_Kepegawaian,Siap_Bayar_Bendahara,Cair'],
        ]);

        try {
            $jumlah = $this->penghasilanService->ubahStatusMassal(
                (int) $request->bulan,
                (int) $request->tahun,
                $request->status_asal,
                $request->status_tujuan
            );

            return back()->with('success', "Berhasil memproses {$jumlah} data dari {$request->status_asal} ke {$request->status_tujuan}.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cetak Daftar Nominatif Pembayaran TPP & Honorarium (Print-ready PDF/Browser + Info QR TTE)
     */
    public function cetakNominatif(Request $request)
    {
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $jenis = $request->input('jenis_pembayaran');
        $unitId = $request->input('unit_kerja_id');

        $query = RekapPenghasilanBulanan::with([
            'pegawai.jabatanAktif',
            'pegawai.unitKerjaAktif',
            'pegawai.riwayatPangkat' => function ($q) {
                $q->where('is_aktif', true)->with('golongan');
            },
        ])
            ->where('bulan', $bulan)
            ->where('tahun', $tahun);

        if ($jenis) {
            $query->where('jenis_pembayaran', $jenis);
        }

        if ($unitId) {
            $query->whereHas('pegawai', fn($q) => $q->where('unit_kerja_aktif_id', $unitId));
        }

        $dataNominatif = $query->orderBy('id', 'asc')->get();

        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$bulan] ?? (string) $bulan;

        $approvalDokumen = null;
        if ($unitId) {
            $approvalDokumen = ApprovalDokumen::with(['finalSigner', 'steps.approver'])
                ->where('modul', 'REKAP_TPP')
                ->where('referensi_tabel', 'master_unit_kerja')
                ->where('referensi_id', $unitId)
                ->where('judul_dokumen', 'ILIKE', "%{$namaBulan} {$tahun}%")
                ->latest()
                ->first();
        }

        return view('penghasilan.cetak_nominatif', compact(
            'dataNominatif',
            'bulan',
            'tahun',
            'jenis',
            'unitId',
            'approvalDokumen'
        ));
    }
}