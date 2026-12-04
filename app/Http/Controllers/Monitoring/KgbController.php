<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Models\RiwayatKgb;
use App\Models\Pegawai;
use App\Models\HariLibur;
use App\Services\HariKerjaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KgbController extends Controller
{
    protected HariKerjaService $hariKerjaService;

    public function __construct(HariKerjaService $hariKerjaService)
    {
        $this->hariKerjaService = $hariKerjaService;
    }

    public function index(Request $request)
    {
        $query = RiwayatKgb::with('pegawai');

        if ((Auth::user()->role->nama_role ?? '') === 'Pegawai') {
            $query->where('pegawai_id', Auth::user()->pegawai->id ?? 0);
        }

        if ($request->get('filter') === 'jatuh_tempo') {
            $query->jatuhTempo(60);
        }

        $kgbList = $query->orderBy('tmt_kgb_berikutnya', 'asc')->paginate(15);

        $pegawaiList = Pegawai::where('status_kepegawaian', 'PNS')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap', 'asc')
            ->get(['id', 'nomor_induk', 'nama_lengkap']);

        // Ambil daftar hari libur aktif (tahun ini s/d +5 tahun) untuk kalkulasi real-time di JS
        $tahunSekarang = now()->year;
        $daftarHariLibur = HariLibur::getDaftarTanggalAktif($tahunSekarang, $tahunSekarang + 5);

        return view('monitoring.kgb.index', compact('kgbList', 'pegawaiList', 'daftarHariLibur'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pegawai_id' => [
                'required',
                Rule::exists('pegawai', 'id')->where(function ($query) {
                    $query->where('status_kepegawaian', 'PNS')
                          ->whereNull('deleted_at');
                }),
            ],
            'nomor_sk'        => 'required|string|max:100',
            'tgl_sk'          => 'required|date',
            'tmt_kgb'         => 'required|date',
            'gaji_pokok_lama' => 'required|numeric|min:0',
            'gaji_pokok_baru' => 'required|numeric|min:0',
            'mkg_tahun'       => 'required|integer|min:0',
            'mkg_bulan'       => 'required|integer|min:0|max:11',
            'file_sk'         => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // Hitung otomatis +2 tahun dari TMT KGB dan geser ke hari kerja aktif jika jatuh di hari libur/akhir pekan
        $proyeksi = $this->hariKerjaService->hitungProyeksiTanggal($validated['tmt_kgb'], 2);
        $validated['tmt_kgb_berikutnya'] = $proyeksi['tanggal_hari_kerja']->format('Y-m-d');

        DB::transaction(function () use ($request, $validated) {
            if ($request->hasFile('file_sk')) {
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_kgb', 'public');
            }

            RiwayatKgb::where('pegawai_id', $validated['pegawai_id'])->update(['is_aktif' => false]);
            $validated['is_aktif'] = true;

            $record = RiwayatKgb::create($validated);

            $this->logAudit('INSERT', 'riwayat_kgb', $record->id, null, $record->toArray());
        });

        return redirect()->route('monitoring.kgb.index')->with('success', 'Riwayat KGB berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $record = RiwayatKgb::findOrFail($id);
        $oldData = $record->toArray();

        $validated = $request->validate([
            'nomor_sk'        => 'required|string|max:100',
            'tgl_sk'          => 'required|date',
            'tmt_kgb'         => 'required|date',
            'gaji_pokok_lama' => 'required|numeric|min:0',
            'gaji_pokok_baru' => 'required|numeric|min:0',
            'mkg_tahun'       => 'required|integer|min:0',
            'mkg_bulan'       => 'required|integer|min:0|max:11',
            'file_sk'         => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // Hitung ulang otomatis +2 tahun dan geser ke hari kerja aktif jika jatuh di hari libur/akhir pekan
        $proyeksi = $this->hariKerjaService->hitungProyeksiTanggal($validated['tmt_kgb'], 2);
        $validated['tmt_kgb_berikutnya'] = $proyeksi['tanggal_hari_kerja']->format('Y-m-d');

        DB::transaction(function () use ($request, $record, $validated, $oldData) {
            if ($request->hasFile('file_sk')) {
                if ($record->file_sk_path) {
                    Storage::disk('public')->delete($record->file_sk_path);
                }
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_kgb', 'public');
            }

            $record->update($validated);

            $this->logAudit('UPDATE', 'riwayat_kgb', $record->id, $oldData, $record->fresh()->toArray());
        });

        return redirect()->route('monitoring.kgb.index')->with('success', 'Riwayat KGB berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $record = RiwayatKgb::findOrFail($id);
        $oldData = $record->toArray();

        DB::transaction(function () use ($record, $oldData) {
            if ($record->file_sk_path) {
                Storage::disk('public')->delete($record->file_sk_path);
            }
            $record->delete();

            if ($oldData['is_aktif']) {
                $latest = RiwayatKgb::where('pegawai_id', $oldData['pegawai_id'])
                    ->orderBy('tmt_kgb', 'desc')
                    ->first();
                if ($latest) {
                    $latest->update(['is_aktif' => true]);
                }
            }

            $this->logAudit('DELETE', 'riwayat_kgb', $oldData['id'], $oldData, null);
        });

        return redirect()->route('monitoring.kgb.index')->with('success', 'Riwayat KGB berhasil dihapus.');
    }

    private function logAudit(string $action, string $table, $recordId, ?array $old, ?array $new): void
    {
        DB::table('audit_logs')->insert([
            'user_id'        => Auth::id(),
            'aksi'           => $action,
            'nama_tabel'     => $table,
            'record_id'      => $recordId,
            'data_lama_json' => $old ? json_encode($old) : null,
            'data_baru_json' => $new ? json_encode($new) : null,
            'ip_address'     => request()->ip(),
            'created_at'     => now(),
        ]);
    }
}