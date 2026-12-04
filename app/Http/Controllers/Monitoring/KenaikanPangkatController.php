<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPangkat;
use App\Models\Pegawai;
use App\Models\MasterGolongan;
use App\Models\HariLibur;
use App\Services\HariKerjaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KenaikanPangkatController extends Controller
{
    protected HariKerjaService $hariKerjaService;

    public function __construct(HariKerjaService $hariKerjaService)
    {
        $this->hariKerjaService = $hariKerjaService;
    }

    public function index(Request $request)
    {
        $query = RiwayatPangkat::with(['pegawai', 'golongan']);

        if ((Auth::user()->role->nama_role ?? '') === 'Pegawai') {
            $query->where('pegawai_id', Auth::user()->pegawai->id ?? 0);
        }

        if ($request->get('filter') === 'proyeksi') {
            $query->mendekatiProyeksi(90);
        }

        $pangkatList  = $query->orderBy('proyeksi_kp_berikutnya', 'asc')->paginate(15);

        $pegawaiList = Pegawai::where('status_kepegawaian', 'PNS')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap', 'asc')
            ->get(['id', 'nomor_induk', 'nama_lengkap']);

        $golonganList = MasterGolongan::orderBy('id')->get();

        // Ambil daftar hari libur aktif (tahun ini s/d +6 tahun) untuk kalkulasi +4 tahun di JS
        $tahunSekarang = now()->year;
        $daftarHariLibur = HariLibur::getDaftarTanggalAktif($tahunSekarang, $tahunSekarang + 6);

        return view('monitoring.kp.index', compact('pangkatList', 'pegawaiList', 'golonganList', 'daftarHariLibur'));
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
            'golongan_id' => 'required|exists:master_golongan,id',
            'nomor_sk'    => 'required|string|max:100',
            'tgl_sk'      => 'required|date',
            'tmt_pangkat' => 'required|date',
            'file_sk'     => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // Hitung otomatis +4 tahun dari TMT Pangkat dan geser ke hari kerja aktif jika jatuh di hari libur/akhir pekan
        $proyeksi = $this->hariKerjaService->hitungProyeksiTanggal($validated['tmt_pangkat'], 4);
        $validated['proyeksi_kp_berikutnya'] = $proyeksi['tanggal_hari_kerja']->format('Y-m-d');

        DB::transaction(function () use ($request, $validated) {
            if ($request->hasFile('file_sk')) {
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_pangkat', 'public');
            }

            RiwayatPangkat::where('pegawai_id', $validated['pegawai_id'])->update(['is_aktif' => false]);
            $validated['is_aktif'] = true;

            $record = RiwayatPangkat::create($validated);

            $this->logAudit('INSERT', 'riwayat_pangkat', $record->id, null, $record->toArray());
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $record = RiwayatPangkat::findOrFail($id);
        $oldData = $record->toArray();

        $validated = $request->validate([
            'golongan_id' => 'required|exists:master_golongan,id',
            'nomor_sk'    => 'required|string|max:100',
            'tgl_sk'      => 'required|date',
            'tmt_pangkat' => 'required|date',
            'file_sk'     => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // Hitung ulang otomatis +4 tahun dan geser ke hari kerja aktif jika jatuh di hari libur/akhir pekan
        $proyeksi = $this->hariKerjaService->hitungProyeksiTanggal($validated['tmt_pangkat'], 4);
        $validated['proyeksi_kp_berikutnya'] = $proyeksi['tanggal_hari_kerja']->format('Y-m-d');

        DB::transaction(function () use ($request, $record, $validated, $oldData) {
            if ($request->hasFile('file_sk')) {
                if ($record->file_sk_path) {
                    Storage::disk('public')->delete($record->file_sk_path);
                }
                $validated['file_sk_path'] = $request->file('file_sk')->store('efile/sk_pangkat', 'public');
            }

            $record->update($validated);

            $this->logAudit('UPDATE', 'riwayat_pangkat', $record->id, $oldData, $record->fresh()->toArray());
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $record = RiwayatPangkat::findOrFail($id);
        $oldData = $record->toArray();

        DB::transaction(function () use ($record, $oldData) {
            if ($record->file_sk_path) {
                Storage::disk('public')->delete($record->file_sk_path);
            }
            $record->delete();

            if ($oldData['is_aktif']) {
                $latest = RiwayatPangkat::where('pegawai_id', $oldData['pegawai_id'])
                    ->orderBy('tmt_pangkat', 'desc')
                    ->first();
                if ($latest) {
                    $latest->update(['is_aktif' => true]);
                }
            }

            $this->logAudit('DELETE', 'riwayat_pangkat', $oldData['id'], $oldData, null);
        });

        return redirect()->route('monitoring.kp.index')->with('success', 'Riwayat Kenaikan Pangkat berhasil dihapus.');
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