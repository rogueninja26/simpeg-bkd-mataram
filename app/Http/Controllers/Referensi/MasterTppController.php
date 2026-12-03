<?php

namespace App\Http\Controllers\Referensi;

use App\Http\Controllers\Controller;
use App\Models\MasterTppKelas;
use App\Models\MasterTppKomponen;
use App\Models\MasterTppPotongan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterTppController extends Controller
{
    // =========================================================================
    // 2.1 PAGU TPP PER KELAS JABATAN
    // =========================================================================
    public function indexKelas(Request $request)
    {
        $tahunAktif = (int) $request->input('tahun', date('Y'));
        $kategoriFilter = $request->input('kategori', '');

        $daftarTahun = MasterTppKelas::select('tahun_berlaku')
            ->distinct()
            ->orderByDesc('tahun_berlaku')
            ->pluck('tahun_berlaku');

        if ($daftarTahun->isEmpty()) {
            $daftarTahun = collect([(int) date('Y')]);
        }

        $query = MasterTppKelas::where('tahun_berlaku', $tahunAktif);
        if (in_array($kategoriFilter, ['PNS', 'PPPK'])) {
            $query->where('kategori_asn', $kategoriFilter);
        }

        $items = $query->orderByDesc('kelas_jabatan')
            ->orderBy('kategori_asn')
            ->get();

        return view('referensi.tpp.kelas', compact('items', 'tahunAktif', 'kategoriFilter', 'daftarTahun'));
    }

    public function storeKelas(Request $request)
    {
        $validated = $request->validate([
            'kelas_jabatan'     => 'required|integer|min:1|max:15',
            'kategori_asn'      => 'required|in:PNS,PPPK',
            'pagu_tpp_maksimal' => 'required|numeric|min:0',
            'dasar_hukum'       => 'nullable|string|max:150',
            'tahun_berlaku'     => 'required|integer|min:2020|max:2099',
        ]);

        $duplikat = MasterTppKelas::where('kelas_jabatan', $validated['kelas_jabatan'])
            ->where('kategori_asn', $validated['kategori_asn'])
            ->where('tahun_berlaku', $validated['tahun_berlaku'])
            ->exists();

        if ($duplikat) {
            return back()->withErrors(['kelas_jabatan' => "Pagu untuk Kelas {$validated['kelas_jabatan']} ({$validated['kategori_asn']}) Tahun {$validated['tahun_berlaku']} sudah terdaftar."]);
        }

        $validated['is_aktif'] = $request->boolean('is_aktif', true);
        MasterTppKelas::create($validated);

        return redirect()->route('referensi.tpp.kelas.index', ['tahun' => $validated['tahun_berlaku']])
            ->with('success', 'Pagu TPP kelas jabatan berhasil ditambahkan.');
    }

    public function updateKelas(Request $request, int $id)
    {
        $item = MasterTppKelas::findOrFail($id);

        $validated = $request->validate([
            'kelas_jabatan'     => 'required|integer|min:1|max:15',
            'kategori_asn'      => 'required|in:PNS,PPPK',
            'pagu_tpp_maksimal' => 'required|numeric|min:0',
            'dasar_hukum'       => 'nullable|string|max:150',
            'tahun_berlaku'     => 'required|integer|min:2020|max:2099',
        ]);

        $duplikat = MasterTppKelas::where('kelas_jabatan', $validated['kelas_jabatan'])
            ->where('kategori_asn', $validated['kategori_asn'])
            ->where('tahun_berlaku', $validated['tahun_berlaku'])
            ->where('id', '!=', $id)
            ->exists();

        if ($duplikat) {
            return back()->withErrors(['kelas_jabatan' => 'Kombinasi Kelas, Kategori ASN, dan Tahun tersebut sudah ada.']);
        }

        $validated['is_aktif'] = $request->boolean('is_aktif', false);
        $item->update($validated);

        return redirect()->route('referensi.tpp.kelas.index', ['tahun' => $validated['tahun_berlaku']])
            ->with('success', 'Pagu TPP kelas jabatan berhasil diperbarui.');
    }

    public function destroyKelas(int $id)
    {
        MasterTppKelas::findOrFail($id)->delete();
        return back()->with('success', 'Data pagu TPP kelas berhasil dihapus.');
    }

    public function salinTahunKelas(Request $request)
    {
        $request->validate([
            'tahun_sumber' => 'required|integer',
            'tahun_target' => 'required|integer|different:tahun_sumber',
            'dasar_hukum'  => 'nullable|string|max:150',
        ]);

        $sumber = MasterTppKelas::where('tahun_berlaku', $request->tahun_sumber)->get();
        if ($sumber->isEmpty()) {
            return back()->with('error', "Tidak ditemukan data pagu pada tahun sumber {$request->tahun_sumber}.");
        }

        $tersalin = 0;
        foreach ($sumber as $row) {
            $sudahAda = MasterTppKelas::where('kelas_jabatan', $row->kelas_jabatan)
                ->where('kategori_asn', $row->kategori_asn)
                ->where('tahun_berlaku', $request->tahun_target)
                ->exists();

            if (!$sudahAda) {
                MasterTppKelas::create([
                    'kelas_jabatan'     => $row->kelas_jabatan,
                    'kategori_asn'      => $row->kategori_asn,
                    'pagu_tpp_maksimal' => $row->pagu_tpp_maksimal,
                    'dasar_hukum'       => $request->dasar_hukum ?: $row->dasar_hukum,
                    'tahun_berlaku'     => $request->tahun_target,
                    'is_aktif'          => $row->is_aktif,
                ]);
                $tersalin++;
            }
        }

        return redirect()->route('referensi.tpp.kelas.index', ['tahun' => $request->tahun_target])
            ->with('success', "{$tersalin} data pagu TPP berhasil disalin ke tahun {$request->tahun_target}.");
    }

    // =========================================================================
    // 2.2 KOMPONEN DAN PERSENTASE TPP
    // =========================================================================
    public function indexKomponen()
    {
        $items = MasterTppKomponen::orderByDesc('is_aktif')->orderBy('id')->get();
        $totalBobotAktif = (float) MasterTppKomponen::where('is_aktif', true)->sum('persentase_bobot');

        return view('referensi.tpp.komponen', compact('items', 'totalBobotAktif'));
    }

    public function storeKomponen(Request $request)
    {
        $validated = $request->validate([
            'kode_komponen'    => 'required|string|max:30|unique:master_tpp_komponen,kode_komponen',
            'nama_komponen'    => 'required|string|max:100',
            'persentase_bobot' => 'required|numeric|min:0.01|max:100',
            'basis_penilaian'  => 'required|in:Presensi_Disiplin,SKP_Kinerja,Kombinasi',
            'keterangan'       => 'nullable|string',
        ]);

        $validated['kode_komponen'] = strtoupper(str_replace(' ', '_', $validated['kode_komponen']));
        $validated['is_aktif'] = $request->boolean('is_aktif', true);

        MasterTppKomponen::create($validated);

        return redirect()->route('referensi.tpp.komponen.index')
            ->with('success', 'Komponen TPP berhasil ditambahkan.');
    }

    public function updateKomponen(Request $request, int $id)
    {
        $item = MasterTppKomponen::findOrFail($id);

        $validated = $request->validate([
            'kode_komponen'    => ['required', 'string', 'max:30', Rule::unique('master_tpp_komponen', 'kode_komponen')->ignore($id)],
            'nama_komponen'    => 'required|string|max:100',
            'persentase_bobot' => 'required|numeric|min:0.01|max:100',
            'basis_penilaian'  => 'required|in:Presensi_Disiplin,SKP_Kinerja,Kombinasi',
            'keterangan'       => 'nullable|string',
        ]);

        $validated['kode_komponen'] = strtoupper(str_replace(' ', '_', $validated['kode_komponen']));
        $validated['is_aktif'] = $request->boolean('is_aktif', false);

        $item->update($validated);

        return redirect()->route('referensi.tpp.komponen.index')
            ->with('success', 'Komponen TPP berhasil diperbarui.');
    }

    public function destroyKomponen(int $id)
    {
        MasterTppKomponen::findOrFail($id)->delete();
        return back()->with('success', 'Komponen TPP berhasil dihapus.');
    }

    // =========================================================================
    // 2.3 KETENTUAN POTONGAN TPP
    // =========================================================================
    public function indexPotongan(Request $request)
    {
        $kategori = $request->input('kategori', '');
        $query = MasterTppPotongan::query();

        if ($kategori !== '') {
            $query->where('kategori_pelanggaran', $kategori);
        }

        $items = $query->orderByDesc('is_aktif')
            ->orderBy('kategori_pelanggaran')
            ->orderBy('batas_bawah_menit')
            ->get();

        return view('referensi.tpp.potongan', compact('items', 'kategori'));
    }

    public function storePotongan(Request $request)
    {
        $validated = $request->validate([
            'kategori_pelanggaran' => 'required|in:Terlambat,Pulang_Cepat,Alpa,Hukuman_Disiplin,Lainnya',
            'nama_aturan'          => 'required|string|max:150',
            'batas_bawah_menit'    => 'nullable|integer|min:0',
            'batas_atas_menit'     => 'nullable|integer|gte:batas_bawah_menit',
            'persentase_potongan'  => 'required|numeric|min:0.01|max:100',
            'basis_pengurang'      => 'required|in:Komponen_Disiplin,Total_TPP',
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif', true);
        MasterTppPotongan::create($validated);

        return redirect()->route('referensi.tpp.potongan.index')
            ->with('success', 'Aturan potongan TPP berhasil ditambahkan.');
    }

    public function updatePotongan(Request $request, int $id)
    {
        $item = MasterTppPotongan::findOrFail($id);

        $validated = $request->validate([
            'kategori_pelanggaran' => 'required|in:Terlambat,Pulang_Cepat,Alpa,Hukuman_Disiplin,Lainnya',
            'nama_aturan'          => 'required|string|max:150',
            'batas_bawah_menit'    => 'nullable|integer|min:0',
            'batas_atas_menit'     => 'nullable|integer|gte:batas_bawah_menit',
            'persentase_potongan'  => 'required|numeric|min:0.01|max:100',
            'basis_pengurang'      => 'required|in:Komponen_Disiplin,Total_TPP',
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif', false);
        $item->update($validated);

        return redirect()->route('referensi.tpp.potongan.index')
            ->with('success', 'Aturan potongan TPP berhasil diperbarui.');
    }

    public function destroyPotongan(int $id)
    {
        MasterTppPotongan::findOrFail($id)->delete();
        return back()->with('success', 'Aturan potongan TPP berhasil dihapus.');
    }
}