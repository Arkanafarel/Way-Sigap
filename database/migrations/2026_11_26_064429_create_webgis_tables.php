<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('kecamatans', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kecamatan');
            $t->double('luas_km2')->default(0);
            $t->integer('jml_titik_banjir')->default(0);
            $t->string('tingkat_risiko_wilayah')->default('Rendah');
            $t->longText('geom_json');
            $t->timestamps();
        });
        Schema::create('jaringan_jalans', function (Blueprint $t) {
            $t->id();
            $t->string('nama_jalan')->nullable();
            $t->string('kelas_jalan')->nullable();
            $t->string('status_akses')->default('Normal');
            $t->longText('geom_json');
            $t->timestamps();
        });
        Schema::create('jaringan_sungais', function (Blueprint $t) {
            $t->id();
            $t->string('nama_sungai')->nullable();
            $t->longText('geom_json');
            $t->timestamps();
        });
        Schema::create('zona_kerawanans', function (Blueprint $t) {
            $t->id();
            $t->string('kelas_rawan')->nullable();
            $t->longText('geom_json');
            $t->timestamps();
        });
        Schema::create('titik_banjirs', function (Blueprint $t) {
            $t->id();
            $t->string('nama_lokasi');
            $t->string('kecamatan')->nullable();
            $t->integer('tahun_kejadian')->default(2025);
            $t->integer('tinggi_air_cm')->default(40);
            $t->text('keterangan')->nullable();
            $t->string('status_verifikasi')->default('Terverifikasi');
            $t->double('lat');
            $t->double('lng');
            $t->timestamps();
        });
        Schema::create('titik_awal_evakuasis', function (Blueprint $t) {
            $t->id();
            $t->string('nama_titik');
            $t->double('lat');
            $t->double('lng');
            $t->timestamps();
        });
        Schema::create('posko_tes', function (Blueprint $t) {
            $t->id();
            $t->string('nama_tes');
            $t->integer('kapasitas_maks')->default(350);
            $t->integer('terisi_saat_ini')->default(0);
            $t->string('fasilitas')->nullable();
            $t->string('status_operasional')->default('Aktif');
            $t->double('lat');
            $t->double('lng');
            $t->timestamps();
        });
        Schema::create('rute_evakuasis', function (Blueprint $t) {
            $t->id();
            $t->integer('titik_awal_id')->nullable();
            $t->string('nama_asal');
            $t->string('tujuan_tes');
            $t->integer('peringkat_alternatif')->default(1);
            $t->double('jarak_km')->default(0);
            $t->double('waktu_menit')->default(0);
            $t->double('persen_lintas_zona_rawan')->default(0);
            $t->double('skor_kebijakan')->default(0);
            $t->string('rekomendasi_kebijakan')->nullable();
            $t->longText('geom_json');
            $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['rute_evakuasis','posko_tes','titik_awal_evakuasis','titik_banjirs','zona_kerawanans','jaringan_sungais','jaringan_jalans','kecamatans'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
