<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddNonAsnFieldsToPegawaiTable extends Migration
{
    public function up()
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'kategori_non_asn')) {
                $table->string('kategori_non_asn', 50)->nullable()->after('status_kepegawaian');
            }
            if (!Schema::hasColumn('pegawai', 'sumber_pembiayaan')) {
                $table->string('sumber_pembiayaan', 50)->nullable()->after('kategori_non_asn');
            }
        });

        // Jadikan jabatan_aktif_id & nomor_induk nullable di PostgreSQL agar TPK/PJLP tidak dipaksa punya NIP/Jabatan ASN
        DB::statement('ALTER TABLE pegawai ALTER COLUMN jabatan_aktif_id DROP NOT NULL');
        DB::statement('ALTER TABLE pegawai ALTER COLUMN nomor_induk DROP NOT NULL');
    }

    public function down()
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $cols = array_filter(['kategori_non_asn', 'sumber_pembiayaan'], fn($c) => Schema::hasColumn('pegawai', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
}