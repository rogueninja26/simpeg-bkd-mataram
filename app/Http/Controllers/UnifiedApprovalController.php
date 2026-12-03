<?php

namespace App\Http\Controllers;

use App\Models\ApprovalDokumen;
use App\Models\ApprovalStep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UnifiedApprovalController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $userPegawaiId = $user->pegawai_id ?? null;
        $userRole = $user->role->nama_role ?? '';

        // Antrean dokumen yang sedang menunggu giliran paraf/TTD user login
        $inboxQuery = ApprovalDokumen::with(['pemohon', 'steps.approver'])
            ->whereIn('status', ['MENUNGGU', 'DIPROSES'])
            ->when($request->modul, fn($q) => $q->where('modul', $request->modul))
            ->latest();

        // SuperAdmin & Pimpinan bisa memantau semua antrean aktif, pejabat biasa hanya miliknya
        if (!in_array($userRole, ['SuperAdmin', 'Pimpinan'])) {
            $inboxQuery->where('current_approver_pegawai_id', $userPegawaiId ?: 0);
        }

        $inbox = $inboxQuery->paginate(15)->withQueryString();

        // Riwayat dokumen yang sudah selesai diproses / ditolak
        $riwayat = ApprovalDokumen::with(['pemohon', 'finalSigner', 'steps.approver'])
            ->whereIn('status', ['DISETUJUI', 'DITOLAK'])
            ->when(!in_array($userRole, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan']), function ($q) use ($userPegawaiId) {
                $q->whereHas('steps', fn($s) => $s->where('approver_pegawai_id', $userPegawaiId ?: 0));
            })
            ->latest()
            ->limit(15)
            ->get();

        return view('approval.index', compact('inbox', 'riwayat', 'userPegawaiId'));
    }

    public function approveStep(Request $request, ApprovalDokumen $dokumen)
    {
        $request->validate([
            'password' => 'required|string',
            'catatan'  => 'nullable|string|max:500',
        ]);

        $user = auth()->user();
        $hashedPassword = $user->password ?? $user->password_hash ?? '';

        if (!Hash::check($request->password, $hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Otorisasi paraf/tanda tangan dibatalkan.']);
        }

        $activeStep = ApprovalStep::where('approval_dokumen_id', $dokumen->id)
            ->where('status', 'ACTIVE')
            ->firstOrFail();

        if ($activeStep->approver_pegawai_id !== ($user->pegawai_id ?? null)) {
            abort(403, 'Anda bukan pejabat yang berwenang pada tahap persetujuan saat ini.');
        }

        DB::transaction(function () use ($dokumen, $activeStep, $request) {
            $now = now();
            $stepHash = hash('sha256', implode('|', [
                $dokumen->nomor_tiket,
                $activeStep->id,
                $activeStep->approver_pegawai_id,
                $now->toIso8601String(),
                config('app.key'),
            ]));

            $activeStep->update([
                'status'                 => 'APPROVED',
                'password_verified_hash' => hash('sha256', $request->password . $now->timestamp),
                'step_signature_hash'    => $stepHash,
                'ip_address'             => $request->ip(),
                'catatan'                => $request->catatan,
                'acted_at'               => $now,
            ]);

            $nextStep = ApprovalStep::where('approval_dokumen_id', $dokumen->id)
                ->where('step_order', '>', $activeStep->step_order)
                ->where('status', 'PENDING')
                ->orderBy('step_order')
                ->first();

            if ($nextStep) {
                $nextStep->update(['status' => 'ACTIVE']);
                $dokumen->update([
                    'status'                      => 'DIPROSES',
                    'current_step_order'          => $nextStep->step_order,
                    'current_approver_pegawai_id' => $nextStep->approver_pegawai_id,
                ]);
            } else {
                $allApprovedHashes = ApprovalStep::where('approval_dokumen_id', $dokumen->id)
                    ->where('status', 'APPROVED')
                    ->pluck('step_signature_hash')
                    ->implode(':');

                $finalSignatureHash = hash('sha256', $dokumen->qr_token . '|' . $allApprovedHashes);

                $dokumen->update([
                    'status'                      => 'DISETUJUI',
                    'current_approver_pegawai_id' => null,
                    'signature_hash'              => $finalSignatureHash,
                    'final_signer_pegawai_id'     => $activeStep->approver_pegawai_id,
                    'final_signed_at'             => $now,
                ]);

                if (DB::getSchemaBuilder()->hasTable($dokumen->referensi_tabel)) {
                    DB::table($dokumen->referensi_tabel)
                        ->where('id', $dokumen->referensi_id)
                        ->update(['status' => 'Disetujui_Eselon_3']);
                }
            }
        });

        return back()->with('success', $activeStep->tipe_aksi === 'TTD_FINAL'
            ? 'Dokumen berhasil ditandatangani secara elektronik dan QR Code verifikasi telah diterbitkan.'
            : 'Paraf berhasil dibubuhkan dan dokumen diteruskan ke pejabat berikutnya.');
    }

    public function rejectStep(Request $request, ApprovalDokumen $dokumen)
    {
        $request->validate([
            'password'          => 'required|string',
            'catatan_penolakan' => 'required|string|max:500',
        ]);

        $user = auth()->user();
        $hashedPassword = $user->password ?? $user->password_hash ?? '';

        if (!Hash::check($request->password, $hashedPassword)) {
            return back()->withErrors(['password' => 'Password akun tidak sesuai. Penolakan dibatalkan.']);
        }

        $activeStep = ApprovalStep::where('approval_dokumen_id', $dokumen->id)
            ->where('status', 'ACTIVE')
            ->firstOrFail();

        DB::transaction(function () use ($dokumen, $activeStep, $request) {
            $activeStep->update([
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

            if (DB::getSchemaBuilder()->hasTable($dokumen->referensi_tabel)) {
                DB::table($dokumen->referensi_tabel)
                    ->where('id', $dokumen->referensi_id)
                    ->update(['status' => 'Ditolak']);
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