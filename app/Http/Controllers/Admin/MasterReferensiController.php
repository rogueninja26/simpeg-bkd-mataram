<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MasterReferensiRequest;
use App\Models\MasterGolongan;
use App\Models\MasterJabatan;
use App\Models\MasterPolaKerja;
use App\Models\MasterUnitKerja;
use App\Traits\Auditable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterReferensiController extends Controller
{
    use Auditable;

    private function resolveModel(string $tab): array
    {
        switch ($tab) {
            case 'unit_kerja':
                return [MasterUnitKerja::class, 'master_unit_kerja'];
            case 'golongan':
                return [MasterGolongan::class, 'master_golongan'];
            case 'pola_kerja':
                return [MasterPolaKerja::class, 'master_pola_kerja'];
            case 'jabatan':
            default:
                return [MasterJabatan::class, 'master_jabatan'];
        }
    }

    public function index(Request $request)
    {
        $activeTab = $request->get('tab', 'jabatan');

        $jabatanList   = MasterJabatan::orderByDesc('kelas_jabatan')->orderBy('nama_jabatan')->get();
        $unitKerjaList = MasterUnitKerja::with('parent')->orderBy('kode_unit')->get();
        $golonganList  = MasterGolongan::orderBy('kategori_asn')->orderBy('id')->get();
        $polaKerjaList = MasterPolaKerja::orderBy('id')->get();

        return view('admin.master.index', compact(
            'activeTab',
            'jabatanList',
            'unitKerjaList',
            'golonganList',
            'polaKerjaList'
        ));
    }

    public function store(MasterReferensiRequest $request)
    {
        $tab = $request->input('tab', 'jabatan');
        [$modelClass, $tableName] = $this->resolveModel($tab);
        $data = $request->validated();

        DB::transaction(function () use ($modelClass, $tableName, $data) {
            $record = $modelClass::create($data);
            $this->catatAudit('CREATE', $tableName, (int) $record->id, null, $record->toArray());
        });

        return redirect()->route('admin.master.index', ['tab' => $tab])
            ->with('success', 'Data master referensi berhasil ditambahkan.');
    }

    public function update(MasterReferensiRequest $request, $id)
    {
        $tab = $request->input('tab', 'jabatan');
        [$modelClass, $tableName] = $this->resolveModel($tab);
        $record = $modelClass::findOrFail($id);
        $dataLama = $record->toArray();
        $data = $request->validated();

        DB::transaction(function () use ($record, $tableName, $data, $dataLama) {
            $record->update($data);
            $this->catatAudit('UPDATE', $tableName, (int) $record->id, $dataLama, $record->fresh()->toArray());
        });

        return redirect()->route('admin.master.index', ['tab' => $tab])
            ->with('success', 'Data master referensi berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $tab = $request->input('tab', 'jabatan');
        [$modelClass, $tableName] = $this->resolveModel($tab);
        $record = $modelClass::findOrFail($id);
        $dataLama = $record->toArray();

        try {
            DB::transaction(function () use ($record, $tableName, $id, $dataLama) {
                $record->delete();
                $this->catatAudit('DELETE', $tableName, (int) $id, $dataLama, null);
            });

            return redirect()->route('admin.master.index', ['tab' => $tab])
                ->with('success', 'Data referensi berhasil dihapus.');
        } catch (QueryException $e) {
            // Kode 23503 adalah kode SQLSTATE resmi PostgreSQL untuk Foreign Key Violation
            if ((string) $e->getCode() === '23503') {
                return redirect()->route('admin.master.index', ['tab' => $tab])
                    ->with('error', 'Data referensi tidak dapat dihapus karena masih digunakan oleh data pegawai atau riwayat.');
            }

            return redirect()->route('admin.master.index', ['tab' => $tab])
                ->with('error', 'Gagal menghapus data pada database: ' . $e->getMessage());
        } catch (\Throwable $e) {
            return redirect()->route('admin.master.index', ['tab' => $tab])
                ->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}