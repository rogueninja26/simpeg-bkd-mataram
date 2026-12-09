<?php

namespace App\Http\Controllers\Referensi;

use App\Http\Controllers\Controller;
use App\Models\MasterGolongan;
use App\Models\MasterPolaKerja;
use App\Models\MasterUnitKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterOrganisasiController extends Controller
{
    // =========================================================================
    // 3.1 MASTER UNIT KERJA (HIERARKI STRUKTUR ORGANISASI)
    // =========================================================================
    public function indexUnitKerja()
    {
        $allUnits = MasterUnitKerja::with('parent')
            ->orderBy('kode_unit')
            ->get();

        // Susun secara hierarkis untuk tampilan tabel berjenjang
        $flatHierarchy = [];
        $buildTree = function ($parentId, $depth) use (&$buildTree, &$flatHierarchy, $allUnits) {
            foreach ($allUnits->where('parent_id', $parentId) as $unit) {
                $unit->depth = $depth;
                $flatHierarchy[] = $unit;
                $buildTree($unit->id, $depth + 1);
            }
        };
        $buildTree(null, 0);

        // Tangkap jika ada unit yatim (parent_id terputus)
        $mappedIds = collect($flatHierarchy)->pluck('id');
        foreach ($allUnits->whereNotIn('id', $mappedIds) as $orphan) {
            $orphan->depth = 0;
            $flatHierarchy[] = $orphan;
        }

        return view('referensi.organisasi.unit-kerja', [
            'units'    => $flatHierarchy,
            'allUnits' => $allUnits,
        ]);
    }

    public function storeUnitKerja(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:master_unit_kerja,id',
            'kode_unit' => 'required|string|max:20|unique:master_unit_kerja,kode_unit',
            'nama_unit' => 'required|string|max:150',
            'level'     => 'required|in:Badan,Sekretariat,Bidang,Subbag_Subbid',
        ]);

        MasterUnitKerja::create($validated);

        return redirect()->route('referensi.organisasi.unit-kerja.index')
            ->with('success', 'Unit kerja berhasil ditambahkan.');
    }

    public function updateUnitKerja(Request $request, int $id)
    {
        $unit = MasterUnitKerja::findOrFail($id);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:master_unit_kerja,id', Rule::notIn([$id])],
            'kode_unit' => ['required', 'string|max:20', Rule::unique('master_unit_kerja', 'kode_unit')->ignore($id)],
            'nama_unit' => 'required|string|max:150',
            'level'     => 'required|in:Badan,Sekretariat,Bidang,Subbag_Subbid',
        ]);

        $unit->update($validated);

        return redirect()->route('referensi.organisasi.unit-kerja.index')
            ->with('success', 'Unit kerja berhasil diperbarui.');
    }

    public function destroyUnitKerja(int $id)
    {
        $dipakai = DB::table('pegawai')->where('unit_kerja_aktif_id', $id)->exists()
            || DB::table('riwayat_jabatan')->where('unit_kerja_id', $id)->exists()
            || MasterUnitKerja::where('parent_id', $id)->exists();

        if ($dipakai) {
            return back()->with('error', 'Unit kerja tidak dapat dihapus karena masih memiliki sub-unit atau digunakan pada data pegawai.');
        }

        MasterUnitKerja::findOrFail($id)->delete();
        return back()->with('success', 'Unit kerja berhasil dihapus.');
    }

    // =========================================================================
    // 3.2 MASTER GOLONGAN ASN (PNS & PPPK)
    // =========================================================================
    public function indexGolongan(Request $request)
    {
        $kategori = $request->input('kategori', '');
        $query = MasterGolongan::query();

        if (in_array($kategori, ['PNS', 'PPPK'])) {
            $query->where('kategori_asn', $kategori);
        }

        $items = $query
            ->orderBy('kategori_asn')
            ->orderByRaw("
                CASE kode_golongan
                    WHEN 'I/a'   THEN 1
                    WHEN 'I/b'   THEN 2
                    WHEN 'I/c'   THEN 3
                    WHEN 'I/d'   THEN 4
                    WHEN 'II/a'  THEN 5
                    WHEN 'II/b'  THEN 6
                    WHEN 'II/c'  THEN 7
                    WHEN 'II/d'  THEN 8
                    WHEN 'III/a' THEN 9
                    WHEN 'III/b' THEN 10
                    WHEN 'III/c' THEN 11
                    WHEN 'III/d' THEN 12
                    WHEN 'IV/a'  THEN 13
                    WHEN 'IV/b'  THEN 14
                    WHEN 'IV/c'  THEN 15
                    WHEN 'IV/d'  THEN 16
                    WHEN 'IV/e'  THEN 17
                    WHEN 'I'     THEN 101
                    WHEN 'II'    THEN 102
                    WHEN 'III'   THEN 103
                    WHEN 'IV'    THEN 104
                    WHEN 'V'     THEN 105
                    WHEN 'VI'    THEN 106
                    WHEN 'VII'   THEN 107
                    WHEN 'VIII'  THEN 108
                    WHEN 'IX'    THEN 109
                    WHEN 'X'     THEN 110
                    WHEN 'XI'    THEN 111
                    WHEN 'XII'   THEN 112
                    WHEN 'XIII'  THEN 113
                    WHEN 'XIV'   THEN 114
                    WHEN 'XV'    THEN 115
                    WHEN 'XVI'   THEN 116
                    WHEN 'XVII'  THEN 117
                    ELSE 999
                END ASC
            ")
            ->orderBy('kode_golongan', 'asc')
            ->get();

        return view('referensi.organisasi.golongan', compact('items', 'kategori'));
    }

    public function storeGolongan(Request $request)
    {
        $validated = $request->validate([
            'kategori_asn'  => 'required|in:PNS,PPPK',
            'kode_golongan' => 'required|string|max:10',
            'nama_pangkat'  => 'required|string|max:100',
        ]);

        $duplikat = MasterGolongan::where('kategori_asn', $validated['kategori_asn'])
            ->where('kode_golongan', $validated['kode_golongan'])
            ->exists();

        if ($duplikat) {
            return back()->withErrors(['kode_golongan' => "Golongan {$validated['kode_golongan']} untuk {$validated['kategori_asn']} sudah ada."]);
        }

        MasterGolongan::create($validated);

        return redirect()->route('referensi.organisasi.golongan.index')
            ->with('success', 'Data golongan ASN berhasil ditambahkan.');
    }

    public function updateGolongan(Request $request, int $id)
    {
        $item = MasterGolongan::findOrFail($id);

        $validated = $request->validate([
            'kategori_asn'  => 'required|in:PNS,PPPK',
            'kode_golongan' => 'required|string|max:10',
            'nama_pangkat'  => 'required|string|max:100',
        ]);

        $duplikat = MasterGolongan::where('kategori_asn', $validated['kategori_asn'])
            ->where('kode_golongan', $validated['kode_golongan'])
            ->where('id', '!=', $id)
            ->exists();

        if ($duplikat) {
            return back()->withErrors(['kode_golongan' => 'Kombinasi Kategori ASN dan Kode Golongan sudah terdaftar.']);
        }

        $item->update($validated);

        return redirect()->route('referensi.organisasi.golongan.index')
            ->with('success', 'Data golongan ASN berhasil diperbarui.');
    }

    public function destroyGolongan(int $id)
    {
        $dipakai = DB::table('riwayat_pangkat')->where('golongan_id', $id)->exists()
            || DB::table('riwayat_kontrak_kerja')->where('golongan_pppk_id', $id)->exists();

        if ($dipakai) {
            return back()->with('error', 'Golongan tidak dapat dihapus karena sudah tercatat pada riwayat pangkat/kontrak pegawai.');
        }

        MasterGolongan::findOrFail($id)->delete();
        return back()->with('success', 'Data golongan ASN berhasil dihapus.');
    }

    // =========================================================================
    // 3.3 MASTER POLA KERJA & JAM PRESENSI
    // =========================================================================
    public function indexPolaKerja()
    {
        $items = MasterPolaKerja::orderBy('id')->get();
        return view('referensi.organisasi.pola-kerja', compact('items'));
    }

    public function storePolaKerja(Request $request)
    {
        $validated = $request->validate([
            'nama_pola'           => 'required|string|max:100',
            'jam_masuk'           => 'required|date_format:H:i',
            'jam_pulang'          => 'required|date_format:H:i|after:jam_masuk',
            'hari_kerja'          => 'required|array|min:1',
            'hari_kerja.*'        => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'target_jam_mingguan' => 'required|integer|min:1|max:80',
        ]);

        MasterPolaKerja::create([
            'nama_pola'           => $validated['nama_pola'],
            'jam_masuk'           => $validated['jam_masuk'],
            'jam_pulang'          => $validated['jam_pulang'],
            'hari_kerja_json'     => array_values($validated['hari_kerja']),
            'target_jam_mingguan' => $validated['target_jam_mingguan'],
        ]);

        return redirect()->route('referensi.organisasi.pola-kerja.index')
            ->with('success', 'Pola kerja berhasil ditambahkan.');
    }

    public function updatePolaKerja(Request $request, int $id)
    {
        $item = MasterPolaKerja::findOrFail($id);

        $validated = $request->validate([
            'nama_pola'           => 'required|string|max:100',
            'jam_masuk'           => 'required|date_format:H:i',
            'jam_pulang'          => 'required|date_format:H:i|after:jam_masuk',
            'hari_kerja'          => 'required|array|min:1',
            'hari_kerja.*'        => 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'target_jam_mingguan' => 'required|integer|min:1|max:80',
        ]);

        $item->update([
            'nama_pola'           => $validated['nama_pola'],
            'jam_masuk'           => $validated['jam_masuk'],
            'jam_pulang'          => $validated['jam_pulang'],
            'hari_kerja_json'     => array_values($validated['hari_kerja']),
            'target_jam_mingguan' => $validated['target_jam_mingguan'],
        ]);

        return redirect()->route('referensi.organisasi.pola-kerja.index')
            ->with('success', 'Pola kerja berhasil diperbarui.');
    }

    public function destroyPolaKerja(int $id)
    {
        if (DB::table('pegawai')->where('pola_kerja_id', $id)->exists()) {
            return back()->with('error', 'Pola kerja sedang digunakan pada data pegawai.');
        }

        MasterPolaKerja::findOrFail($id)->delete();
        return back()->with('success', 'Pola kerja berhasil dihapus.');
    }
}