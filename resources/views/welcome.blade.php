<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>WAY-SIGAP | Portal WebGIS Kebencanaan & Evakuasi Banjir Kota Bandar Lampung</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <style>
    html, body {
      height: 100%;
      margin: 0;
      font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
    }
    #map {
      width: 100%;
      height: 100%;
      min-height: 360px;
      z-index: 1;
      background: #dbe8f3;
    }
    .scroll-slim::-webkit-scrollbar { width: 5px; }
    .scroll-slim::-webkit-scrollbar-track { background: transparent; }
    .scroll-slim::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
    .scroll-slim::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    /* Penyempurnaan kontrol Leaflet agar senada dengan portal BNPB */
    .leaflet-control-zoom {
      border: 1px solid #cbd5e1 !important;
      border-radius: 10px !important;
      overflow: hidden;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14) !important;
    }
    .leaflet-control-zoom a {
      color: #0b2545 !important;
      font-weight: 700 !important;
      width: 32px !important;
      height: 32px !important;
      line-height: 32px !important;
    }
    .leaflet-control-zoom a:hover {
      background-color: #f1f5f9 !important;
      color: #f26522 !important;
    }
    .leaflet-popup-content-wrapper {
      border-radius: 10px;
      border-top: 4px solid #0b2545;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
    }
    .leaflet-popup-content {
      margin: 12px 14px;
      font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }
    details summary::-webkit-details-marker { display: none; }
  </style>
</head>
<body class="h-screen flex flex-col bg-slate-100 text-slate-800 overflow-hidden antialiased">

  <!-- Header Resmi Portal Kebencanaan (Gaya BNPB / BPBD) -->
  <header class="h-16 shrink-0 bg-gradient-to-r from-[#09203f] via-[#0e3468] to-[#0b2545] text-white border-b-[3px] border-[#f26522] px-4 md:px-6 flex items-center justify-between shadow-md z-40">
    <div class="flex items-center gap-3.5 min-w-0">
      <img src="{{ asset('images/logo-bnpb.svg') }}" alt="Logo BNPB" class="w-10 h-10 md:w-11 md:h-11 rounded-full object-cover shrink-0 shadow-md ring-2 ring-white/25">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span class="hidden sm:inline-block px-1.5 py-0.5 rounded bg-[#f26522] text-[9px] font-extrabold tracking-wider uppercase text-white">BNPB • BPBD</span>
          <span class="text-[10px] font-semibold tracking-wide text-amber-300 uppercase truncate">Kota Bandar Lampung • 20 Kecamatan</span>
        </div>
        <h1 class="font-extrabold text-sm md:text-base tracking-tight text-white truncate">
          WAY-SIGAP — WebGIS Analisis Wilayah Banjir &amp; Rute Evakuasi
        </h1>
      </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
      <div id="adminSessionPill" class="hidden lg:flex items-center gap-1.5 bg-emerald-500/15 border border-emerald-400/40 text-emerald-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span id="adminUserName">Admin</span>
      </div>
      <div class="bg-[#071933]/80 p-1 rounded-lg flex items-center gap-1 text-xs border border-white/15">
        <button id="btnModePublik" onclick="setMode('publik')" class="px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition">
          Publik &amp; Kebijakan
        </button>
        <button id="btnModeAdmin" onclick="setMode('admin')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition">
          <svg id="iconAdminLock" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          <span>Admin (CRUD)</span>
        </button>
      </div>
      <button id="btnLogoutAdmin" onclick="logoutAdmin()" title="Keluar dari sesi Admin" class="hidden items-center gap-1 bg-rose-600 hover:bg-rose-700 border border-rose-400/40 text-white text-xs px-2.5 py-2 rounded-lg font-semibold transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
        <span class="hidden sm:inline">Keluar</span>
      </button>
      <button onclick="resetView()" title="Kembalikan tampilan peta ke Bandar Lampung" class="flex items-center gap-1.5 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs px-3 py-2 rounded-lg font-semibold transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
        </svg>
        <span class="hidden sm:inline">Reset Peta</span>
      </button>
    </div>
  </header>

  <!-- Kontainer Utama: Sidebar + Peta -->
  <div class="flex-1 min-h-0 flex flex-col md:flex-row overflow-hidden">

    <!-- Sidebar Panel Kontrol -->
    <aside id="appSidebar" class="w-full md:w-[390px] lg:w-[410px] shrink-0 h-[44vh] md:h-full bg-[#f4f7fb] border-b md:border-b-0 md:border-r border-slate-200 overflow-y-auto scroll-slim p-3.5 space-y-3 z-20 transition-all duration-200">

      <!-- Ringkasan Statistik Daerah -->
      <div class="grid grid-cols-4 gap-2">
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div class="text-base font-extrabold text-[#0b2545]">20</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Kecamatan</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div id="cntTES" class="text-base font-extrabold text-blue-700">5</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Posko TES</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div id="cntBanjir" class="text-base font-extrabold text-rose-600">37</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Titik Banjir</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div class="text-base font-extrabold text-emerald-600">39</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Rute TES</div>
        </div>
      </div>

      <!-- Banner Status Klik Peta -->
      <div id="bannerAksi" class="hidden bg-[#0b2545] text-white text-xs px-3.5 py-2.5 rounded-xl flex items-center justify-between shadow-md border-l-4 border-[#f26522]">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[#f26522] animate-ping"></span>
          <span id="labelAksi" class="font-medium">Klik lokasi pada peta...</span>
        </div>
        <button onclick="setAksi(null)" class="px-2 py-0.5 rounded bg-white/15 hover:bg-white/25 text-amber-300 font-bold text-[11px] ml-2 shrink-0">Batal</button>
      </div>

      <!-- PANEL MODE ADMIN (CRUD DINAMIS) -->
      <div id="panelAdmin" class="hidden bg-white border border-amber-300 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-amber-500/10 border-b border-amber-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <h2 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Manajemen Spasial (Admin)</h2>
          </div>
          <span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-2 py-0.5 rounded-full font-bold">PostgreSQL Live</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <p class="text-[11px] text-slate-600 leading-relaxed">Tambah titik baru, geser marker, ubah kapasitas/status Posko TES, atau hapus titik langsung dari peta.</p>
          <div class="grid grid-cols-2 gap-2">
            <button onclick="setAksi('tambah_tes')" class="py-2 px-2.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white font-semibold text-xs shadow-sm transition">+ Posko TES</button>
            <button onclick="setAksi('tambah_banjir')" class="py-2 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm transition">+ Titik Banjir</button>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-100 transition">
            <input type="checkbox" id="chkDrag" onchange="toggleDrag(this.checked)" class="accent-[#f26522] w-3.5 h-3.5">
            <span>Aktifkan Mode Geser Marker (Drag &amp; Drop)</span>
          </label>
          <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
            <a href="/api/export/tes" class="flex items-center justify-center gap-1 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 transition">
              <svg class="w-3.5 h-3.5 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
              GeoJSON TES
            </a>
            <a href="/api/export/banjir" class="flex items-center justify-center gap-1 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 transition">
              <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
              GeoJSON Banjir
            </a>
          </div>
        </div>
      </div>

      <!-- PANEL REKOMENDASI KEBIJAKAN EVAKUASI -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Rekomendasi Kebijakan Evakuasi</h2>
          </div>
          <span class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-bold">Top 3 DSS</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <p class="text-[11px] text-slate-600 leading-relaxed">Pilih titik rawan/awal evakuasi untuk membandingkan <b>3 Alternatif Posko TES</b> berdasarkan jarak &amp; paparan zona banjir:</p>
          <div class="flex gap-1.5">
            <select id="selectTitikAwal" onchange="muatRekomendasi(this.value, true)" class="flex-1 min-w-0 px-3 py-2 bg-slate-50 border border-slate-300 focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none rounded-lg text-xs font-semibold text-slate-800 transition">
              <option value="">-- Pilih Titik Awal Evakuasi --</option>
            </select>
            <button type="button" onclick="muatRekomendasi(document.getElementById('selectTitikAwal').value, true)" class="px-3 py-2 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-xs font-bold shrink-0 shadow-xs transition">
              Terapkan
            </button>
          </div>
          <div id="hasilRekomendasi" class="space-y-2"></div>
        </div>
      </div>

      <!-- SIMULASI RUTE WARGA & LAPOR BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Simulasi Rute &amp; Laporan Warga</h2>
          </div>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div id="gridSimulasiWarga" class="grid grid-cols-2 gap-2">
            <button id="btnSimulasiRute" onclick="setAksi('simulasi')" class="col-span-2 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              Klik Titik di Peta (Cari Rute)
            </button>
            <button id="btnLaporBanjir" onclick="setAksi('lapor_banjir')" class="hidden flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 font-semibold text-xs transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
              Lapor Banjir
            </button>
          </div>
          <div id="hasilSimulasi" class="hidden p-2.5 bg-blue-50/70 rounded-lg border border-blue-200 text-xs text-slate-700"></div>
        </div>
      </div>

      <!-- ANALISIS RUNTUN WAKTU CURAH HUJAN (CHIRPS) & KEJADIAN BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-sky-600"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Tren CHIRPS &amp; Kejadian Banjir</h2>
          </div>
          <span id="badgeJumlahPeriodeCH" class="text-[10px] bg-sky-50 text-sky-700 border border-sky-200 px-2 py-0.5 rounded-full font-bold">10 Periode</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="flex gap-1.5">
            <select id="selectKecamatanTren" onchange="muatTrenCurahHujan(true)" class="flex-1 min-w-0 px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="ALL">Semua Wilayah (Rata-rata Kota)</option>
            </select>
            <button type="button" onclick="muatTrenCurahHujan(true)" class="px-3 py-1.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-xs font-bold shrink-0 shadow-xs transition">
              Terapkan
            </button>
            <button type="button" onclick="resetFilterKecamatanCH()" title="Reset ke seluruh kota" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-[11px] font-semibold shrink-0 transition">
              Semua
            </button>
          </div>
          <div class="relative h-44 bg-slate-50/60 border border-slate-200 rounded-lg p-2">
            <canvas id="chartTrenCurahHujan"></canvas>
          </div>
          <div id="wrapCrudCurahHujan" class="hidden flex gap-2">
            <button onclick="bukaModalCurahHujan()" class="flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-[#f26522] hover:bg-[#d95316] text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
              Tambah Periode (Demo)
            </button>
            <button id="btnHapusSimulasiCH" onclick="hapusPeriodeSimulasiAktif()" class="hidden py-2 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-[11px] transition" title="Hapus periode simulasi aktif">
              Reset
            </button>
          </div>
          <div id="infoReadOnlyCH" class="text-[10px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-center">
            Mode Masyarakat (Hanya Baca) • Login Admin untuk mengelola periode
          </div>
        </div>
      </div>

      <!-- FILTER DATA HISTORIS BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Filter Historis Banjir</h2>
          </div>
          <span class="text-[10px] bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded-full font-bold">5+ Periode</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="grid grid-cols-2 gap-2">
            <select id="filterTahun" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="all">Semua (2022–2026)</option>
              <option value="2026">Tahun 2026</option>
              <option value="2025">Tahun 2025</option>
              <option value="2024">Tahun 2024</option>
              <option value="2023">Tahun 2023</option>
              <option value="2022">Tahun 2022</option>
            </select>
            <select id="filterModeTahun" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="kumulatif">Kumulatif s.d. Tahun</option>
              <option value="exact">Hanya Tahun Terpilih</option>
            </select>
          </div>
          <div class="flex gap-1.5">
            <button type="button" onclick="muatBanjir(true)" class="flex-1 py-1.5 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">
              Terapkan Filter Banjir
            </button>
            <button type="button" onclick="resetFilterBanjir()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-semibold transition">
              Reset
            </button>
          </div>
          <div id="ringkasanWilayahHistoris" class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 text-[11px] text-slate-700 max-h-28 overflow-y-auto scroll-slim">
            Memuat sebaran wilayah terdampak...
          </div>
        </div>
      </div>

      <!-- INFORMASI DETAIL WILAYAH (KECAMATAN) -->
      <div id="panelWilayah" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[#f26522]"></span>
          <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Informasi Detail Wilayah</h2>
        </div>
        <div class="p-3.5">
          <p id="infoWilayahKosong" class="text-[11px] text-slate-500 leading-relaxed">Klik poligon kecamatan mana saja di peta untuk melihat luas wilayah, jumlah kejadian banjir, dan tingkat risikonya.</p>
          <div id="infoWilayahIsi" class="hidden text-xs space-y-2"></div>
        </div>
      </div>

      <!-- KONTROL LAYER PETA SPASIAL -->
      <details open class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden group">
        <summary class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between cursor-pointer select-none">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[#0e3468]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            <h3 class="text-xs font-bold uppercase text-[#0b2545] tracking-wide">Layer Peta Spasial</h3>
          </div>
          <svg class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <div class="p-3.5 space-y-2 text-xs">
          <div class="pb-1.5 border-b border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center font-semibold text-[#0b2545]"><input type="checkbox" id="chkLayerCurahHujan" checked onchange="toggleCurahHujanLayer(this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Curah Hujan Bulanan (CHIRPS v3.0)</span>
              <span class="flex gap-0.5"><i class="w-2 h-2 rounded-sm bg-[#dbeafe] border border-slate-300"></i><i class="w-2 h-2 rounded-sm bg-[#93c5fd]"></i><i class="w-2 h-2 rounded-sm bg-[#3b82f6]"></i><i class="w-2 h-2 rounded-sm bg-[#1d4ed8]"></i><i class="w-2 h-2 rounded-sm bg-[#1e3a8a]"></i></span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10px] text-slate-400">Opasitas</span>
              <input type="range" id="sliderOpasitasCH" min="20" max="95" value="72" oninput="if(layers.curahHujan) layers.curahHujan.setStyle({fillOpacity: this.value/100})" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('rute', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jalur Evakuasi Utama</span>
            <span class="w-5 h-1 rounded-full bg-blue-700"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('tes', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Posko TES (Dinamis)</span>
            <span class="px-1.5 py-0.5 bg-blue-600 text-white text-[9px] font-bold rounded">TES</span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('banjir', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Titik Kejadian Banjir</span>
            <span class="w-3 h-3 rounded-full bg-rose-600 border border-white shadow-sm"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('titikAwal', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">13 Titik Awal Evakuasi</span>
            <span class="w-3 h-3 rounded-full bg-amber-500 border border-white shadow-sm"></span>
          </label>
          <div class="pt-1 pb-1.5 border-y border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center"><input type="checkbox" id="chkLayerZona" checked onchange="toggleLayer('zona', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Zona Kerawanan Banjir</span>
              <span class="flex gap-0.5"><i class="w-2.5 h-2.5 rounded-sm bg-red-500"></i><i class="w-2.5 h-2.5 rounded-sm bg-yellow-400"></i><i class="w-2.5 h-2.5 rounded-sm bg-green-500"></i></span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10px] text-slate-400">Opasitas</span>
              <input type="range" min="10" max="100" value="50" oninput="if(layers.zona) layers.zona.setStyle({fillOpacity: this.value/100})" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" onchange="toggleLayer('jalan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jaringan Jalan Kota</span>
            <span class="w-5 h-0.5 bg-slate-500"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('sungai', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jaringan Sungai</span>
            <span class="w-5 h-0.5 bg-sky-500"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('kecamatan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Batas 20 Kecamatan</span>
            <span class="w-4 h-3 border border-slate-600 rounded-sm"></span>
          </label>
        </div>
      </details>

    </aside>

    <!-- Kontainer Peta Utama -->
    <main class="map-column flex-1 min-w-0 min-h-0 h-full relative bg-slate-200">
      <div id="map"></div>

      <!-- Tombol Lipat / Buka Sidebar (Desktop) -->
      <button onclick="toggleSidebar()" title="Tampilkan / Sembunyikan Panel Kontrol" class="hidden md:flex items-center justify-center w-8 h-10 bg-white hover:bg-slate-50 text-[#0b2545] border border-slate-300 rounded-r-lg shadow-md absolute top-3 left-0 z-[450] transition">
        <svg id="iconToggleSidebar" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
      </button>

      <!-- Floating Time Slider Curah Hujan Bulanan (CHIRPS) -->
      <div id="panelTimeSliderCH" class="absolute top-3 right-3 left-14 md:left-auto z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3.5 py-2.5 md:min-w-[430px] max-w-xl">
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <div class="flex items-center gap-2 min-w-0">
            <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0"></span>
            <span class="text-[11px] font-extrabold text-[#0b2545] uppercase tracking-wide truncate">Curah Hujan (CHIRPS v3.0)</span>
            <span id="labelPeriodeCH" class="px-2 py-0.5 rounded-md bg-[#0b2545] text-white text-[11px] font-bold tracking-wide">2026-10</span>
            <span id="badgeStatusCH" class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase">Data Asli</span>
          </div>
          <button id="btnInputPeriodeFloating" onclick="bukaModalCurahHujan()" class="hidden px-2 py-1 rounded-md bg-[#f26522] hover:bg-[#d95316] text-white text-[10px] font-bold shadow-xs shrink-0 transition">
            + Input Periode
          </button>
        </div>
        <div class="flex items-center gap-2.5">
          <button id="btnPlayCH" onclick="togglePlayCH()" title="Putar / Jeda Animasi Time-Series" class="w-7 h-7 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white flex items-center justify-center shrink-0 shadow-xs transition">
            <svg id="iconPlayCH" class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            <svg id="iconPauseCH" class="w-3.5 h-3.5 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
          </button>
          <input id="sliderPeriodeCH" type="range" min="0" max="9" value="9" oninput="onSliderCurahHujan(this.value)" class="flex-1 h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#f26522]">
          <span id="statRataCH" class="text-[11px] font-bold text-slate-700 whitespace-nowrap">Rata-rata: - mm</span>
        </div>
        <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1 px-0.5">
          <span id="labelAwalPeriodeCH">2026-01</span>
          <span id="labelInfoPeriodeCH" class="text-slate-500 font-medium">Geser atau tekan Play untuk animasi bulanan</span>
          <span id="labelAkhirPeriodeCH">2026-10</span>
        </div>
      </div>

      <!-- Legenda Ringkas Portal WebGIS -->
      <div class="hidden sm:block absolute bottom-6 left-3 z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3.5 py-2.5 text-[11px] text-slate-700 max-w-xs">
        <div class="font-bold text-[#0b2545] text-[10px] uppercase tracking-wider mb-1.5 border-b border-slate-100 pb-1">Legenda Peta WAY-SIGAP</div>
        <div class="mb-2 pb-1.5 border-b border-slate-100">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="text-[10px] font-bold text-slate-600">Curah Hujan CHIRPS (mm/bln)</span>
            <select id="modeSkalaCH" onchange="renderUlangSkalaCH()" class="text-[9px] font-bold bg-slate-100 border border-slate-300 rounded px-1 py-0.5 text-[#0b2545] outline-none">
              <option value="kuantil">Per Kec. (5 Kelas)</option>
              <option value="tetap">Skala Tetap</option>
            </select>
          </div>
          <div id="legendaCHItems" class="grid grid-cols-2 gap-x-3 gap-y-0.5 text-[10px]">
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#dbeafe] border border-slate-300 inline-block"></span> &lt; 100 (Sangat Rendah)</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#93c5fd] inline-block"></span> 100 – 175 (Rendah)</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#3b82f6] inline-block"></span> 175 – 250 (Sedang)</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#1d4ed8] inline-block"></span> 250 – 325 (Tinggi)</div>
            <div class="flex items-center gap-1.5 col-span-2"><span class="w-3 h-2.5 rounded-xs bg-[#1e3a8a] inline-block"></span> &gt; 325 (Sangat Tinggi)</div>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-x-4 gap-y-1">
          <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-600 inline-block"></span> Titik Banjir</div>
          <div class="flex items-center gap-1.5"><span class="px-1 bg-blue-600 text-white text-[8px] font-bold rounded">TES</span> Posko TES</div>
          <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span> Titik Awal</div>
          <div class="flex items-center gap-1.5"><span class="w-3.5 h-1 bg-blue-700 inline-block rounded"></span> Rute Utama</div>
          <div class="flex items-center gap-1.5 col-span-2 pt-0.5">
            <span>Kerawanan:</span>
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-sm bg-red-500"></i> Tinggi</span>
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-sm bg-yellow-400"></i> Sedang</span>
            <span class="inline-flex items-center gap-1"><i class="w-2 h-2 rounded-sm bg-green-500"></i> Rendah</span>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Modal Login Administrator -->
  <div id="modalLoginAdmin" class="hidden fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[1150] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-[#f26522]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          <h3 class="font-bold text-sm">Login Mode Admin (CRUD)</h3>
        </div>
        <button type="button" onclick="tutupModalLoginAdmin()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <form id="formLoginAdmin" onsubmit="submitLoginAdmin(event)" class="p-5 space-y-3.5">
        <div id="loginAdminAlert" class="hidden p-2.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"></div>
        <p class="text-[11px] text-slate-600 leading-relaxed">
          Masyarakat dapat mengakses peta &amp; simulasi rute tanpa login. Untuk melakukan <b>CRUD / ubah data</b>, silakan login dengan akun <b>Admin</b>.
        </p>
        <div>
          <label for="loginEmail" class="text-xs font-semibold text-slate-600">Email Admin</label>
          <input type="email" id="loginEmail" required autocomplete="username" placeholder="admin@waysigap.go.id" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none">
        </div>
        <div>
          <label for="loginPassword" class="text-xs font-semibold text-slate-600">Password</label>
          <input type="password" id="loginPassword" required autocomplete="current-password" placeholder="••••••••" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none">
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" onclick="tutupModalLoginAdmin()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="submit" id="btnSubmitLoginAdmin" class="px-4 py-2 text-xs font-bold bg-[#0e3468] hover:bg-[#09203f] text-white rounded-lg shadow-sm transition">Masuk Admin</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Form Tambah / Edit Data PostgreSQL -->
  <div id="modalCRUD" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[1100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between">
        <h3 id="modalTitle" class="font-bold text-sm">Tambah Data Baru</h3>
        <button onclick="tutupModal()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <div class="p-5 space-y-3">
        <input type="hidden" id="mTipe">
        <input type="hidden" id="mId">
        <input type="hidden" id="mLat">
        <input type="hidden" id="mLng">

        <div>
          <label class="text-xs font-semibold text-slate-600">Nama Lokasi / Posko</label>
          <input type="text" id="mNama" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
        </div>
        <div id="wrapKapasitas" class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="text-xs font-semibold text-slate-600">Kapasitas Maks (Jiwa)</label>
            <input type="number" id="mKapMaks" value="350" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
          </div>
          <div>
            <label class="text-xs font-semibold text-slate-600">Terisi Saat Ini (Jiwa)</label>
            <input type="number" id="mTerisi" value="0" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
          </div>
        </div>
        <div>
          <label class="text-xs font-semibold text-slate-600">Keterangan / Fasilitas / Tinggi Air</label>
          <input type="text" id="mKet" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
        </div>
        <div>
          <label class="text-xs font-semibold text-slate-600">Status Operasional</label>
          <select id="mStatus" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
            <option value="Aktif">Aktif / Tersedia</option>
            <option value="Penuh">Penuh (Alihkan Evakuasi)</option>
            <option value="Terverifikasi">Terverifikasi</option>
          </select>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button onclick="tutupModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button onclick="simpanModal()" class="px-4 py-2 text-xs font-semibold bg-[#0e3468] hover:bg-[#09203f] text-white rounded-lg shadow-sm transition">Simpan ke PostgreSQL</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Demo: Tambah Periode Curah Hujan Baru (Form / Upload CSV) -->
  <div id="modalCurahHujan" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[1100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between shrink-0">
        <div>
          <h3 class="font-bold text-sm">Tambah Periode Curah Hujan Baru (Demo Runtun Waktu)</h3>
          <p class="text-[11px] text-slate-300">Data baru langsung memperbarui peta koroplet, Time Slider, dan grafik tren secara real-time.</p>
        </div>
        <button onclick="tutupModalCurahHujan()" class="text-slate-300 hover:text-white text-xl leading-none ml-3">&times;</button>
      </div>

      <!-- Tab Switcher Form vs CSV -->
      <div class="px-5 pt-3 border-b border-slate-200 flex gap-2 bg-slate-50 shrink-0">
        <button id="tabChForm" onclick="setTabCH('form')" class="px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]">Input Form 20 Kecamatan</button>
        <button id="tabChCsv" onclick="setTabCH('csv')" class="px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800">Upload / Import CSV</button>
      </div>

      <div class="p-5 overflow-y-auto scroll-slim space-y-3.5 flex-1">
        <div id="chModalAlert" class="hidden p-2.5 rounded-lg text-xs font-semibold"></div>

        <!-- Panel Tab 1: Form Input -->
        <div id="panelChForm" class="space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="text-xs font-semibold text-slate-600">Periode Baru (YYYY-MM)</label>
              <input type="text" id="chInputPeriode" value="2026-11" placeholder="2026-11" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-bold text-[#0b2545] focus:border-[#0e3468] outline-none">
            </div>
            <div>
              <label class="text-xs font-semibold text-slate-600">Status / Label Keterangan</label>
              <select id="chInputKeterangan" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 focus:border-[#0e3468] outline-none">
                <option value="SIMULASI">SIMULASI (Demo Presentasi)</option>
                <option value="Data Asli (CHIRPS v2.0)">Data Asli (CHIRPS v2.0)</option>
              </select>
            </div>
          </div>

          <!-- Pengisi Cepat 20 Kecamatan -->
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2 justify-between">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-slate-600">Isi Cepat (mm/bln):</span>
              <input type="number" id="chNilaiDasar" value="320" min="0" max="1500" class="w-24 px-2.5 py-1 border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
            </div>
            <div class="flex gap-1.5">
              <button type="button" onclick="isiCepatKecamatanCH(true)" class="px-2.5 py-1.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-[11px] font-semibold transition">Terapkan + Variasi</button>
              <button type="button" onclick="isiCepatKecamatanCH(false)" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-semibold transition">Samakan Semua</button>
            </div>
          </div>

          <div>
            <div class="text-xs font-semibold text-slate-600 mb-1.5">Nilai Curah Hujan per Kecamatan (mm/bulan)</div>
            <div id="chGridKecamatan" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto scroll-slim pr-1"></div>
          </div>
        </div>

        <!-- Panel Tab 2: Upload CSV -->
        <div id="panelChCsv" class="hidden space-y-3">
          <div class="bg-sky-50 border border-sky-200 rounded-xl p-3.5 text-xs text-slate-700 space-y-1.5">
            <div class="font-bold text-[#0b2545]">Format File CSV yang Didukung</div>
            <p>Header kolom: <code class="bg-white px-1.5 py-0.5 rounded border border-sky-200 font-mono text-[11px]">nama_kecamatan,periode,curah_hujan_mm,keterangan</code></p>
            <p class="text-[11px] text-slate-600">Contoh baris: <code class="font-mono">"KEMILING",2026-11,365.4,SIMULASI</code></p>
            <div class="pt-1">
              <a id="linkTemplateCsvCH" href="/api/curah-hujan/template-csv?periode=2026-11" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-sky-100 border border-sky-300 text-[#0e3468] font-bold text-[11px] transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh Template CSV (2026-11)
              </a>
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-slate-600">Pilih File CSV (.csv)</label>
            <input type="file" id="chCsvFile" accept=".csv,text/csv" class="w-full mt-1.5 block text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0e3468] file:text-white hover:file:bg-[#09203f] border border-slate-300 rounded-lg cursor-pointer">
          </div>
        </div>
      </div>

      <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
        <button type="button" onclick="tutupModalCurahHujan()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200 rounded-lg transition">Batal</button>
        <button type="button" id="btnSimpanCH" onclick="simpanPeriodeCurahHujan()" class="px-4 py-2 text-xs font-bold bg-[#f26522] hover:bg-[#d95316] text-white rounded-lg shadow-sm transition">Simpan &amp; Perbarui Peta</button>
      </div>
    </div>
  </div>

  <script>
    const map = L.map('map').setView([-5.425, 105.265], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap | WAY-SIGAP - BPBD & Pemkot Bandar Lampung'
    }).addTo(map);

    // Pastikan ukuran peta dihitung ulang setelah layout selesai dirender
    window.addEventListener('load', () => setTimeout(() => map.invalidateSize(), 150));
    window.addEventListener('resize', () => map.invalidateSize());

    function toggleSidebar() {
      const sb = document.getElementById('appSidebar');
      const ic = document.getElementById('iconToggleSidebar');
      sb.classList.toggle('hidden');
      ic.classList.toggle('rotate-180');
      setTimeout(() => map.invalidateSize(), 200);
    }

    const layers = {};
    let daftarTES = [];
    let mode = 'publik';
    let aksi = null;
    let dragMode = false;
    let highlightAltLayer = null;
    let simMarker = null, simRoute = null;
    let pendingAfterLogin = null;
    let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    @php
      $initialAuthState = [
        'authenticated' => auth()->check(),
        'isAdmin' => auth()->check() && auth()->user()->isAdmin(),
        'user' => auth()->check() ? [
          'id' => auth()->user()->id,
          'name' => auth()->user()->name,
          'email' => auth()->user()->email,
          'role' => auth()->user()->role,
        ] : null,
      ];
    @endphp
    let authState = @json($initialAuthState);

    function updateCsrfToken(token) {
      if (!token) return;
      csrfToken = token;
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) meta.setAttribute('content', token);
    }

    async function apiFetch(url, options = {}) {
      const method = (options.method || 'GET').toUpperCase();
      const headers = new Headers(options.headers || {});
      headers.set('Accept', 'application/json');
      if (method !== 'GET' && method !== 'HEAD') {
        headers.set('X-CSRF-TOKEN', csrfToken);
      }
      const resp = await fetch(url, {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
      });
      if (resp.status === 401 || resp.status === 403) {
        authState = { authenticated: false, isAdmin: false, user: null };
        terapkanTampilanAuth();
      }
      return resp;
    }

    function terapkanTampilanAuth() {
      const isAdm = !!authState?.isAdmin;
      const lockIcon = document.getElementById('iconAdminLock');
      if (lockIcon) lockIcon.classList.toggle('hidden', isAdm);

      const pill = document.getElementById('adminSessionPill');
      const nameEl = document.getElementById('adminUserName');
      if (pill) {
        pill.classList.toggle('hidden', !isAdm);
        pill.classList.toggle('lg:flex', isAdm);
      }
      if (nameEl) nameEl.innerText = authState?.user?.name || 'Admin';

      const btnLogout = document.getElementById('btnLogoutAdmin');
      if (btnLogout) {
        btnLogout.classList.toggle('hidden', !isAdm);
        btnLogout.classList.toggle('flex', isAdm);
      }

      const btnLapor = document.getElementById('btnLaporBanjir');
      const btnSim = document.getElementById('btnSimulasiRute');
      if (btnLapor) btnLapor.classList.toggle('hidden', !isAdm);
      if (btnSim) btnSim.classList.toggle('col-span-2', !isAdm);

      const wrapCH = document.getElementById('wrapCrudCurahHujan');
      const infoCH = document.getElementById('infoReadOnlyCH');
      const btnFloatCH = document.getElementById('btnInputPeriodeFloating');
      if (wrapCH) wrapCH.classList.toggle('hidden', !isAdm);
      if (infoCH) infoCH.classList.toggle('hidden', isAdm);
      if (btnFloatCH) btnFloatCH.classList.toggle('hidden', !isAdm);

      if (!isAdm && mode === 'admin') {
        mode = 'publik';
        dragMode = false;
        const chkDrag = document.getElementById('chkDrag');
        if (chkDrag) chkDrag.checked = false;
        document.getElementById('panelAdmin')?.classList.add('hidden');
        document.getElementById('btnModePublik').className = 'px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition';
        document.getElementById('btnModeAdmin').className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      }
    }

    function bukaModalLoginAdmin(afterLoginAction = null, errorMsg = '') {
      pendingAfterLogin = afterLoginAction;
      const alertEl = document.getElementById('loginAdminAlert');
      if (errorMsg) {
        alertEl.innerText = errorMsg;
        alertEl.classList.remove('hidden');
      } else {
        alertEl.classList.add('hidden');
      }
      document.getElementById('modalLoginAdmin').classList.remove('hidden');
      setTimeout(() => document.getElementById('loginEmail')?.focus(), 50);
    }

    function tutupModalLoginAdmin() {
      pendingAfterLogin = null;
      document.getElementById('modalLoginAdmin').classList.add('hidden');
      const pw = document.getElementById('loginPassword');
      if (pw) pw.value = '';
    }

    async function submitLoginAdmin(e) {
      e.preventDefault();
      const btn = document.getElementById('btnSubmitLoginAdmin');
      const alertEl = document.getElementById('loginAdminAlert');
      const email = document.getElementById('loginEmail').value.trim();
      const password = document.getElementById('loginPassword').value;

      btn.disabled = true;
      btn.innerText = 'Memeriksa...';
      alertEl.classList.add('hidden');

      try {
        const resp = await apiFetch('/api/auth/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email, password })
        });
        const json = await resp.json();
        if (json.csrf_token) updateCsrfToken(json.csrf_token);

        if (!resp.ok || !json.is_admin) {
          alertEl.innerText = json.message || 'Login gagal. Pastikan akun memiliki role Admin.';
          alertEl.classList.remove('hidden');
          return;
        }

        authState = {
          authenticated: true,
          isAdmin: true,
          user: json.user,
        };
        const nextAction = pendingAfterLogin;
        tutupModalLoginAdmin();
        terapkanTampilanAuth();

        if (nextAction === 'admin_mode') {
          setMode('admin');
        } else if (nextAction === 'curah_hujan') {
          bukaModalCurahHujan();
        } else {
          setMode('admin');
        }
      } catch (err) {
        alertEl.innerText = 'Terjadi kesalahan jaringan saat menghubungi server.';
        alertEl.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.innerText = 'Masuk Admin';
      }
    }

    async function logoutAdmin() {
      try {
        const resp = await apiFetch('/api/auth/logout', { method: 'POST' });
        const json = await resp.json();
        if (json.csrf_token) updateCsrfToken(json.csrf_token);
      } catch (err) {}
      authState = { authenticated: false, isAdmin: false, user: null };
      terapkanTampilanAuth();
      setMode('publik');
    }

    function setMode(m) {
      if (m === 'admin' && !authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      mode = m;
      setAksi(null);
      document.getElementById('panelAdmin').classList.toggle('hidden', m !== 'admin');
      document.getElementById('btnModePublik').className = m === 'publik'
        ? 'px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition'
        : 'px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      document.getElementById('btnModeAdmin').className = m === 'admin'
        ? 'flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-amber-500 text-slate-950 font-semibold shadow-sm transition'
        : 'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      if (m === 'publik') { dragMode = false; document.getElementById('chkDrag').checked = false; }
      muatTES();
      muatBanjir();
    }

    function setAksi(a) {
      if (a && ['tambah_tes', 'tambah_banjir', 'lapor_banjir'].includes(a) && !authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode', 'Silakan login sebagai Admin untuk menambah atau melaporkan data ke database.');
        return;
      }
      aksi = a;
      const b = document.getElementById('bannerAksi');
      if (!a) { b.classList.add('hidden'); map.getContainer().style.cursor = ''; return; }
      b.classList.remove('hidden');
      map.getContainer().style.cursor = 'crosshair';
      const msg = {
        simulasi: 'Klik lokasi Anda di peta untuk mencari rute tercepat...',
        tambah_tes: 'Klik posisi Posko TES baru di peta...',
        tambah_banjir: 'Klik posisi Titik Banjir baru di peta...',
        lapor_banjir: 'Klik lokasi genangan banjir yang ingin dilaporkan...'
      };
      document.getElementById('labelAksi').innerText = msg[a] || 'Klik pada peta...';
    }

    function toggleDrag(v) {
      if (v && !authState.isAdmin) {
        document.getElementById('chkDrag').checked = false;
        dragMode = false;
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      dragMode = v;
      muatTES();
      muatBanjir();
    }

    function warnaZona(p) {
      const s = JSON.stringify(p).toLowerCase();
      if (s.includes('tinggi') || s.includes('merah') || s.includes('250')) return '#ef4444';
      if (s.includes('sedang') || s.includes('kuning') || s.includes('500')) return '#facc15';
      return '#22c55e';
    }

    let rekapBanjirLive = {};

    async function initLayers() {
      if (!map.getPane('paneBatasKecamatan')) {
        map.createPane('paneBatasKecamatan');
        map.getPane('paneBatasKecamatan').style.zIndex = 405;
      }
      if (!map.getPane('paneRute')) {
        map.createPane('paneRute');
        map.getPane('paneRute').style.zIndex = 470;
      }

      // 1. Batas 20 Kecamatan + Detail Wilayah
      const kec = await (await fetch('/api/layers/kecamatan')).json();
      layers.kecamatan = L.geoJSON(kec, {
        pane: 'paneBatasKecamatan',
        style: f => ({
          color: '#334155', weight: 1.4,
          fillColor: f.properties.tingkat_risiko_wilayah === 'Tinggi' ? '#fecaca' : '#e2e8f0',
          fillOpacity: 0.18
        }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindTooltip(`Kec. ${p.nama_kecamatan}`, { sticky: true });
          l.on('click', () => {
            if (aksi) return;
            const kNorm = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
            const jmlBanjir = rekapBanjirLive[kNorm] ?? p.jml_titik_banjir ?? 0;
            document.getElementById('infoWilayahKosong').classList.add('hidden');
            const box = document.getElementById('infoWilayahIsi');
            box.classList.remove('hidden');
            const badge = p.tingkat_risiko_wilayah === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (p.tingkat_risiko_wilayah === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
            box.innerHTML = `
              <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <span class="font-extrabold text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">Risiko ${p.tingkat_risiko_wilayah}</span>
              </div>
              <div class="grid grid-cols-2 gap-2 pt-1">
                <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
                  <span class="text-[10px] text-slate-500 block">Luas Wilayah</span>
                  <b class="text-sm text-slate-800">${p.luas_km2} km²</b>
                </div>
                <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
                  <span class="text-[10px] text-slate-500 block">Kejadian Banjir</span>
                  <b class="text-sm text-rose-600">${jmlBanjir} Titik</b>
                </div>
              </div>
            `;
          });
        }
      }).addTo(map);

      // 2. Zona Kerawanan (non-interaktif agar hover/klik tetap tembus ke koroplet kecamatan)
      const zona = await (await fetch('/api/layers/zona')).json();
      layers.zona = L.geoJSON(zona, {
        interactive: false,
        style: f => ({ color: '#475569', weight: 0.5, fillColor: warnaZona(f.properties), fillOpacity: 0.42 })
      });
      if (document.getElementById('chkLayerZona')?.checked) {
        layers.zona.addTo(map);
      }

      // 3. Jaringan Sungai
      const sungai = await (await fetch('/api/layers/sungai')).json();
      layers.sungai = L.geoJSON(sungai, { style: { color: '#0284c7', weight: 2 } }).addTo(map);

      // 4. Jaringan Jalan (On-demand saat dicentang agar ringan)
      const jalan = await (await fetch('/api/layers/jalan')).json();
      layers.jalan = L.geoJSON(jalan, { style: { color: '#64748b', weight: 1, opacity: 0.7 } });

      // 5. Rute Utama (Peringkat 1) pada paneRute agar selalu bisa diklik di atas poligon
      const rute = await (await fetch('/api/layers/rute')).json();
      const utama = { type: 'FeatureCollection', features: rute.features.filter(x => x.properties.peringkat_alternatif == 1) };
      layers.rute = L.geoJSON(utama, {
        pane: 'paneRute',
        style: { color: '#1d4ed8', weight: 3.5, opacity: 0.88 },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const infoHtml = `
            <div class="text-xs space-y-1">
              <div class="font-extrabold text-[#0b2545] text-sm">${p.nama_asal} → ${p.tujuan_tes}</div>
              <div>Jarak: <b>${p.jarak_km} km</b> • Estimasi: <b>${p.waktu_menit} menit</b></div>
              <div>Lintas Zona Rawan: <b class="${p.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${p.persen_lintas_zona_rawan}%</b></div>
              <div class="text-[10px] text-slate-500">${p.rekomendasi_kebijakan || 'Rute Evakuasi Utama'}</div>
            </div>`;
          l.bindTooltip(`<b>${p.nama_asal} → ${p.tujuan_tes}</b> (${p.jarak_km} km)`, { sticky: true });
          l.bindPopup(infoHtml);
        }
      }).addTo(map);

      // 6. Titik Awal Evakuasi & Dropdown Rekomendasi Kebijakan
      const awal = await (await fetch('/api/layers/titik-awal')).json();
      const sel = document.getElementById('selectTitikAwal');
      layers.titikAwal = L.geoJSON(awal, {
        pane: 'paneRute',
        pointToLayer: (f, latlng) => L.circleMarker(latlng, { radius: 6, fillColor: '#f59e0b', color: '#fff', weight: 2, fillOpacity: 1 }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindPopup(`<b>Titik Awal: ${p.nama_titik}</b>`);
          l.on('click', () => { sel.value = p.id; muatRekomendasi(p.id, true); });
          const opt = document.createElement('option');
          opt.value = p.id;
          opt.text = `${p.id}. ${p.nama_titik}`;
          sel.appendChild(opt);
        }
      }).addTo(map);

      if (awal.features.length > 0) {
        sel.value = awal.features[0].properties.id;
        muatRekomendasi(sel.value, false);
      }
    }

    async function muatRekomendasi(id, fokusDanPopup = false) {
      if (!id) return;
      const res = await (await fetch(`/api/rekomendasi/${id}`)).json();
      const box = document.getElementById('hasilRekomendasi');
      box.innerHTML = '';
      if (highlightAltLayer) map.removeLayer(highlightAltLayer);

      res.alternatif.forEach((alt, idx) => {
        const isUtama = alt.status_rekomendasi === 'DIREKOMENDASIKAN UTAMA';
        const isPenuh = alt.status_tes !== 'Aktif';
        const card = document.createElement('div');
        card.className = `p-2.5 rounded-lg border text-xs cursor-pointer transition ${isUtama ? 'bg-emerald-50/50 border-emerald-500 ring-1 ring-emerald-500' : (isPenuh ? 'bg-rose-50 border-rose-200 opacity-75' : 'bg-white border-slate-200 hover:border-blue-400')}`;
        card.innerHTML = `
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="font-bold truncate ${isUtama ? 'text-emerald-800' : (isPenuh ? 'text-rose-700' : 'text-slate-700')}">Alternatif #${idx + 1}: ${alt.tujuan_tes}</span>
            <span class="text-[9px] px-1.5 py-0.5 rounded font-bold shrink-0 ${isUtama ? 'bg-emerald-600 text-white' : (isPenuh ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-700')}">${alt.status_rekomendasi}</span>
          </div>
          <div class="grid grid-cols-3 gap-1 text-[11px] text-slate-600">
            <div>Jarak: <b>${alt.jarak_km} km</b></div>
            <div>Rawan: <b class="${alt.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${alt.persen_lintas_zona_rawan}%</b></div>
            <div>Sisa TES: <b>${alt.sisa_kapasitas}</b></div>
          </div>
        `;

        const tampilkanRuteAlt = (bukaPopupSekarang) => {
          if (highlightAltLayer) map.removeLayer(highlightAltLayer);
          const popupHtml = `
            <div class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <b class="text-sm text-[#0b2545]">Alternatif #${idx + 1}: ${alt.tujuan_tes}</b>
              </div>
              <div>Asal: <b>${alt.nama_asal}</b></div>
              <div>Jarak: <b>${alt.jarak_km} km</b> • Estimasi: <b>${alt.waktu_menit} menit</b></div>
              <div>Lintas Zona Rawan: <b class="${alt.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${alt.persen_lintas_zona_rawan}%</b></div>
              <div>Status Posko: <b>${alt.status_tes}</b> (Sisa Kapasitas: <b>${alt.sisa_kapasitas}</b>)</div>
              <div class="text-[10px] font-bold ${isUtama ? 'text-emerald-700' : 'text-amber-700'}">${alt.status_rekomendasi}</div>
            </div>`;
          highlightAltLayer = L.geoJSON(alt.geometry, {
            pane: 'paneRute',
            style: { color: isUtama ? '#059669' : '#d97706', weight: 6, opacity: 0.95 },
            onEachFeature: (_f, layer) => {
              layer.bindTooltip(`<b>${alt.nama_asal} → ${alt.tujuan_tes}</b><br>${alt.jarak_km} km • Rawan ${alt.persen_lintas_zona_rawan}%`, { sticky: true });
              layer.bindPopup(popupHtml);
            }
          }).addTo(map);
          map.fitBounds(highlightAltLayer.getBounds(), { padding: [70, 70] });
          if (bukaPopupSekarang) {
            highlightAltLayer.eachLayer(l => l.openPopup());
          }
        };

        card.onclick = () => tampilkanRuteAlt(true);
        box.appendChild(card);
        if (isUtama) tampilkanRuteAlt(fokusDanPopup);
      });
    }

    async function muatTES() {
      if (layers.tes) map.removeLayer(layers.tes);
      const data = await (await fetch('/api/layers/tes')).json();
      daftarTES = [];
      document.getElementById('cntTES').innerText = data.features.length;

      layers.tes = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          if (p.status_operasional === 'Aktif') daftarTES.push({ nama: p.nama_tes, latlng });
          const warna = p.status_operasional === 'Aktif' ? '#2563eb' : '#64748b';
          const icon = L.divIcon({
            html: `<div style="background:${warna};color:white;border:2px solid white;border-radius:6px;padding:2px 6px;font-weight:bold;font-size:10px;box-shadow:0 2px 5px rgba(0,0,0,0.4);">TES</div>`,
            className: '', iconSize: [34, 20], iconAnchor: [17, 10]
          });
          const m = L.marker(latlng, { icon, draggable: dragMode && authState.isAdmin });
          m.on('dragend', async e => {
            if (!authState.isAdmin) { muatTES(); return; }
            const pos = e.target.getLatLng();
            const resp = await apiFetch(`/api/tes/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            if (!resp.ok) {
              bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menggeser Posko TES.');
            }
            muatTES();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const adminBtn = (mode === 'admin' && authState.isAdmin) ? `
            <div class="flex gap-1 mt-2">
              <button onclick="toggleStatusTES(${p.id}, '${p.status_operasional === 'Aktif' ? 'Penuh' : 'Aktif'}')" class="flex-1 py-1 bg-amber-500 text-white rounded text-[11px] font-bold">Set ${p.status_operasional === 'Aktif' ? 'Penuh' : 'Aktif'}</button>
              <button onclick="hapusItem('tes', ${p.id})" class="px-2 py-1 bg-rose-600 text-white rounded text-[11px] font-bold">Hapus</button>
            </div>` : '';
          l.bindPopup(`<div class="text-xs"><b class="text-blue-700 text-sm">${p.nama_tes}</b><br>Status: <b>${p.status_operasional}</b> | Kapasitas: <b>${p.terisi_saat_ini}/${p.kapasitas_maks}</b><br>Fasilitas: ${p.fasilitas}${adminBtn}</div>`);
        }
      }).addTo(map);
    }

    function titikDalamRing(lng, lat, ring) {
      let inside = false;
      for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
        const xi = ring[i][0], yi = ring[i][1];
        const xj = ring[j][0], yj = ring[j][1];
        const intersect = ((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi);
        if (intersect) inside = !inside;
      }
      return inside;
    }

    function cariKecamatanDariKoordinat(lng, lat) {
      if (!layers.kecamatan) return null;
      let ketemu = null;
      layers.kecamatan.eachLayer(l => {
        if (ketemu) return;
        const g = l.feature?.geometry;
        const nama = l.feature?.properties?.nama_kecamatan;
        if (!g || !nama) return;
        if (g.type === 'Polygon') {
          if (titikDalamRing(lng, lat, g.coordinates[0])) ketemu = nama;
        } else if (g.type === 'MultiPolygon') {
          for (const poly of g.coordinates) {
            if (titikDalamRing(lng, lat, poly[0])) { ketemu = nama; break; }
          }
        }
      });
      return ketemu;
    }

    function highlightPoligonKecamatan(daftarNamaKec, highlightFilterAktif = false) {
      if (!layers.kecamatan) return;
      const choroplethAktif = document.getElementById('chkLayerCurahHujan')?.checked && layers.curahHujan && map.hasLayer(layers.curahHujan);
      if (map.getPane('paneBatasKecamatan')) {
        map.getPane('paneBatasKecamatan').style.pointerEvents = choroplethAktif ? 'none' : 'auto';
      }
      const setTerdampak = new Set(daftarNamaKec.map(n => n.toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim()));
      layers.kecamatan.eachLayer(l => {
        const rawNama = l.feature?.properties?.nama_kecamatan || '';
        const nama = rawNama.toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
        if (choroplethAktif) {
          l.setStyle({
            color: (highlightFilterAktif && setTerdampak.has(nama)) ? '#e11d48' : (setTerdampak.has(nama) ? '#0f172a' : '#475569'),
            weight: (highlightFilterAktif && setTerdampak.has(nama)) ? 2.8 : (setTerdampak.has(nama) ? 1.5 : 1.0),
            dashArray: (highlightFilterAktif && setTerdampak.has(nama)) ? '5,4' : null,
            fillColor: '#ffffff',
            fillOpacity: 0
          });
        } else if (setTerdampak.has(nama)) {
          l.setStyle({
            color: '#be123c',
            weight: 3,
            dashArray: null,
            fillColor: '#f43f5e',
            fillOpacity: 0.48
          });
          if (l.bringToFront) l.bringToFront();
        } else {
          l.setStyle({
            color: '#64748b',
            weight: 1.2,
            dashArray: null,
            fillColor: '#cbd5e1',
            fillOpacity: 0.06
          });
        }
      });
      if (layers.rute && layers.rute.bringToFront) layers.rute.bringToFront();
      if (highlightAltLayer && highlightAltLayer.bringToFront) highlightAltLayer.bringToFront();
      if (layers.banjir && layers.banjir.bringToFront) layers.banjir.bringToFront();
    }

    function resetFilterBanjir() {
      const ft = document.getElementById('filterTahun');
      const fm = document.getElementById('filterModeTahun');
      if (ft) ft.value = 'all';
      if (fm) fm.value = 'kumulatif';
      muatBanjir(true);
    }

    function resetFilterKecamatanCH() {
      const sel = document.getElementById('selectKecamatanTren');
      if (sel) sel.value = 'ALL';
      muatTrenCurahHujan(true);
    }

    async function muatBanjir(fokusPeta = false) {
      if (layers.banjir) map.removeLayer(layers.banjir);
      const thn = document.getElementById('filterTahun')?.value || 'all';
      const mod = document.getElementById('filterModeTahun')?.value || 'kumulatif';
      const data = await (await fetch(`/api/layers/banjir?tahun=${thn}&mode_tahun=${mod}`)).json();
      document.getElementById('cntBanjir').innerText = data.features.length;

      const rekapKec = {};
      const rekapNorm = {};
      data.features.forEach(f => {
        let k = f.properties.kecamatan;
        if (!k || k === '-' || k === 'Bandar Lampung') {
          const [lng, lat] = f.geometry.coordinates;
          k = cariKecamatanDariKoordinat(lng, lat) || 'Wilayah Bandar Lampung';
          f.properties.kecamatan = k;
        }
        rekapKec[k] = (rekapKec[k] || 0) + 1;
        const kn = String(k).toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
        rekapNorm[kn] = (rekapNorm[kn] || 0) + 1;
      });
      if (thn === 'all') {
        rekapBanjirLive = rekapNorm;
      }
      highlightPoligonKecamatan(Object.keys(rekapKec), thn !== 'all' || fokusPeta);
      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      if (boxRekap) {
        const entries = Object.entries(rekapKec).sort((a,b) => b[1] - a[1]);
        const labelPeriode = thn === 'all' ? 'Semua Tahun (2022–2026)' : (mod === 'kumulatif' ? `Tahun 2022 s.d. ${thn}` : `Khusus Tahun ${thn}`);
        boxRekap.innerHTML = `<div class="font-bold text-rose-800 mb-1.5">${labelPeriode}: ${data.features.length} Titik di ${entries.length} Wilayah</div>` +
          (entries.length ? entries.map(([k, jml]) => `<span class="inline-block bg-rose-50 border border-rose-200 text-rose-900 px-1.5 py-0.5 rounded mr-1 mb-1 font-medium">${k} (${jml})</span>`).join('') : '<span class="text-slate-400">Tidak ada kejadian tercatat pada periode ini.</span>');
      }

      layers.banjir = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          const icon = L.divIcon({
            html: '<div style="background:#e11d48;width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 1px 5px rgba(0,0,0,0.55);"></div>',
            className: '', iconSize: [12, 12], iconAnchor: [6, 6]
          });
          const m = L.marker(latlng, { icon, draggable: dragMode && authState.isAdmin });
          m.on('dragend', async e => {
            if (!authState.isAdmin) { muatBanjir(); return; }
            const pos = e.target.getLatLng();
            const resp = await apiFetch(`/api/banjir/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            if (!resp.ok) {
              bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menggeser titik banjir.');
            }
            muatBanjir();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const delBtn = (mode === 'admin' && authState.isAdmin) ? `<button onclick="hapusItem('banjir', ${p.id})" class="mt-2 w-full py-1 bg-rose-600 text-white rounded text-[11px] font-bold">Hapus Titik</button>` : '';
          l.bindPopup(`<div class="text-xs"><b class="text-rose-600 text-sm">${p.nama_lokasi}</b> <span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px] font-bold">Tahun ${p.tahun_kejadian}</span><br>Kecamatan: ${p.kecamatan}<br>${p.keterangan}${delBtn}</div>`);
        }
      }).addTo(map);

      if (fokusPeta && data.features.length > 0 && layers.banjir.getBounds().isValid()) {
        map.fitBounds(layers.banjir.getBounds(), { padding: [70, 70], maxZoom: 13 });
      }
    }

    async function toggleStatusTES(id, statusBaru) {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const resp = await apiFetch(`/api/tes/${id}`, {
        method: 'PUT', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ status_operasional: statusBaru })
      });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk mengubah status Posko TES.');
        return;
      }
      await muatTES();
      muatRekomendasi(document.getElementById('selectTitikAwal').value);
    }

    async function hapusItem(tipe, id) {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const resp = await apiFetch(`/api/${tipe}/${id}`, { method: 'DELETE' });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menghapus data.');
        return;
      }
      if (tipe === 'tes') {
        muatTES();
      } else {
        await muatBanjir();
        muatTrenCurahHujan();
      }
    }

    map.on('click', async e => {
      if (!aksi) return;
      const { lat, lng } = e.latlng;

      if (aksi === 'simulasi') {
        if (!daftarTES.length) return;
        if (simMarker) map.removeLayer(simMarker);
        simMarker = L.marker([lat, lng]).addTo(map).bindPopup('Titik Lokasi Anda').openPopup();

        let terdekat = daftarTES[0], minD = e.latlng.distanceTo(terdekat.latlng);
        daftarTES.forEach(t => { const d = e.latlng.distanceTo(t.latlng); if (d < minD) { minD = d; terdekat = t; } });

        const box = document.getElementById('hasilSimulasi');
        box.classList.remove('hidden');
        box.innerHTML = 'Menghitung rute ke <b>' + terdekat.nama + '</b>...';

        const url = `https://router.project-osrm.org/route/v1/driving/${lng},${lat};${terdekat.latlng.lng},${terdekat.latlng.lat}?overview=full&geometries=geojson`;
        const res = await (await fetch(url)).json();
        if (res.routes && res.routes[0]) {
          const r = res.routes[0];
          const km = (r.distance / 1000).toFixed(2);
          const mnt = ((r.distance / 1000) / 30 * 60).toFixed(1);
          if (simRoute) map.removeLayer(simRoute);
          simRoute = L.geoJSON(r.geometry, { style: { color: '#d97706', weight: 5, dashArray: '8,8' } }).addTo(map);
          map.fitBounds(simRoute.getBounds(), { padding: [50, 50] });
          box.innerHTML = `Posko Terdekat: <b class="text-blue-700">${terdekat.nama}</b><br>Jarak: <b>${km} km</b> • Estimasi: <b>${mnt} menit</b>`;
        }
        setAksi(null);
      } else {
        const isTes = aksi === 'tambah_tes';
        document.getElementById('mTipe').value = isTes ? 'tes' : 'banjir';
        document.getElementById('mLat').value = lat;
        document.getElementById('mLng').value = lng;
        document.getElementById('mNama').value = '';
        document.getElementById('mKet').value = '';
        document.getElementById('wrapKapasitas').classList.toggle('hidden', !isTes);
        document.getElementById('modalTitle').innerText = isTes ? 'Tambah Posko TES Baru' : 'Tambah Titik Kejadian Banjir';
        document.getElementById('modalCRUD').classList.remove('hidden');
        setAksi(null);
      }
    });

    function tutupModal() { document.getElementById('modalCRUD').classList.add('hidden'); }

    async function simpanModal() {
      if (!authState.isAdmin) {
        tutupModal();
        bukaModalLoginAdmin('admin_mode', 'Login Admin diperlukan untuk menyimpan perubahan data.');
        return;
      }
      const tipe = document.getElementById('mTipe').value;
      const lat = parseFloat(document.getElementById('mLat').value);
      const lng = parseFloat(document.getElementById('mLng').value);
      let resp;
      if (tipe === 'tes') {
        resp = await apiFetch('/api/tes', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            nama_tes: document.getElementById('mNama').value || 'Posko TES Baru',
            kapasitas_maks: document.getElementById('mKapMaks').value,
            terisi_saat_ini: document.getElementById('mTerisi').value,
            fasilitas: document.getElementById('mKet').value || 'Tenda, Pos Kesehatan, Dapur Umum',
            status_operasional: document.getElementById('mStatus').value,
            lat, lng
          })
        });
        if (resp.ok) await muatTES();
      } else {
        resp = await apiFetch('/api/banjir', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            nama_lokasi: document.getElementById('mNama').value || 'Titik Banjir Baru',
            keterangan: document.getElementById('mKet').value || 'Input Web GIS',
            periode: periodesCH[indexPeriodeCH] || '2026-10',
            lat, lng
          })
        });
        if (resp.ok) {
          await muatBanjir();
          muatTrenCurahHujan();
        }
      }
      if (!resp.ok) {
        tutupModal();
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menyimpan data ke database.');
        return;
      }
      tutupModal();
    }

    function toggleLayer(k, v) {
      if (!layers[k]) return;
      v ? layers[k].addTo(map) : map.removeLayer(layers[k]);
      if (layers.sungai && map.hasLayer(layers.sungai) && layers.sungai.bringToFront) layers.sungai.bringToFront();
      if (layers.rute && map.hasLayer(layers.rute) && layers.rute.bringToFront) layers.rute.bringToFront();
      if (layers.titikAwal && map.hasLayer(layers.titikAwal) && layers.titikAwal.bringToFront) layers.titikAwal.bringToFront();
    }
    function resetView() { map.setView([-5.425, 105.265], 12); }

    // =========================================================
    // DINAMIS TIME-SERIES CURAH HUJAN CHIRPS (KOROPLET + SLIDER + CHART.JS + DEMO)
    // =========================================================
    let periodesCH = [];
    let indexPeriodeCH = 0;
    let timerPlayCH = null;
    let chartTrenCH = null;
    let daftarKecamatanCH = [];
    let tabChAktif = 'form';
    let lastTrenData = null;
    let lastCurahHujanData = null;
    let batasKelasCH = [100, 175, 250, 325];
    const PALET_CH = ['#dbeafe', '#93c5fd', '#3b82f6', '#1d4ed8', '#1e3a8a'];

    function hitungBatasCH(data) {
      const modeSkala = document.getElementById('modeSkalaCH')?.value || 'kuantil';
      if (modeSkala === 'tetap') {
        return [100, 175, 250, 325];
      }
      const vals = (data?.features || [])
        .map(f => Number(f.properties?.curah_hujan_mm || 0))
        .sort((a, b) => a - b);
      if (vals.length < 5) return [100, 175, 250, 325];
      const idx = p => vals[Math.min(vals.length - 1, Math.floor(p * vals.length))];
      const b1 = Number(idx(0.2).toFixed(1));
      const b2 = Number(idx(0.4).toFixed(1));
      const b3 = Number(idx(0.6).toFixed(1));
      const b4 = Number(idx(0.8).toFixed(1));
      if (b1 === b4) {
        const mn = vals[0], mx = vals[vals.length - 1], step = (mx - mn) / 5 || 1;
        return [
          Number((mn + step).toFixed(1)),
          Number((mn + 2 * step).toFixed(1)),
          Number((mn + 3 * step).toFixed(1)),
          Number((mn + 4 * step).toFixed(1)),
        ];
      }
      return [b1, b2, b3, b4];
    }

    function warnaCurahHujan(mm, breaks = batasKelasCH) {
      if (mm >= breaks[3]) return PALET_CH[4];
      if (mm >= breaks[2]) return PALET_CH[3];
      if (mm >= breaks[1]) return PALET_CH[2];
      if (mm >= breaks[0]) return PALET_CH[1];
      return PALET_CH[0];
    }

    function perbaruiLegendaCH(breaks, data) {
      const box = document.getElementById('legendaCHItems');
      if (!box) return;
      const vals = (data?.features || []).map(f => Number(f.properties?.curah_hujan_mm || 0));
      const mn = vals.length ? Math.min(...vals).toFixed(1) : '0';
      const mx = vals.length ? Math.max(...vals).toFixed(1) : '0';
      const modeSkala = document.getElementById('modeSkalaCH')?.value || 'kuantil';
      const prefixMin = modeSkala === 'tetap' ? '&lt; ' : `${mn} – `;
      const suffixMax = modeSkala === 'tetap' ? `&gt; ${breaks[3]}` : `${breaks[3]} – ${mx}`;

      box.innerHTML = `
        <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#dbeafe] border border-slate-300 inline-block"></span> ${prefixMin}${breaks[0]}</div>
        <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#93c5fd] inline-block"></span> ${breaks[0]} – ${breaks[1]}</div>
        <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#3b82f6] inline-block"></span> ${breaks[1]} – ${breaks[2]}</div>
        <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#1d4ed8] inline-block"></span> ${breaks[2]} – ${breaks[3]}</div>
        <div class="flex items-center gap-1.5 col-span-2"><span class="w-3 h-2.5 rounded-xs bg-[#1e3a8a] inline-block"></span> ${suffixMax} mm/bln (Tertinggi)</div>
      `;
    }

    function tampilkanDetailWilayahCH(p) {
      const kNorm = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
      const jmlBanjir = rekapBanjirLive[kNorm] ?? p.jml_titik_banjir ?? 0;
      document.getElementById('infoWilayahKosong').classList.add('hidden');
      const box = document.getElementById('infoWilayahIsi');
      box.classList.remove('hidden');
      const badge = p.tingkat_risiko_wilayah === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (p.tingkat_risiko_wilayah === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
      box.innerHTML = `
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
          <span class="font-extrabold text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">Risiko ${p.tingkat_risiko_wilayah}</span>
        </div>
        <div class="grid grid-cols-2 gap-2 pt-1">
          <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
            <span class="text-[10px] text-slate-500 block">Curah Hujan (${p.periode})</span>
            <b class="text-sm text-blue-700">${p.curah_hujan_mm} mm/bln</b>
          </div>
          <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
            <span class="text-[10px] text-slate-500 block">Kejadian Banjir</span>
            <b class="text-sm text-rose-600">${jmlBanjir} Titik</b>
          </div>
        </div>
        <div class="text-[10px] text-slate-500 pt-1">Kelas: <b>${p.kelas_hujan}</b> • ${p.keterangan}</div>
      `;
    }

    function fokusKecamatanDiPeta(namaKec, zoomKeLokasi = false) {
      const targetKey = (namaKec || 'ALL').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
      const isAll = !targetKey || targetKey === 'ALL';
      const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;
      let targetLayer = null;

      if (layers.curahHujan) {
        layers.curahHujan.eachLayer(l => {
          const p = l.feature?.properties || {};
          const k = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
          if (isAll) {
            l.setStyle({
              color: '#0f172a',
              weight: 1.2,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: opasitas
            });
          } else if (k === targetKey) {
            targetLayer = l;
            l.setStyle({
              color: '#f26522',
              weight: 3.5,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: Math.min(0.92, opasitas + 0.14)
            });
            if (l.bringToFront) l.bringToFront();
            tampilkanDetailWilayahCH(p);
          } else {
            l.setStyle({
              color: '#64748b',
              weight: 0.9,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: 0.22
            });
          }
        });
      }

      if (!targetLayer && !isAll && layers.kecamatan) {
        layers.kecamatan.eachLayer(l => {
          const p = l.feature?.properties || {};
          const k = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
          if (k === targetKey) targetLayer = l;
        });
      }

      if (zoomKeLokasi) {
        if (isAll) {
          map.closePopup();
          resetView();
        } else if (targetLayer) {
          map.fitBounds(targetLayer.getBounds(), { padding: [90, 90], maxZoom: 14 });
          if (layers.curahHujan && map.hasLayer(layers.curahHujan) && targetLayer.openPopup) {
            targetLayer.openPopup();
          }
        }
      }
    }

    function renderUlangSkalaCH() {
      if (!lastCurahHujanData) return;
      batasKelasCH = hitungBatasCH(lastCurahHujanData);
      perbaruiLegendaCH(batasKelasCH, lastCurahHujanData);
      const kecAktif = document.getElementById('selectKecamatanTren')?.value || 'ALL';
      fokusKecamatanDiPeta(kecAktif, false);
    }

    async function muatCurahHujan(periodeDipilih = null) {
      if (!map.getPane('paneChoropleth')) {
        map.createPane('paneChoropleth');
        map.getPane('paneChoropleth').style.zIndex = 396;
      }

      const url = periodeDipilih ? `/api/curah-hujan?periode=${encodeURIComponent(periodeDipilih)}` : '/api/curah-hujan';
      const data = await (await fetch(url)).json();
      lastCurahHujanData = data;
      batasKelasCH = hitungBatasCH(data);
      perbaruiLegendaCH(batasKelasCH, data);

      periodesCH = data.periodes || [];
      const periodeAktif = data.periode || (periodesCH.length ? periodesCH[periodesCH.length - 1] : '2026-10');
      indexPeriodeCH = Math.max(0, periodesCH.indexOf(periodeAktif));

      // Sinkronkan Time Slider
      const slider = document.getElementById('sliderPeriodeCH');
      if (slider && periodesCH.length > 0) {
        slider.min = 0;
        slider.max = periodesCH.length - 1;
        slider.value = indexPeriodeCH;
        document.getElementById('labelAwalPeriodeCH').innerText = periodesCH[0];
        document.getElementById('labelAkhirPeriodeCH').innerText = periodesCH[periodesCH.length - 1];
      }

      document.getElementById('labelPeriodeCH').innerText = periodeAktif;
      document.getElementById('badgeJumlahPeriodeCH').innerText = `${periodesCH.length} Periode`;
      const minMm = data.summary?.min_mm ?? '-';
      const maxMm = data.summary?.max_mm ?? '-';
      const avgMm = data.summary?.avg_mm ?? '-';
      document.getElementById('statRataCH').innerText = `Rata: ${avgMm} (${minMm}–${maxMm} mm)`;

      const ket = data.summary?.keterangan || 'Data Asli (CHIRPS v2.0)';
      const isSimulasi = ket.toUpperCase().includes('SIMULASI');
      const badgeStatus = document.getElementById('badgeStatusCH');
      badgeStatus.innerText = isSimulasi ? 'SIMULASI' : 'Data Asli';
      badgeStatus.className = isSimulasi
        ? 'px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 text-[9px] font-extrabold uppercase'
        : 'px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase';

      const btnReset = document.getElementById('btnHapusSimulasiCH');
      if (btnReset) btnReset.classList.toggle('hidden', !isSimulasi);

      if (layers.curahHujan) map.removeLayer(layers.curahHujan);
      const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;

      layers.curahHujan = L.geoJSON(data, {
        pane: 'paneChoropleth',
        style: f => ({
          color: '#0f172a',
          weight: 1.2,
          fillColor: warnaCurahHujan(Number(f.properties.curah_hujan_mm || 0)),
          fillOpacity: opasitas
        }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          const simBadge = String(p.keterangan || '').toUpperCase().includes('SIMULASI')
            ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">SIMULASI</span>'
            : '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">Data Asli</span>';

          l.bindTooltip(`<b>Kec. ${p.nama_kecamatan}</b><br>${p.curah_hujan_mm} mm/bln (${p.periode})`, { sticky: true });
          l.bindPopup(`
            <div class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <b class="text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</b>
                ${simBadge}
              </div>
              <div>Periode: <b>${p.periode}</b></div>
              <div>Curah Hujan: <b class="text-blue-700">${p.curah_hujan_mm} mm/bulan</b></div>
              <div>Kelas: <b>${p.kelas_hujan}</b></div>
              <div>Risiko Historis: <b>${p.tingkat_risiko_wilayah}</b> (${p.jml_titik_banjir} titik)</div>
            </div>
          `);

          l.on('click', () => {
            if (aksi) return;
            tampilkanDetailWilayahCH(p);
            const selTren = document.getElementById('selectKecamatanTren');
            if (selTren && Array.from(selTren.options).some(o => o.value === p.nama_kecamatan)) {
              selTren.value = p.nama_kecamatan;
              muatTrenCurahHujan(false);
            }
            fokusKecamatanDiPeta(p.nama_kecamatan, false);
          });
        }
      });

      if (document.getElementById('chkLayerCurahHujan')?.checked) {
        layers.curahHujan.addTo(map);
      }
      muatBanjirStyleRefresh();
      fokusKecamatanDiPeta(document.getElementById('selectKecamatanTren')?.value || 'ALL', false);
      if (lastTrenData) renderChartTrenCH(lastTrenData);
    }

    function muatBanjirStyleRefresh() {
      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      if (layers.kecamatan && boxRekap) {
        const spans = boxRekap.querySelectorAll('span.inline-block');
        const namaList = Array.from(spans).map(s => s.innerText.replace(/\s*\(\d+\)$/, '').trim());
        const thnAktif = document.getElementById('filterTahun')?.value || 'all';
        highlightPoligonKecamatan(namaList, thnAktif !== 'all');
      }
    }

    function toggleCurahHujanLayer(aktif) {
      if (layers.curahHujan) {
        aktif ? layers.curahHujan.addTo(map) : map.removeLayer(layers.curahHujan);
      }
      const panelSlider = document.getElementById('panelTimeSliderCH');
      if (panelSlider) panelSlider.classList.toggle('opacity-60', !aktif);
      muatBanjirStyleRefresh();
    }

    function onSliderCurahHujan(val) {
      const idx = parseInt(val, 10);
      if (periodesCH[idx]) {
        muatCurahHujan(periodesCH[idx]);
      }
    }

    function togglePlayCH() {
      const iconPlay = document.getElementById('iconPlayCH');
      const iconPause = document.getElementById('iconPauseCH');
      if (timerPlayCH) {
        clearInterval(timerPlayCH);
        timerPlayCH = null;
        iconPlay.classList.remove('hidden');
        iconPause.classList.add('hidden');
        return;
      }
      if (!periodesCH.length) return;
      iconPlay.classList.add('hidden');
      iconPause.classList.remove('hidden');
      timerPlayCH = setInterval(() => {
        indexPeriodeCH = (indexPeriodeCH + 1) % periodesCH.length;
        muatCurahHujan(periodesCH[indexPeriodeCH]);
      }, 1300);
    }

    async function muatTrenCurahHujan(fokusPeta = false) {
      const kec = document.getElementById('selectKecamatanTren')?.value || 'ALL';
      const res = await (await fetch(`/api/curah-hujan/tren?kecamatan=${encodeURIComponent(kec)}`)).json();
      lastTrenData = res;

      if (res.daftar_kecamatan && res.daftar_kecamatan.length) {
        daftarKecamatanCH = res.daftar_kecamatan;
        const sel = document.getElementById('selectKecamatanTren');
        if (sel && sel.options.length <= 1) {
          res.daftar_kecamatan.forEach(nama => {
            const opt = document.createElement('option');
            opt.value = nama;
            opt.text = `Kec. ${nama}`;
            sel.appendChild(opt);
          });
        }
      }

      renderChartTrenCH(res);
      if (fokusPeta) {
        fokusKecamatanDiPeta(kec, true);
      }
    }

    function renderChartTrenCH(data) {
      const canvas = document.getElementById('chartTrenCurahHujan');
      if (!canvas || typeof Chart === 'undefined') return;

      const periodeAktif = periodesCH[indexPeriodeCH] || '';
      const barColors = (data.labels || []).map((lbl, i) => {
        if (lbl === periodeAktif) return '#f26522';
        const isSim = String((data.keterangan_per_periode || [])[i] || '').toUpperCase().includes('SIMULASI');
        return isSim ? '#f59e0b' : '#1d4ed8';
      });

      if (chartTrenCH) {
        chartTrenCH.destroy();
      }

      chartTrenCH = new Chart(canvas.getContext('2d'), {
        data: {
          labels: data.labels || [],
          datasets: [
            {
              type: 'bar',
              label: 'Curah Hujan (mm/bln)',
              data: data.curah_hujan_avg || [],
              backgroundColor: barColors,
              borderRadius: 4,
              yAxisID: 'y',
              order: 2
            },
            {
              type: 'line',
              label: 'Kejadian Banjir (titik)',
              data: data.kejadian_banjir || [],
              borderColor: '#e11d48',
              backgroundColor: '#e11d48',
              borderWidth: 2,
              pointRadius: 3,
              tension: 0.25,
              yAxisID: 'y1',
              order: 1
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: {
              display: true,
              labels: { boxWidth: 10, font: { size: 10 } }
            },
            tooltip: {
              callbacks: {
                afterBody: (items) => {
                  const idx = items[0]?.dataIndex ?? 0;
                  const ket = (data.keterangan_per_periode || [])[idx] || '';
                  return ket ? `Sumber: ${ket}` : '';
                }
              }
            }
          },
          scales: {
            x: { ticks: { font: { size: 9 }, maxRotation: 45 } },
            y: {
              type: 'linear',
              position: 'left',
              beginAtZero: true,
              ticks: { font: { size: 9 } },
              title: { display: true, text: 'mm', font: { size: 9 } }
            },
            y1: {
              type: 'linear',
              position: 'right',
              beginAtZero: true,
              grid: { drawOnChartArea: false },
              ticks: { stepSize: 1, font: { size: 9 } },
              title: { display: true, text: 'Titik', font: { size: 9 } }
            }
          }
        }
      });
    }

    function hitungPeriodeBerikutnya() {
      if (!periodesCH.length) return '2026-11';
      const last = periodesCH[periodesCH.length - 1];
      const [yStr, mStr] = last.split('-');
      let y = parseInt(yStr, 10), m = parseInt(mStr, 10) + 1;
      if (m > 12) { m = 1; y++; }
      return `${y}-${String(m).padStart(2, '0')}`;
    }

    function setTabCH(tab) {
      tabChAktif = tab;
      document.getElementById('panelChForm').classList.toggle('hidden', tab !== 'form');
      document.getElementById('panelChCsv').classList.toggle('hidden', tab !== 'csv');
      document.getElementById('tabChForm').className = tab === 'form'
        ? 'px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]'
        : 'px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800';
      document.getElementById('tabChCsv').className = tab === 'csv'
        ? 'px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]'
        : 'px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800';
    }

    function renderGridKecamatanCH(nilaiDasar = 320, pakaiVariasi = true) {
      const grid = document.getElementById('chGridKecamatan');
      if (!grid) return;
      const list = daftarKecamatanCH.length ? daftarKecamatanCH : [
        'BUMIWARAS','ENGGAL','KEDAMAIAN','KEDATON','KEMILING','LABUHANRATU','LANGKAPURA',
        'PANJANG','RAJABASA','SUKABUMI','SUKARAME','TANJUNGKARANG BARAT','TANJUNGKARANG PUSAT',
        'TANJUNGKARANG TIMUR','TANJUNGSENANG','TELUKBETUNG BARAT','TELUKBETUNG SELATAN',
        'TELUKBETUNG TIMUR','TELUKBETUNG UTARA','WAYHALIM'
      ];
      grid.innerHTML = list.map((nama, idx) => {
        const val = pakaiVariasi
          ? (nilaiDasar * (0.88 + ((idx % 7) * 0.045))).toFixed(1)
          : Number(nilaiDasar).toFixed(1);
        return `
          <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
            <span class="text-[11px] font-semibold text-slate-700 truncate">${nama}</span>
            <input type="number" step="0.1" min="0" data-kec="${nama}" value="${val}" class="ch-kec-input w-20 px-2 py-1 border border-slate-300 rounded text-xs font-bold text-right text-[#0b2545]">
          </div>
        `;
      }).join('');
    }

    function isiCepatKecamatanCH(pakaiVariasi) {
      const dasar = parseFloat(document.getElementById('chNilaiDasar')?.value || '320');
      renderGridKecamatanCH(isNaN(dasar) ? 320 : dasar, pakaiVariasi);
    }

    function bukaModalCurahHujan() {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('curah_hujan', 'Login Admin diperlukan untuk menambah atau mengubah periode curah hujan.');
        return;
      }
      const nextP = hitungPeriodeBerikutnya();
      document.getElementById('chInputPeriode').value = nextP;
      document.getElementById('linkTemplateCsvCH').href = `/api/curah-hujan/template-csv?periode=${encodeURIComponent(nextP)}`;
      document.getElementById('chModalAlert').classList.add('hidden');
      setTabCH('form');
      renderGridKecamatanCH(parseFloat(document.getElementById('chNilaiDasar')?.value || '320'), true);
      document.getElementById('modalCurahHujan').classList.remove('hidden');
    }

    function tutupModalCurahHujan() {
      document.getElementById('modalCurahHujan').classList.add('hidden');
    }

    function tampilAlertModalCH(msg, isError = false) {
      const el = document.getElementById('chModalAlert');
      el.classList.remove('hidden');
      el.className = isError
        ? 'p-2.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200'
        : 'p-2.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
      el.innerText = msg;
    }

    async function simpanPeriodeCurahHujan() {
      if (!authState.isAdmin) {
        tutupModalCurahHujan();
        bukaModalLoginAdmin('curah_hujan');
        return;
      }
      const btn = document.getElementById('btnSimpanCH');
      btn.disabled = true;
      btn.innerText = 'Menyimpan...';

      try {
        let resp, json;
        if (tabChAktif === 'csv') {
          const fileInput = document.getElementById('chCsvFile');
          if (!fileInput.files || !fileInput.files[0]) {
            tampilAlertModalCH('Silakan pilih file CSV terlebih dahulu.', true);
            return;
          }
          const fd = new FormData();
          fd.append('csv_file', fileInput.files[0]);
          fd.append('periode', document.getElementById('chInputPeriode').value.trim());
          fd.append('keterangan', document.getElementById('chInputKeterangan').value);
          resp = await apiFetch('/api/curah-hujan', { method: 'POST', body: fd });
          json = await resp.json();
        } else {
          const periode = document.getElementById('chInputPeriode').value.trim();
          const keterangan = document.getElementById('chInputKeterangan').value;
          const items = Array.from(document.querySelectorAll('.ch-kec-input')).map(inp => ({
            nama_kecamatan: inp.dataset.kec,
            curah_hujan_mm: parseFloat(inp.value || '0')
          }));
          resp = await apiFetch('/api/curah-hujan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ periode, keterangan, items })
          });
          json = await resp.json();
        }

        if (!resp.ok) {
          tampilAlertModalCH(json.message || 'Gagal menyimpan data curah hujan.', true);
          return;
        }

        const chkCH = document.getElementById('chkLayerCurahHujan');
        if (chkCH && !chkCH.checked) {
          chkCH.checked = true;
          toggleCurahHujanLayer(true);
        }

        await muatTrenCurahHujan();
        await muatCurahHujan(json.periode);
        tutupModalCurahHujan();
      } catch (err) {
        tampilAlertModalCH('Terjadi kesalahan jaringan saat menyimpan data.', true);
      } finally {
        btn.disabled = false;
        btn.innerText = 'Simpan & Perbarui Peta';
      }
    }

    async function hapusPeriodeSimulasiAktif() {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const periodeAktif = periodesCH[indexPeriodeCH];
      if (!periodeAktif) return;
      const resp = await apiFetch(`/api/curah-hujan/${encodeURIComponent(periodeAktif)}`, { method: 'DELETE' });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menghapus periode curah hujan.');
        return;
      }
      await muatTrenCurahHujan();
      await muatCurahHujan();
    }

    terapkanTampilanAuth();
    initLayers();
    muatTES();
    muatBanjir();
    muatTrenCurahHujan().then(() => muatCurahHujan());
  </script>

  <script>
  document.addEventListener("DOMContentLoaded", function() {
    setTimeout(function() {
      if (typeof map === "undefined") return;

      // Buat pane khusus agar Jaringan Jalan selalu di atas poligon banjir
      if (!map.getPane("paneJalanAtas")) {
        map.createPane("paneJalanAtas");
        map.getPane("paneJalanAtas").style.zIndex = 460;
        map.getPane("paneJalanAtas").style.pointerEvents = "none";
      }
      if (!map.getPane("paneMaskKota")) {
        map.createPane("paneMaskKota");
        map.getPane("paneMaskKota").style.zIndex = 390;
        map.getPane("paneMaskKota").style.pointerEvents = "none";
      }

      // Aktifkan otomatis checkbox jaringan jalan jika masih tidak tercentang
      document.querySelectorAll('input[type="checkbox"]').forEach(function(cb) {
        const lbl = cb.parentElement ? cb.parentElement.innerText : "";
        if (lbl.includes("Jaringan Jalan") && !cb.checked) {
          cb.checked = true;
          cb.dispatchEvent(new Event("change"));
        }
      });

      // Muat & tampilkan Jaringan Jalan Kota secara eksplisit pada paneJalanAtas
      fetch("/storage/dataset_postgres/02_jaringan_jalan.geojson")
        .then(r => r.ok ? r.json() : fetch("/dataset_postgres/02_jaringan_jalan.geojson").then(r2 => r2.json()))
        .then(data => {
          if (!data || !data.features) return;
          window.layerJalanWajib = L.geoJSON(data, {
            pane: "paneJalanAtas",
            style: { color: "#475569", weight: 1.35, opacity: 0.78 }
          }).addTo(map);
        }).catch(() => {});

      // Efek Masking Batas Kota Bandar Lampung
      fetch("/storage/dataset_postgres/01_kecamatan_lengkap.geojson")
        .then(r => r.ok ? r.json() : fetch("/dataset_postgres/01_kecamatan_lengkap.geojson").then(r2 => r2.json()))
        .then(kecData => {
          if (!kecData || !kecData.features) return;
          L.geoJSON(kecData, {
            pane: "paneJalanAtas",
            style: { color: "#0f172a", weight: 2.2, opacity: 0.85, fillOpacity: 0 }
          }).addTo(map);

          const worldRing = [[-180, -90], [180, -90], [180, 90], [-180, 90], [-180, -90]];
          const holes = [];
          kecData.features.forEach(f => {
            const g = f.geometry;
            if (!g) return;
            if (g.type === "Polygon") holes.push(g.coordinates[0]);
            else if (g.type === "MultiPolygon") g.coordinates.forEach(p => holes.push(p[0]));
          });
          if (holes.length > 0) {
            L.geoJSON({
              type: "Feature",
              geometry: { type: "Polygon", coordinates: [worldRing, ...holes] }
            }, {
              pane: "paneMaskKota",
              style: { color: "transparent", fillColor: "#0f172a", fillOpacity: 0.28 }
            }).addTo(map);
          }
        }).catch(() => {});
    }, 900);
  });
  </script>

</body>
</html>
