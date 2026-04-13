<?php
require_once __DIR__ . '/../../includes/auth.php';
$activePage = 'redes';
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logística Sureste — Árbol de Expansión Mínima</title>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

<!-- MapLibre GL JS + CSS -->
<link href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>

<!-- Google Fonts + Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>

<script id="tailwind-config">
tailwind.config = {
  darkMode: "class",
  theme: {
    extend: {
      colors: {
        "primary": "#1B3A57", "primary-light": "#23415f", "emerald-accent": "#10B981",
        "secondary-fixed-dim": "#c1d8e4", "tertiary-dim": "#005e53", "on-secondary-fixed": "#2d424c",
        "on-primary": "#f5f8ff", "on-primary-container": "#375472", "outline": "#5a8092",
        "on-surface": "#0a3747", "surface": "#f4faff", "on-primary-fixed-variant": "#415e7d",
        "error-container": "#fe8983", "surface-container-highest": "#c1e8fd", "on-primary-fixed": "#23415f",
        "on-background": "#0a3747", "secondary-dim": "#415660", "primary-fixed-dim": "#b9d7fb",
        "error-dim": "#4e0309", "surface-tint": "#1B3A57", "surface-container-lowest": "#ffffff",
        "surface-dim": "#b2e1f8", "inverse-on-surface": "#929fa6", "tertiary-fixed": "#a2ffed",
        "on-tertiary": "#e3fff7", "on-surface-variant": "#3e6475", "on-tertiary-fixed-variant": "#006f62",
        "on-secondary-fixed-variant": "#495f69", "primary-container": "#d0e4ff", "secondary-container": "#cfe6f2",
        "background": "#f4faff", "on-tertiary-fixed": "#005046", "inverse-primary": "#b1cff3",
        "primary-dim": "#375573", "primary-fixed": "#d0e4ff", "on-tertiary-container": "#006458",
        "surface-container-high": "#cdedfe", "on-error-container": "#752121", "on-error": "#fff7f6",
        "tertiary-container": "#a2ffed", "surface-bright": "#f4faff", "surface-container": "#d9f2ff",
        "tertiary-fixed-dim": "#94f0df", "surface-variant": "#c1e8fd", "surface-container-low": "#e7f6ff",
        "inverse-surface": "#041015", "error": "#9f403d", "secondary-fixed": "#cfe6f2",
        "outline-variant": "#91b8cb", "secondary": "#4d626c", "on-secondary-container": "#40555f",
        "on-secondary": "#f2faff", "tertiary": "#10B981"
      },
      borderRadius: {
        DEFAULT: "0.125rem", lg: "0.25rem", xl: "0.5rem", full: "0.75rem",
        "2xl": "1rem", "3xl": "1.5rem"
      },
      fontFamily: { headline: ["Manrope"], body: ["Inter"], label: ["Inter"] }
    }
  }
}
</script>

<style>
  body  { font-family: 'Inter', sans-serif; }
  h1, h2, h3, .font-headline { font-family: 'Manrope', sans-serif; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
  .no-scrollbar::-webkit-scrollbar { display: none; }

  /* Map fills parent absolutely */
  #map { position: absolute; inset: 0; }

  /* SVG network edge interactions */
  .mst-svg-edge { transition: stroke-width .2s, opacity .2s; cursor: pointer; }
  .mst-svg-edge:hover { stroke-width: 5 !important; opacity: 1 !important; }
  .mst-svg-edge.svg-active { stroke-width: 5 !important; opacity: 1 !important; }

  /* Tab strip */
  .panel-tab { transition: color .15s, background .15s; }
  .panel-tab.active { color: #1B3A57; background: white; border-top: 2px solid #1B3A57; }

  /* MapLibre popup overrides */
  .maplibregl-popup-content {
    border-radius: 14px !important;
    padding: 0 !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 8px 30px rgba(27,58,87,.15) !important;
    overflow: hidden;
    font-family: 'Inter', sans-serif;
  }
  .maplibregl-popup-tip { border-top-color: #fff !important; }
  .maplibregl-ctrl-attrib { font-size: 9px !important; }
  .maplibregl-ctrl-bottom-right { bottom: 6px !important; right: 6px !important; }

  /* Sidebar route item states */
  .route-item { border: 1.5px solid transparent; }
  .route-item:hover  { background-color: #e7f6ff; }
  .route-item.active { background-color: #d0e4ff; border-color: #1B3A57; }

  /* Node marker transitions */
  .mst-marker { transition: transform 140ms ease, filter 140ms ease; cursor: pointer; }
  .mst-marker:hover { transform: scale(1.18); filter: drop-shadow(0 4px 8px rgba(0,0,0,.25)); }

  /* Bounce loader */
  @keyframes mst-bounce {
    0%, 100% { transform: translateY(0); }
    50%       { transform: translateY(-6px); }
  }
  .bounce-dot { animation: mst-bounce 1s ease infinite; }
  .bounce-dot:nth-child(2) { animation-delay: .15s; }
  .bounce-dot:nth-child(3) { animation-delay: .30s; }
</style>
</head>

<body class="bg-surface text-on-surface flex min-h-screen">

<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<!-- ───────────────────────────── MAIN ───────────────────────────── -->
<main class="flex-1 ml-64 flex flex-col h-screen overflow-hidden">

  <!-- Top Header -->
  <header class="h-16 flex items-center justify-between px-8 bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm flex-shrink-0">
    <div class="flex items-center gap-4 flex-1">
      <div class="relative w-80">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
        <input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm" placeholder="Buscar nodo o ruta..." type="text"/>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button id="btn-fit" class="flex items-center gap-2 px-4 py-2 bg-surface-container border border-outline-variant/30 text-on-surface-variant rounded-xl text-sm font-medium hover:bg-surface-container-high transition-colors">
        <span class="material-symbols-outlined text-lg">fit_screen</span> Centrar Mapa
      </button>
      <div class="h-6 w-px bg-slate-200"></div>
      <span class="text-sm font-bold text-primary">Análisis de Redes</span>
    </div>
  </header>

  <!-- Page Content -->
  <div class="flex-1 flex flex-col overflow-hidden p-5 gap-4">

    <!-- Page Title + KPI pills -->
    <div class="flex items-center justify-between flex-shrink-0">
      <div>
        <h2 class="text-2xl font-extrabold text-on-surface font-headline tracking-tight">
          Árbol de Expansión Mínima <span class="text-on-surface-variant font-semibold">(Kruskal)</span>
        </h2>
        <p class="text-on-surface-variant text-sm font-medium mt-0.5">
          Red logística · Mérida, Yucatán · 8 nodos · 7 aristas · costo óptimo = 70 km
        </p>
      </div>
      <div class="flex items-center gap-2">
        <div class="flex items-center gap-2 px-3 py-2 bg-white rounded-xl border border-slate-200 shadow-sm">
          <div class="w-2.5 h-2.5 rounded-md bg-[#1B3A57]"></div>
          <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wide">Centros</span>
          <span class="text-sm font-black text-primary">3</span>
        </div>
        <div class="flex items-center gap-2 px-3 py-2 bg-white rounded-xl border border-slate-200 shadow-sm">
          <div class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></div>
          <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wide">Zonas</span>
          <span class="text-sm font-black text-emerald-accent">5</span>
        </div>
        <div class="flex items-center gap-2 px-4 py-2 bg-primary rounded-xl shadow-md">
          <span class="material-symbols-outlined text-white text-base">straighten</span>
          <span class="text-[10px] font-bold text-white/60 uppercase tracking-wide">MST Total</span>
          <span class="text-sm font-black text-white">70 km</span>
        </div>
      </div>
    </div>

    <!-- Split Panel -->
    <div class="flex-1 flex gap-4 min-h-0">

      <!-- ── LEFT: Route List Sidebar ── -->
      <aside class="w-[290px] flex-shrink-0 bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col overflow-hidden">

        <!-- Panel header -->
        <div class="px-4 pt-3 pb-0 border-b border-slate-100 bg-slate-50/80 flex-shrink-0">
          <div class="flex items-center justify-between mb-2">
            <h3 class="text-[10px] font-black text-on-surface uppercase tracking-widest">Panel MST</h3>
            <div class="flex items-center gap-1.5 px-2.5 py-1 bg-primary-container rounded-lg">
              <div id="g-dot" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></div>
              <span id="g-text" class="text-[10px] font-bold text-primary">Cargando...</span>
            </div>
          </div>
          <!-- Tabs -->
          <div class="flex -mb-px">
            <button onclick="switchTab('aristas')" id="tab-btn-aristas"
              class="panel-tab active flex-1 py-2 text-[10px] font-bold uppercase tracking-wider border-b-0 rounded-t">
              Aristas
            </button>
            <button onclick="switchTab('red')" id="tab-btn-red"
              class="panel-tab flex-1 py-2 text-[10px] font-bold uppercase tracking-wider text-on-surface-variant hover:bg-white/60 rounded-t">
              Red MST
            </button>
          </div>
        </div>

        <!-- Tab: Aristas (route list) -->
        <div id="tab-aristas" class="flex-1 overflow-y-auto no-scrollbar p-2 space-y-1.5">
          <div id="route-list"></div>
        </div>

        <!-- Tab: Red MST (SVG diagram) -->
        <div id="tab-red" class="hidden flex-1 overflow-y-auto no-scrollbar p-3">
          <svg viewBox="0 0 260 318" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto">
            <defs>
              <filter id="sf"><feGaussianBlur stdDeviation="2.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
              <marker id="a1" markerWidth="5" markerHeight="5" refX="4" refY="2.5" orient="auto"><path d="M0,0 L5,2.5 L0,5Z" fill="#3b82f6"/></marker>
              <marker id="a2" markerWidth="5" markerHeight="5" refX="4" refY="2.5" orient="auto"><path d="M0,0 L5,2.5 L0,5Z" fill="#10b981"/></marker>
              <marker id="a3" markerWidth="5" markerHeight="5" refX="4" refY="2.5" orient="auto"><path d="M0,0 L5,2.5 L0,5Z" fill="#f59e0b"/></marker>
            </defs>

            <!-- Background columns -->
            <rect width="260" height="318" rx="6" fill="#f8fafc"/>
            <rect width="88" height="318" rx="6" fill="#eff6ff" opacity="0.6"/>
            <rect x="172" width="88" height="318" rx="6" fill="#f5f3ff" opacity="0.6"/>

            <!-- ── EDGES (behind nodes) ── -->

            <!-- C1→Z1 · blue · 10km -->
            <path id="se-C1-Z1" class="mst-svg-edge" data-key="C1-Z1"
                  d="M74,65 C122,65 138,32 188,32"
                  stroke="#3b82f6" stroke-width="2.5" fill="none" opacity="0.82" stroke-linecap="round" marker-end="url(#a1)"/>
            <text x="113" y="41" text-anchor="middle" font-size="8" font-weight="700" fill="#3b82f6" font-family="Manrope,sans-serif">10 km</text>

            <!-- C2→Z1 · emerald · 12km -->
            <path id="se-C2-Z1" class="mst-svg-edge" data-key="C2-Z1"
                  d="M74,155 C122,155 138,32 188,32"
                  stroke="#10b981" stroke-width="2.5" fill="none" opacity="0.72" stroke-linecap="round" marker-end="url(#a2)"/>
            <text x="102" y="95" text-anchor="middle" font-size="8" font-weight="700" fill="#10b981" font-family="Manrope,sans-serif">12 km</text>

            <!-- C2→Z2 · emerald · 8km -->
            <path id="se-C2-Z2" class="mst-svg-edge" data-key="C2-Z2"
                  d="M74,155 C122,155 138,93 188,93"
                  stroke="#10b981" stroke-width="2.5" fill="none" opacity="0.82" stroke-linecap="round" marker-end="url(#a2)"/>
            <text x="126" y="120" text-anchor="middle" font-size="8" font-weight="700" fill="#10b981" font-family="Manrope,sans-serif">8 km</text>

            <!-- C2→Z5 · emerald · 10km -->
            <path id="se-C2-Z5" class="mst-svg-edge" data-key="C2-Z5"
                  d="M74,155 C122,155 138,278 188,278"
                  stroke="#10b981" stroke-width="2.5" fill="none" opacity="0.72" stroke-linecap="round" marker-end="url(#a2)"/>
            <text x="102" y="213" text-anchor="middle" font-size="8" font-weight="700" fill="#10b981" font-family="Manrope,sans-serif">10 km</text>

            <!-- C3→Z5 · amber · 8km -->
            <path id="se-C3-Z5" class="mst-svg-edge" data-key="C3-Z5"
                  d="M74,245 C122,245 138,278 188,278"
                  stroke="#f59e0b" stroke-width="2.5" fill="none" opacity="0.82" stroke-linecap="round" marker-end="url(#a3)"/>
            <text x="126" y="258" text-anchor="middle" font-size="8" font-weight="700" fill="#f59e0b" font-family="Manrope,sans-serif">8 km</text>

            <!-- C3→Z4 · amber · 10km -->
            <path id="se-C3-Z4" class="mst-svg-edge" data-key="C3-Z4"
                  d="M74,245 C122,245 138,217 188,217"
                  stroke="#f59e0b" stroke-width="2.5" fill="none" opacity="0.82" stroke-linecap="round" marker-end="url(#a3)"/>
            <text x="123" y="228" text-anchor="middle" font-size="8" font-weight="700" fill="#f59e0b" font-family="Manrope,sans-serif">10 km</text>

            <!-- C3→Z3 · amber · 12km -->
            <path id="se-C3-Z3" class="mst-svg-edge" data-key="C3-Z3"
                  d="M74,245 C122,245 138,155 188,155"
                  stroke="#f59e0b" stroke-width="2.5" fill="none" opacity="0.72" stroke-linecap="round" marker-end="url(#a3)"/>
            <text x="104" y="198" text-anchor="middle" font-size="8" font-weight="700" fill="#f59e0b" font-family="Manrope,sans-serif">12 km</text>

            <!-- ── CENTER NODES ── -->
            <!-- C1 · blue -->
            <rect x="30" y="43" width="44" height="44" rx="9" fill="#3b82f6" filter="url(#sf)"/>
            <rect x="30" y="43" width="44" height="44" rx="9" fill="none" stroke="white" stroke-width="1.5" opacity="0.35"/>
            <text x="52" y="63" text-anchor="middle" font-size="12" font-weight="900" fill="white" font-family="Manrope,sans-serif">C1</text>
            <text x="52" y="77" text-anchor="middle" font-size="7.5" fill="rgba(255,255,255,.85)" font-family="Inter,sans-serif">Norte</text>
            <text x="52" y="97" text-anchor="middle" font-size="7" font-weight="700" fill="#3b82f6" font-family="Inter,sans-serif">180 paq</text>

            <!-- C2 · emerald -->
            <rect x="30" y="133" width="44" height="44" rx="9" fill="#10b981" filter="url(#sf)"/>
            <rect x="30" y="133" width="44" height="44" rx="9" fill="none" stroke="white" stroke-width="1.5" opacity="0.35"/>
            <text x="52" y="153" text-anchor="middle" font-size="12" font-weight="900" fill="white" font-family="Manrope,sans-serif">C2</text>
            <text x="52" y="167" text-anchor="middle" font-size="7.5" fill="rgba(255,255,255,.85)" font-family="Inter,sans-serif">Centro</text>
            <text x="52" y="187" text-anchor="middle" font-size="7" font-weight="700" fill="#10b981" font-family="Inter,sans-serif">170 paq</text>

            <!-- C3 · amber -->
            <rect x="30" y="223" width="44" height="44" rx="9" fill="#f59e0b" filter="url(#sf)"/>
            <rect x="30" y="223" width="44" height="44" rx="9" fill="none" stroke="white" stroke-width="1.5" opacity="0.35"/>
            <text x="52" y="243" text-anchor="middle" font-size="12" font-weight="900" fill="white" font-family="Manrope,sans-serif">C3</text>
            <text x="52" y="257" text-anchor="middle" font-size="7.5" fill="rgba(255,255,255,.85)" font-family="Inter,sans-serif">Sur</text>
            <text x="52" y="277" text-anchor="middle" font-size="7" font-weight="700" fill="#f59e0b" font-family="Inter,sans-serif">150 paq</text>

            <!-- ── ZONE NODES ── -->
            <!-- Z1 · indigo -->
            <circle cx="208" cy="32" r="19" fill="#6366f1"/>
            <circle cx="208" cy="32" r="19" fill="none" stroke="white" stroke-width="1.5" opacity="0.3"/>
            <text x="208" y="37" text-anchor="middle" font-size="11" font-weight="800" fill="white" font-family="Manrope,sans-serif">Z1</text>
            <text x="208" y="60" text-anchor="middle" font-size="7" font-weight="700" fill="#6366f1" font-family="Inter,sans-serif">120 paq</text>

            <!-- Z2 · purple -->
            <circle cx="208" cy="93" r="19" fill="#a855f7"/>
            <circle cx="208" cy="93" r="19" fill="none" stroke="white" stroke-width="1.5" opacity="0.3"/>
            <text x="208" y="98" text-anchor="middle" font-size="11" font-weight="800" fill="white" font-family="Manrope,sans-serif">Z2</text>
            <text x="208" y="121" text-anchor="middle" font-size="7" font-weight="700" fill="#a855f7" font-family="Inter,sans-serif">90 paq</text>

            <!-- Z3 · pink -->
            <circle cx="208" cy="155" r="19" fill="#ec4899"/>
            <circle cx="208" cy="155" r="19" fill="none" stroke="white" stroke-width="1.5" opacity="0.3"/>
            <text x="208" y="160" text-anchor="middle" font-size="11" font-weight="800" fill="white" font-family="Manrope,sans-serif">Z3</text>
            <text x="208" y="183" text-anchor="middle" font-size="7" font-weight="700" fill="#ec4899" font-family="Inter,sans-serif">110 paq</text>

            <!-- Z4 · teal -->
            <circle cx="208" cy="217" r="19" fill="#14b8a6"/>
            <circle cx="208" cy="217" r="19" fill="none" stroke="white" stroke-width="1.5" opacity="0.3"/>
            <text x="208" y="222" text-anchor="middle" font-size="11" font-weight="800" fill="white" font-family="Manrope,sans-serif">Z4</text>
            <text x="208" y="245" text-anchor="middle" font-size="7" font-weight="700" fill="#14b8a6" font-family="Inter,sans-serif">80 paq</text>

            <!-- Z5 · orange -->
            <circle cx="208" cy="278" r="19" fill="#f97316"/>
            <circle cx="208" cy="278" r="19" fill="none" stroke="white" stroke-width="1.5" opacity="0.3"/>
            <text x="208" y="283" text-anchor="middle" font-size="11" font-weight="800" fill="white" font-family="Manrope,sans-serif">Z5</text>
            <text x="208" y="307" text-anchor="middle" font-size="7" font-weight="700" fill="#f97316" font-family="Inter,sans-serif">100 paq</text>

            <!-- Column labels -->
            <text x="44" y="313" text-anchor="middle" font-size="6.5" font-weight="700" fill="#3b82f6" letter-spacing="0.6" font-family="Inter,sans-serif">CENTROS</text>
            <text x="208" y="313" text-anchor="middle" font-size="6.5" font-weight="700" fill="#6366f1" letter-spacing="0.6" font-family="Inter,sans-serif">ZONAS</text>
          </svg>

          <!-- SVG legend -->
          <div class="mt-2 space-y-1.5 px-1">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Colores por origen</p>
            <div class="flex flex-col gap-1">
              <div class="flex items-center gap-2"><div class="w-8 h-1 rounded bg-[#3b82f6]"></div><span class="text-[10px] font-medium text-on-surface-variant">C1 Norte (azul)</span></div>
              <div class="flex items-center gap-2"><div class="w-8 h-1 rounded bg-[#10b981]"></div><span class="text-[10px] font-medium text-on-surface-variant">C2 Centro (esmeralda)</span></div>
              <div class="flex items-center gap-2"><div class="w-8 h-1 rounded bg-[#f59e0b]"></div><span class="text-[10px] font-medium text-on-surface-variant">C3 Sur (ámbar)</span></div>
            </div>
            <p class="text-[9px] text-on-surface-variant mt-1">Haz clic en una arista para resaltarla en el mapa.</p>
          </div>
        </div>

        <!-- Panel footer -->
        <div class="p-4 border-t border-slate-100 bg-gradient-to-br from-primary to-primary-dim flex-shrink-0">
          <div class="flex items-end justify-between">
            <div>
              <p class="text-[9px] font-bold text-white/50 uppercase tracking-widest">Costo Óptimo MST</p>
              <p class="text-3xl font-black text-white leading-none mt-1">70 <span class="text-base font-bold text-white/50">km</span></p>
            </div>
            <div class="text-right text-[10px] text-white/50 space-y-0.5">
              <p>7 aristas seleccionadas</p>
              <p>8 nodos conectados</p>
              <p>Sin ciclos · Sin redundancia</p>
            </div>
          </div>
        </div>
      </aside>

      <!-- ── RIGHT: Map Container ── -->
      <div class="flex-1 min-w-0 bg-white rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden">

        <!-- MapLibre canvas -->
        <div id="map"></div>

        <!-- Initial loading overlay -->
        <div id="map-overlay" class="absolute inset-0 bg-surface/90 flex items-center justify-center z-20">
          <div class="text-center">
            <div class="flex gap-2 justify-center mb-3">
              <span class="bounce-dot w-3 h-3 rounded-full bg-primary"></span>
              <span class="bounce-dot w-3 h-3 rounded-full bg-primary"></span>
              <span class="bounce-dot w-3 h-3 rounded-full bg-primary"></span>
            </div>
            <p class="text-sm font-bold text-primary font-headline">Inicializando mapa...</p>
            <p class="text-xs text-on-surface-variant mt-1">Cargando teselas · Mérida, Yucatán</p>
          </div>
        </div>

        <!-- Routes loaded counter (top-right) -->
        <div class="absolute top-3 right-3 z-10">
          <div class="bg-white/90 backdrop-blur-sm rounded-xl border border-slate-200 shadow-md px-3 py-2 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-base">route</span>
            <div>
              <p class="text-[9px] text-slate-400 font-bold uppercase tracking-wide">OSRM cargado</p>
              <p class="text-sm font-black text-primary leading-none"><span id="routes-loaded">0</span><span class="text-slate-400 font-medium"> / 7</span></p>
            </div>
          </div>
        </div>

        <!-- Legend (bottom-left) -->
        <div class="absolute bottom-5 left-4 z-10 bg-white/90 backdrop-blur-sm rounded-xl border border-slate-200 shadow-md p-3 space-y-2">
          <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Leyenda</p>
          <div class="flex items-center gap-2">
            <div class="w-5 h-5 rounded-md bg-[#1B3A57] border-2 border-white shadow flex items-center justify-center">
              <span style="color:white;font-size:6px;font-weight:900;font-family:Manrope">C</span>
            </div>
            <span class="text-xs font-medium text-on-surface-variant">Centro Distribución</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-5 h-5 rounded-full bg-[#10B981] border-2 border-white shadow flex items-center justify-center">
              <span style="color:white;font-size:6px;font-weight:900;font-family:Manrope">Z</span>
            </div>
            <span class="text-xs font-medium text-on-surface-variant">Zona de Entrega</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-10 rounded" style="height:3px;background:#446180"></div>
            <span class="text-xs font-medium text-on-surface-variant">Ruta MST (OSRM)</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-10 rounded" style="height:3px;background:#94a3b8;border-top:2px dashed #94a3b8;height:0"></div>
            <span class="text-xs font-medium text-on-surface-variant">Fallback (línea recta)</span>
          </div>
          <div class="flex items-center gap-2">
            <div class="w-10 rounded" style="height:4px;background:#1B3A57"></div>
            <span class="text-xs font-medium text-on-surface-variant">Ruta seleccionada</span>
          </div>
        </div>

      </div><!-- /map container -->
    </div><!-- /split panel -->
  </div><!-- /page content -->
</main>

<!-- ═══════════════════════════ JAVASCRIPT ═══════════════════════════ -->
<script>
'use strict';

// ─────────────────────────────────────────────────────────────────────
// 1. DATOS (hardcoded — se reemplazarán con fetch a la BD)
// ─────────────────────────────────────────────────────────────────────
const IO_NODES = {
  C1: { id:'C1', label:'Centro C1',       desc:'Zona Norte',     type:'center', lng:-89.6230, lat:21.0050 },
  C2: { id:'C2', label:'Centro C2',       desc:'Zona Poniente',  type:'center', lng:-89.6800, lat:20.9380 },
  C3: { id:'C3', label:'Centro C3',       desc:'Zona Oriente',   type:'center', lng:-89.5620, lat:20.9250 },
  Z1: { id:'Z1', label:'Zona Norte',      desc:'Cholul',         type:'zone',   lng:-89.6380, lat:21.0520 },
  Z2: { id:'Z2', label:'Zona Noroeste',   desc:'Conkal',         type:'zone',   lng:-89.7200, lat:21.0050 },
  Z3: { id:'Z3', label:'Zona Oriente',    desc:'Tixpéhual',      type:'zone',   lng:-89.4920, lat:20.9150 },
  Z4: { id:'Z4', label:'Zona Sureste',    desc:'Acanceh',        type:'zone',   lng:-89.5280, lat:20.8780 },
  Z5: { id:'Z5', label:'Zona Sur',        desc:'Umán',           type:'zone',   lng:-89.6430, lat:20.8560 },
};

const MST_EDGES = [
  { from:'C1', to:'Z1', dist:10 },
  { from:'C2', to:'Z1', dist:12 },
  { from:'C2', to:'Z2', dist:8  },
  { from:'C2', to:'Z5', dist:10 },
  { from:'C3', to:'Z5', dist:8  },
  { from:'C3', to:'Z4', dist:10 },
  { from:'C3', to:'Z3', dist:12 },
];

// ─────────────────────────────────────────────────────────────────────
// 2. STATE
// ─────────────────────────────────────────────────────────────────────
const routeState = {};
MST_EDGES.forEach(e => { routeState[`${e.from}-${e.to}`] = { status:'loading' }; });

let activeKey    = null;
let loadedCount  = 0;

// ─────────────────────────────────────────────────────────────────────
// 3. MAP INIT
// ─────────────────────────────────────────────────────────────────────
const map = new maplibregl.Map({
  container : 'map',
  style     : 'https://basemaps.cartocdn.com/gl/positron-gl-style/style.json',
  center    : [-89.6230, 20.9580],
  zoom      : 10.5,
  attributionControl: { compact:true },
});

// ─────────────────────────────────────────────────────────────────────
// 4. SIDEBAR RENDERER
// ─────────────────────────────────────────────────────────────────────
function renderRouteList() {
  const el = document.getElementById('route-list');
  el.innerHTML = MST_EDGES.map((edge, i) => {
    const key   = `${edge.from}-${edge.to}`;
    const state = routeState[key];
    const isAct = activeKey === key;

    const dot = state.status === 'loading'
      ? `<span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse flex-shrink-0"></span>`
      : state.status === 'done'
      ? `<span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>`
      : `<span class="w-2 h-2 rounded-full bg-red-400 flex-shrink-0"></span>`;

    const srcLabel = state.status === 'loading' ? 'Cargando OSRM...'
                   : state.status === 'done'    ? 'Ruta real (OSRM)'
                   : 'Línea recta (fallback)';

    return `
      <div class="route-item ${isAct ? 'active' : ''} rounded-xl p-3 transition-all cursor-pointer select-none"
           data-edge="${key}" onclick="highlightRoute('${key}')">
        <div class="flex items-center justify-between mb-2">
          <div class="flex items-center gap-1.5">
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Arista ${i+1}</span>
            ${dot}
          </div>
          <span class="text-xs font-black ${isAct ? 'text-primary' : 'text-on-surface-variant'}">${edge.dist} km</span>
        </div>
        <div class="flex items-center gap-2">
          <!-- From node badge -->
          <div style="width:26px;height:26px;border-radius:6px;background:#1B3A57;border:2px solid white;box-shadow:0 2px 6px rgba(27,58,87,.3);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <span style="color:white;font-size:8px;font-weight:900;font-family:Manrope">${edge.from}</span>
          </div>
          <svg class="w-3.5 h-3.5 text-slate-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path d="M5 12h14M12 5l7 7-7 7"/>
          </svg>
          <!-- To node badge -->
          <div style="width:26px;height:26px;border-radius:50%;background:#10B981;border:2px solid white;box-shadow:0 2px 6px rgba(16,185,129,.3);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <span style="color:white;font-size:8px;font-weight:900;font-family:Manrope">${edge.to}</span>
          </div>
          <!-- Labels -->
          <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-on-surface truncate">${IO_NODES[edge.from].label} → ${IO_NODES[edge.to].label}</p>
            <p class="text-[10px] text-on-surface-variant truncate">${srcLabel}</p>
          </div>
        </div>
      </div>`;
  }).join('');
}

function updateGlobalStatus() {
  const done = Object.values(routeState).filter(s => s.status !== 'loading').length;
  document.getElementById('routes-loaded').textContent = done;
  if (done === MST_EDGES.length) {
    const dot  = document.getElementById('g-dot');
    const text = document.getElementById('g-text');
    dot.classList.remove('bg-amber-400','animate-pulse');
    dot.classList.add('bg-emerald-500');
    text.textContent = 'Completo';
  } else {
    document.getElementById('g-text').textContent = `${done} / ${MST_EDGES.length}`;
  }
}

// ─────────────────────────────────────────────────────────────────────
// 5. CUSTOM HTML MARKERS
// ─────────────────────────────────────────────────────────────────────
function addNodeMarkers() {
  Object.values(IO_NODES).forEach(node => {
    const el = document.createElement('div');

    if (node.type === 'center') {
      el.innerHTML = `
        <div class="mst-marker" style="
          width:36px;height:36px;
          background:#1B3A57;
          border-radius:8px;
          border:2.5px solid white;
          box-shadow:0 4px 14px rgba(27,58,87,.45);
          display:flex;align-items:center;justify-content:center;
          font-family:Manrope,sans-serif;
        ">
          <span style="color:white;font-size:10px;font-weight:900;letter-spacing:-.5px">${node.id}</span>
        </div>`;
    } else {
      el.innerHTML = `
        <div class="mst-marker" style="
          width:30px;height:30px;
          background:#10B981;
          border-radius:50%;
          border:2.5px solid white;
          box-shadow:0 4px 14px rgba(16,185,129,.45);
          display:flex;align-items:center;justify-content:center;
          font-family:Manrope,sans-serif;
        ">
          <span style="color:white;font-size:9px;font-weight:900;letter-spacing:-.5px">${node.id}</span>
        </div>`;
    }

    const popup = new maplibregl.Popup({ offset:22, closeButton:false, maxWidth:'240px' })
      .setHTML(`
        <div style="padding:14px;font-family:Inter,sans-serif;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
            <div style="width:9px;height:9px;border-radius:${node.type==='center'?'3px':'50%'};background:${node.type==='center'?'#1B3A57':'#10B981'};flex-shrink:0"></div>
            <p style="font-weight:800;font-size:13px;color:#0a3747;margin:0;font-family:Manrope,sans-serif">${node.label}</p>
          </div>
          <p style="font-size:11px;color:#3e6475;margin:0 0 2px 0">${node.type==='center'?'🏭 Centro de Distribución':'📍 Zona de Entrega'} · ${node.desc}</p>
          <p style="font-size:10px;color:#5a8092;font-family:monospace;margin:0">${Math.abs(node.lng).toFixed(4)}°O &nbsp;${node.lat.toFixed(4)}°N</p>
        </div>`);

    new maplibregl.Marker({ element:el })
      .setLngLat([node.lng, node.lat])
      .setPopup(popup)
      .addTo(map);
  });
}

// ─────────────────────────────────────────────────────────────────────
// 6. OSRM FETCH + LAYER DRAWING
// ─────────────────────────────────────────────────────────────────────
async function fetchAndDraw(edge) {
  const key  = `${edge.from}-${edge.to}`;
  const from = IO_NODES[edge.from];
  const to   = IO_NODES[edge.to];

  const url = `https://router.project-osrm.org/route/v1/driving/`
            + `${from.lng},${from.lat};${to.lng},${to.lat}`
            + `?overview=full&geometries=geojson`;

  let coords;
  let isFallback = false;

  try {
    const controller = new AbortController();
    const tid = setTimeout(() => controller.abort(), 12000);
    const res  = await fetch(url, { signal: controller.signal });
    clearTimeout(tid);
    const data = await res.json();

    if (data.code === 'Ok' && data.routes?.length) {
      coords = data.routes[0].geometry.coordinates;
      routeState[key].status = 'done';
    } else {
      throw new Error('No route');
    }
  } catch {
    coords    = [[from.lng, from.lat], [to.lng, to.lat]];
    isFallback = true;
    routeState[key].status = 'error';
  }

  // GeoJSON Source
  map.addSource(`src-${key}`, {
    type : 'geojson',
    data : {
      type    : 'Feature',
      properties: { key, from:edge.from, to:edge.to, dist:edge.dist },
      geometry: { type:'LineString', coordinates:coords }
    }
  });

  // Halo layer (glow)
  map.addLayer({
    id    : `halo-${key}`,
    type  : 'line',
    source: `src-${key}`,
    layout: { 'line-join':'round', 'line-cap':'round' },
    paint : { 'line-color':'#1B3A57', 'line-width':12, 'line-opacity':0.07 }
  });

  // Main route line
  const paint = {
    'line-color'  : '#446180',
    'line-width'  : 4,
    'line-opacity': 0.85,
  };
  if (isFallback) paint['line-dasharray'] = [5, 4];

  map.addLayer({
    id    : `route-${key}`,
    type  : 'line',
    source: `src-${key}`,
    layout: { 'line-join':'round', 'line-cap':'round' },
    paint
  });

  // Interactions
  map.on('click',      `route-${key}`, () => highlightRoute(key));
  map.on('mouseenter', `route-${key}`, () => map.getCanvas().style.cursor = 'pointer');
  map.on('mouseleave', `route-${key}`, () => map.getCanvas().style.cursor = '');

  loadedCount++;
  renderRouteList();
  updateGlobalStatus();
}

// ─────────────────────────────────────────────────────────────────────
// 7. PANEL TAB SWITCHER
// ─────────────────────────────────────────────────────────────────────
function switchTab(tab) {
  const tabAristas = document.getElementById('tab-aristas');
  const tabRed     = document.getElementById('tab-red');
  const btnA       = document.getElementById('tab-btn-aristas');
  const btnR       = document.getElementById('tab-btn-red');

  if (tab === 'aristas') {
    tabAristas.classList.remove('hidden');
    tabRed.classList.add('hidden');
    btnA.classList.add('active');
    btnR.classList.remove('active');
    btnR.classList.add('text-on-surface-variant');
    btnA.classList.remove('text-on-surface-variant');
  } else {
    tabRed.classList.remove('hidden');
    tabAristas.classList.add('hidden');
    btnR.classList.add('active');
    btnA.classList.remove('active');
    btnA.classList.add('text-on-surface-variant');
    btnR.classList.remove('text-on-surface-variant');
  }
}

// ─────────────────────────────────────────────────────────────────────
// 8. HIGHLIGHT / DESELECT ROUTE
// ─────────────────────────────────────────────────────────────────────
function highlightRoute(key) {
  // Deactivate previous
  if (activeKey && activeKey !== key) {
    if (map.getLayer(`route-${activeKey}`)) {
      map.setPaintProperty(`route-${activeKey}`, 'line-color',   '#446180');
      map.setPaintProperty(`route-${activeKey}`, 'line-width',   4);
      map.setPaintProperty(`route-${activeKey}`, 'line-opacity', 0.85);
    }
    if (map.getLayer(`halo-${activeKey}`)) {
      map.setPaintProperty(`halo-${activeKey}`, 'line-opacity', 0.07);
    }
  }

  // Toggle deselect
  if (activeKey === key) {
    activeKey = null;
    renderRouteList();
    syncSvgEdges(null);
    return;
  }

  activeKey = key;

  // Activate map layer
  if (map.getLayer(`route-${key}`)) {
    map.setPaintProperty(`route-${key}`, 'line-color',   '#1B3A57');
    map.setPaintProperty(`route-${key}`, 'line-width',   6);
    map.setPaintProperty(`route-${key}`, 'line-opacity', 1);
  }
  if (map.getLayer(`halo-${key}`)) {
    map.setPaintProperty(`halo-${key}`, 'line-opacity', 0.14);
  }

  // Sync SVG diagram
  syncSvgEdges(key);
  renderRouteList();

  // Scroll sidebar item
  requestAnimationFrame(() => {
    document.querySelector(`.route-item[data-edge="${key}"]`)
      ?.scrollIntoView({ behavior:'smooth', block:'nearest' });
  });
}

function syncSvgEdges(activeEdgeKey) {
  document.querySelectorAll('.mst-svg-edge').forEach(path => {
    if (activeEdgeKey && path.dataset.key === activeEdgeKey) {
      path.classList.add('svg-active');
    } else {
      path.classList.remove('svg-active');
    }
  });
}

// ─────────────────────────────────────────────────────────────────────
// 9. SVG EDGE CLICK WIRING (works even before map loads)
// ─────────────────────────────────────────────────────────────────────
document.querySelectorAll('.mst-svg-edge').forEach(path => {
  path.addEventListener('click', () => {
    highlightRoute(path.dataset.key);
    // Auto-switch to Aristas tab so user sees the route list update
    switchTab('aristas');
  });
});

// ─────────────────────────────────────────────────────────────────────
// 10. FIT BOUNDS
// ─────────────────────────────────────────────────────────────────────
document.getElementById('btn-fit').addEventListener('click', () => {
  const lnglats = Object.values(IO_NODES).map(n => [n.lng, n.lat]);
  const bounds  = lnglats.reduce(
    (b, c) => b.extend(c),
    new maplibregl.LngLatBounds(lnglats[0], lnglats[0])
  );
  map.fitBounds(bounds, { padding:70, duration:1100, maxZoom:13 });
});

// ─────────────────────────────────────────────────────────────────────
// 11. MAP LOAD ENTRYPOINT
// ─────────────────────────────────────────────────────────────────────
map.on('load', async () => {
  // Hide initial overlay
  document.getElementById('map-overlay').style.display = 'none';

  // Render skeleton list (all loading)
  renderRouteList();

  // Add all node markers
  addNodeMarkers();

  // Fetch all 7 OSRM routes in parallel
  await Promise.allSettled(MST_EDGES.map(fetchAndDraw));

  // Final state render
  renderRouteList();
  updateGlobalStatus();
});
</script>
</body>
</html>
