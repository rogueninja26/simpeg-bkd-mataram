<?php

namespace App\Http\Controllers;

use App\Models\MasterUnitKerja;
use App\Models\Pegawai;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\SettingApprovalGlobal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KonfigurasiApprovalController extends Controller
{
    public function index(Request $request)
    {
        $unitFilter = $request->input('unit_kerja_id');
        $search = $request->input('q');

        // Ambil pengaturan global pejabat kunci
        $settingGlobal = null;
        if (class_exists(SettingApprovalGlobal::class) && Schema::hasTable('setting_approval_global')) {
            $settingGlobal = SettingApprovalGlobal::first();
        } elseif (Schema::hasTable('setting_approval_globals')) {
            $settingGlobal = DB::table('setting_approval_globals')->first();
        }

        // Daftar semua pegawai aktif untuk pilihan dropdown
        $daftarPegawaiAll = Pegawai::with(['jabatanAktif', 'unitKerjaAktif'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        // Daftar pegawai pada tabel pemetaan beserta relasi hierarkiAtasan
        $pegawaiQuery = Pegawai::with(['jabatanAktif', 'unitKerjaAktif', 'hierarkiAtasan'])
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap');

        if ($unitFilter) {
            $pegawaiQuery->where('unit_kerja_aktif_id', $unitFilter);
        }

        if ($search) {
            $pegawaiQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'ILIKE', "%{$search}%");
                foreach (['nomor_induk', 'nip', 'nip_baru', 'nip_lama'] as $colNip) {
                    if (Schema::hasColumn('pegawai', $colNip)) {
                        $q->orWhere($colNip, 'ILIKE', "%{$search}%");
                    }
                }
            });
        }

        $pegawaiList = $pegawaiQuery->paginate(25)->withQueryString();

        // Petakan nilai tersimpan dari relasi hierarkiAtasan ke atribut virtual agar view langsung terbaca
        $pegawaiList->getCollection()->transform(function ($peg) {
            $hierarki = $peg->hierarkiAtasan;
            $peg->atasan_langsung_id = $hierarki->atasan_langsung_id ?? ($peg->atasan_langsung_id ?? null);
            $peg->atasan_lanjutan_id = $hierarki->atasan_lanjutan_id ?? ($peg->atasan_lanjutan_id ?? null);
            return $peg;
        });

        $orderUnit = Schema::hasColumn('master_unit_kerja', 'kode_unit') ? 'kode_unit' : 'nama_unit';
        $unitKerjaList = MasterUnitKerja::orderBy($orderUnit)->get();

        return view('administrasi.konfigurasi_approval', compact(
            'settingGlobal',
            'daftarPegawaiAll',
            'pegawaiList',
            'unitKerjaList',
            'unitFilter',
            'search'
        ));
    }

    public function updatePejabatKunci(Request $request)
    {
        $validated = $request->validate([
            'kepala_badan_pegawai_id' => ['nullable', 'exists:pegawai,id'],
            'sekretaris_pegawai_id'   => ['nullable', 'exists:pegawai,id'],
        ]);

        if (class_exists(SettingApprovalGlobal::class) && Schema::hasTable('setting_approval_global')) {
            $setting = SettingApprovalGlobal::firstOrNew([]);
            $setting->kepala_badan_pegawai_id = $validated['kepala_badan_pegawai_id'] ?? null;
            $setting->sekretaris_pegawai_id   = $validated['sekretaris_pegawai_id'] ?? null;
            $setting->save();
        } else {
            $table = Schema::hasTable('setting_approval_global') ? 'setting_approval_global' : 'setting_approval_globals';
            $existing = DB::table($table)->first();
            $payload = [
                'kepala_badan_pegawai_id' => $validated['kepala_badan_pegawai_id'] ?? null,
                'sekretaris_pegawai_id'   => $validated['sekretaris_pegawai_id'] ?? null,
                'updated_at'              => now(),
            ];
            if ($existing) {
                DB::table($table)->where('id', $existing->id)->update($payload);
            } else {
                $payload['created_at'] = now();
                DB::table($table)->insert($payload);
            }
        }

        return back()->with('success', 'Konfigurasi Pejabat Kunci (Kepala Badan & Sekretaris) berhasil diperbarui.');
    }

    public function simpanHierarkiPegawai(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id'          => ['required', 'exists:pegawai,id'],
            'atasan_langsung_id'  => ['nullable', 'exists:pegawai,id', 'different:pegawai_id'],
            'atasan_lanjutan_id'  => ['nullable', 'exists:pegawai,id', 'different:pegawai_id'],
        ], [
            'atasan_langsung_id.different' => 'Atasan Langsung tidak boleh sama dengan pegawai yang bersangkutan.',
            'atasan_lanjutan_id.different' => 'Atasan Lanjutan tidak boleh sama dengan pegawai yang bersangkutan.',
        ]);

        $pegawai = Pegawai::findOrFail($validated['pegawai_id']);

        PegawaiHierarkiAtasan::updateOrCreate(
            ['pegawai_id' => $pegawai->id],
            [
                'atasan_langsung_id' => $validated['atasan_langsung_id'] ?? null,
                'atasan_lanjutan_id' => $validated['atasan_lanjutan_id'] ?? null,
            ]
        );

        return back()->with('success', "Hierarki atasan untuk {$pegawai->nama_lengkap} berhasil disimpan.");
    }

    public function simpanHierarkiMassal(Request $request)
    {
        $validated = $request->validate([
            'unit_kerja_id'        => ['required', 'exists:master_unit_kerja,id'],
            'filter_jenis_jabatan' => ['nullable', 'in:semua,Fungsional,Pelaksana_NonASN'],
            'atasan_langsung_id'   => ['nullable', 'exists:pegawai,id'],
            'atasan_lanjutan_id'   => ['nullable', 'exists:pegawai,id'],
            'mode_timpa'           => ['required', 'in:semua_unit,hanya_kosong,terpilih'],
            'pegawai_ids'          => ['nullable', 'array'],
            'pegawai_ids.*'        => ['exists:pegawai,id'],
        ]);

        $jenisJabatanFilter = $validated['filter_jenis_jabatan'] ?? 'semua';

        // Jika khusus jabatan fungsional, Eselon IV dikosongkan (auto-skip langsung ke Eselon III)
        $eselon4Id = $jenisJabatanFilter === 'Fungsional'
            ? null
            : ($validated['atasan_langsung_id'] ?? null);
        $eselon3Id = $validated['atasan_lanjutan_id'] ?? null;

        if ($jenisJabatanFilter === 'Fungsional' && empty($eselon3Id)) {
            return back()->with('error', 'Untuk kelompok Jabatan Fungsional, wajib memilih Atasan Lanjutan (Eselon III / Kabid / Sekretaris).');
        }

        if (empty($eselon4Id) && empty($eselon3Id)) {
            return back()->with('error', 'Pilih minimal satu pejabat atasan (Atasan Langsung Eselon IV atau Atasan Lanjutan Eselon III) untuk diterapkan secara massal.');
        }

        $unitKerja = MasterUnitKerja::findOrFail($validated['unit_kerja_id']);
        $excludeIds = array_filter([$eselon4Id, $eselon3Id]);

        $query = Pegawai::with('hierarkiAtasan')
            ->where('is_aktif', true)
            ->where('unit_kerja_aktif_id', $unitKerja->id)
            ->when(!empty($excludeIds), fn($q) => $q->whereNotIn('id', $excludeIds));

        if ($jenisJabatanFilter !== 'semua') {
            $query->whereHas('jabatanAktif', function ($q) use ($jenisJabatanFilter) {
                if ($jenisJabatanFilter === 'Fungsional') {
                    $q->where('jenis_jabatan', 'Fungsional');
                } else {
                    $q->whereIn('jenis_jabatan', ['Pelaksana', 'Non-ASN', 'Non_ASN', 'Kontrak']);
                }
            });
        }

        if ($validated['mode_timpa'] === 'terpilih') {
            $selectedIds = $validated['pegawai_ids'] ?? [];
            if (empty($selectedIds)) {
                return back()->with('error', 'Centang minimal satu pegawai pada tabel di bawah jika memilih mode "Hanya Pegawai yang Dicentang".');
            }
            $query->whereIn('id', $selectedIds);
        }

        $targetPegawai = $query->get();

        if ($targetPegawai->isEmpty()) {
            return back()->with('error', "Tidak ada pegawai yang sesuai filter pada {$unitKerja->nama_unit}.");
        }

        $updatedCount = 0;

        DB::transaction(function () use ($targetPegawai, $eselon4Id, $eselon3Id, $jenisJabatanFilter, $validated, &$updatedCount) {
            foreach ($targetPegawai as $staf) {
                $existing = $staf->hierarkiAtasan;
                $currentEselon4 = $existing->atasan_langsung_id ?? null;
                $currentEselon3 = $existing->atasan_lanjutan_id ?? null;

                $newEselon4 = $currentEselon4;
                $newEselon3 = $currentEselon3;
                $changed = false;

                if ($jenisJabatanFilter === 'Fungsional') {
                    if ($currentEselon4 !== null) {
                        $newEselon4 = null;
                        $changed = true;
                    }
                } elseif ($eselon4Id && ($validated['mode_timpa'] !== 'hanya_kosong' || empty($currentEselon4))) {
                    $newEselon4 = $eselon4Id;
                    $changed = true;
                }

                if ($eselon3Id && ($validated['mode_timpa'] !== 'hanya_kosong' || empty($currentEselon3))) {
                    $newEselon3 = $eselon3Id;
                    $changed = true;
                }

                if ($changed) {
                    PegawaiHierarkiAtasan::updateOrCreate(
                        ['pegawai_id' => $staf->id],
                        [
                            'atasan_langsung_id' => $newEselon4,
                            'atasan_lanjutan_id' => $newEselon3,
                        ]
                    );
                    $updatedCount++;
                }
            }
        });

        if ($updatedCount === 0) {
            return back()->with('error', "Tidak ada perubahan yang diterapkan (seluruh pegawai target pada {$unitKerja->nama_unit} sudah sesuai).");
        }

        return redirect()
            ->route('administrasi.konfigurasi-approval.index', ['unit_kerja_id' => $unitKerja->id])
            ->with('success', "Berhasil menetapkan hierarki atasan secara massal untuk {$updatedCount} pegawai pada {$unitKerja->nama_unit}.");
    }
}