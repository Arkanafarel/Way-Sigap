<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('curah_hujan_bulanans', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kecamatan', 100)->index();
            $t->string('periode', 7)->index(); // Format YYYY-MM, contoh: 2026-01
            $t->double('curah_hujan_mm')->default(0);
            $t->string('keterangan', 120)->default('Data Asli (CHIRPS v2.0)');
            $t->timestamps();

            $t->unique(['nama_kecamatan', 'periode'], 'curah_hujan_kec_periode_unique');
        });

        if (Schema::hasTable('titik_banjirs') && !Schema::hasColumn('titik_banjirs', 'periode')) {
            Schema::table('titik_banjirs', function (Blueprint $t) {
                $t->string('periode', 7)->nullable()->after('tahun_kejadian')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('curah_hujan_bulanans');

        if (Schema::hasTable('titik_banjirs') && Schema::hasColumn('titik_banjirs', 'periode')) {
            Schema::table('titik_banjirs', function (Blueprint $t) {
                $t->dropColumn('periode');
            });
        }
    }
};
