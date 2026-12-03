<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUnifiedApprovalTables extends Migration
{
    public function up()
    {
        // 1. Konfigurasi Hierarki Atasan per Pegawai (Dikelola SuperAdmin / Operator_Kepegawaian)
        Schema::create('pegawai_hierarki_atasan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pegawai_id')->unique();
            $table->string('kategori_jabatan', 30)->default('STRUKTURAL_PELAKSANA'); // STRUKTURAL_PELAKSANA | FUNGSIONAL
            $table->unsignedBigInteger('atasan_eselon_4_id')->nullable(); // Null jika Fungsional
            $table->unsignedBigInteger('atasan_eselon_3_id')->nullable(); // Kabid / Sekretaris
            $table->string('unit_bidang', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('pegawai_id')->references('id')->on('pegawai')->onDelete('cascade');
            $table->foreign('atasan_eselon_4_id')->references('id')->on('pegawai')->onDelete('set null');
            $table->foreign('atasan_eselon_3_id')->references('id')->on('pegawai')->onDelete('set null');
        });

        // 2. Konfigurasi Pejabat Kunci Lintas Bidang (Kepala Badan, Sekretaris, Kasubag Umpeg)
        Schema::create('pejabat_struktural_bkd', function (Blueprint $table) {
            $table->id();
            $table->string('kode_posisi', 50)->unique(); // KEPALA_BADAN, SEKRETARIS, KASUBAG_UMPEG
            $table->string('nama_posisi', 150);
            $table->unsignedBigInteger('pegawai_id')->nullable();
            $table->string('nomenklatur_ttd', 255);
            $table->timestamps();

            $table->foreign('pegawai_id')->references('id')->on('pegawai')->onDelete('set null');
        });

        // 3. Header Unified Approval (Polimorfik untuk Model DK, Cuti, SPPD, Rekap TPP)
        Schema::create('approval_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_tiket', 50)->unique();
            $table->string('modul', 40); // MODEL_DK, CUTI, SPPD_DALAM, SPPD_LUAR, REKAP_TPP
            $table->string('referensi_tabel', 80);
            $table->unsignedBigInteger('referensi_id');
            $table->string('judul_dokumen', 255);
            $table->unsignedBigInteger('pemohon_pegawai_id');
            $table->unsignedBigInteger('diajukan_oleh_user_id');

            $table->integer('current_step_order')->default(1);
            $table->unsignedBigInteger('current_approver_pegawai_id')->nullable();
            $table->string('status', 30)->default('MENUNGGU'); // MENUNGGU, DIPROSES, DISETUJUI, DITOLAK, DIBATALKAN

            $table->string('qr_token', 100)->unique()->nullable();
            $table->string('signature_hash', 128)->nullable();
            $table->string('prefix_atas_nama', 200)->nullable();
            $table->unsignedBigInteger('final_signer_pegawai_id')->nullable();
            $table->timestamp('final_signed_at')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['modul', 'referensi_id']);
            $table->index(['current_approver_pegawai_id', 'status']);
        });

        // 4. Rincian Chain-of-Custody Paraf & TTD per Dokumen
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('approval_dokumen_id');
            $table->integer('step_order');
            $table->string('tipe_aksi', 20); // PARAF | TTD_FINAL
            $table->string('peran_label', 120);
            $table->unsignedBigInteger('approver_pegawai_id')->nullable();
            $table->string('status', 20)->default('PENDING'); // PENDING, ACTIVE, APPROVED, SKIPPED, REJECTED
            $table->string('alasan_skip', 255)->nullable();
            $table->string('password_verified_hash', 128)->nullable();
            $table->string('step_signature_hash', 128)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();

            $table->foreign('approval_dokumen_id')->references('id')->on('approval_dokumen')->onDelete('cascade');
            $table->foreign('approver_pegawai_id')->references('id')->on('pegawai')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('approval_steps');
        Schema::dropIfExists('approval_dokumen');
        Schema::dropIfExists('pejabat_struktural_bkd');
        Schema::dropIfExists('pegawai_hierarki_atasan');
    }
}