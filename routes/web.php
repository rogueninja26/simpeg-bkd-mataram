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
use App\Http\Controllers\Administrasi\HariLiburController;
use App\Http\Controllers\Referensi\MasterJabatanController;
use App\Http\Controllers\Referensi\MasterTppController;
use App\Http\Controllers\Referensi\MasterOrganisasiController;
use App\Http\Controllers\ModelDkController;
use App\Http\Controllers\KonfigurasiApprovalController;
use App\Http\Controllers\UnifiedApprovalController;
use App\Http\Controllers\TugasBelajarController;
use App\Http\Controllers\PelatihanJpController;
use App\Http\Controllers\RiwayatPendidikanController;

// Arahkan halaman utama (/) langsung ke /login
Route::get('/', function () {
    return redirect()->route('login');
});

// 1. Area Tamu (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// 1B. Area Publik Verifikasi Dokumen & QR Code TTE (Di luar middleware auth)
Route::get('/verifikasi-dokumen/{qrToken}', [UnifiedApprovalController::class, 'verifyQr'])
    ->name('approval.verify-qr');

// 2. Area Terautentikasi (Sudah Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Rute /dashboard otomatis mengarahkan ke halaman utama sesuai role pengguna
    Route::get('/dashboard', function () {
        $role = Auth::user()->role->nama_role ?? '';

        if ($role === 'SuperAdmin') {
            return redirect()->route('admin.dashboard');
        } elseif ($role === 'Operator_Kepegawaian') {
            return redirect()->route('operator.dashboard');
        } elseif ($role === 'Pimpinan') {
            return redirect()->route('pimpinan.dashboard');
        } elseif ($role === 'Pegawai') {
            return redirect()->route('pegawai.profil-saya');
        }

        return "Selamat datang! Role Anda belum diatur. <form action='/logout' method='POST'>".csrf_field()."<button type='submit'>Logout</button></form>";
    })->name('dashboard');

    // Ekspor & Cetak Matriks Bezetting dengan Otorisasi Password & QR TTE (SuperAdmin, Operator_Kepegawaian, Pimpinan)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
        Route::match(['get', 'post'], '/dashboard/bezetting/export', [DashboardController::class, 'exportBezetting'])
            ->name('dashboard.bezetting.export');
        Route::post('/dashboard/bezetting/cetak', [DashboardController::class, 'cetakBezetting'])
            ->name('dashboard.bezetting.cetak');
    });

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

    // Area Pegawai (Mandiri) — langsung arahkan ke Profil & e-File Saya
    Route::middleware('role:Pegawai')->prefix('pegawai')->group(function () {
        Route::get('/dashboard', function () {
            return redirect()->route('pegawai.profil-saya');
        })->name('pegawai.dashboard');
    });

    // Layanan Mandiri Profil & e-File Saya (Untuk Semua Akun yang Terhubung ke Data Pegawai)
    Route::prefix('profil-saya')->name('pegawai.profil-saya')->group(function () {
        Route::get('/', [PegawaiController::class, 'profilSaya']);
        Route::put('/', [PegawaiController::class, 'updateProfilSaya'])->name('.update');
        Route::post('/efile', [PegawaiController::class, 'uploadEfileSaya'])->name('.efile.upload');
        Route::delete('/efile/{id}', [PegawaiController::class, 'destroyEfileSaya'])->name('.efile.destroy');
    });

    // Modul Pengelolaan Data Induk & e-File (Akses Multi-Role selain Pegawai biasa)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
        Route::get('/data-pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
        Route::get('/data-pegawai/export/rekap-master', [PegawaiController::class, 'exportRekapMaster'])->name('pegawai.export-rekap-master');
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
        Route::post('/data-pegawai/{pegawai_id}/efile', [PegawaiController::class, 'uploadEfile'])->name('pegawai.efile.upload');
        Route::patch('/data-pegawai/efile/{id}/verifikasi', [PegawaiController::class, 'verifikasiEfile'])->name('pegawai.efile.verifikasi');
    });

    // 3. Modul Monitoring Kontrak, KGB & Kenaikan Pangkat (Tahap 2)
    Route::prefix('monitoring')->name('monitoring.')->group(function () {
        Route::get('/kontrak', [KontrakKerjaController::class, 'index'])->name('kontrak.index');
        Route::get('/kgb', [KgbController::class, 'index'])->name('kgb.index');
        Route::get('/kenaikan-pangkat', [KenaikanPangkatController::class, 'index'])->name('kp.index');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::post('/kontrak', [KontrakKerjaController::class, 'store'])->name('kontrak.store');
            Route::put('/kontrak/{id}', [KontrakKerjaController::class, 'update'])->name('kontrak.update');
            Route::delete('/kontrak/{id}', [KontrakKerjaController::class, 'destroy'])->name('kontrak.destroy');

            Route::post('/kgb', [KgbController::class, 'store'])->name('kgb.store');
            Route::put('/kgb/{id}', [KgbController::class, 'update'])->name('kgb.update');
            Route::delete('/kgb/{id}', [KgbController::class, 'destroy'])->name('kgb.destroy');

            Route::post('/kenaikan-pangkat', [KenaikanPangkatController::class, 'store'])->name('kp.store');
            Route::put('/kenaikan-pangkat/{id}', [KenaikanPangkatController::class, 'update'])->name('kp.update');
            Route::delete('/kenaikan-pangkat/{id}', [KenaikanPangkatController::class, 'destroy'])->name('kp.destroy');

            Route::post('/kenaikan-pangkat/{id}/pak', [KenaikanPangkatController::class, 'storePak'])->name('kp.pak.store');
            Route::delete('/kenaikan-pangkat/pak/{pakId}', [KenaikanPangkatController::class, 'destroyPak'])->name('kp.pak.destroy');
            Route::patch('/kenaikan-pangkat/{id}/kesiapan-jenjang', [KenaikanPangkatController::class, 'updateKesiapanJenjang'])->name('kp.kesiapan.update');
        });
    });

    // 4. Modul Cuti, Izin & Presensi (Tahap 3)
    Route::prefix('cuti-presensi')->name('cuti-presensi.')->group(function () {
        Route::get('/', [CutiPresensiController::class, 'index'])->name('index');
        Route::post('/ajukan', [CutiPresensiController::class, 'store'])->name('store');
        Route::get('/{id}/cetak', [CutiPresensiController::class, 'cetak'])->name('cetak');
        Route::delete('/{id}', [CutiPresensiController::class, 'destroy'])->name('destroy');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
            Route::post('/approval/{id}', [CutiPresensiController::class, 'prosesApproval'])->name('approval');
        });

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::post('/rekap-bulanan', [CutiPresensiController::class, 'storeRekapPresensi'])->name('rekap.store');
        });
    });

    // 5. Modul Perjalanan Dinas / SPPD (Tahap 4)
    Route::prefix('sppd')->name('sppd.')->group(function () {
        Route::get('/', [SppdController::class, 'index'])->name('index');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::get('/create', [SppdController::class, 'create'])->name('create');
            Route::post('/', [SppdController::class, 'store'])->name('store');
            Route::get('/{sppd}/edit', [SppdController::class, 'edit'])->name('edit');
            Route::put('/{sppd}', [SppdController::class, 'update'])->name('update');
        });

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pegawai')->group(function () {
            Route::delete('/{sppd}', [SppdController::class, 'destroy'])->name('destroy');
        });

        Route::get('/{sppd}/cetak-spt', [SppdController::class, 'cetakSpt'])->name('cetak-spt');
        Route::get('/{sppd}', [SppdController::class, 'show'])->name('show');
    });

    // 6. Modul Rekap TPP & Honorarium Bulanan (Tahap 5)
    Route::prefix('penghasilan')->name('penghasilan.')->group(function () {
        Route::middleware(['role:Pegawai,Operator_Kepegawaian,Pimpinan,SuperAdmin'])->group(function () {
            Route::get('/slip-saya', [PenghasilanController::class, 'slipSaya'])->name('slip-saya');
            Route::get('/{rekap}/detail', [PenghasilanController::class, 'show'])->name('show');
        });

        Route::middleware(['role:SuperAdmin,Operator_Kepegawaian,Pimpinan'])->group(function () {
            Route::get('/', [PenghasilanController::class, 'index'])->name('index');
            Route::get('/cetak-nominatif', [PenghasilanController::class, 'cetakNominatif'])->name('cetak-nominatif');
            Route::patch('/{rekap}/status', [PenghasilanController::class, 'ubahStatus'])->name('ubah-status');
            Route::post('/status-massal', [PenghasilanController::class, 'ubahStatusMassal'])->name('ubah-status-massal');
        });

        Route::middleware(['role:SuperAdmin,Operator_Kepegawaian'])->group(function () {
            Route::post('/generate', [PenghasilanController::class, 'generate'])->name('generate');
            Route::post('/ajukan-approval-bidang', [PenghasilanController::class, 'ajukanApprovalBidang'])->name('ajukan-approval-bidang');
            Route::put('/{rekap}', [PenghasilanController::class, 'update'])->name('update');
        });
    });

    // 7. Modul Administrasi Sistem (Tahap 6 - Khusus SuperAdmin)
    Route::middleware('role:SuperAdmin')
        ->prefix('admin-sistem')
        ->name('admin.')
        ->group(function () {
            Route::get('/users', [UserAccountController::class, 'index'])->name('users.index');
            Route::post('/users', [UserAccountController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserAccountController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-active', [UserAccountController::class, 'toggleActive'])->name('users.toggle-active');
            Route::patch('/users/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('users.reset-password');

            Route::get('/master-referensi', [MasterReferensiController::class, 'index'])->name('master.index');
            Route::post('/master-referensi', [MasterReferensiController::class, 'store'])->name('master.store');
            Route::put('/master-referensi/{id}', [MasterReferensiController::class, 'update'])->name('master.update');
            Route::delete('/master-referensi/{id}', [MasterReferensiController::class, 'destroy'])->name('master.destroy');

            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });

    // 8. Modul Master Referensi BKN Baru (SuperAdmin & Operator_Kepegawaian)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian')
        ->prefix('referensi')
        ->name('referensi.')
        ->group(function () {
            Route::prefix('jabatan')->name('jabatan.')->group(function () {
                Route::get('/{jenis}', [MasterJabatanController::class, 'index'])
                    ->where('jenis', 'struktural|fungsional|pelaksana|non-asn')
                    ->name('index');
                Route::post('/{jenis}', [MasterJabatanController::class, 'store'])
                    ->where('jenis', 'struktural|fungsional|pelaksana|non-asn')
                    ->name('store');
                Route::put('/{jenis}/{id}', [MasterJabatanController::class, 'update'])
                    ->where('jenis', 'struktural|fungsional|pelaksana|non-asn')
                    ->name('update');
                Route::delete('/{jenis}/{id}', [MasterJabatanController::class, 'destroy'])
                    ->where('jenis', 'struktural|fungsional|pelaksana|non-asn')
                    ->name('destroy');
            });

            Route::prefix('tpp')->name('tpp.')->group(function () {
                Route::get('/pagu-kelas', [MasterTppController::class, 'indexKelas'])->name('kelas.index');
                Route::post('/pagu-kelas', [MasterTppController::class, 'storeKelas'])->name('kelas.store');
                Route::put('/pagu-kelas/{id}', [MasterTppController::class, 'updateKelas'])->name('kelas.update');
                Route::delete('/pagu-kelas/{id}', [MasterTppController::class, 'destroyKelas'])->name('kelas.destroy');
                Route::post('/pagu-kelas/salin-tahun', [MasterTppController::class, 'salinTahunKelas'])->name('kelas.salin-tahun');

                Route::get('/komponen', [MasterTppController::class, 'indexKomponen'])->name('komponen.index');
                Route::post('/komponen', [MasterTppController::class, 'storeKomponen'])->name('komponen.store');
                Route::put('/komponen/{id}', [MasterTppController::class, 'updateKomponen'])->name('komponen.update');
                Route::delete('/komponen/{id}', [MasterTppController::class, 'destroyKomponen'])->name('komponen.destroy');

                Route::get('/potongan', [MasterTppController::class, 'indexPotongan'])->name('potongan.index');
                Route::post('/potongan', [MasterTppController::class, 'storePotongan'])->name('potongan.store');
                Route::put('/potongan/{id}', [MasterTppController::class, 'updatePotongan'])->name('potongan.update');
                Route::delete('/potongan/{id}', [MasterTppController::class, 'destroyPotongan'])->name('potongan.destroy');
            });

            Route::prefix('organisasi')->name('organisasi.')->group(function () {
                Route::get('/unit-kerja', [MasterOrganisasiController::class, 'indexUnitKerja'])->name('unit-kerja.index');
                Route::post('/unit-kerja', [MasterOrganisasiController::class, 'storeUnitKerja'])->name('unit-kerja.store');
                Route::put('/unit-kerja/{id}', [MasterOrganisasiController::class, 'updateUnitKerja'])->name('unit-kerja.update');
                Route::delete('/unit-kerja/{id}', [MasterOrganisasiController::class, 'destroyUnitKerja'])->name('unit-kerja.destroy');

                Route::get('/golongan', [MasterOrganisasiController::class, 'indexGolongan'])->name('golongan.index');
                Route::post('/golongan', [MasterOrganisasiController::class, 'storeGolongan'])->name('golongan.store');
                Route::put('/golongan/{id}', [MasterOrganisasiController::class, 'updateGolongan'])->name('golongan.update');
                Route::delete('/golongan/{id}', [MasterOrganisasiController::class, 'destroyGolongan'])->name('golongan.destroy');

                Route::get('/pola-kerja', [MasterOrganisasiController::class, 'indexPolaKerja'])->name('pola-kerja.index');
                Route::post('/pola-kerja', [MasterOrganisasiController::class, 'storePolaKerja'])->name('pola-kerja.store');
                Route::put('/pola-kerja/{id}', [MasterOrganisasiController::class, 'updatePolaKerja'])->name('pola-kerja.update');
                Route::delete('/pola-kerja/{id}', [MasterOrganisasiController::class, 'destroyPolaKerja'])->name('pola-kerja.destroy');
            });

            // Master Referensi Pendidikan (Kampus & Jurusan - public/data/pendidikan.json)
            Route::prefix('pendidikan')->name('pendidikan.')->group(function () {
                Route::get('/', [RiwayatPendidikanController::class, 'masterIndex'])->name('index');
                Route::post('/', [RiwayatPendidikanController::class, 'storeMasterItem'])->name('store');
                Route::delete('/', [RiwayatPendidikanController::class, 'destroyMasterItem'])->name('destroy');
            });
        });

    // 9. Modul Daftar Keluarga (Model DK)
    Route::prefix('model-dk')->name('model-dk.')->group(function () {
        Route::get('/', [ModelDkController::class, 'index'])->name('index');
        Route::get('/auto-pull/{pegawaiId}', [ModelDkController::class, 'autoPull'])->name('auto-pull');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pegawai')->group(function () {
            Route::post('/', [ModelDkController::class, 'store'])->name('store');
            Route::put('/{id}', [ModelDkController::class, 'update'])->name('update');
            Route::post('/{id}/approval', [ModelDkController::class, 'prosesApproval'])->name('approval');
            Route::post('/{id}/ajukan-approval', [ModelDkController::class, 'ajukanApproval'])->name('ajukan-approval');
            Route::delete('/{id}', [ModelDkController::class, 'destroy'])->name('destroy');
        });
    });

    // 10. Modul Pusat Approval Terpadu (Paraf & TTD Elektronik Lintas Modul)
    Route::prefix('pusat-approval')->name('approval.')->group(function () {
        Route::get('/', [UnifiedApprovalController::class, 'index'])->name('index');
        Route::post('/{dokumen}/approve', [UnifiedApprovalController::class, 'approveStep'])->name('approve');
        Route::post('/{dokumen}/reject', [UnifiedApprovalController::class, 'rejectStep'])->name('reject');
    });

    // 11. Konfigurasi Hierarki & Pejabat Approval (Khusus SuperAdmin & Operator_Kepegawaian)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian')
        ->prefix('administrasi/konfigurasi-approval')
        ->name('administrasi.konfigurasi-approval.')
        ->group(function () {
            Route::get('/', [KonfigurasiApprovalController::class, 'index'])->name('index');
            Route::post('/pejabat-kunci', [KonfigurasiApprovalController::class, 'updatePejabatKunci'])->name('pejabat');
            Route::post('/hierarki-pegawai', [KonfigurasiApprovalController::class, 'simpanHierarkiPegawai'])->name('pegawai');
            Route::post('/hierarki-massal', [KonfigurasiApprovalController::class, 'simpanHierarkiMassal'])->name('massal');
        });

    // 12. Manajemen Hari Libur & Kalender Kerja (Khusus SuperAdmin & Operator_Kepegawaian)
    Route::middleware('role:SuperAdmin,Operator_Kepegawaian')
        ->prefix('administrasi/hari-libur')
        ->name('administrasi.hari-libur.')
        ->group(function () {
            Route::get('/', [HariLiburController::class, 'index'])->name('index');
            Route::post('/sync', [HariLiburController::class, 'sync'])->name('sync');
            Route::post('/', [HariLiburController::class, 'store'])->name('store');
            Route::put('/{hariLibur}', [HariLiburController::class, 'update'])->name('update');
            Route::patch('/{hariLibur}/toggle', [HariLiburController::class, 'toggleAktif'])->name('toggle');
            Route::delete('/{hariLibur}', [HariLiburController::class, 'destroy'])->name('destroy');
        });

    // 13. Modul Pengembangan Kompetensi: Tugas Belajar, Pencantuman Gelar, Pelatihan 20 JP & Riwayat Pendidikan
    Route::prefix('pengembangan-kompetensi')->name('pengembangan.')->group(function () {
        // 13.1 Tugas Belajar & Pencantuman Gelar
        Route::get('/tugas-belajar', [TugasBelajarController::class, 'index'])->name('tubel.index');
        Route::get('/tugas-belajar/cek-kelayakan/{pegawaiId}', [TugasBelajarController::class, 'cekKelayakan'])->name('tubel.cek_kelayakan');
        Route::post('/tugas-belajar', [TugasBelajarController::class, 'store'])->name('tubel.store');
        Route::get('/tugas-belajar/{id}/cetak-sk', [TugasBelajarController::class, 'cetakSk'])->name('tubel.cetak_sk');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::patch('/tugas-belajar/{id}/terbitkan-sk', [TugasBelajarController::class, 'terbitkanSk'])->name('tubel.terbitkan_sk');
            Route::patch('/tugas-belajar/{id}/pencantuman-gelar', [TugasBelajarController::class, 'pencantumanGelar'])->name('tubel.pencantuman_gelar');
        });

        // 13.2 Rekapitulasi Pelatihan & Logbook 20 JP ASN (IP ASN)
        Route::get('/pelatihan-jp', [PelatihanJpController::class, 'index'])->name('jp.index');
        Route::post('/pelatihan-jp', [PelatihanJpController::class, 'store'])->name('jp.store');
        Route::delete('/pelatihan-jp/{id}', [PelatihanJpController::class, 'destroy'])->name('jp.destroy');

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian,Pimpinan')->group(function () {
            Route::get('/pelatihan-jp/cetak-nominatif', [PelatihanJpController::class, 'cetakNominatif'])->name('jp.cetak_nominatif');
        });

        Route::middleware('role:SuperAdmin,Operator_Kepegawaian')->group(function () {
            Route::patch('/pelatihan-jp/{id}/verifikasi', [PelatihanJpController::class, 'verifikasi'])->name('jp.verifikasi');
        });

        // 13.3 Riwayat Pendidikan Pegawai (IP ASN)
        Route::get('/riwayat-pendidikan', [RiwayatPendidikanController::class, 'index'])->name('pendidikan.index');
        Route::post('/riwayat-pendidikan', [RiwayatPendidikanController::class, 'store'])->name('pendidikan.store');
        Route::put('/riwayat-pendidikan/{id}', [RiwayatPendidikanController::class, 'update'])->name('pendidikan.update');
        Route::delete('/riwayat-pendidikan/{id}', [RiwayatPendidikanController::class, 'destroy'])->name('pendidikan.destroy');
    });

});