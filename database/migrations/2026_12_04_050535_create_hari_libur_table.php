<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHariLiburTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->date('tanggal')->unique(); // Otomatis ter-index (unique index) di PostgreSQL
            $table->string('keterangan', 255);
            $table->string('jenis', 30)->default('NASIONAL')->index(); // NASIONAL, CUTI_BERSAMA, LOKAL_DAERAH
            $table->string('sumber', 30)->default('MANUAL'); // SYNC_API, MANUAL
            $table->boolean('is_aktif')->default(true)->index();
            $table->timestamps();

            // Composite index untuk mempercepat kueri pengecekan tanggal aktif
            $table->index(['tanggal', 'is_aktif'], 'idx_hari_libur_tanggal_aktif');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hari_libur');
    }
}