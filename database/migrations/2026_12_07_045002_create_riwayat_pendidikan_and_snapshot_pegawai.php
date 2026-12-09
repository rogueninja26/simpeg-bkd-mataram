<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateRiwayatPendidikanAndSnapshotPegawai extends Migration
{
    public function up()
    {
        // 1. Jika tabel riwayat_pendidikan BELUM ada, buat baru
        if (!Schema::hasTable('riwayat_pendidikan')) {
            Schema::create('riwayat_pendidikan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
                $table->string('jenjang', 20);
                $table->string('nama_institusi', 150);
                $table->string('jurusan_prodi', 150)->nullable();
                $table->string('nomor_ijazah', 100)->nullable();
                $table->date('tanggal_ijazah')->nullable();
                $table->smallInteger('tahun_lulus');
                $table->string('gelar_depan', 30)->nullable();
                $table->string('gelar_belakang', 50)->nullable();
                $table->string('file_ijazah_path')->nullable();
                $table->string('file_transkrip_path')->nullable();
                $table->boolean('is_pendidikan_terakhir')->default(false);
                $table->string('status_verifikasi', 20)->default('Terverifikasi');
                $table->text('catatan_verifikasi')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            // Jika tabel SUDAH ada, tambahkan hanya kolom-kolom baru yang belum tersedia
            Schema::table('riwayat_pendidikan', function (Blueprint $table) {
                if (!Schema::hasColumn('riwayat_pendidikan', 'jenjang')) {
                    $table->string('jenjang', 20)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'nama_institusi')) {
                    $table->string('nama_institusi', 150)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'jurusan_prodi')) {
                    $table->string('jurusan_prodi', 150)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'nomor_ijazah')) {
                    $table->string('nomor_ijazah', 100)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'tanggal_ijazah')) {
                    $table->date('tanggal_ijazah')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'tahun_lulus')) {
                    $table->smallInteger('tahun_lulus')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'gelar_depan')) {
                    $table->string('gelar_depan', 30)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'gelar_belakang')) {
                    $table->string('gelar_belakang', 50)->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'file_ijazah_path')) {
                    $table->string('file_ijazah_path')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'file_transkrip_path')) {
                    $table->string('file_transkrip_path')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'is_pendidikan_terakhir')) {
                    $table->boolean('is_pendidikan_terakhir')->default(false);
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'status_verifikasi')) {
                    $table->string('status_verifikasi', 20)->default('Terverifikasi');
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'catatan_verifikasi')) {
                    $table->text('catatan_verifikasi')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'verified_by')) {
                    $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable();
                }
                if (!Schema::hasColumn('riwayat_pendidikan', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        // 2. Tambahkan kolom snapshot pendidikan terakhir di tabel pegawai
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'pendidikan_terakhir_jenjang')) {
                $table->string('pendidikan_terakhir_jenjang', 20)->nullable();
            }
            if (!Schema::hasColumn('pegawai', 'pendidikan_terakhir_jurusan')) {
                $table->string('pendidikan_terakhir_jurusan', 150)->nullable();
            }
            if (!Schema::hasColumn('pegawai', 'pendidikan_terakhir_institusi')) {
                $table->string('pendidikan_terakhir_institusi', 150)->nullable();
            }
            if (!Schema::hasColumn('pegawai', 'tahun_lulus_terakhir')) {
                $table->smallInteger('tahun_lulus_terakhir')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $cols = array_filter([
                'pendidikan_terakhir_jenjang',
                'pendidikan_terakhir_jurusan',
                'pendidikan_terakhir_institusi',
                'tahun_lulus_terakhir',
            ], fn($c) => Schema::hasColumn('pegawai', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
}