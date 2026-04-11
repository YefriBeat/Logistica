<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// Conexión a BD (Opcional, lista por si en el futuro quieres jalar datos dinámicos a esta tabla)
include("conexiones/conexion.php");
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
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
                    "colors": {
                        "secondary-fixed-dim": "#c1d8e4", "tertiary-dim": "#005e53", "on-secondary-fixed": "#2d424c",
                        "on-primary": "#f5f8ff", "on-primary-container": "#375472", "outline": "#5a8092",
                        "on-surface": "#0a3747", "surface": "#f4faff", "on-primary-fixed-variant": "#415e7d",
                        "error-container": "#fe8983", "surface-container-highest": "#c1e8fd", "on-primary-fixed": "#23415f",
                        "on-background": "#0a3747", "secondary-dim": "#415660", "primary-fixed-dim": "#b9d7fb",
                        "error-dim": "#4e0309", "surface-tint": "#446180", "surface-container-lowest": "#ffffff",
                        "surface-dim": "#b2e1f8", "inverse-on-surface": "#929fa6", "tertiary-fixed": "#a2ffed",
                        "on-tertiary": "#e3fff7", "on-surface-variant": "#3e6475", "on-tertiary-fixed-variant": "#006f62",
                        "on-secondary-fixed-variant": "#495f69", "primary-container": "#d0e4ff", "primary": "#446180",
                        "secondary-container": "#cfe6f2", "background": "#f4faff", "on-tertiary-fixed": "#005046",
                        "inverse-primary": "#b1cff3", "primary-dim": "#375573", "primary-fixed": "#d0e4ff",
                        "on-tertiary-container": "#006458", "surface-container-high": "#cdedfe", "on-error-container": "#752121",
                        "on-error": "#fff7f6", "tertiary-container": "#a2ffed", "surface-bright": "#f4faff",
                        "surface-container": "#d9f2ff", "tertiary-fixed-dim": "#94f0df", "surface-variant": "#c1e8fd",
                        "surface-container-low": "#e7f6ff", "inverse-surface": "#041015", "error": "#9f403d",
                        "secondary-fixed": "#cfe6f2", "outline-variant": "#91b8cb", "secondary": "#4d626c",
                        "on-secondary-container": "#40555f", "on-secondary": "#f2faff", "tertiary": "#006b5f"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem", "lg": "0.25rem", "xl": "0.5rem", "full": "0.75rem"
                    },
                    "fontFamily": {
                        "headline": ["Manrope"], "body": ["Inter"], "label": ["Inter"]
                    }
                },
            },
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .glass-panel { background: rgba(244, 250, 255, 0.7); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 dark:bg-slate-900 flex flex-col p-4 z-50">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57] dark:text-white">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="dashboard.php">
            <span class="material-symbols-outlined">dashboard</span>
            Dashboard
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="clientes.php">
            <span class="material-symbols-outlined">group</span>
            Clientes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="paquetes.php">
            <span class="material-symbols-outlined">package_2</span>
            Paquetes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="optimizacion.php">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">leaderboard</span>
            Optimización
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="ruta_critica.php">
            <span class="material-symbols-outlined">alt_route</span>
            Ruta Crítica
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="arbol_decision.php">
            <span class="material-symbols-outlined">account_tree</span>
            Árboles de Decisión
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="simulacion.php">
            <span class="material-symbols-outlined">precision_manufacturing</span>
            Simulación
        </a>
    </nav>
    <div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <img class="h-10 w-10 rounded-full object-cover" data-alt="Portrait of a logistics coordinator" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
                <p class="text-xs text-on-surface-variant truncate">Administrador</p>
            </div>
        </div>
        <a href="./conexiones/logout.php" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
    </div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 dark:bg-slate-950/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 dark:border-slate-800 shadow-sm dark:shadow-none">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-96 max-w-full">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar parámetros de modelo..." type="text"/>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <button class="p-2 text-on-surface-variant hover:text-primary transition-colors relative">
            <span class="material-symbols-outlined">notifications</span>
            <span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-full"></span>
        </button>
        <div class="h-6 w-px bg-slate-200 mx-2"></div>
        <span class="text-sm font-bold text-primary">Operaciones Eficientes</span>
    </div>
</header>

<div class="p-8 flex-1 bg-surface space-y-8">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-3xl font-extrabold font-headline tracking-tight text-on-surface">Optimización de Rutas</h2>
            <p class="text-on-surface-variant mt-1">Resolución del Modelo de Transporte Lineal (Vogel / Costo Mínimo)</p>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 lg:col-span-4 space-y-6">
            <div class="bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-headline font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined">memory</span> Algoritmo de Transporte
                    </h2>
                    <span class="px-3 py-1 bg-tertiary-container text-on-tertiary-container text-xs font-bold rounded-full">ÓPTIMO</span>
                </div>
                <div class="space-y-4">
                    <div class="flex justify-between items-center text-sm">
                        <span class="text-on-surface-variant">Gap de Optimización</span>
                        <span class="font-mono font-bold text-tertiary">0.00%</span>
                    </div>
                    <div class="w-full bg-surface-container rounded-full h-1.5">
                        <div class="bg-tertiary h-1.5 rounded-full" style="width: 100%"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 pt-2">
                        <div class="bg-surface-container-low p-3 rounded-lg text-center">
                            <p class="text-[10px] uppercase text-on-surface-variant font-bold">Total Oferta</p>
                            <p class="text-lg font-headline font-extrabold text-primary">500</p>
                        </div>
                        <div class="bg-surface-container-low p-3 rounded-lg text-center">
                            <p class="text-[10px] uppercase text-on-surface-variant font-bold">Total Demanda</p>
                            <p class="text-lg font-headline font-extrabold text-tertiary">500</p>
                        </div>
                    </div>
                    <button class="w-full py-3 bg-[#1B3A57] text-white font-bold rounded-lg shadow-lg flex items-center justify-center gap-2 hover:bg-[#1B3A57]/90 transition-colors mt-2">
                        <span class="material-symbols-outlined text-sm">play_arrow</span> RE-CALCULAR MODELO
                    </button>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
                <h3 class="text-sm font-bold text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">local_shipping</span>
                    UTILIZACIÓN DE FLOTA (T1-T6)
                </h3>
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-mono font-bold w-6">T1-2</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-primary w-[95%]"></div>
                        </div>
                        <span class="text-[10px] font-bold">95%</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-mono font-bold w-6">T3-4</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-primary w-[88%]"></div>
                        </div>
                        <span class="text-[10px] font-bold">88%</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[10px] font-mono font-bold w-6">T5-6</span>
                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-primary w-[74%]"></div>
                        </div>
                        <span class="text-[10px] font-bold">74%</span>
                    </div>
                    <div class="mt-4 pt-4 border-t border-slate-100 flex justify-between items-end">
                        <div>
                            <p class="text-[10px] text-slate-500 uppercase font-bold">Costo Total Sistema</p>
                            <p class="text-xl font-headline font-black text-primary">$11,540.00</p>
                        </div>
                        <span class="text-[10px] text-tertiary font-bold flex items-center bg-tertiary-container/30 px-2 py-0.5 rounded">
                            <span class="material-symbols-outlined text-xs mr-1">check_circle</span> MINIMIZADO
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-12 lg:col-span-8 bg-white rounded-xl border border-outline-variant/10 shadow-sm relative overflow-hidden flex flex-col min-h-[500px]">
            <div class="p-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30 z-20 relative">
                <div>
                    <h2 class="text-lg font-headline font-extrabold text-[#1B3A57]">Red de Flujo Óptima</h2>
                    <p class="text-xs text-on-surface-variant">Asignación: Centros de Distribución a Zonas (Resolución Transporte)</p>
                </div>
                <div class="flex gap-4 text-[10px] font-bold">
                    <div class="flex items-center gap-2"><span class="w-3 h-3 bg-primary rounded-full"></span> CENTRO</div>
                    <div class="flex items-center gap-2"><span class="w-3 h-3 border-2 border-primary rounded-sm"></span> ZONA</div>
                </div>
            </div>
            <div class="flex-1 relative bg-white overflow-hidden p-12">
                
                <svg class="absolute inset-0 w-full h-full pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <marker id="arrow" markerheight="6" markerwidth="6" orient="auto" refx="5" refy="3" viewbox="0 0 10 10"><path d="M 0 0 L 10 5 L 0 10 z" fill="#446180"></path></marker>
                    </defs>
                    <path d="M 120 100 L 520 40" fill="none" opacity="0.6" stroke="#446180" stroke-width="4"></path> 
                    <path d="M 120 100 L 520 120" fill="none" opacity="0.3" stroke="#446180" stroke-width="2"></path> 
                    <path d="M 120 100 L 520 200" fill="none" opacity="0.8" stroke="#446180" stroke-width="6"></path> 
                    <path d="M 120 230 L 520 120" fill="none" opacity="0.7" stroke="#446180" stroke-width="5"></path> 
                    <path d="M 120 230 L 520 280" fill="none" opacity="0.4" stroke="#446180" stroke-width="3"></path> 
                    <path d="M 120 360 L 520 280" fill="none" opacity="0.7" stroke="#006b5f" stroke-width="4"></path> 
                    <path d="M 120 360 L 520 360" fill="none" opacity="0.8" stroke="#006b5f" stroke-width="6"></path> 
                    <rect fill="white" height="18" rx="4" stroke="#e2e8f0" width="45" x="280" y="55"></rect>
                    <text fill="#446180" font-family="Inter" font-size="9" font-weight="700" x="288" y="68">120 pqt</text>
                    <rect fill="white" height="18" rx="4" stroke="#e2e8f0" width="45" x="350" y="160"></rect>
                    <text fill="#446180" font-family="Inter" font-size="9" font-weight="700" x="358" y="173">180 pqt</text>
                    <rect fill="white" height="18" rx="4" stroke="#e2e8f0" width="45" x="300" y="340"></rect>
                    <text fill="#006b5f" font-family="Inter" font-size="9" font-weight="700" x="308" y="353">150 pqt</text>
                </svg>
                <div class="relative h-full flex justify-between z-10">
                    <div class="flex flex-col justify-around py-4">
                        <div class="w-16 h-14 bg-primary rounded-lg flex flex-col items-center justify-center shadow-lg border-2 border-white cursor-help">
                            <span class="text-white font-bold text-sm">C1</span>
                            <span class="text-white/70 text-[8px] uppercase font-bold">180 ud</span>
                        </div>
                        <div class="w-16 h-14 bg-primary rounded-lg flex flex-col items-center justify-center shadow-lg border-2 border-white cursor-help">
                            <span class="text-white font-bold text-sm">C2</span>
                            <span class="text-white/70 text-[8px] uppercase font-bold">170 ud</span>
                        </div>
                        <div class="w-16 h-14 bg-primary rounded-lg flex flex-col items-center justify-center shadow-lg border-2 border-white cursor-help">
                            <span class="text-white font-bold text-sm">C3</span>
                            <span class="text-white/70 text-[8px] uppercase font-bold">150 ud</span>
                        </div>
                    </div>
                    <div class="flex flex-col justify-around py-0 pr-4">
                        <div class="w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm hover:scale-105 transition-transform cursor-pointer">
                            <span class="text-primary font-bold text-[10px]">Z1</span><span class="text-[8px] text-primary/70 font-medium leading-none">120</span>
                        </div>
                        <div class="w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm hover:scale-105 transition-transform cursor-pointer">
                            <span class="text-primary font-bold text-[10px]">Z2</span><span class="text-[8px] text-primary/70 font-medium leading-none">90</span>
                        </div>
                        <div class="w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm hover:scale-105 transition-transform cursor-pointer">
                            <span class="text-primary font-bold text-[10px]">Z3</span><span class="text-[8px] text-primary/70 font-medium leading-none">110</span>
                        </div>
                        <div class="w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm hover:scale-105 transition-transform cursor-pointer">
                            <span class="text-primary font-bold text-[10px]">Z4</span><span class="text-[8px] text-primary/70 font-medium leading-none">80</span>
                        </div>
                        <div class="w-14 h-10 bg-white border-2 border-primary rounded-md flex flex-col items-center justify-center shadow-sm hover:scale-105 transition-transform cursor-pointer">
                            <span class="text-primary font-bold text-[10px]">Z5</span><span class="text-[8px] text-primary/70 font-medium leading-none">100</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-6">
        <div class="col-span-12 xl:col-span-5 bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-base font-headline font-bold text-secondary">Matriz de Distancias (km)</h3>
                <span class="material-symbols-outlined text-outline">straighten</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-separate border-spacing-y-1">
                    <thead>
                        <tr class="text-white bg-primary rounded-lg overflow-hidden">
                            <th class="px-3 py-2.5 first:rounded-l-lg">Origen \ Dest.</th>
                            <th class="px-3 py-2.5 text-center">Z1</th>
                            <th class="px-3 py-2.5 text-center">Z2</th>
                            <th class="px-3 py-2.5 text-center">Z3</th>
                            <th class="px-3 py-2.5 text-center">Z4</th>
                            <th class="px-3 py-2.5 text-center last:rounded-r-lg">Z5</th>
                        </tr>
                    </thead>
                    <tbody class="font-body">
                        <tr class="bg-slate-50/50 hover:bg-slate-100 transition-colors">
                            <td class="px-3 py-3 font-bold text-primary border-b border-white">C1 Norte</td>
                            <td class="px-3 py-3 border-b border-white text-center">10</td>
                            <td class="px-3 py-3 border-b border-white text-center">15</td>
                            <td class="px-3 py-3 border-b border-white text-center">20</td>
                            <td class="px-3 py-3 border-b border-white text-center">18</td>
                            <td class="px-3 py-3 border-b border-white text-center">25</td>
                        </tr>
                        <tr class="bg-white hover:bg-slate-100 transition-colors">
                            <td class="px-3 py-3 font-bold text-primary border-b border-white">C2 Centro</td>
                            <td class="px-3 py-3 border-b border-white text-center">12</td>
                            <td class="px-3 py-3 border-b border-white text-center">8</td>
                            <td class="px-3 py-3 border-b border-white text-center">14</td>
                            <td class="px-3 py-3 border-b border-white text-center">16</td>
                            <td class="px-3 py-3 border-b border-white text-center">10</td>
                        </tr>
                        <tr class="bg-slate-50/50 hover:bg-slate-100 transition-colors">
                            <td class="px-3 py-3 font-bold text-primary">C3 Sur</td>
                            <td class="px-3 py-3 text-center">20</td>
                            <td class="px-3 py-3 text-center">18</td>
                            <td class="px-3 py-3 text-center">12</td>
                            <td class="px-3 py-3 text-center">10</td>
                            <td class="px-3 py-3 text-center">8</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="mt-6 flex items-start gap-3 p-3 bg-blue-50/50 rounded-lg border border-blue-100">
                <span class="material-symbols-outlined text-primary text-sm mt-0.5">info</span>
                <p class="text-[10px] text-slate-600 leading-tight">Datos extraídos de la rúbrica del proyecto. Representan Cij en el modelo.</p>
            </div>
        </div>

        <div class="col-span-12 xl:col-span-7 bg-white p-6 rounded-xl border border-outline-variant/10 shadow-sm">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-base font-headline font-bold text-primary">Matriz de Asignación Final (Xij)</h3>
                    <p class="text-xs text-on-surface-variant">Cuántos paquetes envía cada Centro a cada Zona</p>
                </div>
                <div class="flex gap-2">
                    <button class="p-2 hover:bg-surface-container rounded-lg transition-colors"><span class="material-symbols-outlined text-slate-400">download</span></button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-separate border-spacing-y-1">
                    <thead>
                        <tr class="text-on-surface-variant border-b border-surface-container-high text-xs">
                            <th class="px-4 py-2 font-bold uppercase">Origen</th>
                            <th class="px-4 py-2 font-bold uppercase text-center">Z1 (120)</th>
                            <th class="px-4 py-2 font-bold uppercase text-center">Z2 (90)</th>
                            <th class="px-4 py-2 font-bold uppercase text-center">Z3 (110)</th>
                            <th class="px-4 py-2 font-bold uppercase text-center">Z4 (80)</th>
                            <th class="px-4 py-2 font-bold uppercase text-center">Z5 (100)</th>
                            <th class="px-4 py-2 font-bold uppercase text-center text-primary border-l border-surface-container">Oferta</th>
                        </tr>
                    </thead>
                    <tbody class="font-body">
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-bold text-primary border-b border-surface-container-low">C1 Norte</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center font-bold text-tertiary">120</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center font-bold text-tertiary">60</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center border-l border-surface-container font-bold text-primary bg-slate-50">180</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-bold text-primary border-b border-surface-container-low">C2 Centro</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center font-bold text-tertiary">30</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center font-bold text-tertiary">110</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center font-bold text-tertiary">30</td>
                            <td class="px-4 py-3 border-b border-surface-container-low text-center border-l border-surface-container font-bold text-primary bg-slate-50">170</td>
                        </tr>
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 font-bold text-primary border-b border-surface-container-high">C3 Sur</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center text-outline">0</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center font-bold text-tertiary">80</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center font-bold text-tertiary">70</td>
                            <td class="px-4 py-3 border-b border-surface-container-high text-center border-l border-surface-container font-bold text-primary bg-slate-50">150</td>
                        </tr>
                        <tr class="bg-surface-container-lowest">
                            <td class="px-4 py-3 font-bold text-on-surface-variant text-right text-xs">Total:</td>
                            <td class="px-4 py-3 text-center font-bold text-primary">120</td>
                            <td class="px-4 py-3 text-center font-bold text-primary">90</td>
                            <td class="px-4 py-3 text-center font-bold text-primary">110</td>
                            <td class="px-4 py-3 text-center font-bold text-primary">80</td>
                            <td class="px-4 py-3 text-center font-bold text-primary">100</td>
                            <td class="px-4 py-3 text-center border-l border-surface-container font-bold text-primary bg-surface-container-low">500</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-primary text-white p-6 rounded-xl flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-white/10 flex items-center justify-center text-white">
                <span class="material-symbols-outlined">local_shipping</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-primary-fixed-dim">Flota Utilizada</p>
                <h4 class="text-xl font-headline font-black">100% <span class="text-xs font-normal opacity-70">Camiones T1 a T6</span></h4>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl border border-outline-variant/10 flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-tertiary/10 flex items-center justify-center text-tertiary">
                <span class="material-symbols-outlined">eco</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-on-surface-variant">Huella de Carbono</p>
                <h4 class="text-xl font-headline font-black text-[#1B3A57]">-18.4% <span class="text-xs font-normal text-on-surface-variant">vs Ruta No Óptima</span></h4>
            </div>
        </div>
        <div class="bg-white p-6 rounded-xl border border-outline-variant/10 flex items-center gap-4 shadow-sm">
            <div class="w-12 h-12 rounded-lg bg-error/10 flex items-center justify-center text-error">
                <span class="material-symbols-outlined">warning</span>
            </div>
            <div>
                <p class="text-[10px] uppercase font-bold text-on-surface-variant">Cuellos de Botella</p>
                <h4 class="text-xl font-headline font-black text-[#1B3A57]">0 <span class="text-xs font-normal text-on-surface-variant">Red Balanceada</span></h4>
            </div>
        </div>
    </div>
</div>

</main>
<div class="fixed bottom-8 right-8 z-50">
    <button class="w-14 h-14 bg-[#1B3A57] text-white rounded-full flex items-center justify-center shadow-xl hover:scale-110 hover:bg-[#1B3A57]/90 transition-all group">
        <span class="material-symbols-outlined text-2xl group-hover:rotate-90 transition-transform">add</span>
    </button>
</div>
</body></html>