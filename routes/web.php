<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\Monitoring\KontrakKerjaController;
use App\Http\Controllers\Monitoring\KgbController;
use App\Http\Controllers\Monitoring\KenaikanPangkatController;
use App\Http\Controllers\CutiPresensiController;
use App\Http\Controllers\SppdController;
use App\Http\Controllers\PenghasilanController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admin\MasterReferensiController;
use App\Http\Controllers\Admin\AuditLogController;

// Arahkan halaman utama (/) langsung ke /login
Route::get('/', function () {
    return redirect()->route('login');
});

// 1. Area Tamu (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// 2. Area Terautentikasi (Sudah Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Rute /dashboard otomatis mengarahkan ke dashboard sesuai role pengguna
    Route::get('/dashboard', function () {
        $role = Auth::user()->role->nama_role ?? '';

        if ($role === 'SuperAdmin') {
            return redirect()->route('admin.dashboard');
        } elseif ($role === 'Operator_Kepegawaian') {
            return redirect()->route('operator.dashboard');
        } elseif ($role === 'Pimpinan') {
            return redirect()->route('pimpinan.dashboard');
        } elseif ($role === 'Pegawai') {
            return redirect()->route('pegawai.dashboard');
        }

        return "Selamat datang! Role Anda belum diatur. <form action='/logout' method='POST'>".csrf_field()."<button type='submit'>Logout</button></form>";
    })->name('dashboard');

    // Area SuperAdmin
    Route::middleware('role:SuperAdmin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    });

    // Area Operator Kepegawaian
    Route::middleware('role:Operator_Kepegawaian')->prefix('operator')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('operator.dashboard');
    });

    // Area Pimpinan
    Route::middleware('role:Pimpinan')->prefix('pimpinan')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('pimpinan.dashboard');
    });

    // Area Pegawai (Mandiri)
    Route::middleware('role:Pegawai')->prefix('pegawai')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('pegawai.dashboard');
    });

    // Modul Pengelolaan Data Induk & e-File (Akses Multi-Role selain Pegawai biasa)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
        Route::get('/data-pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
        // Arsip / Non-aktifkan pegawai (Soft Delete)
        Route::delete('/data-pegawai/{id}/archive', [PegawaiController::class, 'archive'])->name('pegawai.archive');
    });

    // Pulihkan Data Arsip Pegawai (Khusus SuperAdmin & Pimpinan)
    Route::middleware('role:SuperAdmin,Pimpinan')->group(function () {
        Route::patch('/data-pegawai/{id}/restore', [PegawaiController::class, 'restore'])->name('pegawai.restore');
    });

    // Hapus Permanen Data Pegawai (Khusus SuperAdmin)
    Route::middleware('role:SuperAdmin')->group(function () {
        Route::delete('/data-pegawai/{id}/force-delete', [PegawaiController::class, 'forceDestroy'])->name('pegawai.force-delete');
    });

    // Aksi Tambah & Edit Data Induk Pegawai (Khusus SuperAdmin & Operator_Kepegawaian)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
        Route::post('/data-pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::put('/data-pegawai/{id}', [PegawaiController::class, 'update'])->name('pegawai.update');
        // Manajemen Dokumen e-File
        Route::post('/data-pegawai/{pegawai_id}/efile', [PegawaiController::class, 'uploadEfile'])->name('pegawai.efile.upload');
        Route::patch('/data-pegawai/efile/{id}/verifikasi', [PegawaiController::class, 'verifikasiEfile'])->name('pegawai.efile.verifikasi');
    });

    // 3. Modul Monitoring Kontrak, KGB & Kenaikan Pangkat (Tahap 2)
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        // Akses Lihat (Semua Role: SuperAdmin, Operator_Kepegawaian, Pimpinan, Pegawai)
        Route::get('/kontrak', [KontrakKerjaController::class, 'index'])->name('kontrak.index');
        Route::get('/kgb', [KgbController::class, 'index'])->name('kgb.index');
        Route::get('/kenaikan-pangkat', [KenaikanPangkatController::class, 'index'])->name('kp.index');

        // Akses CRUD & Perpanjangan (Khusus SuperAdmin & Operator_Kepegawaian)
        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            // Kontrak Kerja
            Route::post('/kontrak', [KontrakKerjaController::class, 'store'])->name('kontrak.store');
            Route::put('/kontrak/{id}', [KontrakKerjaController::class, 'update'])->name('kontrak.update');
            Route::delete('/kontrak/{id}', [KontrakKerjaController::class, 'destroy'])->name('kontrak.destroy');

            // KGB
            Route::post('/kgb', [KgbController::class, 'store'])->name('kgb.store');
            Route::put('/kgb/{id}', [KgbController::class, 'update'])->name('kgb.update');
            Route::delete('/kgb/{id}', [KgbController::class, 'destroy'])->name('kgb.destroy');

            // Kenaikan Pangkat
            Route::post('/kenaikan-pangkat', [KenaikanPangkatController::class, 'store'])->name('kp.store');
            Route::put('/kenaikan-pangkat/{id}', [KenaikanPangkatController::class, 'update'])->name('kp.update');
            Route::delete('/kenaikan-pangkat/{id}', [KenaikanPangkatController::class, 'destroy'])->name('kp.destroy');
        });
    });

    // 4. Modul Cuti, Izin & Presensi (Tahap 3)
    Route::prefix('cuti-presensi')->name('cuti-presensi.')->group(function () {
        // Semua Role bisa melihat & mengajukan cuti mandiri
        Route::get('/', [CutiPresensiController::class, 'index'])->name('index');
        Route::post('/ajukan', [CutiPresensiController::class, 'store'])->name('store');

        // Proses Approval (SuperAdmin, Operator_Kepegawaian, Pimpinan)
        Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
            Route::post('/approval/{id}', [CutiPresensiController::class, 'prosesApproval'])->name('approval');
        });

        // Input Rekap Presensi Bulanan (Khusus SuperAdmin & Operator_Kepegawaian)
        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::post('/rekap-bulanan', [CutiPresensiController::class, 'storeRekapPresensi'])->name('rekap.store');
        });
    });

    // 5. Modul Perjalanan Dinas / SPPD (Tahap 4)
    Route::prefix('sppd')->name('sppd.')->group(function () {
        // Semua Role bisa melihat daftar SPPD
        Route::get('/', [SppdController::class, 'index'])->name('index');

        // Akses Buat, Edit & Hapus SPT/SPPD (Khusus SuperAdmin & Operator_Kepegawaian)
        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::get('/create', [SppdController::class, 'create'])->name('create');
            Route::post('/', [SppdController::class, 'store'])->name('store');
            Route::get('/{sppd}/edit', [SppdController::class, 'edit'])->name('edit');
            Route::put('/{sppd}', [SppdController::class, 'update'])->name('update');
            Route::delete('/{sppd}', [SppdController::class, 'destroy'])->name('destroy');
        });

        // Akses Detail & Cetak SPT (Semua Role sesuai kepemilikan)
        Route::get('/{sppd}/cetak-spt', [SppdController::class, 'cetakSpt'])->name('cetak-spt');
        Route::get('/{sppd}', [SppdController::class, 'show'])->name('show');
    });

    // 6. Modul Rekap TPP & Honorarium Bulanan (Tahap 5)
    Route::prefix('penghasilan')->name('penghasilan.')->group(function () {

        // Akses khusus Pegawai melihat slip penghasilan pribadi
        Route::middleware(['role:Pegawai,Operator_Kepegawaian,Pimpinan,SuperAdmin'])->group(function () {
            Route::get('/slip-saya', [PenghasilanController::class, 'slipSaya'])->name('slip-saya');
            Route::get('/{rekap}/detail', [PenghasilanController::class, 'show'])->name('show');
        });

        // Akses Monitoring, Cetak Nominatif & Persetujuan Pencairan (Operator, Pimpinan, SuperAdmin)
        Route::middleware(['role:SuperAdmin,Operator_Kepegawaian,Pimpinan'])->group(function () {
            Route::get('/', [PenghasilanController::class, 'index'])->name('index');
            Route::get('/cetak-nominatif', [PenghasilanController::class, 'cetakNominatif'])->name('cetak-nominatif');
            Route::patch('/{rekap}/status', [PenghasilanController::class, 'ubahStatus'])->name('ubah-status');
            Route::post('/status-massal', [PenghasilanController::class, 'ubahStatusMassal'])->name('ubah-status-massal');
        });

        // Akses Generate & Koreksi Komponen Perhitungan (Operator Kepegawaian & SuperAdmin)
        Route::middleware(['role:SuperAdmin,Operator_Kepegawaian'])->group(function () {
            Route::post('/generate', [PenghasilanController::class, 'generate'])->name('generate');
            Route::put('/{rekap}', [PenghasilanController::class, 'update'])->name('update');
        });
    });

    // 7. Modul Administrasi Sistem (Tahap 6 - Khusus SuperAdmin)
    Route::middleware('role:SuperAdmin')
        ->prefix('admin-sistem')
        ->name('admin.')
        ->group(function () {
            // Manajemen Akun & Peran
            Route::get('/users', [UserAccountController::class, 'index'])->name('users.index');
            Route::post('/users', [UserAccountController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserAccountController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-active', [UserAccountController::class, 'toggleActive'])->name('users.toggle-active');
            Route::patch('/users/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('users.reset-password');

            // Master Referensi BKN
            Route::get('/master-referensi', [MasterReferensiController::class, 'index'])->name('master.index');
            Route::post('/master-referensi', [MasterReferensiController::class, 'store'])->name('master.store');
            Route::put('/master-referensi/{id}', [MasterReferensiController::class, 'update'])->name('master.update');
            Route::delete('/master-referensi/{id}', [MasterReferensiController::class, 'destroy'])->name('master.destroy');

            // Peninjau Audit Logs Global
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });

});