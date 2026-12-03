<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\PejabatStrukturalBkd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class KonfigurasiApprovalController extends Controller
{
    public function index(Request $request)
    {
        $defaultPejabat = [
            'KEPALA_BADAN'  => ['nama' => 'Kepala Badan Keuangan Daerah', 'nomenklatur' => 'Kepala Badan Keuangan Daerah Kota Mataram'],
            'SEKRETARIS'    => ['nama' => 'Sekretaris Badan', 'nomenklatur' => 'Sekretaris Badan Keuangan Daerah Kota Mataram'],
            'KASUBAG_UMPEG' => ['nama' => 'Kasubag Umum & Kepegawaian', 'nomenklatur' => 'Kepala Sub Bagian Umum dan Kepegawaian'],
        ];

        foreach ($defaultPejabat as $kode => $info) {
            PejabatStrukturalBkd::firstOrCreate(
                ['kode_posisi' => $kode],
                ['nama_posisi' => $info['nama'], 'nomenklatur_ttd' => $info['nomenklatur']]
            );
        }

        // Deteksi otomatis nama kolom nama di tabel pegawai (nama_lengkap atau nama)
        $kolomNama = Schema::hasColumn('pegawai', 'nama_lengkap') ? 'nama_lengkap' : 'nama';

        $pejabatKunci = PejabatStrukturalBkd::with('pegawai')->orderBy('id')->get();
        $daftarPegawai = Pegawai::orderBy($kolomNama)->get();

        $query = Pegawai::with(['hierarkiAtasan.atasanEselon4', 'hierarkiAtasan.atasanEselon3'])
            ->orderBy($kolomNama);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s, $kolomNama) {
                $q->where($kolomNama, 'ilike', "%{$s}%")
                  ->orWhere('nip', 'ilike', "%{$s}%");
            });
        }

        $pegawaiList = $query->paginate(20)->withQueryString();

        return view('administrasi.konfigurasi_approval', compact('pejabatKunci', 'daftarPegawai', 'pegawaiList'));
    }

    public function updatePejabatKunci(Request $request)
    {
        $request->validate([
            'pejabat'                   => 'required|array',
            'pejabat.*.id'              => 'required|exists:pejabat_struktural_bkd,id',
            'pejabat.*.pegawai_id'      => 'nullable|exists:pegawai,id',
            'pejabat.*.nomenklatur_ttd' => 'required|string|max:255',
        ]);

        foreach ($request->pejabat as $item) {
            PejabatStrukturalBkd::where('id', $item['id'])->update([
                'pegawai_id'      => $item['pegawai_id'] ?: null,
                'nomenklatur_ttd' => $item['nomenklatur_ttd'],
            ]);
        }

        return back()->with('success', 'Konfigurasi pejabat struktural utama BKD berhasil disimpan.');
    }

    public function simpanHierarkiPegawai(Request $request)
    {
        $request->validate([
            'pegawai_id'         => 'required|exists:pegawai,id',
            'kategori_jabatan'   => 'required|in:STRUKTURAL_PELAKSANA,FUNGSIONAL',
            'atasan_eselon_4_id' => 'nullable|exists:pegawai,id',
            'atasan_eselon_3_id' => 'nullable|exists:pegawai,id',
        ]);

        PegawaiHierarkiAtasan::updateOrCreate(
            ['pegawai_id' => $request->pegawai_id],
            [
                'kategori_jabatan'   => $request->kategori_jabatan,
                'atasan_eselon_4_id' => $request->kategori_jabatan === 'FUNGSIONAL' ? null : ($request->atasan_eselon_4_id ?: null),
                'atasan_eselon_3_id' => $request->atasan_eselon_3_id ?: null,
                'updated_by'         => auth()->id(),
            ]
        );

        return back()->with('success', 'Hierarki atasan pegawai berhasil diperbarui.');
    }
}