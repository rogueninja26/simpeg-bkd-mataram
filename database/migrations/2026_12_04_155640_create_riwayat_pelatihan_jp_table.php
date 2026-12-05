<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRiwayatPelatihanJpTable extends Migration
{
    public function up()
    {
        Schema::create('riwayat_pelatihan_jp', function (Blueprint $table) {$table->increments('id');
            $table->integer('pegawai_id')->index();$table->integer('tahun_pelatihan')->index();

            // Klasifikasi Pelatihan sesuai PerLAN No. 10 Tahun 2018 & IP ASN BKN
            $table->string('kategori_ip_asn', 40)->default('SEMINAR_WORKSHOP')
                ->comment('DIKLAT_STRUKTURAL, DIKLAT_FUNGSIONAL, DIKLAT_TEKNIS_20JP, SEMINAR_WORKSHOP');
            $table->string('bentuk_pengembangan', 40)->default('WORKSHOP_BIMTEK')
                ->comment('KLASIKAL_DIKLAT, WORKSHOP_BIMTEK, SEMINAR_WEBINAR, ELEARNING_MOOC, COACHING_MENTORING, MAGANG_PATOK_BANDING');

            $table->string('nama_kegiatan', 220);
            $table->string('penyelenggara', 180);$table->date('tanggal_mulai');
            $table->date('tanggal_selesai');$table->decimal('jumlah_jp', 6, 2)->default(0);

            // Legalitas Sertifikat & Arsip Digital
            $table->string('nomor_sertifikat', 120);
            $table->date('tanggal_sertifikat')->nullable();$table->string('file_sertifikat_path', 255)->nullable();

            // Verifikasi Kepegawaian (BKD)
            $table->string('status_verifikasi', 25)->default('MENUNGGU')
                ->comment('MENUNGGU, TERVERIFIKASI, DITOLAK');
            $table->text('catatan_verifikasi')->nullable();
            $table->integer('verified_by')->nullable();$table->timestamp('verified_at')->nullable();
            $table->integer('created_by')->nullable();$table->timestamps();

            $table->foreign('pegawai_id')->references('id')->on('pegawai')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('riwayat_pelatihan_jp');
    }
}