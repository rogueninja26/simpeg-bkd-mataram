<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateMasterKlasifikasiSuratAndUpdateSuratTables extends Migration
{
    public function up()
    {
        // 1. Buat tabel master_klasifikasi_surat
        Schema::create('master_klasifikasi_surat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_klasifikasi', 30)->unique();
            $table->string('nama_klasifikasi', 200);
            $table->string('modul_terkait', 50); // CUTI, ST_SPPD, KGB, DLL
            $table->string('sub_jenis', 50)->nullable(); // Cuti_Tahunan, Dalam_Kota, Luar_Daerah, Anggaran_OPD_Lain
            $table->string('format_nomor_surat', 150)->nullable(); // Template: {kode}/{urut}/BKD/{tahun}
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // 2. Perbarui ENUM kategori_tujuan_enum di PostgreSQL agar mendukung Anggaran_OPD_Lain
        // PostgreSQL mendukung ADD VALUE IF NOT EXISTS di luar blok transaksi jika dibutuhkan,
        // atau aman dijalankan langsung pada Laravel migration dengan PostgreSQL.
        DB::statement("ALTER TYPE public.kategori_tujuan_enum ADD VALUE IF NOT EXISTS 'Anggaran_OPD_Lain'");

        // 3. Tambahkan kolom klasifikasi & detail anggaran OPD lain pada surat_tugas_sppd
        Schema::table('surat_tugas_sppd', function (Blueprint $table) {
            $table->string('kode_klasifikasi', 30)->default('000.1.2.3')->after('id');
            $table->string('instansi_pemberi_anggaran', 200)->nullable()->after('sumber_anggaran');
            $table->string('dasar_surat_opd_lain', 255)->nullable()->after('instansi_pemberi_anggaran');
            $table->string('file_sppd_path', 255)->nullable()->after('file_st_path');
            $table->timestamps();
        });

        // 4. Tambahkan kolom kode_klasifikasi pada pengajuan_cuti_izin
        Schema::table('pengajuan_cuti_izin', function (Blueprint $table) {
            $table->string('kode_klasifikasi', 30)->nullable()->after('jenis_cuti_izin');
        });
    }

    public function down()
    {
        Schema::table('pengajuan_cuti_izin', function (Blueprint $table) {
            $table->dropColumn('kode_klasifikasi');
        });

        Schema::table('surat_tugas_sppd', function (Blueprint $table) {
            $table->dropColumn([
                'kode_klasifikasi',
                'instansi_pemberi_anggaran',
                'dasar_surat_opd_lain',
                'file_sppd_path',
                'created_at',
                'updated_at',
            ]);
        });

        Schema::dropIfExists('master_klasifikasi_surat');
        
        // Catatan: PostgreSQL tidak mendukung DROP VALUE pada ENUM secara langsung tanpa recreate type.
    }
}