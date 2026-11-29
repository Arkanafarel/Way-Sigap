<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WAY-SIGAP | Portal WebGIS Kebencanaan & Evakuasi Banjir Kota Bandar Lampung</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
      <div class="bg-[#071933]/80 p-1 rounded-lg flex items-center gap-1 text-xs border border-white/15">
        <button id="btnModePublik" onclick="setMode('publik')" class="px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition">
          Publik &amp; Kebijakan
        </button>
        <button id="btnModeAdmin" onclick="setMode('admin')" class="px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition">
          Admin (CRUD)
        </button>
      </div>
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
          <select id="selectTitikAwal" onchange="muatRekomendasi(this.value)" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none rounded-lg text-xs font-semibold text-slate-800 transition">
            <option value="">-- Pilih Titik Awal Evakuasi --</option>
          </select>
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
          <div class="grid grid-cols-2 gap-2">
            <button onclick="setAksi('simulasi')" class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              Klik Titik di Peta
            </button>
            <button onclick="setAksi('lapor_banjir')" class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-300 font-semibold text-xs transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
              Lapor Banjir
            </button>
          </div>
          <div id="hasilSimulasi" class="hidden p-2.5 bg-blue-50/70 rounded-lg border border-blue-200 text-xs text-slate-700"></div>
        </div>
      </div>

      <!-- FILTER DATA HISTORIS BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Filter Historis Banjir</h2>
          </div>
          <span class="text-[10px] bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded-full font-bold">Time-Series</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="grid grid-cols-2 gap-2">
            <select id="filterTahun" onchange="muatBanjir()" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="all">Semua (2023–2026)</option>
              <option value="2026">Tahun 2026</option>
              <option value="2025">Tahun 2025</option>
              <option value="2024">Tahun 2024</option>
              <option value="2023">Tahun 2023</option>
            </select>
            <select id="filterModeTahun" onchange="muatBanjir()" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="kumulatif">Kumulatif s.d. Tahun</option>
              <option value="exact">Hanya Tahun Terpilih</option>
            </select>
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
              <span class="flex items-center"><input type="checkbox" checked onchange="toggleLayer('zona', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Zona Kerawanan Banjir</span>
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

      <!-- Legenda Ringkas Portal WebGIS -->
      <div class="hidden sm:block absolute bottom-6 left-3 z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3.5 py-2.5 text-[11px] text-slate-700 max-w-xs">
        <div class="font-bold text-[#0b2545] text-[10px] uppercase tracking-wider mb-1.5 border-b border-slate-100 pb-1">Legenda Peta WAY-SIGAP</div>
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

    function setMode(m) {
      mode = m;
      setAksi(null);
      document.getElementById('panelAdmin').classList.toggle('hidden', m !== 'admin');
      document.getElementById('btnModePublik').className = m === 'publik'
        ? 'px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition'
        : 'px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      document.getElementById('btnModeAdmin').className = m === 'admin'
        ? 'px-3 py-1.5 rounded-md bg-amber-500 text-slate-950 font-semibold shadow-sm transition'
        : 'px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      if (m === 'publik') { dragMode = false; document.getElementById('chkDrag').checked = false; }
      muatTES();
      muatBanjir();
    }

    function setAksi(a) {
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

    function toggleDrag(v) { dragMode = v; muatTES(); muatBanjir(); }

    function warnaZona(p) {
      const s = JSON.stringify(p).toLowerCase();
      if (s.includes('tinggi') || s.includes('merah') || s.includes('250')) return '#ef4444';
      if (s.includes('sedang') || s.includes('kuning') || s.includes('500')) return '#facc15';
      return '#22c55e';
    }

    async function initLayers() {
      // 1. Batas 20 Kecamatan + Detail Wilayah
      const kec = await (await fetch('/api/layers/kecamatan')).json();
      layers.kecamatan = L.geoJSON(kec, {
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
                  <b class="text-sm text-rose-600">${p.jml_titik_banjir} Titik</b>
                </div>
              </div>
            `;
          });
        }
      }).addTo(map);

      // 2. Zona Kerawanan
      const zona = await (await fetch('/api/layers/zona')).json();
      layers.zona = L.geoJSON(zona, {
        style: f => ({ color: '#475569', weight: 0.5, fillColor: warnaZona(f.properties), fillOpacity: 0.5 })
      }).addTo(map);

      // 3. Jaringan Sungai
      const sungai = await (await fetch('/api/layers/sungai')).json();
      layers.sungai = L.geoJSON(sungai, { style: { color: '#0284c7', weight: 2 } }).addTo(map);

      // 4. Jaringan Jalan (On-demand saat dicentang agar ringan)
      const jalan = await (await fetch('/api/layers/jalan')).json();
      layers.jalan = L.geoJSON(jalan, { style: { color: '#64748b', weight: 1, opacity: 0.7 } });

      // 5. Rute Utama (Peringkat 1)
      const rute = await (await fetch('/api/layers/rute')).json();
      const utama = { type: 'FeatureCollection', features: rute.features.filter(x => x.properties.peringkat_alternatif == 1) };
      layers.rute = L.geoJSON(utama, {
        style: { color: '#1d4ed8', weight: 3.5, opacity: 0.85 },
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindPopup(`<b>${p.nama_asal} → ${p.tujuan_tes}</b><br>Jarak: ${p.jarak_km} km (${p.waktu_menit} mnt)<br>Lintas Zona Rawan: ${p.persen_lintas_zona_rawan}%`);
        }
      }).addTo(map);

      // 6. Titik Awal Evakuasi & Dropdown Rekomendasi Kebijakan
      const awal = await (await fetch('/api/layers/titik-awal')).json();
      const sel = document.getElementById('selectTitikAwal');
      layers.titikAwal = L.geoJSON(awal, {
        pointToLayer: (f, latlng) => L.circleMarker(latlng, { radius: 6, fillColor: '#f59e0b', color: '#fff', weight: 2, fillOpacity: 1 }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindPopup(`<b>Titik Awal: ${p.nama_titik}</b>`);
          l.on('click', () => { sel.value = p.id; muatRekomendasi(p.id); });
          const opt = document.createElement('option');
          opt.value = p.id;
          opt.text = `${p.id}. ${p.nama_titik}`;
          sel.appendChild(opt);
        }
      }).addTo(map);

      if (awal.features.length > 0) {
        sel.value = awal.features[0].properties.id;
        muatRekomendasi(sel.value);
      }
    }

    async function muatRekomendasi(id) {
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
        card.onclick = () => {
          if (highlightAltLayer) map.removeLayer(highlightAltLayer);
          highlightAltLayer = L.geoJSON(alt.geometry, {
            style: { color: isUtama ? '#059669' : '#d97706', weight: 6 }
          }).addTo(map);
          map.fitBounds(highlightAltLayer.getBounds(), { padding: [60, 60] });
        };
        box.appendChild(card);
        if (isUtama) card.click();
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
          const m = L.marker(latlng, { icon, draggable: dragMode });
          m.on('dragend', async e => {
            const pos = e.target.getLatLng();
            await fetch(`/api/tes/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            muatTES();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const adminBtn = mode === 'admin' ? `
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

    function highlightPoligonKecamatan(daftarNamaKec) {
      if (!layers.kecamatan) return;
      const setTerdampak = new Set(daftarNamaKec.map(n => n.toUpperCase().replace(/^KEC\.?\s*/i, '').trim()));
      layers.kecamatan.eachLayer(l => {
        const rawNama = l.feature?.properties?.nama_kecamatan || '';
        const nama = rawNama.toUpperCase().replace(/^KEC\.?\s*/i, '').trim();
        if (setTerdampak.has(nama)) {
          l.setStyle({
            color: '#be123c',
            weight: 3,
            fillColor: '#f43f5e',
            fillOpacity: 0.48
          });
          if (l.bringToFront) l.bringToFront();
        } else {
          l.setStyle({
            color: '#64748b',
            weight: 1.2,
            fillColor: '#cbd5e1',
            fillOpacity: 0.06
          });
        }
      });
      if (layers.kecamatan && layers.kecamatan.bringToFront) layers.kecamatan.bringToFront();
      if (layers.rute && layers.rute.bringToFront) layers.rute.bringToFront();
      if (layers.banjir && layers.banjir.bringToFront) layers.banjir.bringToFront();
    }

    async function muatBanjir() {
      if (layers.banjir) map.removeLayer(layers.banjir);
      const thn = document.getElementById('filterTahun')?.value || 'all';
      const mod = document.getElementById('filterModeTahun')?.value || 'kumulatif';
      const data = await (await fetch(`/api/layers/banjir?tahun=${thn}&mode_tahun=${mod}`)).json();
      document.getElementById('cntBanjir').innerText = data.features.length;

      const rekapKec = {};
      data.features.forEach(f => {
        let k = f.properties.kecamatan;
        if (!k || k === '-' || k === 'Bandar Lampung') {
          const [lng, lat] = f.geometry.coordinates;
          k = cariKecamatanDariKoordinat(lng, lat) || 'Wilayah Bandar Lampung';
          f.properties.kecamatan = k;
        }
        rekapKec[k] = (rekapKec[k] || 0) + 1;
      });
      highlightPoligonKecamatan(Object.keys(rekapKec));
      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      if (boxRekap) {
        const entries = Object.entries(rekapKec).sort((a,b) => b[1] - a[1]);
        const labelPeriode = thn === 'all' ? 'Semua Tahun (2023–2026)' : (mod === 'kumulatif' ? `Tahun 2023 s.d. ${thn}` : `Khusus Tahun ${thn}`);
        boxRekap.innerHTML = `<div class="font-bold text-rose-800 mb-1.5">${labelPeriode}: ${data.features.length} Titik di ${entries.length} Wilayah</div>` +
          (entries.length ? entries.map(([k, jml]) => `<span class="inline-block bg-rose-50 border border-rose-200 text-rose-900 px-1.5 py-0.5 rounded mr-1 mb-1 font-medium">${k} (${jml})</span>`).join('') : '<span class="text-slate-400">Tidak ada kejadian tercatat pada periode ini.</span>');
      }

      layers.banjir = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          const icon = L.divIcon({
            html: '<div style="background:#e11d48;width:11px;height:11px;border-radius:50%;border:2px solid white;box-shadow:0 1px 4px rgba(0,0,0,0.5);"></div>',
            className: '', iconSize: [11, 11], iconAnchor: [5, 5]
          });
          const m = L.marker(latlng, { icon, draggable: dragMode });
          m.on('dragend', async e => {
            const pos = e.target.getLatLng();
            await fetch(`/api/banjir/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            muatBanjir();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const delBtn = mode === 'admin' ? `<button onclick="hapusItem('banjir', ${p.id})" class="mt-2 w-full py-1 bg-rose-600 text-white rounded text-[11px] font-bold">Hapus Titik</button>` : '';
          l.bindPopup(`<div class="text-xs"><b class="text-rose-600 text-sm">${p.nama_lokasi}</b> <span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px] font-bold">Tahun ${p.tahun_kejadian}</span><br>Kecamatan: ${p.kecamatan}<br>${p.keterangan}${delBtn}</div>`);
        }
      }).addTo(map);
    }

    async function toggleStatusTES(id, statusBaru) {
      await fetch(`/api/tes/${id}`, {
        method: 'PUT', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ status_operasional: statusBaru })
      });
      await muatTES();
      muatRekomendasi(document.getElementById('selectTitikAwal').value);
    }

    async function hapusItem(tipe, id) {
      await fetch(`/api/${tipe}/${id}`, { method: 'DELETE' });
      tipe === 'tes' ? muatTES() : muatBanjir();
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
      const tipe = document.getElementById('mTipe').value;
      const lat = parseFloat(document.getElementById('mLat').value);
      const lng = parseFloat(document.getElementById('mLng').value);
      if (tipe === 'tes') {
        await fetch('/api/tes', {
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
        await muatTES();
      } else {
        await fetch('/api/banjir', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            nama_lokasi: document.getElementById('mNama').value || 'Titik Banjir Baru',
            keterangan: document.getElementById('mKet').value || 'Input Web GIS',
            lat, lng
          })
        });
        await muatBanjir();
      }
      tutupModal();
    }

    function toggleLayer(k, v) { if (layers[k]) v ? layers[k].addTo(map) : map.removeLayer(layers[k]); }
    function resetView() { map.setView([-5.425, 105.265], 12); }

    initLayers();
    muatTES();
    muatBanjir();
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
