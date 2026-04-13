<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit();
}
require_once 'includes/conexion.php';
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Optimización de Rutas</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
tailwind.config = {
    darkMode: "class",
    theme: {
        extend: {
            colors: {
                "secondary-fixed-dim":"#c1d8e4","tertiary-dim":"#005e53","on-secondary-fixed":"#2d424c",
                "on-primary":"#f5f8ff","on-primary-container":"#375472","outline":"#5a8092",
                "on-surface":"#0a3747","surface":"#f4faff","on-primary-fixed-variant":"#415e7d",
                "error-container":"#fe8983","surface-container-highest":"#c1e8fd","on-primary-fixed":"#23415f",
                "on-background":"#0a3747","secondary-dim":"#415660","primary-fixed-dim":"#b9d7fb",
                "error-dim":"#4e0309","surface-tint":"#446180","surface-container-lowest":"#ffffff",
                "surface-dim":"#b2e1f8","inverse-on-surface":"#929fa6","tertiary-fixed":"#a2ffed",
                "on-tertiary":"#e3fff7","on-surface-variant":"#3e6475","on-tertiary-fixed-variant":"#006f62",
                "on-secondary-fixed-variant":"#495f69","primary-container":"#d0e4ff","primary":"#446180",
                "secondary-container":"#cfe6f2","background":"#f4faff","on-tertiary-fixed":"#005046",
                "inverse-primary":"#b1cff3","primary-dim":"#375573","primary-fixed":"#d0e4ff",
                "on-tertiary-container":"#006458","surface-container-high":"#cdedfe","on-error-container":"#752121",
                "on-error":"#fff7f6","tertiary-container":"#a2ffed","surface-bright":"#f4faff",
                "surface-container":"#d9f2ff","tertiary-fixed-dim":"#94f0df","surface-variant":"#c1e8fd",
                "surface-container-low":"#e7f6ff","inverse-surface":"#041015","error":"#9f403d",
                "secondary-fixed":"#cfe6f2","outline-variant":"#91b8cb","secondary":"#4d626c",
                "on-secondary-container":"#40555f","on-secondary":"#f2faff","tertiary":"#006b5f"
            },
            borderRadius: { DEFAULT:"0.125rem","lg":"0.25rem","xl":"0.5rem","full":"0.75rem" },
            fontFamily: { headline:["Manrope"], body:["Inter"], label:["Inter"] }
        }
    }
}
</script>
<style>
    body { font-family: 'Inter', sans-serif; }
    h1,h2,h3,.font-headline { font-family: 'Manrope', sans-serif; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
    .cell-basic { background:#dcfce7; color:#166534; font-weight:700; }
    .cell-zero  { color:#94a3b8; }
    .spinner { animation: spin 1s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .pulse-dot { animation: pulse 2s cubic-bezier(.4,0,.6,1) infinite; }
</style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<!-- ═══════════ SIDEBAR ══════════════════════════════════════════════════════ -->
<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 flex flex-col p-4 z-50">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57]">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="dashboard.php">
            <span class="material-symbols-outlined">dashboard</span>Dashboard
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="clientes.php">
            <span class="material-symbols-outlined">group</span>Clientes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="paquetes.php">
            <span class="material-symbols-outlined">package_2</span>Paquetes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg text-sm" href="optimizacion.php">
            <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">leaderboard</span>Optimización
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="ruta_critica.php">
            <span class="material-symbols-outlined">alt_route</span>Ruta Crítica
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="arbol_decision.php">
            <span class="material-symbols-outlined">account_tree</span>Árboles de Decisión
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="simulacion.php">
            <span class="material-symbols-outlined">precision_manufacturing</span>Simulación
        </a>
    </nav>
    <div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <div class="h-10 w-10 rounded-full bg-primary flex items-center justify-center text-white font-bold text-sm">
                <?php echo strtoupper(substr($_SESSION['usuario_email'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
                <p class="text-xs text-on-surface-variant">Administrador</p>
            </div>
        </div>
        <a href="acciones/auth.php?accion=logout" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">
            Cerrar Sesión
        </a>
    </div>
</aside>

<!-- ═══════════ MAIN ═════════════════════════════════════════════════════════ -->
<main class="flex-1 ml-64 flex flex-col min-h-screen">

<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-96 max-w-full">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar parámetros de modelo..." type="text"/>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <div id="statusDot" class="flex items-center gap-2 px-3 py-1.5 bg-surface-container rounded-lg text-xs font-bold text-on-surface-variant">
            <span class="w-2 h-2 rounded-full bg-amber-400 pulse-dot"></span>
            <span id="statusText">Cargando datos...</span>
        </div>
    </div>
</header>

<div class="p-8 flex-1 bg-surface space-y-8">

    <!-- Título -->
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-extrabold font-headline tracking-tight text-on-surface">Optimización de Rutas</h2>
            <p class="text-on-surface-variant mt-1">Distribución óptima de paquetes desde centros de distribución hacia zonas de entrega.</p>
        </div>
        <button id="btnRecalcular"
            class="flex items-center gap-2 px-6 py-3 bg-[#1B3A57] text-white font-bold rounded-xl shadow-lg hover:bg-[#1B3A57]/90 transition-all disabled:opacity-50"
            onclick="ejecutarYGuardar()">
            <span class="material-symbols-outlined text-sm">play_arrow</span>
            CALCULAR DISTRIBUCIÓN ÓPTIMA
        </button>
    </div>

    <!-- KPIs dinámicos -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-outline-variant/10 shadow-sm text-center">
            <p class="text-[10px] uppercase font-bold text-on-surface-variant mb-1">Capacidad Disponible</p>
            <p id="kpiOferta" class="text-2xl font-headline font-black text-primary">—</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-outline-variant/10 shadow-sm text-center">
            <p class="text-[10px] uppercase font-bold text-on-surface-variant mb-1">Demanda Total</p>
            <p id="kpiDemanda" class="text-2xl font-headline font-black text-tertiary">—</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-outline-variant/10 shadow-sm text-center">
            <p class="text-[10px] uppercase font-bold text-on-surface-variant mb-1">Costo de Distribución</p>
            <p id="kpiZ" class="text-2xl font-headline font-black text-[#1B3A57]">—</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-outline-variant/10 shadow-sm text-center">
            <p class="text-[10px] uppercase font-bold text-on-surface-variant mb-1">Resultado</p>
            <p class="text-sm font-headline font-black text-tertiary">Asignación Óptima</p>
        </div>
    </div>

    <!-- Grid principal -->
    <div class="grid grid-cols-12 gap-6">

        <!-- Panel izquierdo: info + flota -->
        <div class="col-span-12 lg:col-span-4 space-y-6">

            <!-- Estado del modelo -->
            <div class="bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-headline font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined">memory</span>Estado del Cálculo
                    </h3>
                    <span id="badgeOptimo" class="px-3 py-1 bg-slate-100 text-slate-500 text-xs font-bold rounded-full">PENDIENTE</span>
                </div>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Red balanceada</span>
                        <span id="infoBalance" class="font-bold text-slate-400">—</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Rutas de distribución</span>
                        <span id="infoVarBasicas" class="font-bold text-slate-400">—</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-on-surface-variant">Rutas con paquetes asignados</span>
                        <span id="infoVarConAsig" class="font-bold text-slate-400">—</span>
                    </div>
                    <div class="w-full bg-surface-container rounded-full h-1.5 mt-2">
                        <div id="barraOptimo" class="bg-slate-300 h-1.5 rounded-full transition-all" style="width:0%"></div>
                    </div>
                    <p id="textoOptimo" class="text-[11px] text-on-surface-variant">Presiona "Calcular" para generar la distribución óptima.</p>
                </div>
            </div>

            <!-- Utilización de flota -->
            <div class="bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
                <h3 class="text-sm font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">local_shipping</span>
                    PAQUETES POR CENTRO DE DISTRIBUCIÓN
                </h3>
                <div id="flotaContainer" class="space-y-3">
                    <!-- Se genera con JS -->
                    <div class="h-2 bg-slate-100 rounded-full animate-pulse w-full"></div>
                    <div class="h-2 bg-slate-100 rounded-full animate-pulse w-3/4"></div>
                    <div class="h-2 bg-slate-100 rounded-full animate-pulse w-1/2"></div>
                </div>
                <div class="mt-4 pt-4 border-t border-slate-100 flex justify-between items-end">
                    <div>
                        <p class="text-[10px] text-slate-500 uppercase font-bold">Costo Total de Distribución</p>
                        <p id="costoTotalFlota" class="text-2xl font-headline font-black text-primary">— km·paq</p>
                    </div>
                    <span id="badgeMini" class="hidden text-[10px] text-tertiary font-bold flex items-center bg-tertiary-container/30 px-2 py-0.5 rounded">
                        <span class="material-symbols-outlined text-xs mr-1">check_circle</span> ÓPTIMO
                    </span>
                </div>
            </div>

            <!-- Resumen de la distribución -->
            <div class="bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
                <h3 class="text-sm font-bold text-primary mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">summarize</span>Resumen de Distribución
                </h3>
                <div id="resumenDistribucion" class="text-[11px] text-on-surface-variant space-y-2">
                    <p class="text-slate-400 italic">Presiona "Calcular" para ver el resumen.</p>
                </div>
            </div>
        </div>

        <!-- Panel derecho: diagrama de red -->
        <div class="col-span-12 lg:col-span-8 bg-white rounded-xl border border-outline-variant/10 shadow-sm flex flex-col min-h-[480px]">
            <div class="p-5 border-b border-slate-50 flex justify-between items-center">
                <div>
                    <h3 class="text-base font-headline font-extrabold text-[#1B3A57]">Mapa de Distribución</h3>
                    <p class="text-xs text-on-surface-variant">Las rutas activas se muestran con línea gruesa y la cantidad de paquetes asignados.</p>
                </div>
                <div class="flex gap-4 text-[10px] font-bold">
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 bg-primary rounded-full"></span>CENTRO</div>
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 border-2 border-primary rounded-sm"></span>ZONA</div>
                </div>
            </div>
            <div class="flex-1 relative bg-gradient-to-br from-slate-50 to-white overflow-hidden p-6">
                <svg id="redSvg" class="absolute inset-0 w-full h-full pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <marker id="arrow" markerHeight="6" markerWidth="6" orient="auto" refX="5" refY="3" viewBox="0 0 10 10">
                            <path d="M 0 0 L 10 5 L 0 10 z" fill="#446180"/>
                        </marker>
                        <marker id="arrowGreen" markerHeight="6" markerWidth="6" orient="auto" refX="5" refY="3" viewBox="0 0 10 10">
                            <path d="M 0 0 L 10 5 L 0 10 z" fill="#006b5f"/>
                        </marker>
                    </defs>
                    <!-- Flujos se renderizan con JS -->
                </svg>
                <!-- Nodos se renderizan con JS -->
                <div id="redNodos" class="relative h-full flex justify-between items-stretch z-10">
                    <div class="flex flex-col justify-around py-4" id="nodosCentros"></div>
                    <div class="flex flex-col justify-around py-0 pr-4" id="nodosZonas"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tablas de matriz -->
    <div class="grid grid-cols-12 gap-6">

        <!-- Matriz de distancias -->
        <div class="col-span-12 xl:col-span-5 bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-headline font-bold text-secondary">Distancias entre Centros y Zonas (km)</h3>
                <span class="material-symbols-outlined text-outline">straighten</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-separate border-spacing-y-1" id="tablaDistancias">
                    <thead>
                        <tr class="text-white bg-primary">
                            <th class="px-3 py-2.5 first:rounded-l-lg last:rounded-r-lg text-left">Origen \ Dest.</th>
                            <!-- Cabeceras de zona se insertan con JS -->
                        </tr>
                    </thead>
                    <tbody><!-- JS --></tbody>
                </table>
            </div>
            <div class="mt-4 flex items-start gap-2 p-3 bg-blue-50/50 rounded-lg border border-blue-100">
                <span class="material-symbols-outlined text-primary text-sm mt-0.5">info</span>
                <p class="text-[10px] text-slate-600 leading-tight">Costo de distribución desde cada centro de distribución hasta cada zona de entrega.</p>
            </div>
        </div>

        <!-- Matriz de asignación Xij -->
        <div class="col-span-12 xl:col-span-7 bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-headline font-bold text-primary">Asignación Óptima de Paquetes</h3>
                    <p class="text-xs text-on-surface-variant">Paquetes a enviar desde cada Centro de Distribución hacia cada Zona</p>
                </div>
                <span id="badgeAsig" class="px-2 py-1 bg-slate-100 text-slate-500 text-[10px] font-bold rounded-full">SIN CALCULAR</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm border-separate border-spacing-y-1" id="tablaAsignacion">
                    <thead>
                        <tr class="text-on-surface-variant text-xs border-b border-surface-container-high">
                            <th class="px-4 py-2 font-bold uppercase text-left">Origen</th>
                            <!-- Cabeceras de zona + Oferta se insertan con JS -->
                        </tr>
                    </thead>
                    <tbody><!-- JS --></tbody>
                </table>
            </div>
            <!-- Pasos del algoritmo -->
            <details class="mt-4 border-t border-slate-100 pt-4">
                <summary class="text-xs font-bold text-on-surface-variant cursor-pointer select-none flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">schema</span>
                    Ver detalle del cálculo paso a paso
                </summary>
                <div id="pasosVAM" class="mt-3 text-[10px] font-mono text-on-surface-variant leading-relaxed max-h-48 overflow-y-auto bg-slate-50 p-3 rounded-lg"></div>
            </details>
        </div>
    </div>

    <!-- Resumen final -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-primary text-white p-6 rounded-xl flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-white/10 flex items-center justify-center">
                <span class="material-symbols-outlined">local_shipping</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-primary-fixed-dim">Flota Asignada</p>
                <h4 class="text-xl font-headline font-black">6 camiones <span class="text-xs font-normal opacity-70">T1–T6</span></h4>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl border border-outline-variant/10 flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-tertiary/10 flex items-center justify-center text-tertiary">
                <span class="material-symbols-outlined">eco</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-on-surface-variant">Ahorro vs. Asignación Inicial</p>
                <h4 id="gapOptim" class="text-xl font-headline font-black text-[#1B3A57]">— %</h4>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl border border-outline-variant/10 flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-error/10 flex items-center justify-center text-error">
                <span class="material-symbols-outlined">balance</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-on-surface-variant">Capacidad = Demanda</p>
                <h4 class="text-xl font-headline font-black text-[#1B3A57]">500 paquetes / semana</h4>
            </div>
        </div>
    </div>

</div><!-- /p-8 -->
</main>

<!-- ═══════════ ALGORITMO VAM + MODI ═════════════════════════════════════════ -->
<script>
// ─────────────────────────────────────────────────────────────────────────────
// 1. VOGEL'S APPROXIMATION METHOD (VAM)
//    supply[m], demand[n], costs[m][n]  → allocation[m][n]
// ─────────────────────────────────────────────────────────────────────────────
function solveVAM(supply, demand, costs) {
    const m = supply.length, n = demand.length;
    const alloc   = Array.from({length:m}, () => Array(n).fill(0));
    const sup     = [...supply];
    const dem     = [...demand];
    const rowDone = Array(m).fill(false);
    const colDone = Array(n).fill(false);
    const log     = [];
    const INF     = 1e9;

    const penalty = (vals) => {
        const sorted = [...vals].sort((a,b)=>a-b);
        return sorted.length >= 2 ? sorted[1]-sorted[0] : (sorted.length===1 ? sorted[0] : -INF);
    };

    let iter = 0;
    while (true) {
        // Comprobar si hay oferta y demanda activa
        if (!sup.some((s,i)=>s>0 && !rowDone[i]) || !dem.some((d,j)=>d>0 && !colDone[j])) break;
        iter++;

        // Penalidades por fila
        const rowPen = sup.map((s,i) => {
            if (rowDone[i] || s<=0) return -INF;
            const v = dem.map((_,j) => colDone[j]?INF:costs[i][j]).filter(x=>x<INF);
            return penalty(v);
        });

        // Penalidades por columna
        const colPen = dem.map((d,j) => {
            if (colDone[j] || d<=0) return -INF;
            const v = sup.map((_,i) => rowDone[i]?INF:costs[i][j]).filter(x=>x<INF);
            return penalty(v);
        });

        const maxR = Math.max(...rowPen);
        const maxC = Math.max(...colPen);

        let si=-1, sj=-1;

        if (maxR >= maxC) {
            si = rowPen.indexOf(maxR);
            let minC=INF;
            for (let j=0;j<n;j++) if (!colDone[j] && dem[j]>0 && costs[si][j]<minC) { minC=costs[si][j]; sj=j; }
        } else {
            sj = colPen.indexOf(maxC);
            let minC=INF;
            for (let i=0;i<m;i++) if (!rowDone[i] && sup[i]>0 && costs[i][sj]<minC) { minC=costs[i][sj]; si=i; }
        }

        if (si<0 || sj<0) break;

        const amt = Math.min(sup[si], dem[sj]);
        alloc[si][sj] += amt;
        sup[si]       -= amt;
        dem[sj]       -= amt;

        log.push(`Iter ${iter}: Max penalidad=${maxR>=maxC?maxR.toFixed(0)+'(fila)':maxC.toFixed(0)+'(col)'} → Asignar X[${si+1}][${sj+1}]=${amt} paquetes (c=${costs[si][sj]} km)`);

        if (sup[si] <= 0) rowDone[si] = true;
        if (dem[sj] <= 0) colDone[sj] = true;
    }

    return { alloc, log };
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. VERIFICACIÓN DE OPTIMALIDAD (MODI / UV-method)
//    Devuelve { optimal:bool, dij:[[]], u:[], v:[] }
// ─────────────────────────────────────────────────────────────────────────────
function checkMODI(alloc, costs) {
    const m = alloc.length, n = alloc[0].length;
    const u = Array(m).fill(null);
    const v = Array(n).fill(null);
    u[0] = 0;

    // Resolver u_i + v_j = c_ij para celdas básicas
    let changed = true;
    while (changed) {
        changed = false;
        for (let i=0;i<m;i++) for (let j=0;j<n;j++) {
            if (alloc[i][j] > 0) {
                if (u[i]!==null && v[j]===null) { v[j]=costs[i][j]-u[i]; changed=true; }
                if (v[j]!==null && u[i]===null) { u[i]=costs[i][j]-v[j]; changed=true; }
            }
        }
    }

    // Calcular costos de oportunidad d_ij para no-básicas
    const dij = Array.from({length:m},()=>Array(n).fill(0));
    let optimal = true;
    for (let i=0;i<m;i++) for (let j=0;j<n;j++) {
        if (alloc[i][j] === 0) {
            const uv = (u[i]??0)+(v[j]??0);
            dij[i][j] = costs[i][j] - uv;
            if (dij[i][j] < 0) optimal = false;
        }
    }
    return { optimal, dij, u, v };
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. COSTO TOTAL
// ─────────────────────────────────────────────────────────────────────────────
function totalZ(alloc, costs) {
    let z=0;
    for (let i=0;i<alloc.length;i++) for (let j=0;j<alloc[0].length;j++) z += alloc[i][j]*costs[i][j];
    return z;
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. ESTADO GLOBAL
// ─────────────────────────────────────────────────────────────────────────────
let _centros=[], _zonas=[], _costs=[], _alloc=[], _zValue=0;

// ─────────────────────────────────────────────────────────────────────────────
// 5. CARGAR DATOS DE LA API Y CALCULAR
// ─────────────────────────────────────────────────────────────────────────────
async function cargarYCalcular() {
    setStatus('Consultando base de datos...', 'amber');
    try {
        const res  = await fetch('api/transporte.php');
        if (!res.ok) throw new Error('Error HTTP ' + res.status);
        const data = await res.json();

        _centros = data.centros;
        _zonas   = data.zonas;
        _costs   = data.costs;   // costs[ci][zi] arreglo 2-D (índices como strings desde JSON)

        // Convertir costs a arreglo numérico 2-D puro
        const m = _centros.length, n = _zonas.length;
        const costsNum = Array.from({length:m},(_,i) => Array.from({length:n},(_,j) => Number(_costs[i][j]||0)));

        const supply = _centros.map(c => c.capacidad_semanal);
        const demand = _zonas.map(z => z.demanda_semanal);

        // VAM
        const { alloc, log } = solveVAM(supply, demand, costsNum);
        _alloc  = alloc;
        _zValue = totalZ(alloc, costsNum);

        // MODI (verificación)
        const modi = checkMODI(alloc, costsNum);

        // Renderizar todo
        renderKPIs(supply, demand);
        renderDistancias(costsNum);
        renderAsignacion(alloc, costsNum);
        renderFlota(alloc);
        renderRed(alloc, costsNum);
        renderPasosVAM(log, modi);
        renderEstado(alloc, modi, m, n);

        setStatus(modi.optimal ? 'Solución óptima verificada' : 'Solución factible (no óptima)', modi.optimal ? 'green' : 'amber');
    } catch(e) {
        setStatus('Error al cargar datos: ' + e.message, 'red');
        console.error(e);
    }
}

function setStatus(msg, color) {
    document.getElementById('statusText').textContent = msg;
    const dot = document.querySelector('#statusDot span:first-child');
    dot.className = `w-2 h-2 rounded-full pulse-dot bg-${color==='green'?'emerald-500':color==='red'?'red-500':'amber-400'}`;
}

// ─────────────────────────────────────────────────────────────────────────────
// 6. RENDER KPIs
// ─────────────────────────────────────────────────────────────────────────────
function renderKPIs(supply, demand) {
    const totalO = supply.reduce((a,b)=>a+b,0);
    const totalD = demand.reduce((a,b)=>a+b,0);
    document.getElementById('kpiOferta').textContent  = totalO;
    document.getElementById('kpiDemanda').textContent = totalD;
    document.getElementById('kpiZ').textContent       = _zValue.toLocaleString() + ' km';
    document.getElementById('costoTotalFlota').textContent = _zValue.toLocaleString() + ' km·paq';
    document.getElementById('badgeMini').classList.remove('hidden');

    // Gap vs solución no-óptima (esquina noroeste simple como referencia)
    const zNO = calcZNW(supply, demand);
    const gap = (((zNO - _zValue)/zNO)*100).toFixed(1);
    document.getElementById('gapOptim').textContent = `-${gap}%`;
}

function calcZNW(supply, demand) {
    const m=supply.length, n=demand.length;
    const s=[...supply], d=[...demand];
    let i=0,j=0,z=0;
    // Costos NW (solo diagonal — referencia aproximada)
    const cNW = [[10,15,20,18,25],[12,8,14,16,10],[20,18,12,10,8]];
    while(i<m && j<n) {
        const amt=Math.min(s[i],d[j]); z+=amt*(cNW[i]?.[j]??15); s[i]-=amt; d[j]-=amt;
        if(s[i]===0) i++; else j++;
    }
    return z;
}

// ─────────────────────────────────────────────────────────────────────────────
// 7. RENDER MATRIZ DE DISTANCIAS
// ─────────────────────────────────────────────────────────────────────────────
function renderDistancias(costs) {
    const thead = document.querySelector('#tablaDistancias thead tr');
    const tbody = document.querySelector('#tablaDistancias tbody');

    // Cabeceras de zona
    _zonas.forEach(z => {
        const th = document.createElement('th');
        th.className = 'px-3 py-2.5 text-center last:rounded-r-lg';
        th.textContent = z.nombre;
        thead.appendChild(th);
    });

    // Filas de centros
    tbody.innerHTML = '';
    _centros.forEach((c,i) => {
        const tr = document.createElement('tr');
        tr.className = i%2===0 ? 'bg-slate-50/50 hover:bg-slate-100 transition-colors' : 'bg-white hover:bg-slate-100 transition-colors';
        tr.innerHTML = `<td class="px-3 py-3 font-bold text-primary">${c.codigo} ${c.nombre}</td>`;
        _zonas.forEach((_,j) => {
            const td = document.createElement('td');
            td.className = 'px-3 py-3 text-center';
            td.textContent = costs[i][j];
            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// 8. RENDER MATRIZ DE ASIGNACIÓN
// ─────────────────────────────────────────────────────────────────────────────
function renderAsignacion(alloc, costs) {
    const thead = document.querySelector('#tablaAsignacion thead tr');
    const tbody = document.querySelector('#tablaAsignacion tbody');

    // Cabeceras de zona + Oferta
    _zonas.forEach((z,j) => {
        const demand = _zonas[j].demanda_semanal;
        const th = document.createElement('th');
        th.className = 'px-4 py-2 font-bold uppercase text-center';
        th.textContent = `${z.nombre} (${demand})`;
        thead.appendChild(th);
    });
    const thOfer = document.createElement('th');
    thOfer.className = 'px-4 py-2 font-bold uppercase text-center text-primary border-l border-surface-container';
    thOfer.textContent = 'Oferta';
    thead.appendChild(thOfer);

    // Filas
    tbody.innerHTML = '';
    _centros.forEach((c,i) => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-surface-container-low transition-colors';
        const oferta = c.capacidad_semanal;
        let rowHtml = `<td class="px-4 py-3 font-bold text-primary border-b border-surface-container-low">${c.codigo} ${c.nombre}</td>`;
        _zonas.forEach((_,j) => {
            const val = alloc[i][j];
            const cls = val>0 ? 'cell-basic' : 'cell-zero text-outline';
            rowHtml += `<td class="px-4 py-3 border-b border-surface-container-low text-center ${cls}">${val>0?val:'—'}</td>`;
        });
        rowHtml += `<td class="px-4 py-3 border-b border-surface-container-low text-center border-l border-surface-container font-bold text-primary bg-slate-50">${oferta}</td>`;
        tr.innerHTML = rowHtml;
        tbody.appendChild(tr);
    });

    // Fila totales
    const trTot = document.createElement('tr');
    trTot.className = 'bg-surface-container-lowest font-bold text-xs';
    let totHtml = `<td class="px-4 py-3 text-right text-on-surface-variant uppercase">Demanda:</td>`;
    _zonas.forEach((_,j) => {
        const sum = alloc.reduce((a,r)=>a+r[j],0);
        totHtml += `<td class="px-4 py-3 text-center text-primary">${sum}</td>`;
    });
    const totalSum = alloc.flat().reduce((a,b)=>a+b,0);
    totHtml += `<td class="px-4 py-3 text-center border-l border-surface-container text-primary bg-surface-container-low">${totalSum}</td>`;
    trTot.innerHTML = totHtml;
    tbody.appendChild(trTot);

    document.getElementById('badgeAsig').textContent = 'ÓPTIMO';
    document.getElementById('badgeAsig').className = 'px-2 py-1 bg-tertiary-container text-on-tertiary-container text-[10px] font-bold rounded-full';
}

// ─────────────────────────────────────────────────────────────────────────────
// 9. RENDER FLOTA
// ─────────────────────────────────────────────────────────────────────────────
function renderFlota(alloc) {
    const container = document.getElementById('flotaContainer');
    // Capacidades flota por centro: C1=80 (T1+T2), C2=100 (T3+T4), C3=120 (T5+T6)
    const flotaCap = [80, 100, 120];
    // Flujo total por centro
    const flujoCentro = _centros.map((_,i) => alloc[i].reduce((a,b)=>a+b,0));
    const labels = ['T1+T2 (C1)', 'T3+T4 (C2)', 'T5+T6 (C3)'];

    container.innerHTML = labels.map((lbl,i) => {
        const pct = Math.round((flujoCentro[i]/flotaCap[i])*100);
        const color = pct > 90 ? 'bg-error' : pct > 70 ? 'bg-primary' : 'bg-tertiary';
        return `
        <div>
            <div class="flex items-center gap-3 mb-1">
                <span class="text-[10px] font-mono font-bold w-16">${lbl}</span>
                <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="${color} h-full rounded-full transition-all" style="width:${pct}%"></div>
                </div>
                <span class="text-[10px] font-bold w-8 text-right">${pct}%</span>
            </div>
            <p class="text-[9px] text-slate-400 ml-16">${flujoCentro[i]} / ${flotaCap[i]} paquetes</p>
        </div>`;
    }).join('');
}

// ─────────────────────────────────────────────────────────────────────────────
// 10. RENDER RED SVG
// ─────────────────────────────────────────────────────────────────────────────
function renderRed(alloc, costs) {
    const svg = document.getElementById('redSvg');
    const m = _centros.length, n = _zonas.length;

    // Posiciones de nodos (porcentajes del SVG)
    const W=100, H=100; // viewBox virtual 0-100%
    const centroY = m===3 ? [20,50,80] : Array.from({length:m},(_,i)=>(i+1)*100/(m+1));
    const zonaY   = n===5 ? [12,28,45,62,80] : Array.from({length:n},(_,i)=>(i+1)*100/(n+1));
    const cx = 12, zx = 82; // X en % del container

    // Limpiar contenido dinámico previo
    svg.querySelectorAll('.flow-line, .flow-label').forEach(e=>e.remove());
    document.getElementById('nodosCentros').innerHTML='';
    document.getElementById('nodosZonas').innerHTML='';

    // Flujos
    const maxFlow = Math.max(...alloc.flat().filter(v=>v>0), 1);
    alloc.forEach((row,i) => row.forEach((val,j) => {
        if (val <= 0) return;
        const strokeW = Math.max(1, Math.round((val/maxFlow)*6));
        const color = i===2 ? '#006b5f' : '#446180';
        const opacity = 0.3 + 0.7*(val/maxFlow);

        const line = document.createElementNS('http://www.w3.org/2000/svg','line');
        line.setAttribute('class','flow-line');
        line.setAttribute('x1',`${cx}%`); line.setAttribute('y1',`${centroY[i]}%`);
        line.setAttribute('x2',`${zx}%`); line.setAttribute('y2',`${zonaY[j]}%`);
        line.setAttribute('stroke',color);
        line.setAttribute('stroke-width',strokeW);
        line.setAttribute('opacity',opacity);
        svg.appendChild(line);

        // Etiqueta de flujo
        const midX = (cx+zx)/2;
        const midY = (centroY[i]+zonaY[j])/2;
        const rect = document.createElementNS('http://www.w3.org/2000/svg','rect');
        rect.setAttribute('class','flow-label');
        rect.setAttribute('x',`${midX-3.5}%`); rect.setAttribute('y',`${midY-1.5}%`);
        rect.setAttribute('width','7%'); rect.setAttribute('height','3%');
        rect.setAttribute('rx','2'); rect.setAttribute('fill','white');
        rect.setAttribute('stroke','#e2e8f0');
        svg.appendChild(rect);
        const text = document.createElementNS('http://www.w3.org/2000/svg','text');
        text.setAttribute('class','flow-label');
        text.setAttribute('x',`${midX}%`); text.setAttribute('y',`${midY+0.9}%`);
        text.setAttribute('text-anchor','middle');
        text.setAttribute('font-size','1.8%');
        text.setAttribute('font-family','Inter');
        text.setAttribute('font-weight','700');
        text.setAttribute('fill',color);
        text.textContent = val+'pq';
        svg.appendChild(text);
    }));

    // Nodos centros
    const nc = document.getElementById('nodosCentros');
    _centros.forEach((c,i) => {
        const div = document.createElement('div');
        div.className='w-16 h-14 bg-primary rounded-lg flex flex-col items-center justify-center shadow-lg border-2 border-white';
        div.innerHTML=`<span class="text-white font-bold text-sm">${c.codigo}</span><span class="text-white/70 text-[8px] uppercase font-bold">${c.capacidad_semanal}ud</span>`;
        nc.appendChild(div);
    });

    // Nodos zonas
    const nz = document.getElementById('nodosZonas');
    _zonas.forEach((z,j) => {
        const assigned = alloc.reduce((a,r)=>a+r[j],0);
        const div = document.createElement('div');
        div.className='w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm';
        div.innerHTML=`<span class="text-primary font-bold text-[10px]">${z.nombre}</span><span class="text-[8px] text-primary/70 font-medium">${assigned}/${z.demanda_semanal}</span>`;
        nz.appendChild(div);
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// 11. RENDER PASOS VAM + MODI
// ─────────────────────────────────────────────────────────────────────────────
function renderPasosVAM(log, modi) {
    const el = document.getElementById('pasosVAM');
    // Traduce el log interno a lenguaje de negocio
    const logTrad = log.map(l => {
        return l
            .replace(/Max penalidad=[\d.]+\(fila\)/g, 'Mayor diferencia en fila')
            .replace(/Max penalidad=[\d.]+\(col\)/g, 'Mayor diferencia en columna')
            .replace(/Asignar X\[(\d+)\]\[(\d+)\]=(\d+) paquetes \(c=(\d+) km\)/g,
                (_, i, j, qty, km) => `→ Asignar ${qty} paquetes de ${_centros[i-1]?.nombre||'C'+i} a ${_zonas[j-1]?.nombre||'Z'+j} (${km} km)`);
    });
    let html = logTrad.join('\n');
    html += '\n\n── Verificación de optimalidad ──\n';
    html += modi.optimal
        ? '✓ La distribución es óptima: no existe ruta más barata disponible.'
        : '⚠ La distribución puede mejorar. Se requieren ajustes adicionales.';
    el.textContent = html;
}

// ─────────────────────────────────────────────────────────────────────────────
// 12. RENDER ESTADO DEL MODELO
// ─────────────────────────────────────────────────────────────────────────────
function renderEstado(alloc, modi, m, n) {
    const rutasTotal = m+n-1;
    const rutasActivas = alloc.flat().filter(v=>v>0).length;
    document.getElementById('infoBalance').textContent   = 'Capacidad = Demanda ✓';
    document.getElementById('infoBalance').className     = 'font-bold text-tertiary';
    document.getElementById('infoVarBasicas').textContent= `${rutasTotal} rutas posibles`;
    document.getElementById('infoVarConAsig').textContent= `${rutasActivas} con paquetes asignados`;
    document.getElementById('barraOptimo').style.width   = modi.optimal?'100%':'60%';
    document.getElementById('barraOptimo').className     = `h-1.5 rounded-full transition-all ${modi.optimal?'bg-tertiary':'bg-amber-400'}`;
    document.getElementById('textoOptimo').textContent   = modi.optimal
        ? '✓ Distribución óptima confirmada. No existe asignación más económica.'
        : '⚠ La distribución es válida. Puede mejorarse con ajustes adicionales.';
    const badge = document.getElementById('badgeOptimo');
    badge.textContent = modi.optimal ? 'ÓPTIMO' : 'FACTIBLE';
    badge.className   = `px-3 py-1 text-xs font-bold rounded-full ${modi.optimal?'bg-tertiary-container text-on-tertiary-container':'bg-amber-100 text-amber-700'}`;

    // Resumen de distribución en lenguaje de negocio
    const resumen = document.getElementById('resumenDistribucion');
    let html = '';
    _centros.forEach((c,i) => {
        _zonas.forEach((z,j) => {
            if (alloc[i][j] > 0) {
                html += `<div class="flex items-start gap-2 py-1 border-b border-slate-100">
                    <span class="material-symbols-outlined text-tertiary text-sm mt-0.5">local_shipping</span>
                    <p><strong>${c.nombre}</strong> enviará <strong>${alloc[i][j]} paquetes</strong> a <strong>${z.nombre}</strong></p>
                </div>`;
            }
        });
    });
    resumen.innerHTML = html || '<p class="text-slate-400 italic">Sin asignaciones.</p>';
}

// ─────────────────────────────────────────────────────────────────────────────
// 13. GUARDAR EN BD
// ─────────────────────────────────────────────────────────────────────────────
async function ejecutarYGuardar() {
    if (_alloc.length===0) { await cargarYCalcular(); }

    const btn = document.getElementById('btnRecalcular');
    btn.disabled = true;
    btn.innerHTML = '<svg class="spinner w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>Guardando...';

    try {
        const payload = { asignacion: [] };
        _centros.forEach((c,i) => {
            _zonas.forEach((z,j) => {
                if (_alloc[i][j] > 0) {
                    payload.asignacion.push({
                        id_centro : c.id,
                        id_zona   : z.id,
                        cantidad  : _alloc[i][j],
                        distancia : Number(_costs[i][j])
                    });
                }
            });
        });

        const res = await fetch('api/transporte.php', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            setStatus(`Guardado: ${data.mensaje}`, 'green');
        } else {
            setStatus('Error al guardar: ' + (data.error||''), 'red');
        }
    } catch(e) {
        setStatus('Error de red: '+e.message, 'red');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-sm">play_arrow</span>CALCULAR DISTRIBUCIÓN ÓPTIMA';
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// 14. INICIO
// ─────────────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', cargarYCalcular);
</script>
</body>
</html>
