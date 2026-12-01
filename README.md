# WAY-SIGAP — WebGIS Analisis Wilayah Banjir & Rute Evakuasi

Portal WebGIS dinamis dan Sistem Pendukung Keputusan (DSS) evakuasi banjir untuk wilayah **Kota Bandar Lampung (20 Kecamatan)** berbasis Laravel, PostgreSQL, dan Leaflet.js.

## Fitur Utama
- **Peta Interaktif & Layer Spasial**: Batas 20 kecamatan, zona kerawanan banjir, jaringan jalan, jaringan sungai, titik banjir historis, Posko TES, titik awal evakuasi, dan rute utama.
- **Rekomendasi Kebijakan Evakuasi (Top 3 DSS)**: Perbandingan alternatif Posko TES berdasarkan jarak, paparan zona rawan, dan sisa kapasitas.
- **Filter Historis Banjir (Time-Series)**: Analisis kejadian banjir per tahun atau kumulatif (2023–2026).
- **Simulasi Rute Warga & Lapor Banjir**: Pencarian rute evakuasi terdekat dari titik klik bebas pada peta.
- **Mode Admin (CRUD Spasial Live — Wajib Login)**: Tambah, geser (*drag & drop*), ubah status/kapasitas Posko TES, hapus titik, kelola periode curah hujan, serta ekspor GeoJSON langsung dari browser setelah login akun Admin. User masyarakat tetap dapat mengakses peta, grafik tren, filter, dan simulasi rute evakuasi secara *read-only* tanpa hak ubah/CRUD data.

## Panduan Instalasi (Untuk Kolaborator)

### 1. Clone Repositori
```bash
git clone https://github.com/rarisanggustianto1/Way-Sigap.git
cd Way-Sigap
```

### 2. Install Dependency
```bash
composer install
```

### 3. Konfigurasi Environment (`.env`)
Salin file `.env.example` menjadi `.env`:
```bash
copy .env.example .env
```
Lalu generate key aplikasi:
```bash
php artisan key:generate
```

Sesuaikan koneksi database PostgreSQL pada `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=webgis_banjir
DB_USERNAME=postgres
DB_PASSWORD=password_postgres_anda
```

### 4. Migrasi, Seeder Dataset Spasial & Storage Link
Pastikan database PostgreSQL (`webgis_banjir`) sudah dibuat, lalu jalankan:
```bash
php artisan storage:link
php artisan migrate --seed
```
Dataset GeoJSON awal berada di `storage/app/dataset_postgres/` dan otomatis diisikan ke tabel database oleh `DatabaseSeeder`.

### 5. Jalankan Aplikasi
```bash
php artisan serve
```
Buka di browser: `http://127.0.0.1:8000`

### 6. Akun Default (Admin & Contoh Masyarakat)
Disediakan oleh `AdminUserSeeder` (otomatis ikut saat `migrate --seed`):
- **Admin (Akses penuh Mode Admin & CRUD)**:
  - Email: `admin@waysigap.go.id`
  - Password: `AdminWaySigap2026!`
- **Masyarakat (Contoh akun non-admin / hanya baca)**:
  - Email: `warga@waysigap.go.id`
  - Password: `WargaWaySigap2026!` (ditolak saat mencoba login Mode Admin)
