<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpgradeKenaikanPangkatFungsionalSystem extends Migration
{
    public function up()
    {
        // 1. Pembaruan Tabel Eksisting: riwayat_pangkat
        Schema::table('riwayat_pangkat', function (Blueprint $table) {
            $table->string('jalur_kp', 30)->default('REGULER_STRUKTURAL')->after('golongan_id');
            $table->string('jenjang_jf_saat_ini', 50)->nullable()->after('jalur_kp');
            $table->decimal('koefisien_tahunan', 8, 3)->nullable()->after('jenjang_jf_saat_ini');
            $table->decimal('ak_dasar_awal', 10, 3)->default(0)->after('koefisien_tahunan');
            $table->decimal('target_ak', 10, 3)->nullable()->after('ak_dasar_awal');
            $table->decimal('ak_terkumpul', 10, 3)->default(0)->after('target_ak');

            $table->boolean('perlu_naik_jenjang')->default(false)->after('ak_terkumpul');
            $table->boolean('status_formasi_jabatan')->default(false)->after('perlu_naik_jenjang');
            $table->boolean('status_ukom')->default(false)->after('status_formasi_jabatan');
            $table->boolean('status_sk_jenjang')->default(false)->after('status_ukom');
            $table->string('nomor_sk_jenjang', 100)->nullable()->after('status_sk_jenjang');
            $table->date('tanggal_sk_jenjang')->nullable()->after('nomor_sk_jenjang');

            $table->date('tanggal_periode_bkn_murni')->nullable()->after('proyeksi_kp_berikutnya');
        });

        // 2. Tabel Baru: riwayat_pak_fungsional
        Schema::create('riwayat_pak_fungsional', function (Blueprint $table) {
            $table->id();
            $table->integer('riwayat_pangkat_id');
            $table->integer('pegawai_id');

            $table->smallInteger('tahun_penilaian');
            $table->smallInteger('bulan_mulai')->default(1);
            $table->smallInteger('bulan_selesai')->default(12);

            $table->string('sumber_pak', 30)->default('KINERJA_KONVERSI');
            $table->string('predikat_kinerja', 30)->nullable();
            $table->decimal('persentase_predikat', 5, 2)->default(100.00);
            $table->decimal('koefisien_tahunan', 8, 3)->default(0);

            $table->decimal('ak_diperoleh', 10, 3);
            $table->boolean('is_manual_override')->default(false);

            $table->string('nomor_sk_pak', 100)->nullable();
            $table->date('tanggal_sk_pak')->nullable();
            $table->text('keterangan')->nullable();
            $table->integer('created_by')->nullable();
            $table->timestamps();

            $table->foreign('riwayat_pangkat_id')->references('id')->on('riwayat_pangkat')->onDelete('cascade');
            $table->foreign('pegawai_id')->references('id')->on('pegawai')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['pegawai_id', 'tahun_penilaian'], 'idx_pak_pegawai_tahun');
        });
    }

    public function down()
    {
        Schema::dropIfExists('riwayat_pak_fungsional');

        Schema::table('riwayat_pangkat', function (Blueprint $table) {
            $table->dropColumn([
                'jalur_kp',
                'jenjang_jf_saat_ini',
                'koefisien_tahunan',
                'ak_dasar_awal',
                'target_ak',
                'ak_terkumpul',
                'perlu_naik_jenjang',
                'status_formasi_jabatan',
                'status_ukom',
                'status_sk_jenjang',
                'nomor_sk_jenjang',
                'tanggal_sk_jenjang',
                'tanggal_periode_bkn_murni',
            ]);
        });
    }
}