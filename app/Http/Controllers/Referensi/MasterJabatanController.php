<?php

namespace App\Http\Controllers\Referensi;

use App\Http\Controllers\Controller;
use App\Models\MasterJabatan;
use Illuminate\Http\Request;

class MasterJabatanController extends Controller
{
    private function getKonfigurasiJenis(string $slug): array
    {
        $map = [
            'struktural' => [
                'enum' => 'Struktural',
                'judul' => 'Jabatan Struktural',
                'subjudul' => 'Jabatan Pimpinan Tinggi (JPT), Administrator, dan Pengawas yang memimpin unit kerja.',
                'fields' => ['kode_jabatan_bkn', 'nama_jabatan', 'eselon', 'kelas_jabatan', 'kebutuhan_abk', 'is_aktif'],
                'rules' => [
                    'kode_jabatan_bkn' => 'nullable|string|max:30',
                    'nama_jabatan' => 'required|string|max:150',
                    'eselon' => 'required|in:II.a,II.b,III.a,III.b,IV.a,IV.b',
                    'kelas_jabatan' => 'required|integer|min:8|max:15',
                    'kebutuhan_abk' => 'required|integer|min:0|max:9999',
                ],
            ],
            'fungsional' => [
                'enum' => 'Fungsional',
                'judul' => 'Jabatan Fungsional',
                'subjudul' => 'Jabatan teknis berdasarkan keahlian dan keterampilan tertentu sesuai jenjang karier BKN.',
                'fields' => ['kode_jabatan_bkn', 'nama_jabatan', 'rumpun_jabatan', 'instansi_pembina', 'jenjang_fungsional', 'kelas_jabatan', 'kebutuhan_abk', 'is_aktif'],
                'rules' => [
                    'kode_jabatan_bkn' => 'nullable|string|max:30',
                    'nama_jabatan' => 'required|string|max:150',
                    'rumpun_jabatan' => 'required|string|max:100',
                    'instansi_pembina' => 'required|string|max:150',
                    'jenjang_fungsional' => 'required|in:Pemula,Terampil,Mahir,Penyelia,Ahli_Pertama,Ahli_Muda,Ahli_Madya,Ahli_Utama',
                    'kelas_jabatan' => 'required|integer|min:5|max:14',
                    'kebutuhan_abk' => 'required|integer|min:0|max:9999',
                ],
            ],
            'pelaksana' => [
                'enum' => 'Pelaksana',
                'judul' => 'Jabatan Pelaksana',
                'subjudul' => 'Jabatan administrasi dan operasional teknis sesuai nomenklatur KemenPAN-RB.',
                'fields' => ['kode_jabatan_bkn', 'nama_jabatan', 'kelompok_pelaksana', 'kualifikasi_pendidikan_min', 'kelas_jabatan', 'kebutuhan_abk', 'is_aktif'],
                'rules' => [
                    'kode_jabatan_bkn' => 'nullable|string|max:30',
                    'nama_jabatan' => 'required|string|max:150',
                    'kelompok_pelaksana' => 'required|in:Klerek,Operator,Teknisi',
                    'kualifikasi_pendidikan_min' => 'required|in:SD,SMP,SMA_SMK,D3,D4_S1,S2,S3',
                    'kelas_jabatan' => 'required|integer|min:1|max:7',
                    'kebutuhan_abk' => 'required|integer|min:0|max:9999',
                ],
            ],
            'non-asn' => [
                'enum' => 'Non_ASN',
                'judul' => 'Jabatan Non-ASN',
                'subjudul' => 'Posisi penugasan bagi Tenaga Kontrak (SPK) dan PPPK Paruh Waktu beserta standar honorariumnya.',
                'fields' => ['nama_jabatan', 'kualifikasi_pendidikan_min', 'pagu_tpp_dasar', 'kebutuhan_abk', 'is_aktif'],
                'rules' => [
                    'nama_jabatan' => 'required|string|max:150',
                    'kualifikasi_pendidikan_min' => 'required|in:SD,SMP,SMA_SMK,D3,D4_S1,S2,S3',
                    'pagu_tpp_dasar' => 'required|numeric|min:0',
                    'kebutuhan_abk' => 'required|integer|min:0|max:9999',
                ],
            ],
        ];

        abort_unless(isset($map[$slug]), 404);
        return $map[$slug];
    }

    public function index(Request $request, string $jenis)
    {
        $config = $this->getKonfigurasiJenis($jenis);

        $query = MasterJabatan::where('jenis_jabatan', $config['enum']);

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_jabatan', 'ILIKE', "%{$q}%")
                    ->orWhere('kode_jabatan_bkn', 'ILIKE', "%{$q}%")
                    ->orWhere('rumpun_jabatan', 'ILIKE', "%{$q}%")
                    ->orWhere('instansi_pembina', 'ILIKE', "%{$q}%");
            });
        }

        $items = $query->orderByDesc('is_aktif')
            ->orderByDesc('kelas_jabatan')
            ->orderBy('nama_jabatan')
            ->get();

        return view('referensi.jabatan.index', [
            'slug' => $jenis,
            'config' => $config,
            'items' => $items,
        ]);
    }

    public function store(Request $request, string $jenis)
    {
        $config = $this->getKonfigurasiJenis($jenis);
        $validated = $request->validate($config['rules']);
        $validated['jenis_jabatan'] = $config['enum'];
        $validated['kebutuhan_abk'] = isset($validated['kebutuhan_abk']) ? (int) $validated['kebutuhan_abk'] : 0;
        $validated['is_aktif'] = $request->boolean('is_aktif', true);

        MasterJabatan::create($validated);

        return redirect()->route('referensi.jabatan.index', $jenis)
            ->with('success', "Data {$config['judul']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $jenis, int $id)
    {
        $config = $this->getKonfigurasiJenis($jenis);
        $jabatan = MasterJabatan::where('jenis_jabatan', $config['enum'])->findOrFail($id);

        $validated = $request->validate($config['rules']);
        if (isset($validated['kebutuhan_abk'])) {
            $validated['kebutuhan_abk'] = (int) $validated['kebutuhan_abk'];
        }
        $validated['is_aktif'] = $request->boolean('is_aktif', false);

        $jabatan->update($validated);

        return redirect()->route('referensi.jabatan.index', $jenis)
            ->with('success', "Data {$config['judul']} berhasil diperbarui.");
    }

    public function destroy(string $jenis, int $id)
    {
        $config = $this->getKonfigurasiJenis($jenis);
        $jabatan = MasterJabatan::where('jenis_jabatan', $config['enum'])->findOrFail($id);

        // Cegah hapus jika sudah dipakai pegawai atau riwayat jabatan
        $dipakai = \DB::table('pegawai')->where('jabatan_aktif_id', $id)->exists()
            || \DB::table('riwayat_jabatan')->where('jabatan_id', $id)->exists();

        if ($dipakai) {
            $jabatan->update(['is_aktif' => false]);
            return back()->with('warning', 'Jabatan sedang digunakan pada data pegawai, status diubah menjadi Non-Aktif.');
        }

        $jabatan->delete();
        return back()->with('success', "Data {$config['judul']} berhasil dihapus.");
    }
}