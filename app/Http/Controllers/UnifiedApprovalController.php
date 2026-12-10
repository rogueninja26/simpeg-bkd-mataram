<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDokumen;
use App\Models\ApprovalStep;
use App\Models\Pegawai;
use App\Models\PengajuanCutiIzin;
use App\Models\RekapPenghasilanBulanan;
use App\Services\CutiPresensiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UnifiedApprovalController extends Controller
{
    private function resolveUserPegawaiId($user): ?int
    {
        if (!$user) {
            return null;
        }
        if (!empty($user->pegawai_id)) {
            return (int) $user->pegawai_id;
        }
        $pegawaiId = Pegawai::where('user_id',$user->id)->value('id');
        return $pegawaiId ? (int) $pegawaiId : null;
    }

    private function resolveDokumen($dokumen): ApprovalDokumen
    {
        if ($dokumen instanceof ApprovalDokumen) {
            return $dokumen;
        }

        return ApprovalDokumen::findOrFail($dokumen);
    }

    public function index(Request $request)
    {
        $user = auth()->user();$userPegawaiId = $this->resolveUserPegawaiId($user);
        $userRole =$user->role->nama_role ?? '';

        $inboxQuery = ApprovalDokumen::with(['pemohon', 'steps.approver'])
            ->whereIn('status', ['MENUNGGU', 'DIPROSES'])
            ->when($request->modul, fn($q) => $q->where('modul',$request->modul))
            ->latest();

        if (!in_array($userRole, ['SuperAdmin', 'Pimpinan'])) {
            $inboxQuery->where('current_approver_pegawai_id',$userPegawaiId ?: 0);
        }

        $inbox =$inboxQuery->paginate(15)->withQueryString();

        $riwayat = ApprovalDokumen::with(['pemohon', 'finalSigner', 'steps.approver'])
            ->whereIn('status', ['DISETUJUI', 'DITOLAK'])
            ->when(!in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']), function ($q) use ($userPegawaiId) {
                $q->whereHas('steps', fn($s) => $s->where('approver_pegawai_id',$userPegawaiId ?: 0));
            })
            ->latest()
            ->limit(15)
            ->get();

        return view('approval.index', compact('inbox', 'riwayat', 'userPegawaiId'));
    }

    public function approveStep(Request $request,$dokumen)
    {
        $dokumen = $this->resolveDokumen($dokumen);

        $request->validate([
            'password' => 'required|string',
            'catatan'  => 'nullable|string|max:500',
        ]);

        $user = auth()->user();
        $userPegawaiId =$this->resolveUserPegawaiId($user);$hashedPassword = $user->password ?? $user->password_hash ?? '';

        if (!Hash::check($request->password,$hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Otorisasi paraf/tanda tangan dibatalkan.']);
        }

        $activeStep = ApprovalStep::where('approval_dokumen_id',$dokumen->id)
            ->where('status', 'ACTIVE')
            ->firstOrFail();

        if ((int) $activeStep->approver_pegawai_id !== (int)$userPegawaiId) {
            abort(403, 'Anda bukan pejabat yang berwenang pada tahap persetujuan saat ini.');
        }

        DB::transaction(function () use ($dokumen, $activeStep,$request) {
            $now = now();$stepHash = hash('sha256', implode('|', [
                $dokumen->nomor_tiket,$activeStep->id,
                $activeStep->approver_pegawai_id,$now->toIso8601String(),
                config('app.key'),
            ]));

            $activeStep->update([
                'status'                 => 'APPROVED',
                'password_verified_hash' => hash('sha256', $request->password .$now->timestamp),
                'step_signature_hash'    => $stepHash,
                'ip_address'             => $request->ip(),
                'catatan'                => $request->catatan,
                'acted_at'               => $now,
            ]);

            $nextStep = ApprovalStep::where('approval_dokumen_id',$dokumen->id)
                ->where('step_order', '>', $activeStep->step_order)
                ->where('status', 'PENDING')
                ->orderBy('step_order')
                ->first();

            if ($nextStep) {
                $nextStep->update(['status' => 'ACTIVE']);$dokumen->update([
                    'status'                      => 'DIPROSES',
                    'current_step_order'          => $nextStep->step_order,
                    'current_approver_pegawai_id' => $nextStep->approver_pegawai_id,
                ]);

                if ($dokumen->modul === 'MODEL_DK' && Schema::hasTable('pengajuan_model_dk')) {
                    DB::table('pengajuan_model_dk')
                        ->where('id', $dokumen->referensi_id)
                        ->update([
                            'status_approval'  => 'Diparaf_Eselon_4',
                            'paraf_eselon4_id' => $activeStep->approver_pegawai_id,
                            'paraf_eselon4_at' => $now,
                            'catatan_eselon4'  => $request->catatan,
                        ]);
                }

                if ($dokumen->modul === 'CUTI' && Schema::hasTable('pengajuan_cuti_izin')) {
                    DB::table('pengajuan_cuti_izin')
                        ->where('id', $dokumen->referensi_id)
                        ->update([
                            'status_approval' => 'Disetujui_Atasan',
                            'atasan_id'       => $activeStep->approver_pegawai_id,
                        ]);
                }

                if (in_array($dokumen->modul, ['SPPD_DALAM', 'SPPD_LUAR']) && Schema::hasTable($dokumen->referensi_tabel)) {$updateSppd = [];
                    if (Schema::hasColumn($dokumen->referensi_tabel, 'status_approval')) {$updateSppd['status_approval'] = 'Diparaf';
                    } elseif (Schema::hasColumn($dokumen->referensi_tabel, 'status')) {$updateSppd['status'] = 'Diparaf';
                    }
                    if (!empty($updateSppd)) {
                        DB::table($dokumen->referensi_tabel)->where('id', $dokumen->referensi_id)->update($updateSppd);
                    }
                }
            } else {
                $allApprovedHashes = ApprovalStep::where('approval_dokumen_id',$dokumen->id)
                    ->where('status', 'APPROVED')
                    ->pluck('step_signature_hash')
                    ->implode(':');

                $finalSignatureHash = hash('sha256', $dokumen->qr_token . '\vert{}' .$allApprovedHashes);

                $dokumen->update([
                    'status'                      => 'DISETUJUI',
                    'current_approver_pegawai_id' => null,
                    'signature_hash'              => $finalSignatureHash,
                    'final_signer_pegawai_id'     => $activeStep->approver_pegawai_id,
                    'final_signed_at'             => $now,
                ]);

                if ($dokumen->modul === 'REKAP_TPP' && Schema::hasTable('rekap_penghasilan_bulanan')) {
                    $tglDok = Carbon::parse($dokumen->tanggal_dokumen);
                    RekapPenghasilanBulanan::where('bulan', $tglDok->month)
                        ->where('tahun', $tglDok->year)
                        ->where('status_pencairan', 'Diverifikasi_Kepegawaian')
                        ->whereHas('pegawai', fn($q) => $q->where('unit_kerja_aktif_id',$dokumen->referensi_id))
                        ->update([
                            'status_pencairan' => 'Siap_Bayar_Bendahara',
                        ]);
                } elseif (Schema::hasTable($dokumen->referensi_tabel)) {
                    if ($dokumen->modul === 'MODEL_DK') {
                        $dk = DB::table('pengajuan_model_dk')->where('id',$dokumen->referensi_id)->first();
                        DB::table('pengajuan_model_dk')
                            ->where('id', $dokumen->referensi_id)
                            ->update([
                                'status_approval'    => 'Disetujui_Eselon_3',
                                'approve_eselon3_id' => $activeStep->approver_pegawai_id,
                                'approve_eselon3_at' => $now,
                                'catatan_eselon3'    => $request->catatan,
                                'nomor_dokumen'      => $dk->nomor_dokumen ?? ('800.1.11.11/' . str_pad($dokumen->referensi_id, 3, '0', STR_PAD_LEFT) . '/BKD/' . ($dk->tahun_berlaku ?? date('Y'))),
                            ]);
                    } elseif ($dokumen->modul === 'CUTI') {
                        $cutiModel = PengajuanCutiIzin::find($dokumen->referensi_id);
                        if ($cutiModel) {
                            $nomorSurat =$cutiModel->nomor_surat;
                            $kodeKlasifikasi =$cutiModel->kode_klasifikasi;

                            if (empty($nomorSurat)) {
                                // Pemetaan jenis cuti ke sub_jenis master_klasifikasi_surat (Perwal 47/2022)
                                $subJenis =$cutiModel->jenis_cuti_izin === 'Izin_Kontrak'
                                    ? 'Cuti_Alasan_Penting'
                                    : $cutiModel->jenis_cuti_izin;

                                $klasifikasi = Schema::hasTable('master_klasifikasi_surat')
                                    ? DB::table('master_klasifikasi_surat')
                                        ->where('modul_terkait', 'CUTI')
                                        ->where('sub_jenis', $subJenis)
                                        ->first()
                                    : null;

                                $kodeKlasifikasi =$klasifikasi->kode_klasifikasi ?? '800.1.11.4';
                                $tahun = date('Y');

                                // Hitung nomor urut terakhir pada tahun berjalan
                                $existingNumbers = PengajuanCutiIzin::whereYear('tgl_mulai',$tahun)
                                    ->whereNotNull('nomor_surat')
                                    ->pluck('nomor_surat');

                                $maxUrut = 0;
                                foreach ($existingNumbers as$num) {
                                    if (preg_match('/^(?:800\.1\.11\.\d+|850)\/(\d+)\//', (string) $num, $m)) {$maxUrut = max($maxUrut, (int)$m[1]);
                                    }
                                }

                                $urutFormatted = str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
                                $nomorSurat = "{$kodeKlasifikasi}/{$urutFormatted}/BKD/{$tahun}";
                            }

                            $updateCutiData = [
                                'status_approval' => 'Disetujui_Kaban',
                                'nomor_surat'     => $nomorSurat,
                            ];

                            if (Schema::hasColumn('pengajuan_cuti_izin', 'kode_klasifikasi')) {
                                $updateCutiData['kode_klasifikasi'] =$kodeKlasifikasi;
                            }

                            $cutiModel->update($updateCutiData);
                            app(CutiPresensiService::class)->sinkronisasiKeRekapBulanan($cutiModel);
                        }
                    } elseif ($dokumen->modul === 'TUGAS_BELAJAR') {
                        $tubel = DB::table('riwayat_tugas_belajar')->where('id',$dokumen->referensi_id)->first();
                        if ($tubel) {
                            DB::table('riwayat_tugas_belajar')
                                ->where('id', $dokumen->referensi_id)
                                ->update([
                                    'status_tubel'     => 'DISETUJUI',
                                    'nomor_sk_tubel'   => $tubel->nomor_sk_tubel ?? ('800.1.4/' . str_pad($tubel->id, 4, '0', STR_PAD_LEFT) . '/BKD/' . date('Y')),
                                    'tanggal_sk_tubel' => $tubel->tanggal_sk_tubel ?? $now->toDateString(),
                                    'updated_at'       => $now,
                                ]);
                        }
                    } elseif (in_array($dokumen->modul, ['SPPD_DALAM', 'SPPD_LUAR'])) {$updateSppd = [];
                        if (Schema::hasColumn($dokumen->referensi_tabel, 'status_approval')) {$updateSppd['status_approval'] = 'Disetujui';
                        } elseif (Schema::hasColumn($dokumen->referensi_tabel, 'status')) {$updateSppd['status'] = 'Disetujui';
                        }
                        if (!empty($updateSppd)) {
                            DB::table($dokumen->referensi_tabel)->where('id', $dokumen->referensi_id)->update($updateSppd);
                        }
                    } else {
                        if (Schema::hasColumn($dokumen->referensi_tabel, 'status')) {
                            DB::table($dokumen->referensi_tabel)
                                ->where('id', $dokumen->referensi_id)
                                ->update(['status' => 'Disetujui']);
                        }
                    }
                }
            }
        });

        return back()->with('success', $activeStep->tipe_aksi === 'TTD_FINAL'
            ? 'Dokumen berhasil ditandatangani secara elektronik dan QR Code verifikasi telah diterbitkan.'
            : 'Paraf berhasil dibubuhkan dan dokumen diteruskan ke pejabat berikutnya.');
    }

    public function rejectStep(Request $request,$dokumen)
    {
        $dokumen = $this->resolveDokumen($dokumen);

        $request->validate([
            'password'          => 'required|string',
            'catatan_penolakan' => 'required|string|max:500',
        ]);

        $user = auth()->user();
        $userPegawaiId =$this->resolveUserPegawaiId($user);$hashedPassword = $user->password ?? $user->password_hash ?? '';

        if (!Hash::check($request->password,$hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Penolakan dibatalkan.']);
        }

        $activeStep = ApprovalStep::where('approval_dokumen_id',$dokumen->id)
            ->where('status', 'ACTIVE')
            ->firstOrFail();

        if ((int) $activeStep->approver_pegawai_id !== (int)$userPegawaiId) {
            abort(403, 'Anda bukan pejabat yang berwenang pada tahap persetujuan saat ini.');
        }

        DB::transaction(function () use ($dokumen,$activeStep, $request) {$activeStep->update([
                'status'     => 'REJECTED',
                'ip_address' => $request->ip(),
                'catatan'    => $request->catatan_penolakan,
                'acted_at'   => now(),
            ]);

            $dokumen->update([
                'status'                      => 'DITOLAK',
                'current_approver_pegawai_id' => null,
                'catatan_penolakan'           => $request->catatan_penolakan,
            ]);

            if ($dokumen->modul === 'REKAP_TPP' && Schema::hasTable('rekap_penghasilan_bulanan')) {
                $tglDok = Carbon::parse($dokumen->tanggal_dokumen);
                RekapPenghasilanBulanan::where('bulan', $tglDok->month)
                    ->where('tahun', $tglDok->year)
                    ->where('status_pencairan', 'Diverifikasi_Kepegawaian')
                    ->whereHas('pegawai', fn($q) => $q->where('unit_kerja_aktif_id',$dokumen->referensi_id))
                    ->update([
                        'status_pencairan' => 'Draft',
                    ]);
            } elseif ($dokumen->modul === 'TUGAS_BELAJAR' && Schema::hasTable('riwayat_tugas_belajar')) {
                $tubel = DB::table('riwayat_tugas_belajar')->where('id',$dokumen->referensi_id)->first();
                $ketBaru = trim(($tubel->keterangan ?? '') . ' [Ditolak Approval: ' . $request->catatan_penolakan . ']');
                DB::table('riwayat_tugas_belajar')
                    ->where('id', $dokumen->referensi_id)
                    ->update([
                        'status_tubel' => 'DITOLAK',
                        'keterangan'   => $ketBaru,
                        'updated_at'   => now(),
                    ]);
            } elseif (Schema::hasTable($dokumen->referensi_tabel)) {$updates = [];
                if (Schema::hasColumn($dokumen->referensi_tabel, 'status_approval')) {$updates['status_approval'] = 'Ditolak';
                } elseif (Schema::hasColumn($dokumen->referensi_tabel, 'status')) {$updates['status'] = 'Ditolak';
                }
                if (Schema::hasColumn($dokumen->referensi_tabel, 'catatan_penolakan')) {
                    $updates['catatan_penolakan'] =$request->catatan_penolakan;
                }
                if (!empty($updates)) {
                    DB::table($dokumen->referensi_tabel)->where('id', $dokumen->referensi_id)->update($updates);
                }
            }
        });

        return back()->with('success', 'Dokumen telah ditolak dan dikembalikan kepada pemohon.');
    }

    public function verifyQr(string $qrToken)
    {
        $dokumen = ApprovalDokumen::with(['pemohon', 'finalSigner', 'steps.approver'])
            ->where('qr_token', $qrToken)
            ->firstOrFail();

        return view('approval.verify_qr', compact('dokumen'));
    }
}