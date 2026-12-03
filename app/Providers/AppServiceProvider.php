<?php

namespace App\Providers;

use App\Models\ApprovalStep;
use App\Models\PegawaiHierarkiAtasan;
use App\Models\PejabatStrukturalBkd;
use App\Services\MonitoringAlertService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer('layouts.app', function ($view) {
            $roleName = Auth::user()->role->nama_role ?? '';

            // 1. Data Alert Monitoring Kontrak, KGB & KP (Existing)
            if (Auth::check() && in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan'])) {
                $monitoringAlerts = MonitoringAlertService::getAlerts();
            } else {
                $monitoringAlerts = [
                    'total'   => 0,
                    'kontrak' => 0,
                    'kgb'     => 0,
                    'kp'      => 0,
                    'items'   => collect(),
                ];
            }

            // 2. Data Hak Akses & Badge Counter Pusat Approval (Baru)
            $canAccessApproval = false;
            $activeApprovalCount = 0;

            if (Auth::check() && Schema::hasTable('approval_steps')) {
                $user = Auth::user();
                $pegawaiId = $user->pegawai_id ?? null;

                if (in_array($roleName, ['SuperAdmin', 'Operator_Kepegawaian', 'Pimpinan'])) {
                    $canAccessApproval = true;
                }

                if ($pegawaiId) {
                    $activeApprovalCount = ApprovalStep::where('approver_pegawai_id', $pegawaiId)
                        ->where('status', 'ACTIVE')
                        ->whereHas('dokumen', function ($q) {
                            $q->whereIn('status', ['MENUNGGU', 'DIPROSES']);
                        })
                        ->count();

                    if (!$canAccessApproval) {
                        $isPejabatKunci = PejabatStrukturalBkd::where('pegawai_id', $pegawaiId)->exists();

                        $hasBawahan = PegawaiHierarkiAtasan::where('is_active', true)
                            ->where(function ($q) use ($pegawaiId) {
                                $q->where('atasan_eselon_4_id', $pegawaiId)
                                  ->orWhere('atasan_eselon_3_id', $pegawaiId);
                            })
                            ->exists();

                        $hasHistoryApproval = ApprovalStep::where('approver_pegawai_id', $pegawaiId)->exists();

                        $canAccessApproval = $isPejabatKunci || $hasBawahan || $hasHistoryApproval || $activeApprovalCount > 0;
                    }
                }
            }

            $view->with([
                'monitoringAlerts'    => $monitoringAlerts,
                'canAccessApproval'   => $canAccessApproval,
                'activeApprovalCount' => $activeApprovalCount,
            ]);
        });
    }
}