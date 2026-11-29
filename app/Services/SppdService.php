<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\SuratTugasSppd;
use App\Models\SppdPeserta;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SppdService
{
    /**
     * Validasi bentrok jadwal (SPPD lain & Pengajuan Cuti/Izin aktif) untuk seluruh peserta.
     *
     * @param array $pegawaiIds
     * @param string $tglBerangkat
     * @param string $tglKembali
     * @param int|null $ignoreSppdId
     * @throws ValidationException
     */
    public function validateJadwalPeserta(
        array $pegawaiIds,
        string $tglBerangkat,
        string $tglKembali,
        ?int $ignoreSppdId = null
    ): void {
        $errors = [];

        // 1. Cek bentrok dengan SPPD lain
        $bentrokSppd = SppdPeserta::with(['pegawai', 'sppd'])
            ->whereIn('pegawai_id', $pegawaiIds)
            ->whereHas('sppd', function ($q) use ($tglBerangkat, $tglKembali, $ignoreSppdId) {
                if ($ignoreSppdId) {
                    $q->where('id', '!=', $ignoreSppdId);
                }
                $q->whereDate('tgl_berangkat', '<=', $tglKembali)
                  ->whereDate('tgl_kembali', '>=', $tglBerangkat);
            })
            ->get();

        foreach ($bentrokSppd as $item) {
            $nama = optional($item->pegawai)->nama_lengkap ?? 'Pegawai #' . $item->pegawai_id;
            $noSt = optional($item->sppd)->nomor_st ?? '-';
            $errors[] = "{$nama} sudah terdaftar pada ST/SPPD {$noSt} pada rentang tanggal tersebut.";
        }

        // 2. Cek bentrok dengan Cuti/Izin yang tidak ditolak
        $bentrokCuti = DB::table('pengajuan_cuti_izin as c')
            ->join('pegawai as p', 'p.id', '=', 'c.pegawai_id')
            ->whereIn('c.pegawai_id', $pegawaiIds)
            ->where('c.status_approval', '!=', 'Ditolak')
            ->whereDate('c.tgl_mulai', '<=', $tglKembali)
            ->whereDate('c.tgl_selesai', '>=', $tglBerangkat)
            ->select('p.nama_lengkap', 'c.jenis_cuti_izin', 'c.tgl_mulai', 'c.tgl_selesai')
            ->get();

        foreach ($bentrokCuti as $cuti) {
            $jenis = str_replace('_', ' ', $cuti->jenis_cuti_izin);
            $errors[] = "{$cuti->nama_lengkap} memiliki pengajuan {$jenis} ({$cuti->tgl_mulai} s.d. {$cuti->tgl_selesai}).";
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages([
                'peserta' => $errors,
            ]);
        }
    }

    /**
     * Buat Surat Tugas / SPPD beserta peserta tim secara atomik.
     */
    public function createSppd(array $data, array $pesertaList, ?UploadedFile $fileSt, int $userId, ?string $ipAddress): SuratTugasSppd
    {
        $pegawaiIds = array_column($pesertaList, 'pegawai_id');
        $this->validateJadwalPeserta($pegawaiIds, $data['tgl_berangkat'], $data['tgl_kembali']);

        return DB::transaction(function () use ($data, $pesertaList, $fileSt, $userId, $ipAddress, $pegawaiIds) {
            $filePath = null;
            if ($fileSt) {
                $filePath = $fileSt->store('dokumen_sppd/' . date('Y'), 'public');
            }

            $sppd = SuratTugasSppd::create([
                'nomor_st'          => $data['nomor_st'],
                'nomor_sppd'        => $data['nomor_sppd'] ?? null,
                'maksud_perjalanan' => $data['maksud_perjalanan'],
                'kategori_tujuan'   => $data['kategori_tujuan'],
                'lokasi_tujuan'     => $data['lokasi_tujuan'],
                'tgl_berangkat'     => $data['tgl_berangkat'],
                'tgl_kembali'       => $data['tgl_kembali'],
                'sumber_anggaran'   => $data['sumber_anggaran'] ?: 'DPA BKD Kota Mataram',
                'file_st_path'      => $filePath,
            ]);

            foreach ($pesertaList as $row) {
                SppdPeserta::create([
                    'sppd_id'    => $sppd->id,
                    'pegawai_id' => (int) $row['pegawai_id'],
                    'peran_tim'  => $row['peran_tim'],
                ]);
            }

            // Sinkronisasi rekap_presensi_bulanan (Tahap 3)
            $this->syncRekapPresensiDinasLuar($pegawaiIds, $data['tgl_berangkat'], $data['tgl_kembali']);

            // Catat Audit Log JSONB
            $sppd->load('peserta.pegawai');
            $this->writeAuditLog($userId, 'CREATE_SPPD', 'surat_tugas_sppd', $sppd->id, null, $sppd->toArray(), $ipAddress);

            return $sppd;
        });
    }

    /**
     * Perbarui data SPPD dan daftar peserta.
     */
    public function updateSppd(
        SuratTugasSppd $sppd,
        array $data,
        array $pesertaList,
        ?UploadedFile $fileSt,
        int $userId,
        ?string $ipAddress
    ): SuratTugasSppd {
        $newPegawaiIds = array_column($pesertaList, 'pegawai_id');
        $this->validateJadwalPeserta($newPegawaiIds, $data['tgl_berangkat'], $data['tgl_kembali'], $sppd->id);

        return DB::transaction(function () use ($sppd, $data, $pesertaList, $fileSt, $userId, $ipAddress, $newPegawaiIds) {
            $sppd->load('peserta');
            $oldSnapshot = $sppd->toArray();
            $oldPegawaiIds = $sppd->peserta->pluck('pegawai_id')->all();
            $oldBerangkat = $sppd->tgl_berangkat->format('Y-m-d');
            $oldKembali = $sppd->tgl_kembali->format('Y-m-d');

            $filePath = $sppd->file_st_path;
            if ($fileSt) {
                if ($filePath && Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                }
                $filePath = $fileSt->store('dokumen_sppd/' . date('Y'), 'public');
            }

            $sppd->update([
                'nomor_st'          => $data['nomor_st'],
                'nomor_sppd'        => $data['nomor_sppd'] ?? null,
                'maksud_perjalanan' => $data['maksud_perjalanan'],
                'kategori_tujuan'   => $data['kategori_tujuan'],
                'lokasi_tujuan'     => $data['lokasi_tujuan'],
                'tgl_berangkat'     => $data['tgl_berangkat'],
                'tgl_kembali'       => $data['tgl_kembali'],
                'sumber_anggaran'   => $data['sumber_anggaran'] ?: 'DPA BKD Kota Mataram',
                'file_st_path'      => $filePath,
            ]);

            SppdPeserta::where('sppd_id', $sppd->id)->delete();
            foreach ($pesertaList as $row) {
                SppdPeserta::create([
                    'sppd_id'    => $sppd->id,
                    'pegawai_id' => (int) $row['pegawai_id'],
                    'peran_tim'  => $row['peran_tim'],
                ]);
            }

            // Rekalkulasi rekap_presensi_bulanan untuk pegawai lama & baru
            $affectedPegawai = array_unique(array_merge($oldPegawaiIds, $newPegawaiIds));
            $minDate = min($oldBerangkat, $data['tgl_berangkat']);
            $maxDate = max($oldKembali, $data['tgl_kembali']);
            $this->syncRekapPresensiDinasLuar($affectedPegawai, $minDate, $maxDate);

            $sppd->load('peserta.pegawai');
            $this->writeAuditLog($userId, 'UPDATE_SPPD', 'surat_tugas_sppd', $sppd->id, $oldSnapshot, $sppd->toArray(), $ipAddress);

            return $sppd;
        });
    }

    /**
     * Hapus SPPD dan rekalkulasi jumlah_dinas_luar pada rekap_presensi_bulanan.
     */
    public function deleteSppd(SuratTugasSppd $sppd, int $userId, ?string $ipAddress): void
    {
        DB::transaction(function () use ($sppd, $userId, $ipAddress) {
            $sppd->load('peserta');
            $oldSnapshot = $sppd->toArray();
            $pegawaiIds = $sppd->peserta->pluck('pegawai_id')->all();
            $tglBerangkat = $sppd->tgl_berangkat->format('Y-m-d');
            $tglKembali = $sppd->tgl_kembali->format('Y-m-d');

            if ($sppd->file_st_path && Storage::disk('public')->exists($sppd->file_st_path)) {
                Storage::disk('public')->delete($sppd->file_st_path);
            }

            $sppdId = $sppd->id;
            $sppd->delete();

            $this->syncRekapPresensiDinasLuar($pegawaiIds, $tglBerangkat, $tglKembali);
            $this->writeAuditLog($userId, 'DELETE_SPPD', 'surat_tugas_sppd', $sppdId, $oldSnapshot, null, $ipAddress);
        });
    }

    /**
     * Sinkronisasi kolom jumlah_dinas_luar pada rekap_presensi_bulanan
     * jika baris rekap bulan/tahun terkait sudah ada.
     */
    protected function syncRekapPresensiDinasLuar(array $pegawaiIds, string $startDate, string $endDate): void
    {
        if (empty($pegawaiIds)) {
            return;
        }

        $start = Carbon::parse($startDate)->startOfMonth();
        $end   = Carbon::parse($endDate)->startOfMonth();
        $months = CarbonPeriod::create($start, '1 month', $end);

        foreach ($months as $monthDate) {
            $bulan = (int) $monthDate->month;
            $tahun = (int) $monthDate->year;
            $monthStart = $monthDate->copy()->startOfMonth();
            $monthEnd   = $monthDate->copy()->endOfMonth();

            foreach ($pegawaiIds as $pegawaiId) {
                $rekap = DB::table('rekap_presensi_bulanan')
                    ->where('pegawai_id', $pegawaiId)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->first();

                if (!$rekap) {
                    continue;
                }

                $sppds = SuratTugasSppd::whereHas('peserta', function ($q) use ($pegawaiId) {
                        $q->where('pegawai_id', $pegawaiId);
                    })
                    ->whereDate('tgl_berangkat', '<=', $monthEnd->toDateString())
                    ->whereDate('tgl_kembali', '>=', $monthStart->toDateString())
                    ->get();

                $totalHariDinas = 0;
                foreach ($sppds as $item) {
                    $s = $item->tgl_berangkat->greaterThan($monthStart) ? $item->tgl_berangkat : $monthStart;
                    $e = $item->tgl_kembali->lessThan($monthEnd) ? $item->tgl_kembali : $monthEnd;
                    $totalHariDinas += ($s->diffInDays($e) + 1);
                }

                DB::table('rekap_presensi_bulanan')
                    ->where('id', $rekap->id)
                    ->update(['jumlah_dinas_luar' => $totalHariDinas]);
            }
        }
    }

    protected function writeAuditLog(
        int $userId,
        string $aksi,
        string $namaTabel,
        int $recordId,
        ?array $dataLama,
        ?array $dataBaru,
        ?string $ipAddress
    ): void {
        DB::table('audit_logs')->insert([
            'user_id'        => $userId,
            'aksi'           => $aksi,
            'nama_tabel'     => $namaTabel,
            'record_id'      => $recordId,
            'data_lama_json' => $dataLama ? json_encode($dataLama) : null,
            'data_baru_json' => $dataBaru ? json_encode($dataBaru) : null,
            'ip_address'     => $ipAddress,
            'created_at'     => now(),
        ]);
    }
}