<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// SIMULACIÓN Y CÁLCULO DEL VME (Valor Monetario Esperado)
// Valores base
$costo_he = 12000;
$capex_t7 = 45000;

$ingreso_alta = 42000;
$ingreso_baja = 16000;

$ingreso_alta_t7 = 68000;
$ingreso_baja_t7 = -12500;

// Probabilidad base
$prob_alta = 0.70;

$recalculado = false;

// Si el usuario da clic en "Recalcular" (Simulación)
if (isset($_POST['recalcular'])) {
    $recalculado = true;
    
    // Tomamos los valores de los inputs si los modificaron
    $prob_alta = isset($_POST['prob_alta']) ? floatval($_POST['prob_alta']) / 100 : 0.70;
    $capex_t7 = isset($_POST['capex_t7']) ? intval($_POST['capex_t7']) : 45000;
    $costo_he = isset($_POST['costo_he']) ? intval($_POST['costo_he']) : 12000;
    
    // Si la simulación "enloquece", generamos variaciones aleatorias en los ingresos (Monte Carlo básico)
    $ingreso_alta = rand(38000, 48000);
    $ingreso_baja = rand(12000, 20000);
    $ingreso_alta_t7 = rand(60000, 75000);
    $ingreso_baja_t7 = rand(-15000, -8000);
}

$prob_baja = 1.0 - $prob_alta;

// Fórmulas VME
// Rama 1: Horas Extra
$vme_he = ($ingreso_alta * $prob_alta) + ($ingreso_baja * $prob_baja) - $costo_he;

// Rama 2: Comprar T7
$vme_t7 = ($ingreso_alta_t7 * $prob_alta) + ($ingreso_baja_t7 * $prob_baja) - $capex_t7;

// Determinamos la mejor decisión
$mejor_decision = "";
$mejor_vme = 0;
$rama_1_opacidad = "";
$rama_2_opacidad = "";

if ($vme_he >= $vme_t7) {
    $mejor_decision = "Horas Extra T1/T2";
    $mejor_vme = $vme_he;
    $rama_1_opacidad = "opacity-100";
    $rama_2_opacidad = "opacity-40 grayscale";
    $motivo = "Menor riesgo financiero con la probabilidad actual de demanda alta.";
} else {
    $mejor_decision = "Comprar Camión T7";
    $mejor_vme = $vme_t7;
    $rama_1_opacidad = "opacity-40 grayscale";
    $rama_2_opacidad = "opacity-100";
    $motivo = "El volumen justifica la inversión de capital a pesar del riesgo en baja demanda.";
}
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Evaluador de Escenarios</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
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
                    "borderRadius": {
                        "DEFAULT": "0.125rem", "lg": "0.25rem", "xl": "0.5rem", "full": "0.75rem", "2xl": "1rem", "3xl": "1.5rem"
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
        .step-line {
            background-image: linear-gradient(to right, #9CA3AF 33%, transparent 33%);
            background-size: 12px 1px;
            background-repeat: repeat-x;
        }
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
            <span class="material-symbols-outlined">dashboard</span> Dashboard
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="clientes.php">
            <span class="material-symbols-outlined">group</span> Clientes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="paquetes.php">
            <span class="material-symbols-outlined">package_2</span> Paquetes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="optimizacion.php">
            <span class="material-symbols-outlined">leaderboard</span> Optimización
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="ruta_critica.php">
            <span class="material-symbols-outlined">alt_route</span> Ruta Crítica
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="arbol_decision.php">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">account_tree</span> Árboles de Decisión
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="simulacion.php">
            <span class="material-symbols-outlined">precision_manufacturing</span> Simulación
        </a>
    </nav>
    <div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <img class="h-10 w-10 rounded-full object-cover" data-alt="Portrait" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
                <p class="text-xs text-on-surface-variant truncate">Administrador</p>
            </div>
        </div>
        <a href="acciones/auth.php?accion=logout" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
    </div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 dark:bg-slate-950/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 dark:border-slate-800 shadow-sm dark:shadow-none">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-96 max-w-full">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar escenarios..." type="text"/>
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
    
    <form method="POST" action="arbol_decision.php">
        
        <div class="flex items-start justify-between mb-8">
            <div>
                <h2 class="text-3xl font-extrabold text-on-surface font-headline tracking-tight">Evaluador Probabilístico (Árboles de Decisión)</h2>
                <div class="flex items-center gap-3 mt-2">
                    <span class="px-2 py-0.5 bg-primary/10 text-primary text-[10px] font-bold rounded uppercase tracking-wider border border-primary/20">Z1 Strategy</span>
                    <p class="text-on-surface-variant font-medium">Expansión de Flota vs. Horas Extra (VME)</p>
                    
                    <?php if($recalculado): ?>
                        <span class="px-2 py-0.5 bg-tertiary-container text-tertiary text-[10px] font-bold rounded uppercase tracking-wider animate-pulse">Simulado con Éxito</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex gap-3">
                <button type="button" class="px-4 py-2 bg-white border border-slate-200 text-on-surface font-semibold rounded-xl hover:bg-surface-container transition-colors flex items-center gap-2 text-sm shadow-sm">
                    <span class="material-symbols-outlined text-lg">download</span> Exportar
                </button>
                <button type="submit" name="recalcular" class="px-5 py-2 bg-primary text-white font-bold rounded-xl shadow-lg shadow-primary/20 flex items-center gap-2 hover:bg-primary-dim transition-all text-sm">
                    <span class="material-symbols-outlined text-lg">refresh</span> Recalcular VME
                </button>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-8">
            <div class="col-span-12 lg:col-span-9 space-y-8">
                
                <div class="bg-gradient-to-r from-emerald-accent to-primary p-[2px] rounded-3xl shadow-lg">
                    <div class="bg-white rounded-[22px] p-8 flex flex-col md:flex-row items-center justify-between gap-8">
                        <div class="flex items-center gap-6">
                            <div class="w-20 h-20 bg-secondary-container rounded-2xl flex items-center justify-center text-tertiary">
                                <span class="material-symbols-outlined text-5xl" style="font-variation-settings: 'FILL' 1;">verified</span>
                            </div>
                            <div>
                                <span class="text-[11px] font-black text-tertiary uppercase tracking-[0.2em]">Mejor Decisión Sugerida</span>
                                <h3 class="text-4xl font-black text-on-surface tracking-tight mt-1"><?php echo $mejor_decision; ?></h3>
                                <p class="text-on-surface-variant font-medium mt-1"><?php echo $motivo; ?></p>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-2 bg-surface-container px-8 py-5 rounded-2xl border border-slate-200">
                            <span class="text-sm font-bold text-slate-400 uppercase">VME ÓPTIMO</span>
                            <span class="text-4xl font-black text-primary">$<?php echo number_format($mejor_vme, 0); ?></span>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-8 border border-slate-200 shadow-sm overflow-x-auto">
                    <h4 class="text-xs font-black text-on-surface-variant uppercase tracking-widest mb-10">Análisis de Ramas (Valor Monetario Esperado)</h4>
                    <div class="space-y-12 min-w-[800px]">
                        
                        <div class="relative flex items-center gap-0 transition-opacity duration-500 <?php echo $rama_1_opacidad; ?>">
                            <div class="w-64 shrink-0 p-5 bg-surface-container border-2 border-slate-200 rounded-2xl relative z-10 <?php if($mejor_decision == 'Horas Extra T1/T2') echo 'border-tertiary bg-secondary-container'; ?>">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-[10px] font-black <?php echo ($mejor_decision == 'Horas Extra T1/T2') ? 'text-tertiary' : 'text-slate-500'; ?> uppercase tracking-tighter">Decisión 1</span>
                                    <?php if($mejor_decision == 'Horas Extra T1/T2'): ?>
                                        <span class="material-symbols-outlined text-tertiary text-lg" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-base font-extrabold text-on-surface">Horas Extra T1/T2</p>
                                <p class="text-xs font-bold text-on-surface-variant mt-1">Costo: -$<?php echo number_format($costo_he, 0); ?></p>
                                <p class="text-[10px] font-bold text-primary mt-3 bg-white p-1 rounded inline-block">VME: $<?php echo number_format($vme_he, 0); ?></p>
                            </div>
                            <div class="w-16 h-px step-line shrink-0"></div>
                            
                            <div class="w-12 h-12 rounded-full border-2 border-slate-300 bg-white flex items-center justify-center shrink-0 z-10">
                                <span class="material-symbols-outlined text-slate-400 text-sm font-bold">query_stats</span>
                            </div>
                            <div class="w-16 h-px step-line shrink-0"></div>
                            
                            <div class="flex flex-col gap-3 flex-1">
                                <div class="flex items-center gap-4 bg-surface p-4 rounded-xl border border-slate-100">
                                    <div class="w-12 h-10 bg-white border border-slate-200 rounded flex flex-col items-center justify-center">
                                        <span class="text-[9px] font-black text-slate-400 uppercase">Prob</span>
                                        <span class="text-xs font-bold text-tertiary"><?php echo ($prob_alta * 100); ?>%</span>
                                    </div>
                                    <div class="flex-1 flex justify-between items-center">
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase">Alta Demanda</p>
                                            <p class="text-lg font-black text-on-surface">+$<?php echo number_format($ingreso_alta, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 bg-surface p-4 rounded-xl border border-slate-100">
                                    <div class="w-12 h-10 bg-white border border-slate-200 rounded flex flex-col items-center justify-center">
                                        <span class="text-[9px] font-black text-slate-400 uppercase">Prob</span>
                                        <span class="text-xs font-bold"><?php echo ($prob_baja * 100); ?>%</span>
                                    </div>
                                    <div class="flex-1 flex justify-between items-center">
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase">Baja Demanda</p>
                                            <p class="text-lg font-black text-on-surface">+$<?php echo number_format($ingreso_baja, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="h-px bg-slate-100 w-full"></div>
                        
                        <div class="relative flex items-center gap-0 transition-opacity duration-500 <?php echo $rama_2_opacidad; ?>">
                            <div class="w-64 shrink-0 p-5 bg-surface-container border-2 border-slate-200 rounded-2xl relative z-10 <?php if($mejor_decision == 'Comprar Camión T7') echo 'border-tertiary bg-secondary-container'; ?>">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="text-[10px] font-black <?php echo ($mejor_decision == 'Comprar Camión T7') ? 'text-tertiary' : 'text-slate-500'; ?> uppercase tracking-tighter block mb-2">Decisión 2</span>
                                    <?php if($mejor_decision == 'Comprar Camión T7'): ?>
                                        <span class="material-symbols-outlined text-tertiary text-lg" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-base font-extrabold text-on-surface">Comprar Camión T7</p>
                                <p class="text-xs font-bold text-error mt-1">CAPEX: -$<?php echo number_format($capex_t7, 0); ?></p>
                                <p class="text-[10px] font-bold text-primary mt-3 bg-white p-1 rounded inline-block">VME: $<?php echo number_format($vme_t7, 0); ?></p>
                            </div>
                            <div class="w-16 h-px step-line shrink-0"></div>
                            
                            <div class="w-12 h-12 rounded-full border-2 border-slate-300 bg-white flex items-center justify-center shrink-0 z-10">
                                <span class="material-symbols-outlined text-slate-400 text-sm font-bold">query_stats</span>
                            </div>
                            <div class="w-16 h-px step-line shrink-0"></div>
                            
                            <div class="flex flex-col gap-3 flex-1">
                                <div class="flex items-center gap-4 bg-surface p-4 rounded-xl border border-slate-100">
                                    <div class="w-12 h-10 bg-white border border-slate-200 rounded flex flex-col items-center justify-center">
                                        <span class="text-[9px] font-black text-slate-400 uppercase">Prob</span>
                                        <span class="text-xs font-bold text-tertiary"><?php echo ($prob_alta * 100); ?>%</span>
                                    </div>
                                    <div class="flex-1 flex justify-between items-center">
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-400 uppercase">Alta Demanda</p>
                                            <p class="text-lg font-black text-tertiary">+$<?php echo number_format($ingreso_alta_t7, 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 bg-error/5 p-4 rounded-xl border border-error/10">
                                    <div class="w-12 h-10 bg-white border border-slate-200 rounded flex flex-col items-center justify-center">
                                        <span class="text-[9px] font-black text-slate-400 uppercase">Prob</span>
                                        <span class="text-xs font-bold"><?php echo ($prob_baja * 100); ?>%</span>
                                    </div>
                                    <div class="flex-1 flex justify-between items-center">
                                        <div>
                                            <p class="text-[10px] font-bold text-error uppercase">Baja Demanda</p>
                                            <p class="text-lg font-black text-error">-$<?php echo number_format(abs($ingreso_baja_t7), 0); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-span-12 lg:col-span-3 space-y-6">
                <section class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 bg-surface/50">
                        <h4 class="text-xs font-black text-on-surface uppercase tracking-widest flex items-center gap-2">
                            <span class="material-symbols-outlined text-lg text-primary">tune</span>
                            Parámetros de Simulación
                        </h4>
                    </div>
                    <div class="p-6 space-y-8">
                        <div>
                            <div class="flex justify-between mb-3 items-end">
                                <label class="text-[10px] font-bold text-on-surface-variant uppercase">P(Alta Demanda)</label>
                                <span class="text-sm font-black text-tertiary bg-secondary-container px-2 py-0.5 rounded"><?php echo ($prob_alta * 100); ?>%</span>
                            </div>
                            <input name="prob_alta" class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-tertiary" type="range" min="10" max="90" step="5" value="<?php echo ($prob_alta * 100); ?>" oninput="this.previousElementSibling.querySelector('span').innerText = this.value + '%'"/>
                            <div class="flex justify-between mt-2">
                                <span class="text-[10px] font-bold text-slate-400">Pesimista (10%)</span>
                                <span class="text-[10px] font-bold text-slate-400">Optimista (90%)</span>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="text-[10px] font-bold text-on-surface-variant uppercase block mb-2 tracking-tight">Costo Inversión T7</label>
                                <div class="relative group">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">$</span>
                                    <input name="capex_t7" class="w-full bg-surface-container border border-slate-100 rounded-xl py-3 pl-8 pr-4 text-sm font-bold focus:ring-2 focus:ring-tertiary transition-all" type="number" value="<?php echo $capex_t7; ?>"/>
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-on-surface-variant uppercase block mb-2 tracking-tight">OpCost Horas Extra</label>
                                <div class="relative group">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-bold">$</span>
                                    <input name="costo_he" class="w-full bg-surface-container border border-slate-100 rounded-xl py-3 pl-8 pr-4 text-sm font-bold focus:ring-2 focus:ring-tertiary transition-all" type="number" value="<?php echo $costo_he; ?>"/>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                
                <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200 shadow-sm">
                    <h5 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Nota del Modelo</h5>
                    <p class="text-xs text-on-surface-variant leading-relaxed font-medium">El <strong class="text-primary">Valor Monetario Esperado (VME)</strong> se calcula multiplicando la probabilidad de cada estado de la naturaleza por su ganancia respectiva y restando el costo inicial de la decisión.</p>
                </div>
            </div>
        </div>
    </form>
</div>
</main>

<div class="fixed inset-0 pointer-events-none z-[-1] opacity-[0.02]">
    <div class="absolute inset-0 bg-[radial-gradient(#064E3B_1.5px,transparent_1.5px)] [background-size:40px_40px]"></div>
</div>
</body></html>