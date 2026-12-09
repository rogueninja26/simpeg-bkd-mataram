<?php

namespace App\Services;

use App\Models\ApprovalDokumen;
use App\Models\ApprovalStep;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\PejabatStrukturalBkd;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApprovalRoutingService
{
    /**
     * Cek apakah pejabat sedang Cuti (disetujui), Perjalanan Dinas,
     * atau sedang Tugas Belajar Dibebaskan dari Jabatan pada tanggal target.
     */
    public function cekStatusBerhalangan(int $pegawaiId, ?string $tanggal = null): ?string
    {
        $tgl = $tanggal ? Carbon::parse($tanggal)->toDateString() : Carbon::today()->toDateString();

        // 1. Cek Tugas Belajar Dibebaskan dari Jabatan (SE MenPANRB 28/2021)
        if (DB::getSchemaBuilder()->hasTable('riwayat_tugas_belajar')) {
            $tubel = DB::table('riwayat_tugas_belajar')
                ->where('pegawai_id', $pegawaiId)
                ->where('jenis_tubel', 'DIBEBASKAN')
                ->whereIn('status_tubel', ['DISETUJUI', 'AKTIF_KULIAH'])
                ->whereDate('tanggal_mulai', '<=', $tgl)
                ->whereDate('tanggal_selesai_rencana', '>=', $tgl)
                ->first();

            if ($tubel) {
                $selesai = Carbon::parse($tubel->tanggal_selesai_rencana)->format('d/m/Y');
                return "Sedang Tugas Belajar Dibebaskan dari Jabatan ({$tubel->jenjang_pendidikan} {$tubel->program_studi} s.d. {$selesai})";
            }
        }

        // 2. Cek tabel cuti (jika sudah tersedia)
        if (DB::getSchemaBuilder()->hasTable('pengajuan_cuti')) {
            $cuti = DB::table('pengajuan_cuti')
                ->where('pegawai_id', $pegawaiId)
                ->whereIn('status', ['Disetujui', 'APPROVED'])
                ->whereDate('tanggal_mulai', '<=', $tgl)
                ->whereDate('tanggal_selesai', '>=', $tgl)
                ->first();

            if ($cuti) {
                return "Sedang Cuti ({$cuti->jenis_cuti} s.d. {$cuti->tanggal_selesai})";
            }
        }

        // 3. Cek tabel SPPD (jika sudah tersedia)
        if (DB::getSchemaBuilder()->hasTable('sppd')) {
            $sppd = DB::table('sppd')
                ->where('pegawai_id', $pegawaiId)
                ->whereIn('status', ['Disetujui', 'Berangkat', 'APPROVED'])
                ->whereDate('tanggal_berangkat', '<=', $tgl)
                ->whereDate('tanggal_kembali', '>=', $tgl)
                ->first();

            if ($sppd) {
                return "Sedang Perjalanan Dinas (s.d. {$sppd->tanggal_kembali})";
            }
        }

        return null; // Pejabat aktif / hadir
    }

    /**
     * Generate tiket approval & susun chain paraf + TTE final.
     */
    public function initiateApproval(array $payload): ApprovalDokumen
    {
        return DB::transaction(function () use ($payload) {
            $modul = $payload['modul']; // MODEL_DK, CUTI, SPPD_DALAM, SPPD_LUAR, REKAP_TPP, TUGAS_BELAJAR
            $pemohonId = (int) $payload['pemohon_pegawai_id'];
            $tanggalRef = $payload['tanggal_dokumen'] ?? now()->toDateString();

            $hierarki = PegawaiHierarkiAtasan::where('pegawai_id', $pemohonId)->first();
            $pejabatKunci = PejabatStrukturalBkd::all()->keyBy('kode_posisi');

            $kasubagUmpegId = optional($pejabatKunci->get('KASUBAG_UMPEG'))->pegawai_id;
            $sekretarisId   = optional($pejabatKunci->get('SEKRETARIS_BADAN'))->pegawai_id
                ?? optional($pejabatKunci->get('SEKRETARIS'))->pegawai_id;
            $kabanId        = optional($pejabatKunci->get('KEPALA_BADAN'))->pegawai_id;

            // Susun kandidat urutan pejabat sesuai aturan masing-masing modul
            $rawChain = [];

            if ($modul === 'MODEL_DK') {
                // Khusus Model DK: selalu berjenjang Kasubag Umum & Kepegawaian (Paraf) -> Sekretaris BKD (TTD Final)
                if (!empty($kasubagUmpegId) && (int) $kasubagUmpegId !== $pemohonId) {
                    $rawChain[] = [
                        'label'      => 'Kasubag Umum & Kepegawaian',
                        'pegawai_id' => (int) $kasubagUmpegId,
                        'role_code'  => 'KASUBAG_UMPEG',
                    ];
                }

                if (!empty($sekretarisId) && (int) $sekretarisId !== $pemohonId) {
                    $rawChain[] = [
                        'label'      => 'Sekretaris BKD',
                        'pegawai_id' => (int) $sekretarisId,
                        'role_code'  => 'SEKRETARIS',
                    ];
                }

                if (!empty($kabanId) && (int) $kabanId !== $pemohonId) {
                    $rawChain[] = [
                        'label'                => 'Kepala Badan Keuangan Daerah',
                        'pegawai_id'           => (int) $kabanId,
                        'role_code'            => 'KEPALA_BADAN',
                        'only_if_prev_skipped' => true,
                    ];
                }
            } elseif ($modul === 'CUTI') {
                // Khusus Cuti: Fungsional langsung Eselon III -> Sekretaris -> Kaban; Struktural/Pelaksana mulai Eselon IV
                $isFungsional = $hierarki && $hierarki->kategori_jabatan === 'FUNGSIONAL';
                if (!$isFungsional && $hierarki && $hierarki->atasan_eselon_4_id) {
                    $rawChain[] = ['label' => 'Atasan Langsung (Eselon IV)', 'pegawai_id' => $hierarki->atasan_eselon_4_id, 'role_code' => 'ESELON_4'];
                }
                if ($hierarki && $hierarki->atasan_eselon_3_id) {
                    $rawChain[] = ['label' => 'Kepala Bidang / Eselon III', 'pegawai_id' => $hierarki->atasan_eselon_3_id, 'role_code' => 'ESELON_3'];
                }
                $rawChain[] = ['label' => 'Sekretaris BKD', 'pegawai_id' => $sekretarisId, 'role_code' => 'SEKRETARIS'];
                $rawChain[] = ['label' => 'Kepala Badan Keuangan Daerah', 'pegawai_id' => $kabanId, 'role_code' => 'KEPALA_BADAN'];
            } elseif (in_array($modul, ['SPPD_DALAM', 'SPPD_LUAR'])) {
                // Khusus SPPD: Eselon IV -> Eselon III -> Sekretaris -> Kepala Badan
                if ($hierarki && $hierarki->atasan_eselon_4_id) {
                    $rawChain[] = ['label' => 'Atasan Langsung (Eselon IV)', 'pegawai_id' => $hierarki->atasan_eselon_4_id, 'role_code' => 'ESELON_4'];
                }
                if ($hierarki && $hierarki->atasan_eselon_3_id) {
                    $rawChain[] = ['label' => 'Kepala Bidang / Eselon III', 'pegawai_id' => $hierarki->atasan_eselon_3_id, 'role_code' => 'ESELON_3'];
                }
                $rawChain[] = ['label' => 'Sekretaris BKD', 'pegawai_id' => $sekretarisId, 'role_code' => 'SEKRETARIS'];
                $rawChain[] = ['label' => 'Kepala Badan Keuangan Daerah', 'pegawai_id' => $kabanId, 'role_code' => 'KEPALA_BADAN'];
            } elseif ($modul === 'REKAP_TPP') {
                // Rekap TPP per Bidang: Kabid (Eselon III) -> Sekretaris -> Kepala Badan
                if ($hierarki && $hierarki->atasan_eselon_3_id) {
                    $rawChain[] = ['label' => 'Kepala Bidang (Eselon III)', 'pegawai_id' => $hierarki->atasan_eselon_3_id, 'role_code' => 'ESELON_3'];
                }
                $rawChain[] = ['label' => 'Sekretaris BKD', 'pegawai_id' => $sekretarisId, 'role_code' => 'SEKRETARIS'];
                $rawChain[] = ['label' => 'Kepala Badan Keuangan Daerah', 'pegawai_id' => $kabanId, 'role_code' => 'KEPALA_BADAN'];
            } elseif ($modul === 'TUGAS_BELAJAR') {
                // Pengajuan Tugas Belajar / Izin Kuliah: Kabid (Eselon III) -> Kasubag Umpeg -> Sekretaris -> Kepala Badan
                if ($hierarki && $hierarki->atasan_eselon_3_id) {
                    $rawChain[] = ['label' => 'Kepala Bidang / Eselon III', 'pegawai_id' => $hierarki->atasan_eselon_3_id, 'role_code' => 'ESELON_3'];
                }
                $rawChain[] = ['label' => 'Kasubag Umum & Kepegawaian', 'pegawai_id' => $kasubagUmpegId, 'role_code' => 'KASUBAG_UMPEG'];
                $rawChain[] = ['label' => 'Sekretaris BKD', 'pegawai_id' => $sekretarisId, 'role_code' => 'SEKRETARIS'];
                $rawChain[] = ['label' => 'Kepala Badan Keuangan Daerah', 'pegawai_id' => $kabanId, 'role_code' => 'KEPALA_BADAN'];
            }

            // Evaluasi status berhalangan (Tubel Dibebaskan/Cuti/SPPD) & tentukan siapa TTD_FINAL
            $evaluatedSteps = [];
            $sekretarisSkipped = false;
            $kabanSkipped = false;

            foreach ($rawChain as $item) {
                if (empty($item['pegawai_id'])) {
                    continue;
                }
                // Untuk Model DK, Kaban hanya masuk jika Sekretaris berhalangan
                if (!empty($item['only_if_prev_skipped']) && !$sekretarisSkipped) {
                    continue;
                }
                // Hindari duplikasi jika pejabat yang sama sudah masuk pada langkah aktif sebelumnya
                if (collect($evaluatedSteps)->where('approver_pegawai_id', $item['pegawai_id'])->where('status', '!=', 'SKIPPED')->isNotEmpty()) {
                    continue;
                }

                $alasanSkip = $this->cekStatusBerhalangan($item['pegawai_id'], $tanggalRef);

                if ($item['role_code'] === 'SEKRETARIS' && $alasanSkip) {
                    $sekretarisSkipped = true;
                }
                if ($item['role_code'] === 'KEPALA_BADAN' && $alasanSkip) {
                    $kabanSkipped = true;
                }

                $evaluatedSteps[] = [
                    'peran_label'         => $item['label'],
                    'role_code'           => $item['role_code'],
                    'approver_pegawai_id' => $item['pegawai_id'],
                    'status'              => $alasanSkip ? 'SKIPPED' : 'PENDING',
                    'alasan_skip'         => $alasanSkip,
                ];
            }

            // Tentukan langkah aktif terakhir sebagai TTD_FINAL, sisanya PARAF
            $activeIndexes = [];
            foreach ($evaluatedSteps as $idx => $st) {
                if ($st['status'] === 'PENDING') {
                    $activeIndexes[] = $idx;
                }
            }
            $lastActiveIdx = end($activeIndexes);
            $firstActiveIdx = reset($activeIndexes);

            // Jika Kaban berhalangan pada dokumen yang seharusnya berakhir di Kaban -> a.n. Kepala Badan oleh Sekretaris
            $prefixAtasNama = null;
            if ($kabanSkipped && $lastActiveIdx !== false && $evaluatedSteps[$lastActiveIdx]['role_code'] === 'SEKRETARIS') {
                $prefixAtasNama = 'a.n. Kepala Badan Keuangan Daerah Kota Mataram';
            }

            $dokumen = ApprovalDokumen::create([
                'nomor_tiket'                 => 'APR-' . now()->format('Ym') . '-' . strtoupper(Str::random(5)),
                'modul'                       => $modul,
                'referensi_tabel'             => $payload['referensi_tabel'],
                'referensi_id'                => $payload['referensi_id'],
                'judul_dokumen'               => $payload['judul_dokumen'],
                'pemohon_pegawai_id'          => $pemohonId,
                'diajukan_oleh_user_id'       => auth()->id(),
                'current_step_order'          => $firstActiveIdx !== false ? ($firstActiveIdx + 1) : 1,
                'current_approver_pegawai_id' => $firstActiveIdx !== false ? $evaluatedSteps[$firstActiveIdx]['approver_pegawai_id'] : null,
                'status'                      => 'MENUNGGU',
                'qr_token'                    => (string) Str::uuid(),
                'prefix_atas_nama'            => $prefixAtasNama,
            ]);

            foreach ($evaluatedSteps as $idx => $st) {
                $isFirstActive = ($idx === $firstActiveIdx);
                $isFinalSigner = ($idx === $lastActiveIdx);

                ApprovalStep::create([
                    'approval_dokumen_id' => $dokumen->id,
                    'step_order'          => $idx + 1,
                    'tipe_aksi'           => $isFinalSigner ? 'TTD_FINAL' : 'PARAF',
                    'peran_label'         => $st['peran_label'],
                    'approver_pegawai_id' => $st['approver_pegawai_id'],
                    'status'              => $isFirstActive ? 'ACTIVE' : $st['status'],
                    'alasan_skip'         => $st['alasan_skip'],
                ]);
            }

            return $dokumen;
        });
    }
}