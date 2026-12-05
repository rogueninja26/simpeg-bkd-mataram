<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRiwayatTugasBelajarTable extends Migration
{
    public function up()
    {
        Schema::create('riwayat_tugas_belajar', function (Blueprint $table) {$table->increments('id');
            $table->integer('pegawai_id')->index();$table->integer('riwayat_pangkat_id')->nullable()->index()
                ->comment('Referensi pangkat saat pengajuan atau target klaim AK JF');

            // Klasifikasi Regulasi SE MenPANRB 28/2021 & Status ASN
            $table->string('jenis_tubel', 35)->default('TIDAK_DIBEBASKAN')
                ->comment('DIBEBASKAN, TIDAK_DIBEBASKAN, IZIN_KULIAH_MANDIRI');
            $table->string('sumber_biaya', 30)->default('MANDIRI')
                ->comment('APBD_PEMKOT, BEASISWA_EKSTERNAL, MANDIRI');
            $table->string('nama_sponsor_beasiswa', 150)->nullable();

            // Detail Pendidikan & Akreditasi
            $table->string('jenjang_pendidikan', 20) ->comment('D3, D4, S1, S2, S3, PROFESI, SPESIALIS');$table->string('program_studi', 150);
            $table->string('institusi_pendidikan', 180);$table->string('akreditasi_prodi', 30)->default('B')
                ->comment('UNGGUL, A, BAIK_SEKALI, B, BAIK, C');
            $table->string('nomor_sk_akreditasi', 100)->nullable();$table->boolean('is_linier_jabatan')->default(true)
                ->comment('Syarat klaim AK 25% JF & Pencantuman Gelar');

            // Periode Studi & Ikatan Dinas
            $table->date('tanggal_mulai');$table->date('tanggal_selesai_rencana');
            $table->date('tanggal_lulus_aktual')->nullable();$table->integer('masa_ikatan_dinas_bulan')->default(0)
                ->comment('2N untuk DIBEBASKAN, 1N untuk TIDAK_DIBEBASKAN, 0 untuk PPPK');

            // Dokumen Legalitas SK Tubel & Pencantuman Gelar BKN
            $table->string('nomor_sk_tubel', 100)->nullable();$table->date('tanggal_sk_tubel')->nullable();
            $table->string('nomor_ijazah', 100)->nullable();$table->date('tanggal_ijazah')->nullable();
            $table->string('nomor_pertek_pg_bkn', 100)->nullable();$table->date('tanggal_pertek_pg_bkn')->nullable();
            $table->string('gelar_depan_baru', 30)->nullable();$table->string('gelar_belakang_baru', 50)->nullable();

            // Integrasi Angka Kredit JF (25% Kebutuhan AK Kenaikan Pangkat)
            $table->boolean('is_klaim_ak_jf')->default(false);
            $table->decimal('besaran_ak_diklaim', 8, 2)->default(0);$table->integer('riwayat_pak_fungsional_id')->nullable();

            // Workflow Status & Approval
            $table->string('status_tubel', 35)->default('DIAJUKAN')
                ->comment('DIAJUKAN, DISETUJUI, AKTIF_KULIAH, LULUS_MENUNGGU_PG, SELESAI_PG, DITOLAK, DIBATALKAN');
            $table->text('keterangan')->nullable();
            $table->integer('created_by')->nullable();$table->timestamps();

            $table->foreign('pegawai_id')->references('id')->on('pegawai')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('riwayat_tugas_belajar');
    }
}