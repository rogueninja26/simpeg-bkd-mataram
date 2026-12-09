<?php

namespace App\Services;

use App\Models\ApprovalDokumen;
use App\Models\AuditLog;
use App\Models\HariLibur;
use App\Models\Pegawai;
use App\Models\PegawaiEfile;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\PengajuanCutiIzin;
use App\Models\RekapPenghasilanBulanan;
use App\Models\SuratTugasSppd;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    /**
     * Ambil seluruh notifikasi terstruktur per-role untuk Topbar Lonceng.
     *
     * @param  \App\Models\User|null  $user
     * @return array
     */
    public static function getForUser(?User $user): array
    {
        $empty = [
            'total'                => 0,
            'count_approval'       => 0,
            'count_tempo'          => 0,
            'count_info'           => 0,
            'has_approval_red_dot' => false,
            'approval_items'       => collect(),
            'tempo_items'          => collect(),
            'info_items'           => collect(),
            'monitoring'           => [
                'total'   => 0,
                'kontrak' => 0,
                'kgb'     => 0,
                'kp'      => 0,
                'items'   => collect(),
            ],
        ];

        if (!$user) {
            return $empty;
        }

        $roleName     = $user->role->nama_role ?? 'Pegawai';
        $pegawaiId    = $user->pegawai_id ?? null;
        $isAdminOrOp  = in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian'], true);
        $isManagerial = in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan'], true);

        $approvalItems = collect();
        $tempoItems    = collect();
        $infoItems     = collect();

        // =====================================================================
        // A. MONITORING JATUH TEMPO (KONTRAK, KGB & KP) - EXISTING + PERSONAL
        // =====================================================================
        $monitoringAlerts = $empty['monitoring'];
        if ($isManagerial && class_exists(MonitoringAlertService::class)) {
            $monitoringAlerts = MonitoringAlertService::getAlerts();
            foreach ($monitoringAlerts['items'] as $mItem) {
                $tempoItems->push([
                    'badge'    => $mItem['kategori'],
                    'tone'     => ($mItem['sisa_hari'] <= 30) ? 'danger' : 'warning',
                    'title'    => $mItem['pegawai'],
                    'subtitle' => 'NIP. ' . ($mItem['nip'] ?? '-') . ' • ' . ($mItem['detail'] ?? ''),
                    'time_tag' => ($mItem['sisa_hari'] <= 0) ? 'Hari ini' : 'H-' . $mItem['sisa_hari'],
                    'url'      => $mItem['url'],
                ]);
            }
        } elseif ($pegawaiId && class_exists(MonitoringAlertService::class)) {
            $allAlerts = MonitoringAlertService::getAlerts();
            $nipSaya   = optional($user->pegawai)->nomor_induk;
            foreach ($allAlerts['items'] as $mItem) {
                if ($nipSaya && ($mItem['nip'] ?? '') === $nipSaya) {
                    $tempoItems->push([
                        'badge'    => $mItem['kategori'],
                        'tone'     => ($mItem['sisa_hari'] <= 30) ? 'danger' : 'warning',
                        'title'    => 'Pengingat ' . $mItem['kategori'] . ' Anda',
                        'subtitle' => $mItem['detail'] ?? '',
                        'time_tag' => ($mItem['sisa_hari'] <= 0) ? 'Hari ini' : 'H-' . $mItem['sisa_hari'],
                        'url'      => $mItem['url'],
                    ]);
                }
            }
        }

        // =====================================================================
        // B. TAB 1: ANTREAN APPROVAL & VERIFIKASI TUGAS (WAJIB TITIK MERAH)
        // =====================================================================
        if (Schema::hasTable('approval_steps') && Schema::hasTable('approval_dokumen')) {
            $qSteps = DB::table('approval_steps as s')
                ->join('approval_dokumen as d', 's.approval_dokumen_id', '=', 'd.id')
                ->select(
                    'd.id as dok_id',
                    'd.nomor_tiket',
                    'd.modul',
                    'd.judul_dokumen',
                    'd.status as dok_status',
                    'd.current_step_order',
                    'd.current_approver_pegawai_id',
                    'd.created_at as dok_created_at',
                    DB::raw('MIN(s.id) as step_id'),
                    DB::raw('MIN(s.peran_label) as peran_label')
                )
                ->whereIn(DB::raw("UPPER(TRIM(COALESCE(s.status, '')))"), ['ACTIVE', 'MENUNGGU', 'PENDING', 'WAITING'])
                ->whereIn(DB::raw("UPPER(TRIM(COALESCE(d.status, '')))"), ['MENUNGGU', 'DIPROSES', 'PENDING', 'ACTIVE'])
                ->where(function ($stepFilter) {
                    $stepFilter->whereNull('d.current_step_order')
                        ->orWhereColumn('s.step_order', 'd.current_step_order');
                });

            if ($pegawaiId && !in_array($roleName, ['SuperAdmin'], true)) {
                $qSteps->where(function ($sub) use ($pegawaiId) {
                    $sub->where('s.approver_pegawai_id', $pegawaiId)
                        ->orWhere('d.current_approver_pegawai_id', $pegawaiId);
                });
            }

            $activeSteps = $qSteps
                ->groupBy(
                    'd.id',
                    'd.nomor_tiket',
                    'd.modul',
                    'd.judul_dokumen',
                    'd.status',
                    'd.current_step_order',
                    'd.current_approver_pegawai_id',
                    'd.created_at'
                )
                ->orderByDesc('d.id')
                ->limit(15)
                ->get();

            foreach ($activeSteps as $step) {
                $waktuTag = 'Baru';
                if (!empty($step->dok_created_at)) {
                    try {
                        $waktuTag = Carbon::parse($step->dok_created_at)->diffForHumans(null, true);
                    } catch (\Exception $e) {
                        $waktuTag = 'Baru';
                    }
                }

                $approvalItems->push([
                    'badge'    => str_replace('_', ' ', $step->modul ?? 'APPROVAL'),
                    'tone'     => 'danger',
                    'red_dot'  => true,
                    'title'    => $step->judul_dokumen ?? ('Tiket ' . ($step->nomor_tiket ?? '')),
                    'subtitle' => 'Tiket ' . ($step->nomor_tiket ?? '-') . ' • Menunggu ' . ($step->peran_label ?? 'Persetujuan Anda'),
                    'time_tag' => $waktuTag,
                    'url'      => route('approval.index', ['modul' => $step->modul ?? '']),
                ]);
            }
        }

        // Antrean Verifikasi Khusus Operator Kepegawaian & SuperAdmin
        if ($isAdminOrOp) {
            if (Schema::hasTable('pegawai_efile')) {
                $pendingEfile = PegawaiEfile::where('status_verifikasi', 'pending')->count();
                if ($pendingEfile > 0) {
                    $approvalItems->push([
                        'badge'    => 'E-FILE',
                        'tone'     => 'danger',
                        'red_dot'  => true,
                        'title'    => "{$pendingEfile} Dokumen e-File Menunggu Verifikasi",
                        'subtitle' => 'Berkas digital unggahan pegawai perlu diperiksa keabsahannya.',
                        'time_tag' => 'Perlu Cek',
                        'url'      => route('pegawai.index'),
                    ]);
                }
            }

            if (Schema::hasTable('pengajuan_tugas_belajar')) {
                $pendingTubel = DB::table('pengajuan_tugas_belajar')
                    ->whereIn('status', ['DIAJUKAN', 'MENUNGGU_SK'])
                    ->count();
                if ($pendingTubel > 0) {
                    $approvalItems->push([
                        'badge'    => 'TUBEL',
                        'tone'     => 'danger',
                        'red_dot'  => true,
                        'title'    => "{$pendingTubel} Pengajuan Tugas Belajar / Pencantuman Gelar",
                        'subtitle' => 'Menunggu verifikasi kelayakan & penerbitan SK.',
                        'time_tag' => 'Antrean',
                        'url'      => route('pengembangan.tubel.index'),
                    ]);
                }
            }

            if (Schema::hasTable('pelatihan_jp')) {
                $pendingJp = DB::table('pelatihan_jp')
                    ->whereIn('status_verifikasi', ['MENUNGGU', 'PENDING', 'Diajukan'])
                    ->count();
                if ($pendingJp > 0) {
                    $approvalItems->push([
                        'badge'    => '20 JP',
                        'tone'     => 'danger',
                        'red_dot'  => true,
                        'title'    => "{$pendingJp} Sertifikat Pelatihan (IP ASN) Belum Diverifikasi",
                        'subtitle' => 'Logbook pengembangan kompetensi pegawai menunggu validasi JP.',
                        'time_tag' => 'Verifikasi',
                        'url'      => route('pengembangan.jp.index'),
                    ]);
                }
            }
        }

        // =====================================================================
        // C. TAB 2: TARGET KOMPETENSI 20 JP & PENGINGAT PERIODIK
        // =====================================================================
        $tahunIni = (int) date('Y');

        if ($pegawaiId && Schema::hasTable('pelatihan_jp')) {
            $capaianJpSaya = (int) DB::table('pelatihan_jp')
                ->where('pegawai_id', $pegawaiId)
                ->where('tahun', $tahunIni)
                ->whereIn('status_verifikasi', ['DISETUJUI', 'TERVERIFIKASI', 'Disetujui'])
                ->sum('jumlah_jp');

            if ($capaianJpSaya < 20) {
                $sisaJp = 20 - $capaianJpSaya;
                $tempoItems->push([
                    'badge'    => 'IP ASN',
                    'tone'     => ($capaianJpSaya === 0) ? 'danger' : 'warning',
                    'title'    => "Target 20 JP Tahun {$tahunIni}: Kurang {$sisaJp} JP",
                    'subtitle' => "Capaian terverifikasi Anda saat ini {$capaianJpSaya} / 20 JP.",
                    'time_tag' => "{$capaianJpSaya}/20 JP",
                    'url'      => route('pengembangan.jp.index'),
                ]);
            }
        }

        if ($roleName === 'SuperAdmin') {
            if (Schema::hasTable('pegawai') && Schema::hasTable('pegawai_hierarki_atasan')) {
                $tanpaHierarki = Pegawai::where('is_aktif', true)
                    ->whereNotIn('id', PegawaiHierarkiAtasan::where('is_active', true)->pluck('pegawai_id'))
                    ->count();
                if ($tanpaHierarki > 0) {
                    $tempoItems->push([
                        'badge'    => 'HIERARKI',
                        'tone'     => 'warning',
                        'title'    => "{$tanpaHierarki} Pegawai Aktif Belum Punya Hierarki Approval",
                        'subtitle' => 'Lengkapi atasan langsung agar routing approval otomatis berjalan.',
                        'time_tag' => 'Konfigurasi',
                        'url'      => route('administrasi.konfigurasi-approval.index'),
                    ]);
                }
            }

            if (Schema::hasTable('hari_libur') && (int) date('n') >= 11) {
                $tahunDepan = $tahunIni + 1;
                $liburTahunDepan = HariLibur::whereYear('tanggal', $tahunDepan)->count();
                if ($liburTahunDepan === 0) {
                    $tempoItems->push([
                        'badge'    => 'KALENDER',
                        'tone'     => 'danger',
                        'title'    => "Kalender Hari Libur Tahun {$tahunDepan} Belum Diisi",
                        'subtitle' => 'Sinkronkan libur nasional agar perhitungan Cuti & TPP akurat.',
                        'time_tag' => "Thn {$tahunDepan}",
                        'url'      => route('administrasi.hari-libur.index'),
                    ]);
                }
            }
        }

        // =====================================================================
        // D. TAB 3: INFO AKTIVITAS, STATUS PENGAJUAN, SPPD & SLIP TPP
        // =====================================================================
        $hariIni = Carbon::today()->toDateString();

        if ($isManagerial) {
            if (Schema::hasTable('pengajuan_cuti_izin')) {
                $sedangCutiHariIni = PengajuanCutiIzin::where('status_approval', 'Disetujui_Kaban')
                    ->whereDate('tgl_mulai', '<=', $hariIni)
                    ->whereDate('tgl_selesai', '>=', $hariIni)
                    ->count();
                if ($sedangCutiHariIni > 0) {
                    $infoItems->push([
                        'badge'    => 'CUTI AKTIF',
                        'tone'     => 'info',
                        'title'    => "{$sedangCutiHariIni} Pegawai Sedang Menjalani Cuti Hari Ini",
                        'subtitle' => 'Status kehadiran otomatis tersinkron ke rekap presensi.',
                        'time_tag' => 'Hari Ini',
                        'url'      => route('cuti-presensi.index'),
                    ]);
                }
            }

            if (Schema::hasTable('surat_tugas_sppd')) {
                $sedangSppdHariIni = SuratTugasSppd::whereDate('tgl_berangkat', '<=', $hariIni)
                    ->whereDate('tgl_kembali', '>=', $hariIni)
                    ->count();
                if ($sedangSppdHariIni > 0) {
                    $infoItems->push([
                        'badge'    => 'SPPD AKTIF',
                        'tone'     => 'info',
                        'title'    => "{$sedangSppdHariIni} Surat Tugas / SPPD Sedang Berjalan",
                        'subtitle' => 'Pegawai bertugas luar kantor / luar daerah hari ini.',
                        'time_tag' => 'Hari Ini',
                        'url'      => route('sppd.index'),
                    ]);
                }
            }

            if ($isAdminOrOp && Schema::hasTable('rekap_penghasilan_bulanan') && (int) date('j') <= 10) {
                $bulanLalu = Carbon::now()->subMonth();
                $sudahGenerate = RekapPenghasilanBulanan::where('bulan', $bulanLalu->month)
                    ->where('tahun', $bulanLalu->year)
                    ->exists();
                if (!$sudahGenerate) {
                    $infoItems->push([
                        'badge'    => 'TPP',
                        'tone'     => 'warning',
                        'title'    => "Rekap TPP {$bulanLalu->translatedFormat('F Y')} Belum Digenerate",
                        'subtitle' => 'Segera generate dan ajukan approval TPP periode lalu.',
                        'time_tag' => 'Bulanan',
                        'url'      => route('penghasilan.index'),
                    ]);
                }
            }
        }

        if ($pegawaiId) {
            if (Schema::hasTable('approval_dokumen')) {
                $updateDokumen = ApprovalDokumen::where('pemohon_pegawai_id', $pegawaiId)
                    ->whereIn('status', ['DISETUJUI', 'DITOLAK'])
                    ->where('updated_at', '>=', Carbon::now()->subDays(7))
                    ->orderByDesc('updated_at')
                    ->limit(5)
                    ->get();

                $routeMap = [
                    'CUTI'       => route('cuti-presensi.index'),
                    'MODEL_DK'   => route('model-dk.index'),
                    'SPPD'       => route('sppd.index'),
                    'SPPD_LUAR'  => route('sppd.index'),
                    'SPPD_DALAM' => route('sppd.index'),
                ];

                foreach ($updateDokumen as $dok) {
                    $isAcc = $dok->status === 'DISETUJUI';
                    $routeTarget = $routeMap[$dok->modul] ?? route('dashboard');

                    $infoItems->push([
                        'badge'    => $isAcc ? 'DISETUJUI' : 'DITOLAK',
                        'tone'     => $isAcc ? 'success' : 'danger',
                        'title'    => $dok->judul_dokumen,
                        'subtitle' => $isAcc
                            ? 'Dokumen telah disetujui dan ditandatangani elektronik (TTE).'
                            : 'Pengajuan ditolak. Cek detail alasan penolakan pada modul terkait.',
                        'time_tag' => $dok->updated_at ? $dok->updated_at->diffForHumans(null, true) : 'Baru',
                        'url'      => $routeTarget,
                    ]);
                }
            }

            if (Schema::hasTable('surat_tugas_sppd')) {
                $sppdMendatang = SuratTugasSppd::whereHas('peserta', function ($q) use ($pegawaiId) {
                    $q->where('pegawai_id', $pegawaiId);
                })
                    ->whereDate('tgl_kembali', '>=', $hariIni)
                    ->orderBy('tgl_berangkat')
                    ->limit(3)
                    ->get();

                foreach ($sppdMendatang as $sppd) {
                    $infoItems->push([
                        'badge'    => 'SPPD',
                        'tone'     => 'primary',
                        'title'    => "Penugasan SPPD ke {$sppd->lokasi_tujuan}",
                        'subtitle' => "No. ST: {$sppd->nomor_st} ({$sppd->tgl_berangkat->format('d M')} - {$sppd->tgl_kembali->format('d M Y')})",
                        'time_tag' => $sppd->tgl_berangkat->isToday() ? 'Hari ini' : $sppd->tgl_berangkat->format('d M'),
                        'url'      => route('sppd.show', $sppd->id),
                    ]);
                }
            }

            if (Schema::hasTable('rekap_penghasilan_bulanan')) {
                $slipTerbaru = RekapPenghasilanBulanan::where('pegawai_id', $pegawaiId)
                    ->whereIn('status_pembayaran', ['FINAL', 'DIBAYARKAN', 'Disetujui'])
                    ->where('updated_at', '>=', Carbon::now()->subDays(14))
                    ->orderByDesc('tahun')
                    ->orderByDesc('bulan')
                    ->first();

                if ($slipTerbaru) {
                    $namaBulan = Carbon::create()->month((int) $slipTerbaru->bulan)->translatedFormat('F');
                    $infoItems->push([
                        'badge'    => 'SLIP TPP',
                        'tone'     => 'success',
                        'title'    => "Slip TPP / Honorarium {$namaBulan} {$slipTerbaru->tahun} Tersedia",
                        'subtitle' => 'Rincian penghasilan bulanan telah final dan siap diunduh.',
                        'time_tag' => 'Terbit',
                        'url'      => route('penghasilan.slip-saya'),
                    ]);
                }
            }
        }

        if ($roleName === 'SuperAdmin' && Schema::hasTable('audit_logs')) {
            $recentDeletes = AuditLog::where('aksi', 'LIKE', '%DELETE%')
                ->where('created_at', '>=', Carbon::now()->subDays(3))
                ->count();
            if ($recentDeletes > 0) {
                $infoItems->push([
                    'badge'    => 'AUDIT',
                    'tone'     => 'warning',
                    'title'    => "{$recentDeletes} Aktivitas Penghapusan Data (3 Hari Terakhir)",
                    'subtitle' => 'Tinjau jejak audit perubahan & penghapusan data sistem.',
                    'time_tag' => 'Audit Log',
                    'url'      => route('admin.audit-logs.index'),
                ]);
            }
        }

        $countApproval = $approvalItems->count();
        $countTempo    = $tempoItems->count();
        $countInfo     = $infoItems->count();

        return [
            'total'                => $countApproval + $countTempo + $countInfo,
            'count_approval'       => $countApproval,
            'count_tempo'          => $countTempo,
            'count_info'           => $countInfo,
            'has_approval_red_dot' => $countApproval > 0,
            'approval_items'       => $approvalItems,
            'tempo_items'          => $tempoItems,
            'info_items'           => $infoItems,
            'monitoring'           => $monitoringAlerts,
        ];
    }
}