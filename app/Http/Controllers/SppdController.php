<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSppdRequest;
use App\Models\Pegawai;
use App\Models\SuratTugasSppd;
use App\Services\SppdService;
use Illuminate\Http\Request;

class SppdController extends Controller
{
    protected SppdService $sppdService;

    public function __construct(SppdService $sppdService)
    {
        $this->sppdService = $sppdService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        $query = SuratTugasSppd::with(['peserta.pegawai.jabatanAktif', 'peserta.pegawai.unitKerjaAktif'])
            ->accessibleBy($user)
            ->orderByDesc('tgl_berangkat')
            ->orderByDesc('id');

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_st', 'ILIKE', "%{$q}%")
                    ->orWhere('nomor_sppd', 'ILIKE', "%{$q}%")
                    ->orWhere('lokasi_tujuan', 'ILIKE', "%{$q}%")
                    ->orWhere('maksud_perjalanan', 'ILIKE', "%{$q}%")
                    ->orWhereHas('pegawais', function ($pq) use ($q) {
                        $pq->where('nama_lengkap', 'ILIKE', "%{$q}%")
                           ->orWhere('nomor_induk', 'ILIKE', "%{$q}%");
                    });
            });
        }

        if ($request->filled('kategori_tujuan')) {
            $query->where('kategori_tujuan', $request->kategori_tujuan);
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tgl_berangkat', (int) $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tgl_berangkat', (int) $request->tahun);
        }

        $sppdList = $query->paginate(12)->withQueryString();

        // Ringkasan KPI cepat (berbasis akses RBAC)
        $baseStats = SuratTugasSppd::accessibleBy($user);
        $stats = [
            'total'       => (clone $baseStats)->count(),
            'luar_daerah' => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_LUAR_DAERAH)->count(),
            'dalam_kota'  => (clone $baseStats)->where('kategori_tujuan', SuratTugasSppd::KATEGORI_DALAM_KOTA)->count(),
            'sedang_jalan'=> (clone $baseStats)
                ->whereDate('tgl_berangkat', '<=', now()->toDateString())
                ->whereDate('tgl_kembali', '>=', now()->toDateString())
                ->count(),
        ];

        return view('sppd.index', compact('sppdList', 'stats'));
    }

    public function create()
    {
        $this->authorizeOperator();

        $pegawaiList = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('sppd.create', compact('pegawaiList'));
    }

    public function store(StoreSppdRequest $request)
    {
        $sppd = $this->sppdService->createSppd(
            $request->validated(),
            $request->input('peserta', []),
            $request->file('file_st'),
            auth()->id(),
            $request->ip()
        );

        return redirect()
            ->route('sppd.show', $sppd->id)
            ->with('success', 'Surat Tugas & SPPD berhasil diterbitkan dan disinkronkan ke rekap presensi.');
    }

    public function show(SuratTugasSppd $sppd)
    {
        $this->authorizeView($sppd);
        $sppd->load(['peserta.pegawai.jabatanAktif', 'peserta.pegawai.unitKerjaAktif']);

        return view('sppd.show', compact('sppd'));
    }

    public function edit(SuratTugasSppd $sppd)
    {
        $this->authorizeOperator();
        $sppd->load('peserta');

        $pegawaiList = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('sppd.edit', compact('sppd', 'pegawaiList'));
    }

    public function update(StoreSppdRequest $request, SuratTugasSppd $sppd)
    {
        $this->sppdService->updateSppd(
            $sppd,
            $request->validated(),
            $request->input('peserta', []),
            $request->file('file_st'),
            auth()->id(),
            $request->ip()
        );

        return redirect()
            ->route('sppd.show', $sppd->id)
            ->with('success', 'Data Surat Tugas & SPPD berhasil diperbarui.');
    }

    public function destroy(Request $request, SuratTugasSppd $sppd)
    {
        $this->authorizeOperator();

        $this->sppdService->deleteSppd($sppd, auth()->id(), $request->ip());

        return redirect()
            ->route('sppd.index')
            ->with('success', 'Data Surat Tugas & SPPD berhasil dihapus.');
    }

    public function cetakSpt(SuratTugasSppd $sppd)
    {
        $this->authorizeView($sppd);
        $sppd->load(['peserta.pegawai.jabatanAktif', 'peserta.pegawai.unitKerjaAktif']);

        return view('sppd.cetak-spt', compact('sppd'));
    }

    protected function authorizeOperator(): void
    {
        $role = optional(auth()->user()->role)->nama_role;
        abort_unless(in_array($role, ['SuperAdmin', 'Operator_Kepegawaian'], true), 403);
    }

    protected function authorizeView(SuratTugasSppd $sppd): void
    {
        $exists = SuratTugasSppd::accessibleBy(auth()->user())
            ->where('id', $sppd->id)
            ->exists();
        abort_unless($exists, 403);
    }
}