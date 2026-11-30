<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Pegawai;
use App\Models\RekapPenghasilanBulanan;
use App\Models\RekapPresensiBulanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Exception;

class PenghasilanService
{
    /**
     * Generate / sinkronisasi massal rekap penghasilan bulanan seluruh pegawai aktif.
     */
    public function generateBulanan(int $bulan, int $tahun): array
    {
        $pegawaiList = Pegawai::with([
            'jabatanAktif',
            'unitKerjaAktif',
            'riwayatKontrak' => function ($q) {
                $q->where('is_aktif', true)->with('golonganPppk');
            },
            'riwayatPangkat' => function ($q) {
                $q->where('is_aktif', true)->with('golongan');
            },
        ])->where('is_aktif', true)->get();

        $createdCount = 0;
        $updatedCount = 0;
        $skippedLockedCount = 0;

        DB::transaction(function () use (
            $pegawaiList,
            $bulan,
            $tahun,
            &$createdCount,
            &$updatedCount,
            &$skippedLockedCount
        ) {
            foreach ($pegawaiList as $pegawai) {
                $existing = RekapPenghasilanBulanan::where('pegawai_id', $pegawai->id)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->first();

                // Jangan menimpa data yang sudah diverifikasi ke atas
                if ($existing && $existing->status_pencairan !== 'Draft') {
                    $skippedLockedCount++;
                    continue;
                }

                $presensi = RekapPresensiBulanan::where('pegawai_id', $pegawai->id)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->first();

                $skorDisiplin = $presensi ? (float) $presensi->persentase_disiplin : 0.00;
                $skorKinerja = $existing ? (float) $existing->skor_kinerja_persen : 100.00;

                [$jenisPembayaran, $paguDasar] = $this->tentukanPaguDanJenis($pegawai);
                $tarifPph = $this->tentukanTarifPph21($pegawai, $jenisPembayaran);

                $kalkulasi = $this->hitungKomponen(
                    $jenisPembayaran,
                    $paguDasar,
                    $skorDisiplin,
                    $skorKinerja,
                    $tarifPph
                );

                $payload = [
                    'pegawai_id' => $pegawai->id,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'jenis_pembayaran' => $jenisPembayaran,
                    'pagu_dasar' => $paguDasar,
                    'skor_disiplin_persen' => $skorDisiplin,
                    'skor_kinerja_persen' => $skorKinerja,
                    'potongan_absensi' => $kalkulasi['potongan_absensi'],
                    'potongan_pajak_pph21' => $kalkulasi['potongan_pajak_pph21'],
                    'nominal_bersih_cair' => $kalkulasi['nominal_bersih_cair'],
                    'status_pencairan' => 'Draft',
                ];

                if ($existing) {
                    $dataLama = $existing->toArray();
                    $existing->update($payload);
                    $this->catatAudit('UPDATE_GENERATE_TPP', $existing->id, $dataLama, $existing->fresh()->toArray());
                    $updatedCount++;
                } else {
                    $record = RekapPenghasilanBulanan::create($payload);
                    $this->catatAudit('GENERATE_TPP', $record->id, null, $record->toArray());
                    $createdCount++;
                }
            }
        });

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
            'skipped' => $skippedLockedCount,
        ];
    }

    /**
     * Update komponen penilaian kinerja, pajak, atau penyesuaian manual pada status Draft / Diverifikasi_Kepegawaian.
     */
    public function updateKomponen(RekapPenghasilanBulanan $rekap, array $input): RekapPenghasilanBulanan
    {
        if (in_array($rekap->status_pencairan, ['Siap_Bayar_Bendahara', 'Cair'], true)) {
            throw new Exception('Data penghasilan dengan status Siap Bayar atau Cair tidak dapat diubah nominalnya.');
        }

        return DB::transaction(function () use ($rekap, $input) {
            $dataLama = $rekap->toArray();

            $paguDasar = isset($input['pagu_dasar']) ? (float) $input['pagu_dasar'] : (float) $rekap->pagu_dasar;
            $skorDisiplin = isset($input['skor_disiplin_persen']) ? (float) $input['skor_disiplin_persen'] : (float) $rekap->skor_disiplin_persen;
            $skorKinerja = (float) $input['skor_kinerja_persen'];

            // Hitung potongan absensi & kinerja otomatis berdasarkan skor terbaru
            $kalkulasi = $this->hitungKomponen(
                $rekap->jenis_pembayaran,
                $paguDasar,
                $skorDisiplin,
                $skorKinerja,
                0
            );

            $potonganAbsensi = isset($input['potongan_absensi']) && $input['potongan_absensi'] !== null
                ? (float) $input['potongan_absensi']
                : $kalkulasi['potongan_absensi'];

            $potonganPajak = isset($input['potongan_pajak_pph21']) && $input['potongan_pajak_pph21'] !== null
                ? (float) $input['potongan_pajak_pph21']
                : (float) $rekap->potongan_pajak_pph21;

            // Potongan kinerja untuk TPP (60% porsi kinerja)
            $potonganKinerja = 0.0;
            if (in_array($rekap->jenis_pembayaran, ['TPP_PNS', 'TPP_PPPK_PENUH'], true)) {
                $potonganKinerja = $paguDasar * 0.60 * ((100 - $skorKinerja) / 100);
            }

            $nominalBersih = max(0, round($paguDasar - $potonganAbsensi - $potonganKinerja - $potonganPajak, 2));

            $rekap->update([
                'pagu_dasar' => $paguDasar,
                'skor_disiplin_persen' => $skorDisiplin,
                'skor_kinerja_persen' => $skorKinerja,
                'potongan_absensi' => round($potonganAbsensi, 2),
                'potongan_pajak_pph21' => round($potonganPajak, 2),
                'nominal_bersih_cair' => $nominalBersih,
            ]);

            $rekapFresh = $rekap->fresh();
            $this->catatAudit('UPDATE_KOMPONEN_TPP', $rekap->id, $dataLama, $rekapFresh->toArray());

            return $rekapFresh;
        });
    }

    /**
     * Transisi status pencairan sesuai alur berjenjang.
     */
    public function ubahStatusPencairan(RekapPenghasilanBulanan $rekap, string $statusBaru, ?string $catatan = null): RekapPenghasilanBulanan
    {
        $alurValid = [
            'Draft' => ['Diverifikasi_Kepegawaian'],
            'Diverifikasi_Kepegawaian' => ['Siap_Bayar_Bendahara', 'Draft'],
            'Siap_Bayar_Bendahara' => ['Cair', 'Diverifikasi_Kepegawaian'],
            'Cair' => [],
        ];

        $statusSaatIni = $rekap->status_pencairan;

        if (!isset($alurValid[$statusSaatIni]) || !in_array($statusBaru, $alurValid[$statusSaatIni], true)) {
            throw new Exception("Perubahan status dari {$statusSaatIni} ke {$statusBaru} tidak diizinkan.");
        }

        return DB::transaction(function () use ($rekap, $statusSaatIni, $statusBaru, $catatan) {
            $dataLama = $rekap->toArray();

            $rekap->update([
                'status_pencairan' => $statusBaru,
            ]);

            $dataBaru = $rekap->fresh()->toArray();
            if ($catatan) {
                $dataBaru['catatan_proses'] = $catatan;
            }

            $this->catatAudit(
                'STATUS_PENCAIRAN_' . strtoupper($statusBaru),
                $rekap->id,
                $dataLama,
                $dataBaru
            );

            return $rekap->fresh();
        });
    }

    /**
     * Proses massal transisi status pencairan per periode bulan & tahun.
     */
    public function ubahStatusMassal(int $bulan, int $tahun, string $statusAsal, string $statusTujuan): int
    {
        $records = RekapPenghasilanBulanan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status_pencairan', $statusAsal)
            ->get();

        $count = 0;
        foreach ($records as $record) {
            $this->ubahStatusPencairan($record, $statusTujuan, "Proses massal periode {$bulan}/{$tahun}");
            $count++;
        }

        return $count;
    }

    protected function tentukanPaguDanJenis(Pegawai $pegawai): array
    {
        $status = $pegawai->status_kepegawaian;
        $kontrakAktif = $pegawai->riwayatKontrak->first();

        switch ($status) {
            case 'PNS':
                $pagu = $pegawai->jabatanAktif ? (float) $pegawai->jabatanAktif->pagu_tpp_dasar : 0.00;
                return ['TPP_PNS', $pagu];

            case 'CPNS':
                $pagu = $pegawai->jabatanAktif ? (float) $pegawai->jabatanAktif->pagu_tpp_dasar * 0.80 : 0.00;
                return ['TPP_PNS', round($pagu, 2)];

            case 'PPPK_PENUH':
                $pagu = $pegawai->jabatanAktif ? (float) $pegawai->jabatanAktif->pagu_tpp_dasar : 0.00;
                return ['TPP_PPPK_PENUH', $pagu];

            case 'PPPK_PARUH':
                $pagu = $kontrakAktif ? (float) $kontrakAktif->gaji_atau_honor_pokok : 0.00;
                return ['PENGHASILAN_PPPK_PARUH', $pagu];

            case 'KONTRAK':
            default:
                $pagu = $kontrakAktif ? (float) $kontrakAktif->gaji_atau_honor_pokok : 0.00;
                return ['HONOR_KONTRAK', $pagu];
        }
    }

    protected function tentukanTarifPph21(Pegawai $pegawai, string $jenisPembayaran): float
    {
        if ($jenisPembayaran === 'TPP_PNS') {
            $pangkatAktif = $pegawai->riwayatPangkat->first();
            $kodeGol = $pangkatAktif && $pangkatAktif->golongan ? $pangkatAktif->golongan->kode_golongan : '';

            if (strpos($kodeGol, 'IV/') === 0) {
                return 0.15;
            }
            if (strpos($kodeGol, 'III/') === 0) {
                return 0.05;
            }
            return 0.00;
        }

        if ($jenisPembayaran === 'TPP_PPPK_PENUH') {
            $kontrakAktif = $pegawai->riwayatKontrak->first();
            $kodeGol = $kontrakAktif && $kontrakAktif->golonganPppk ? $kontrakAktif->golonganPppk->kode_golongan : '';
            // Golongan IX ke atas (setara Penata Muda / S1) dikenakan PPh 21 Final 5%
            if (in_array($kodeGol, ['IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV', 'XVI', 'XVII'], true)) {
                return 0.05;
            }
            return 0.00;
        }

        return 0.00;
    }

    protected function hitungKomponen(
        string $jenisPembayaran,
        float $paguDasar,
        float $skorDisiplin,
        float $skorKinerja,
        float $tarifPph
    ): array {
        if (in_array($jenisPembayaran, ['TPP_PNS', 'TPP_PPPK_PENUH'], true)) {
            // 40% bobot disiplin kerja, 60% bobot produktivitas kerja
            $potonganAbsensi = $paguDasar * 0.40 * ((100 - $skorDisiplin) / 100);
            $potonganKinerja = $paguDasar * 0.60 * ((100 - $skorKinerja) / 100);
        } else {
            // PPPK Paruh Waktu & Honor Kontrak: potongan proporsional kehadiran/disiplin
            $potonganAbsensi = $paguDasar * ((100 - $skorDisiplin) / 100);
            $potonganKinerja = 0.00;
        }

        $brutoSetelahPotongan = max(0, $paguDasar - $potonganAbsensi - $potonganKinerja);
        $potonganPajak = $brutoSetelahPotongan * $tarifPph;
        $nominalBersih = max(0, $brutoSetelahPotongan - $potonganPajak);

        return [
            'potongan_absensi' => round($potonganAbsensi, 2),
            'potongan_pajak_pph21' => round($potonganPajak, 2),
            'nominal_bersih_cair' => round($nominalBersih, 2),
        ];
    }

    protected function catatAudit(string $aksi, int $recordId, ?array $dataLama, ?array $dataBaru): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'nama_tabel' => 'rekap_penghasilan_bulanan',
            'record_id' => $recordId,
            'data_lama_json' => $dataLama,
            'data_baru_json' => $dataBaru,
            'ip_address' => Request::ip(),
        ]);
    }
}