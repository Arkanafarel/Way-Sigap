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
                if ($req->filled('periode') && $req->input('periode') !== 'all') {
                    $qBanjir->where('periode', '=', $req->input('periode'));
                } elseif ($req->filled('tahun') && $req->input('tahun') !== 'all') {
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
                            'periode' => $r->periode,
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
        $tahun = (int)$req->input('tahun_kejadian', 2026);
        $periode = $req->input('periode');
        if (!$periode || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = sprintf('%04d-%02d', $tahun, min(12, max(1, (int)date('m'))));
        }

        $id = DB::table('titik_banjirs')->insertGetId([
            'nama_lokasi' => $req->input('nama_lokasi', 'Titik Banjir Baru'),
            'kecamatan' => $req->input('kecamatan', 'Bandar Lampung'),
            'tahun_kejadian' => $tahun,
            'periode' => $periode,
            'tinggi_air_cm' => (int)$req->input('tinggi_air_cm', 50),
            'keterangan' => $req->input('keterangan', 'Laporan Web GIS Dinamis'),
            'status_verifikasi' => $req->input('status_verifikasi', 'Terverifikasi'),
            'lat' => (float)$req->input('lat'),
            'lng' => (float)$req->input('lng'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Titik banjir ditambahkan', 'id' => $id, 'periode' => $periode]);
    }

    public function updateBanjir(Request $req, int $id)
    {
        $data = array_filter($req->only([
            'nama_lokasi', 'kecamatan', 'tahun_kejadian', 'periode', 'tinggi_air_cm', 'keterangan', 'status_verifikasi', 'lat', 'lng'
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
    public function exportLayer(Request $req, string $layer)
    {
        $geojson = $this->getLayer($req, $layer)->getData(true);
        return response()->json($geojson, 200, [
            'Content-Disposition' => "attachment; filename=export_{$layer}_postgres.geojson"
        ]);
    }

    /**
     * Normalisasi nama kecamatan agar pencocokan antar tabel selalu konsisten.
     */
    private function normalizeKecKey(?string $name): string
    {
        $clean = strtoupper(trim((string)$name));
        $clean = preg_replace('/^KEC\.?\s+/i', '', $clean);
        return preg_replace('/\s+/', '', $clean);
    }

    /**
     * Klasifikasi 5 kelas sequential curah hujan bulanan CHIRPS (mm/bulan).
     */
    private function klasifikasiCurahHujan(float $mm): array
    {
        if ($mm >= 325) {
            return ['kelas' => 'Sangat Tinggi (>325)', 'warna' => '#1e3a8a'];
        }
        if ($mm >= 250) {
            return ['kelas' => 'Tinggi (250–325)', 'warna' => '#1d4ed8'];
        }
        if ($mm >= 175) {
            return ['kelas' => 'Sedang (175–250)', 'warna' => '#3b82f6'];
        }
        if ($mm >= 100) {
            return ['kelas' => 'Rendah (100–175)', 'warna' => '#93c5fd'];
        }
        return ['kelas' => 'Sangat Rendah (<100)', 'warna' => '#dbeafe'];
    }

    /**
     * Ambil GeoJSON koroplet curah hujan bulanan per kecamatan (join tabel kecamatans).
     */
    public function getCurahHujan(Request $req)
    {
        $periodes = DB::table('curah_hujan_bulanans')
            ->select('periode')
            ->distinct()
            ->orderBy('periode')
            ->pluck('periode')
            ->toArray();

        $periode = $req->input('periode');
        if (!$periode && !empty($periodes)) {
            $periode = end($periodes);
        }

        $rows = DB::table('curah_hujan_bulanans')
            ->where('periode', $periode)
            ->get();

        $chMap = [];
        foreach ($rows as $r) {
            $chMap[$this->normalizeKecKey($r->nama_kecamatan)] = $r;
        }

        $features = [];
        $nilaiList = [];
        $hasSimulasi = false;

        foreach (DB::table('kecamatans')->orderBy('nama_kecamatan')->get() as $k) {
            $row = $chMap[$this->normalizeKecKey($k->nama_kecamatan)] ?? null;
            $mm = $row ? round((float)$row->curah_hujan_mm, 1) : 0.0;
            $ket = $row ? $row->keterangan : 'Belum tersedia';
            if (stripos($ket, 'SIMULASI') !== false) {
                $hasSimulasi = true;
            }
            if ($row) {
                $nilaiList[] = $mm;
            }
            $klas = $this->klasifikasiCurahHujan($mm);

            $features[] = [
                'type' => 'Feature',
                'geometry' => json_decode($k->geom_json, true),
                'properties' => [
                    'id' => $k->id,
                    'nama_kecamatan' => $k->nama_kecamatan,
                    'luas_km2' => $k->luas_km2,
                    'jml_titik_banjir' => $k->jml_titik_banjir,
                    'tingkat_risiko_wilayah' => $k->tingkat_risiko_wilayah,
                    'periode' => $periode,
                    'curah_hujan_mm' => $mm,
                    'kelas_hujan' => $klas['kelas'],
                    'warna_koroplet' => $klas['warna'],
                    'keterangan' => $ket,
                ],
            ];
        }

        $summary = [
            'min_mm' => !empty($nilaiList) ? round(min($nilaiList), 1) : 0,
            'max_mm' => !empty($nilaiList) ? round(max($nilaiList), 1) : 0,
            'avg_mm' => !empty($nilaiList) ? round(array_sum($nilaiList) / count($nilaiList), 1) : 0,
            'keterangan' => $hasSimulasi ? 'SIMULASI' : 'Data Asli (CHIRPS v3.0 UCSB)',
        ];

        return response()->json([
            'type' => 'FeatureCollection',
            'periode' => $periode,
            'periodes' => $periodes,
            'summary' => $summary,
            'features' => $features,
        ]);
    }

    /**
     * Ambil data runtun waktu tren curah hujan (CHIRPS) & kejadian banjir untuk Chart.js.
     */
    public function getCurahHujanTren(Request $req)
    {
        $kecFilter = $req->input('kecamatan', 'ALL');
        $kecKey = $this->normalizeKecKey($kecFilter);
        $isAll = ($kecFilter === 'ALL' || $kecFilter === '');

        $daftarKecamatan = DB::table('kecamatans')
            ->orderBy('nama_kecamatan')
            ->pluck('nama_kecamatan')
            ->toArray();

        $allRain = DB::table('curah_hujan_bulanans')->orderBy('periode')->get();
        $groupedRain = [];
        foreach ($allRain as $r) {
            if (!$isAll && $this->normalizeKecKey($r->nama_kecamatan) !== $kecKey) {
                continue;
            }
            $groupedRain[$r->periode][] = $r;
        }
        ksort($groupedRain);

        $floodRows = DB::table('titik_banjirs')->get();
        $floodByPeriod = [];
        $floodByYear = [];
        foreach ($floodRows as $f) {
            if (!$isAll && $this->normalizeKecKey($f->kecamatan) !== $kecKey) {
                continue;
            }
            if ($f->periode) {
                $floodByPeriod[$f->periode] = ($floodByPeriod[$f->periode] ?? 0) + 1;
            }
            $yr = (string)$f->tahun_kejadian;
            $floodByYear[$yr] = ($floodByYear[$yr] ?? 0) + 1;
        }
        ksort($floodByYear);

        $labels = [];
        $avgList = [];
        $maxList = [];
        $minList = [];
        $banjirList = [];
        $ketList = [];

        foreach ($groupedRain as $periode => $items) {
            $vals = array_map(fn($x) => (float)$x->curah_hujan_mm, $items);
            $hasSim = false;
            foreach ($items as $it) {
                if (stripos((string)$it->keterangan, 'SIMULASI') !== false) {
                    $hasSim = true;
                    break;
                }
            }
            $labels[] = $periode;
            $avgList[] = round(array_sum($vals) / max(1, count($vals)), 1);
            $maxList[] = round(max($vals), 1);
            $minList[] = round(min($vals), 1);
            $banjirList[] = $floodByPeriod[$periode] ?? 0;
            $ketList[] = $hasSim ? 'SIMULASI' : 'Data Asli (CHIRPS v3.0 UCSB)';
        }

        return response()->json([
            'kecamatan' => $isAll ? 'ALL' : $kecFilter,
            'daftar_kecamatan' => $daftarKecamatan,
            'labels' => $labels,
            'curah_hujan_avg' => $avgList,
            'curah_hujan_max' => $maxList,
            'curah_hujan_min' => $minList,
            'kejadian_banjir' => $banjirList,
            'keterangan_per_periode' => $ketList,
            'tren_tahunan_banjir' => $floodByYear,
        ]);
    }

    /**
     * Simpan / perbarui data curah hujan periode baru via Form JSON atau Upload CSV.
     */
    public function storeCurahHujan(Request $req)
    {
        $kecamatans = DB::table('kecamatans')->orderBy('nama_kecamatan')->pluck('nama_kecamatan')->toArray();
        $kecByKey = [];
        foreach ($kecamatans as $nama) {
            $kecByKey[$this->normalizeKecKey($nama)] = $nama;
        }

        $now = now();
        $saved = 0;
        $lastPeriode = null;
        $lastKeterangan = $req->input('keterangan', 'SIMULASI');

        // Mode 1: Upload file CSV (kolom: nama_kecamatan, periode, curah_hujan_mm, keterangan)
        if ($req->hasFile('csv_file')) {
            $file = $req->file('csv_file');
            $content = file_get_contents($file->getRealPath());
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // Hapus UTF-8 BOM
            $lines = preg_split("/\r\n|\n|\r/", trim($content));

            if (count($lines) < 2) {
                return response()->json(['message' => 'File CSV kosong atau tidak memiliki baris data.'], 422);
            }

            $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
            $headers = array_map(fn($h) => strtolower(trim($h)), str_getcsv($lines[0], $delimiter));

            $idxKec = $this->findColIndex($headers, ['nama_kecamatan', 'kecamatan', 'wilayah']);
            $idxPer = $this->findColIndex($headers, ['periode', 'bulan', 'month']);
            $idxMm  = $this->findColIndex($headers, ['curah_hujan_mm', 'curah_hujan', 'hujan_mm', 'mm', 'chirps']);
            $idxKet = $this->findColIndex($headers, ['keterangan', 'status', 'label', 'sumber']);

            if ($idxKec === null || $idxMm === null) {
                return response()->json(['message' => 'Header CSV wajib memiliki kolom nama_kecamatan dan curah_hujan_mm.'], 422);
            }

            $fallbackPeriode = $req->input('periode', '2026-11');

            for ($i = 1; $i < count($lines); $i++) {
                if (trim($lines[$i]) === '') {
                    continue;
                }
                $cols = str_getcsv($lines[$i], $delimiter);
                $rawKec = trim((string)($cols[$idxKec] ?? ''));
                $periode = $idxPer !== null ? trim((string)($cols[$idxPer] ?? '')) : $fallbackPeriode;
                if ($periode === '') {
                    $periode = $fallbackPeriode;
                }
                if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
                    continue;
                }
                $mmVal = str_replace(',', '.', trim((string)($cols[$idxMm] ?? '0')));
                if (!is_numeric($mmVal)) {
                    continue;
                }
                $ket = ($idxKet !== null && trim((string)($cols[$idxKet] ?? '')) !== '')
                    ? trim((string)$cols[$idxKet])
                    : $lastKeterangan;

                $canonicalKec = $kecByKey[$this->normalizeKecKey($rawKec)] ?? strtoupper($rawKec);
                if ($canonicalKec === '') {
                    continue;
                }

                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, (float)$mmVal), 1),
                        'keterangan' => $ket,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved++;
                $lastPeriode = $periode;
                $lastKeterangan = $ket;
            }

            if ($saved === 0) {
                return response()->json(['message' => 'Tidak ada baris CSV valid yang berhasil diproses.'], 422);
            }

            return response()->json([
                'message' => "Berhasil mengimpor {$saved} baris data curah hujan dari CSV.",
                'periode' => $lastPeriode,
                'total_saved' => $saved,
                'keterangan' => $lastKeterangan,
            ]);
        }

        // Mode 2: Input Form JSON (per 20 kecamatan, seluruh kota, atau 1 kecamatan)
        $periode = trim((string)$req->input('periode', ''));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            return response()->json(['message' => 'Format periode harus YYYY-MM (contoh: 2026-11).'], 422);
        }

        $items = $req->input('items');
        if (is_array($items) && count($items) > 0) {
            foreach ($items as $item) {
                $rawKec = trim((string)($item['nama_kecamatan'] ?? ''));
                if ($rawKec === '' || !isset($item['curah_hujan_mm'])) {
                    continue;
                }
                $canonicalKec = $kecByKey[$this->normalizeKecKey($rawKec)] ?? strtoupper($rawKec);
                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, (float)$item['curah_hujan_mm']), 1),
                        'keterangan' => $lastKeterangan,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved++;
            }
        } else {
            $targetKec = trim((string)$req->input('nama_kecamatan', 'ALL'));
            $baseMm = (float)$req->input('curah_hujan_mm', 310);

            if ($targetKec === '' || strtoupper($targetKec) === 'ALL') {
                $pakaiVariasi = filter_var($req->input('pakai_variasi', true), FILTER_VALIDATE_BOOLEAN);
                foreach ($kecamatans as $idx => $nama) {
                    $val = $pakaiVariasi
                        ? round(max(0, $baseMm * (0.90 + (($idx % 7) * 0.035))), 1)
                        : round(max(0, $baseMm), 1);

                    DB::table('curah_hujan_bulanans')->updateOrInsert(
                        ['nama_kecamatan' => $nama, 'periode' => $periode],
                        [
                            'curah_hujan_mm' => $val,
                            'keterangan' => $lastKeterangan,
                            'updated_at' => $now,
                            'created_at' => $now,
                        ]
                    );
                    $saved++;
                }
            } else {
                $canonicalKec = $kecByKey[$this->normalizeKecKey($targetKec)] ?? strtoupper($targetKec);
                DB::table('curah_hujan_bulanans')->updateOrInsert(
                    ['nama_kecamatan' => $canonicalKec, 'periode' => $periode],
                    [
                        'curah_hujan_mm' => round(max(0, $baseMm), 1),
                        'keterangan' => $lastKeterangan,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
                $saved = 1;
            }
        }

        return response()->json([
            'message' => "Data curah hujan periode {$periode} ({$saved} kecamatan) berhasil disimpan.",
            'periode' => $periode,
            'total_saved' => $saved,
            'keterangan' => $lastKeterangan,
        ]);
    }

    /**
     * Unduh template CSV curah hujan untuk demo presentasi.
     */
    public function downloadTemplateCsvCurahHujan(Request $req)
    {
        $periode = $req->input('periode', '2026-11');
        $kecamatans = DB::table('kecamatans')->orderBy('nama_kecamatan')->pluck('nama_kecamatan')->toArray();

        $lines = ["nama_kecamatan,periode,curah_hujan_mm,keterangan"];
        foreach ($kecamatans as $idx => $nama) {
            $contohMm = round(280 + (($idx % 6) * 18.5), 1);
            $lines[] = "\"{$nama}\",{$periode},{$contohMm},SIMULASI";
        }

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=template_curah_hujan_{$periode}.csv",
        ]);
    }

    /**
     * Hapus periode simulasi curah hujan (berguna untuk reset demo presentasi).
     */
    public function destroyCurahHujanPeriode(string $periode)
    {
        $deleted = DB::table('curah_hujan_bulanans')->where('periode', $periode)->delete();
        return response()->json([
            'message' => "Periode {$periode} dihapus ({$deleted} baris).",
            'deleted' => $deleted,
        ]);
    }

    private function findColIndex(array $headers, array $candidates): ?int
    {
        foreach ($headers as $idx => $h) {
            if (in_array($h, $candidates, true)) {
                return $idx;
            }
        }
        return null;
    }
}
