<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebGisController extends Controller
{
    // Ambil seluruh layer GeoJSON langsung dari PostgreSQL
    public function getLayer(Request $req, string $layer)
    {
        $features = [];

        switch ($layer) {
            case 'kecamatan':
                foreach (DB::table('kecamatans')->orderBy('nama_kecamatan')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_kecamatan' => $r->nama_kecamatan,
                            'luas_km2' => $r->luas_km2,
                            'jml_titik_banjir' => $r->jml_titik_banjir,
                            'tingkat_risiko_wilayah' => $r->tingkat_risiko_wilayah,
                        ]
                    ];
                }
                break;

            case 'jalan':
                foreach (DB::table('jaringan_jalans')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_jalan' => $r->nama_jalan,
                            'kelas_jalan' => $r->kelas_jalan,
                            'status_akses' => $r->status_akses,
                        ]
                    ];
                }
                break;

            case 'sungai':
                foreach (DB::table('jaringan_sungais')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'nama_sungai' => $r->nama_sungai,
                        ]
                    ];
                }
                break;

            case 'zona':
                foreach (DB::table('zona_kerawanans')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'kelas_rawan' => $r->kelas_rawan,
                        ]
                    ];
                }
                break;

            case 'banjir':
                $qBanjir = DB::table('titik_banjirs')->orderByDesc('tahun_kejadian')->orderByDesc('id');
                if ($req->filled('tahun') && $req->input('tahun') !== 'all') {
                    $tahun = (int)$req->input('tahun');
                    if ($req->input('mode_tahun') === 'kumulatif') {
                        $qBanjir->where('tahun_kejadian', '<=', $tahun);
                    } else {
                        $qBanjir->where('tahun_kejadian', '=', $tahun);
                    }
                }
                foreach ($qBanjir->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float)$r->lng, (float)$r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_lokasi' => $r->nama_lokasi,
                            'kecamatan' => $r->kecamatan,
                            'tahun_kejadian' => $r->tahun_kejadian,
                            'tinggi_air_cm' => $r->tinggi_air_cm,
                            'keterangan' => $r->keterangan,
                            'status_verifikasi' => $r->status_verifikasi,
                        ]
                    ];
                }
                break;

            case 'titik-awal':
                foreach (DB::table('titik_awal_evakuasis')->orderBy('id')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float)$r->lng, (float)$r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_titik' => $r->nama_titik,
                        ]
                    ];
                }
                break;

            case 'tes':
                foreach (DB::table('posko_tes')->orderBy('id')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [(float)$r->lng, (float)$r->lat]],
                        'properties' => [
                            'id' => $r->id,
                            'nama_tes' => $r->nama_tes,
                            'kapasitas_maks' => $r->kapasitas_maks,
                            'terisi_saat_ini' => $r->terisi_saat_ini,
                            'sisa_kapasitas' => max(0, $r->kapasitas_maks - $r->terisi_saat_ini),
                            'fasilitas' => $r->fasilitas,
                            'status_operasional' => $r->status_operasional,
                        ]
                    ];
                }
                break;

            case 'rute':
                foreach (DB::table('rute_evakuasis')->orderBy('titik_awal_id')->orderBy('peringkat_alternatif')->get() as $r) {
                    $features[] = [
                        'type' => 'Feature',
                        'geometry' => json_decode($r->geom_json, true),
                        'properties' => [
                            'id' => $r->id,
                            'titik_awal_id' => $r->titik_awal_id,
                            'nama_asal' => $r->nama_asal,
                            'tujuan_tes' => $r->tujuan_tes,
                            'peringkat_alternatif' => $r->peringkat_alternatif,
                            'jarak_km' => $r->jarak_km,
                            'waktu_menit' => $r->waktu_menit,
                            'persen_lintas_zona_rawan' => $r->persen_lintas_zona_rawan,
                            'skor_kebijakan' => $r->skor_kebijakan,
                            'rekomendasi_kebijakan' => $r->rekomendasi_kebijakan,
                        ]
                    ];
                }
                break;

            default:
                return response()->json(['message' => 'Layer tidak ditemukan'], 404);
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features
        ]);
    }

    // Mesin Rekomendasi Kebijakan Dinamis per Titik Awal / Wilayah
    public function rekomendasiKebijakan(int $titikAwalId)
    {
        $rutes = DB::table('rute_evakuasis')
            ->where('titik_awal_id', $titikAwalId)
            ->orderBy('peringkat_alternatif')
            ->get();

        $tesMap = DB::table('posko_tes')->get()->keyBy('nama_tes');
        $hasil = [];
        $utamaTerpilih = false;

        foreach ($rutes as $r) {
            $tes = $tesMap->get($r->tujuan_tes);
            $statusTes = $tes ? $tes->status_operasional : 'Aktif';
            $sisaKap = $tes ? max(0, $tes->kapasitas_maks - $tes->terisi_saat_ini) : 300;
            $layak = ($statusTes === 'Aktif' && $sisaKap > 0);

            $statusRekomendasi = 'Cadangan';
            if ($layak && !$utamaTerpilih) {
                $statusRekomendasi = 'DIREKOMENDASIKAN UTAMA';
                $utamaTerpilih = true;
            } elseif (!$layak) {
                $statusRekomendasi = 'DIALIHKAN (Posko Penuh / Nonaktif)';
            }

            $hasil[] = [
                'id' => $r->id,
                'peringkat_awal' => $r->peringkat_alternatif,
                'nama_asal' => $r->nama_asal,
                'tujuan_tes' => $r->tujuan_tes,
                'jarak_km' => $r->jarak_km,
                'waktu_menit' => $r->waktu_menit,
                'persen_lintas_zona_rawan' => $r->persen_lintas_zona_rawan,
                'skor_kebijakan' => $r->skor_kebijakan,
                'status_tes' => $statusTes,
                'sisa_kapasitas' => $sisaKap,
                'status_rekomendasi' => $statusRekomendasi,
                'geometry' => json_decode($r->geom_json, true),
            ];
        }

        return response()->json([
            'titik_awal_id' => $titikAwalId,
            'alternatif' => $hasil
        ]);
    }

    // CRUD POSKO TES
    public function storeTes(Request $req)
    {
        $id = DB::table('posko_tes')->insertGetId([
            'nama_tes' => $req->input('nama_tes', 'Posko TES Baru'),
            'kapasitas_maks' => (int)$req->input('kapasitas_maks', 350),
            'terisi_saat_ini' => (int)$req->input('terisi_saat_ini', 0),
            'fasilitas' => $req->input('fasilitas', 'Tenda, Pos Kesehatan, Dapur Umum, MCK'),
            'status_operasional' => $req->input('status_operasional', 'Aktif'),
            'lat' => (float)$req->input('lat'),
            'lng' => (float)$req->input('lng'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Posko TES ditambahkan', 'id' => $id]);
    }

    public function updateTes(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'nama_tes', 'kapasitas_maks', 'terisi_saat_ini', 'fasilitas', 'status_operasional', 'lat', 'lng'
        ]), fn($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('posko_tes')->where('id', $id)->update($data);
        return response()->json(['message' => 'Posko TES diperbarui']);
    }

    public function destroyTes(int $id)
    {
        DB::table('posko_tes')->where('id', $id)->delete();
        return response()->json(['message' => 'Posko TES dihapus']);
    }

    // CRUD TITIK BANJIR
    public function storeBanjir(Request $req)
    {
        $id = DB::table('titik_banjirs')->insertGetId([
            'nama_lokasi' => $req->input('nama_lokasi', 'Titik Banjir Baru'),
            'kecamatan' => $req->input('kecamatan', 'Bandar Lampung'),
            'tahun_kejadian' => (int)$req->input('tahun_kejadian', 2026),
            'tinggi_air_cm' => (int)$req->input('tinggi_air_cm', 50),
            'keterangan' => $req->input('keterangan', 'Laporan Web GIS Dinamis'),
            'status_verifikasi' => $req->input('status_verifikasi', 'Terverifikasi'),
            'lat' => (float)$req->input('lat'),
            'lng' => (float)$req->input('lng'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Titik banjir ditambahkan', 'id' => $id]);
    }

    public function updateBanjir(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'nama_lokasi', 'kecamatan', 'tinggi_air_cm', 'keterangan', 'status_verifikasi', 'lat', 'lng'
        ]), fn($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('titik_banjirs')->where('id', $id)->update($data);
        return response()->json(['message' => 'Titik banjir diperbarui']);
    }

    public function destroyBanjir(int $id)
    {
        DB::table('titik_banjirs')->where('id', $id)->delete();
        return response()->json(['message' => 'Titik banjir dihapus']);
    }

    // UPDATE INFO WILAYAH KECAMATAN
    public function updateKecamatan(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'luas_km2', 'jml_titik_banjir', 'tingkat_risiko_wilayah'
        ]), fn($v) => $v !== null);
        $data['updated_at'] = now();
        DB::table('kecamatans')->where('id', $id)->update($data);
        return response()->json(['message' => 'Data wilayah kecamatan diperbarui']);
    }

    // EKSPOR GEOJSON TERBARU
    public function exportLayer(string $layer)
    {
        $geojson = $this->getLayer($layer)->getData(true);
        return response()->json($geojson, 200, [
            'Content-Disposition' => "attachment; filename=export_{$layer}_postgres.geojson"
        ]);
    }
}
