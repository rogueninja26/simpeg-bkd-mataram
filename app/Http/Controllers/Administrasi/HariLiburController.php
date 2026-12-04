<?php

namespace App\Http\Controllers\Administrasi;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Services\HariKerjaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HariLiburController extends Controller
{
    protected HariKerjaService $hariKerjaService;

    public function __construct(HariKerjaService $hariKerjaService)
    {
        $this->hariKerjaService = $hariKerjaService;
    }

    /**
     * Menampilkan daftar hari libur beserta filter tahun dan jenis.
     */
    public function index(Request $request)
    {
        $tahunAktif = (int) $request->input('tahun', now()->year);
        $jenisFilter = $request->input('jenis');

        $query = HariLibur::rentangTahun($tahunAktif, $tahunAktif)
            ->orderBy('tanggal', 'asc');

        if ($jenisFilter && in_array($jenisFilter, [
            HariLibur::JENIS_NASIONAL,
            HariLibur::JENIS_CUTI_BERSAMA,
            HariLibur::JENIS_LOKAL_DAERAH,
        ], true)) {
            $query->where('jenis', $jenisFilter);
        }

        $daftarLibur = $query->get();

        // Daftar pilihan tahun (tahun lalu s/d +5 tahun ke depan untuk proyeksi KGB/KP)
        $tahunSekarang = now()->year;
        $pilihanTahun = range($tahunSekarang - 1, $tahunSekarang + 5);

        return view('administrasi.hari-libur.index', compact(
            'daftarLibur',
            'tahunAktif',
            'jenisFilter',
            'pilihanTahun'
        ));
    }

    /**
     * Memicu sinkronisasi hari libur nasional dari API publik ke database lokal.
     */
    public function sync(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2040'],
        ]);

        $tahun = (int) $validated['tahun'];
        $hasil = $this->hariKerjaService->syncLiburNasional($tahun);

        if ($hasil['success']) {
            return redirect()
                ->route('administrasi.hari-libur.index', ['tahun' => $tahun])
                ->with('success', $hasil['message']);
        }

        return redirect()
            ->route('administrasi.hari-libur.index', ['tahun' => $tahun])
            ->with('error', $hasil['message']);
    }

    /**
     * Menyimpan hari libur baru (input manual operator/superadmin).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal'    => ['required', 'date', 'unique:hari_libur,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis'      => [
                'required',
                Rule::in([
                    HariLibur::JENIS_NASIONAL,
                    HariLibur::JENIS_CUTI_BERSAMA,
                    HariLibur::JENIS_LOKAL_DAERAH,
                ]),
            ],
            'is_aktif'   => ['nullable', 'boolean'],
        ], [
            'tanggal.unique' => 'Tanggal tersebut sudah terdaftar di kalender hari libur.',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);

        HariLibur::create([
            'tanggal'    => $tanggal->toDateString(),
            'keterangan' => trim($validated['keterangan']),
            'jenis'      => $validated['jenis'],
            'sumber'     => HariLibur::SUMBER_MANUAL,
            'is_aktif'   => $request->boolean('is_aktif', true),
        ]);

        $this->hariKerjaService->clearCacheTahun((int) $tanggal->year);

        return redirect()
            ->route('administrasi.hari-libur.index', ['tahun' => $tanggal->year])
            ->with('success', 'Hari libur baru berhasil ditambahkan ke kalender kerja.');
    }

    /**
     * Memperbarui data hari libur yang sudah ada.
     * Menandai sumber menjadi MANUAL agar tidak tertimpa saat sync ulang.
     */
    public function update(Request $request, HariLibur $hariLibur)
    {
        $validated = $request->validate([
            'tanggal'    => [
                'required',
                'date',
                Rule::unique('hari_libur', 'tanggal')->ignore($hariLibur->id),
            ],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis'      => [
                'required',
                Rule::in([
                    HariLibur::JENIS_NASIONAL,
                    HariLibur::JENIS_CUTI_BERSAMA,
                    HariLibur::JENIS_LOKAL_DAERAH,
                ]),
            ],
            'is_aktif'   => ['nullable', 'boolean'],
        ], [
            'tanggal.unique' => 'Tanggal tersebut sudah digunakan oleh jadwal libur lain.',
        ]);

        $tahunLama = (int) $hariLibur->tanggal->year;
        $tanggalBaru = Carbon::parse($validated['tanggal']);

        $hariLibur->update([
            'tanggal'    => $tanggalBaru->toDateString(),
            'keterangan' => trim($validated['keterangan']),
            'jenis'      => $validated['jenis'],
            'sumber'     => HariLibur::SUMBER_MANUAL,
            'is_aktif'   => $request->boolean('is_aktif', false),
        ]);

        $this->hariKerjaService->clearCacheTahun($tahunLama);
        $this->hariKerjaService->clearCacheTahun((int) $tanggalBaru->year);

        return redirect()
            ->route('administrasi.hari-libur.index', ['tahun' => $tanggalBaru->year])
            ->with('success', 'Data hari libur berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif/nonaktif hari libur secara cepat (sakelar).
     */
    public function toggleAktif(HariLibur $hariLibur)
    {
        $hariLibur->update([
            'is_aktif' => !$hariLibur->is_aktif,
            'sumber'   => HariLibur::SUMBER_MANUAL,
        ]);

        $this->hariKerjaService->clearCacheTahun((int) $hariLibur->tanggal->year);

        $statusTeks = $hariLibur->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->back()
            ->with('success', "Jadwal libur \"{$hariLibur->keterangan}\" berhasil {$statusTeks}.");
    }

    /**
     * Menghapus permanen data hari libur.
     */
    public function destroy(HariLibur $hariLibur)
    {
        $tahun = (int) $hariLibur->tanggal->year;
        $keterangan = $hariLibur->keterangan;

        $hariLibur->delete();

        $this->hariKerjaService->clearCacheTahun($tahun);

        return redirect()
            ->route('administrasi.hari-libur.index', ['tahun' => $tahun])
            ->with('success', "Hari libur \"{$keterangan}\" berhasil dihapus.");
    }
}