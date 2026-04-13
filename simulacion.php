<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// 1. INCLUIR CONEXIÓN A BD
require_once 'includes/conexion.php';

// 2. PARÁMETROS BASE DEL PROYECTO (Extraídos de tu PDF)
$costo_base_optimo = 11540; 
$capacidad_total = 500;
$dem_base = ['Z1' => 120, 'Z2' => 90, 'Z3' => 110, 'Z4' => 80, 'Z5' => 100];

// Valores iniciales
$iteraciones = 25000;
$var_demanda = 12; 
$var_tiempo = 8;   
$recalculado = false;

// Si viene de darle al botón "Ejecutar Iteraciones"
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simular'])) {
    $recalculado = true;
    $iteraciones = (int)$_POST['iteraciones'];
    $var_demanda = (int)$_POST['var_demanda'];
    $var_tiempo = (int)$_POST['var_tiempo'];
}

// 3. ALGORITMO DE SIMULACIÓN MONTE CARLO (AHORA SE EJECUTA SIEMPRE)
$costos_simulados = [];
$veces_saturado = 0;
$saturacion_zonas = ['Z1'=>0, 'Z2'=>0, 'Z3'=>0, 'Z4'=>0, 'Z5'=>0];

for ($i = 0; $i < $iteraciones; $i++) {
    $factor_tiempo = 1 + (rand(0, $var_tiempo) / 100);
    $costo_iteracion = $costo_base_optimo * $factor_tiempo;
    $demanda_total_iteracion = 0;

    foreach($dem_base as $z => $d) {
        $variacion_aleatoria = 1 + (rand(-$var_demanda, $var_demanda) / 100);
        $demanda_zona_simulada = $d * $variacion_aleatoria;
        $demanda_total_iteracion += $demanda_zona_simulada;

        if ($demanda_zona_simulada > $d) {
            $paquetes_extra = $demanda_zona_simulada - $d;
            $costo_iteracion += ($paquetes_extra * 25);
            $saturacion_zonas[$z]++;
        }
    }

    if ($demanda_total_iteracion > $capacidad_total) {
        $veces_saturado++;
    }

    $costos_simulados[] = $costo_iteracion;
}

// 4. ANÁLISIS ESTADÍSTICO DE LOS RESULTADOS
sort($costos_simulados); 
$costo_esperado = array_sum($costos_simulados) / $iteraciones;

$costo_min_ci = $costos_simulados[floor($iteraciones * 0.025)];
$costo_max_ci = $costos_simulados[floor($iteraciones * 0.975)];

$prob_saturacion = ($veces_saturado / $iteraciones) * 100;

foreach($saturacion_zonas as $z => $fallos) {
    $saturacion_zonas[$z] = ($fallos / $iteraciones) * 100;
}

// 5. CÁLCULO DEL HISTOGRAMA (Las 10 barras mágicas)
$min_hist = $costos_simulados[0];
$max_hist = $costos_simulados[$iteraciones - 1];
$rango = max(1, $max_hist - $min_hist);
$num_bins = 10;
$tamano_bloque = $rango / $num_bins;
$histograma = array_fill(0, $num_bins, 0);

foreach($costos_simulados as $c) {
    $indice = min($num_bins - 1, floor(($c - $min_hist) / $tamano_bloque));
    $histograma[$indice]++;
}
$max_frecuencia = max($histograma);
if($max_frecuencia == 0) $max_frecuencia = 1;

?>
<!DOCTYPE html>
<html class="light" lang="es-419"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Simulación Monte Carlo</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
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
                "error-container": "#fe8983", "surface-container-highest": "#c1e8fd", "error": "#9f403d",
                "surface-container-lowest": "#ffffff", "tertiary-fixed": "#a2ffed",
                "primary-container": "#d0e4ff", "secondary-container": "#cfe6f2", "background": "#f4faff", 
                "primary-dim": "#375573", "surface-container-low": "#e7f6ff", "tertiary": "#10B981"
            },
            "borderRadius": {
                "DEFAULT": "0.125rem", "lg": "0.25rem", "xl": "0.5rem", "full": "0.75rem", "2xl": "1rem", "3xl": "1.5rem"
            },
            "fontFamily": {
                "headline": ["Manrope"], "body": ["Inter"]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .glass-panel { background: rgba(244, 250, 255, 0.85); backdrop-filter: blur(12px); }
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, .font-headline { font-family: 'Manrope', sans-serif; }
    </style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 flex flex-col p-4 z-50 border-r border-slate-200">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57]">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span> Dashboard</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="clientes.php"><span class="material-symbols-outlined">group</span> Clientes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="paquetes.php"><span class="material-symbols-outlined">package_2</span> Paquetes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="optimizacion.php"><span class="material-symbols-outlined">leaderboard</span> Optimización</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="ruta_critica.php"><span class="material-symbols-outlined">alt_route</span> Ruta Crítica</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="arbol_decision.php"><span class="material-symbols-outlined">account_tree</span> Árboles de Decisión</a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="simulacion.php"><span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">precision_manufacturing</span> Simulación</a>
    </nav>
</aside>

<main class="flex-1 ml-64 min-h-screen flex flex-col">
<div class="p-8 space-y-8 w-full">
    <form method="POST" action="simulacion.php">
        <div class="flex justify-between items-end">
            <div>
                <h3 class="text-3xl font-extrabold text-primary tracking-tight font-headline mb-2 uppercase">Simulación de Monte Carlo</h3>
                <p class="text-on-surface-variant font-medium">Modelo estocástico de riesgo para 500 paquetes en 5 zonas</p>
            </div>
            <div class="flex gap-3">
                <?php if($recalculado): ?>
                    <span class="px-4 py-2 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-xl uppercase tracking-wider flex items-center animate-pulse">
                        <span class="material-symbols-outlined text-sm mr-2">done_all</span> <?php echo number_format($iteraciones); ?> Iteraciones Listas
                    </span>
                <?php endif; ?>
                <button type="submit" name="simular" class="px-6 py-2 rounded-xl bg-primary text-white font-bold shadow-lg hover:scale-[1.02] transition-transform flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm" data-icon="play_arrow">play_arrow</span> Ejecutar Iteraciones
                </button>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-6 mt-6">
            <div class="col-span-12 lg:col-span-4 space-y-6">
                <section class="bg-white rounded-[2rem] p-6 shadow-sm border border-outline-variant/10">
                    <h4 class="text-sm font-extrabold text-primary uppercase tracking-widest mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">tune</span> Parámetros de Simulación
                    </h4>
                    <div class="space-y-8">
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-on-surface-variant">Número de Iteraciones</label>
                                <span class="text-primary font-bold px-2 py-1 bg-primary/10 rounded-lg" id="val_iter"><?php echo number_format($iteraciones); ?></span>
                            </div>
                            <input name="iteraciones" class="w-full h-2 bg-surface-container-high rounded-lg appearance-none cursor-pointer accent-primary" max="50000" min="1000" step="1000" type="range" value="<?php echo $iteraciones; ?>" oninput="document.getElementById('val_iter').innerText = new Intl.NumberFormat().format(this.value)"/>
                        </div>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-on-surface-variant">Variabilidad de Demanda</label>
                                <span class="text-primary font-bold px-2 py-1 bg-primary/10 rounded-lg" id="val_dem"><?php echo $var_demanda; ?>%</span>
                            </div>
                            <input name="var_demanda" class="w-full h-2 bg-surface-container-high rounded-lg appearance-none cursor-pointer accent-primary" max="50" min="0" type="range" value="<?php echo $var_demanda; ?>" oninput="document.getElementById('val_dem').innerText = this.value + '%'"/>
                        </div>
                        <div class="space-y-4">
                            <div class="flex justify-between items-center">
                                <label class="text-sm font-semibold text-on-surface-variant">Riesgo de Retraso de Red</label>
                                <span class="text-primary font-bold px-2 py-1 bg-primary/10 rounded-lg" id="val_time"><?php echo $var_tiempo; ?>%</span>
                            </div>
                            <input name="var_tiempo" class="w-full h-2 bg-surface-container-high rounded-lg appearance-none cursor-pointer accent-primary" max="30" min="0" type="range" value="<?php echo $var_tiempo; ?>" oninput="document.getElementById('val_time').innerText = this.value + '%'"/>
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-1 gap-4">
                    <div class="bg-white p-6 rounded-[2rem] border border-outline-variant/10 flex items-center justify-between shadow-sm">
                        <div>
                            <p class="text-[10px] font-extrabold text-primary uppercase tracking-widest mb-1">Costo Promedio Esperado</p>
                            <p class="text-2xl font-black text-on-surface">$<?php echo number_format($costo_esperado, 2); ?></p>
                        </div>
                        <span class="material-symbols-outlined text-primary text-3xl opacity-20">monitoring</span>
                    </div>
                    <div class="bg-white p-6 rounded-[2rem] border border-outline-variant/10 flex items-center justify-between shadow-sm">
                        <div>
                            <p class="text-[10px] font-extrabold text-primary uppercase tracking-widest mb-1">Intervalo Confianza (95%)</p>
                            <p class="text-lg font-bold text-on-surface">$<?php echo number_format($costo_min_ci, 0); ?> - $<?php echo number_format($costo_max_ci, 0); ?></p>
                        </div>
                        <span class="material-symbols-outlined text-tertiary text-3xl opacity-20">verified_user</span>
                    </div>
                    <?php 
                        $status_color = "bg-primary"; $status_text = "Estable";
                        if($prob_saturacion > 15) { $status_color = "bg-error"; $status_text = "Riesgo Crítico"; }
                        else if($prob_saturacion > 5) { $status_color = "bg-yellow-600"; $status_text = "Advertencia"; }
                    ?>
                    <div class="<?php echo $status_color; ?> p-6 rounded-[2rem] flex items-center justify-between shadow-md transition-colors">
                        <div>
                            <p class="text-[10px] font-extrabold text-white/80 uppercase tracking-widest mb-1">Colapso Total de Red (>500pqt)</p>
                            <p class="text-3xl font-black text-white"><?php echo number_format($prob_saturacion, 1); ?>%</p>
                        </div>
                        <div class="bg-white/20 px-3 py-1 rounded-full text-white text-xs font-bold"><?php echo $status_text; ?></div>
                    </div>
                </section>
            </div>

            <div class="col-span-12 lg:col-span-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-outline-variant/10 flex flex-col">
                        <h4 class="text-sm font-extrabold text-primary uppercase tracking-widest mb-4">Distribución Normal de Costos</h4>
                        <div class="flex-1 min-h-[250px] flex items-end gap-1 px-4">
                            <?php 
                            // Patrón de colores de tu diseño
                            $colores_barras = [
                                'bg-surface-container', 'bg-surface-container', 'bg-surface-container',
                                'bg-secondary-fixed-dim', 'bg-primary-dim', 'bg-primary',
                                'bg-primary-dim', 'bg-secondary-fixed-dim', 'bg-surface-container', 'bg-surface-container'
                            ];
                            foreach($histograma as $idx => $frecuencia): 
                                $altura_pct = ($frecuencia / $max_frecuencia) * 100;
                                $altura_pct = max(3, $altura_pct); // Altura mínima para que no desaparezca la barra
                                $color = $colores_barras[$idx];
                            ?>
                            <div class="w-full <?php echo $color; ?> rounded-t-sm transition-all duration-500 hover:opacity-80" style="height: <?php echo $altura_pct; ?>%;" title="Frecuencia: <?php echo $frecuencia; ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex justify-between mt-4 text-[10px] font-bold text-outline uppercase">
                            <span>$<?php echo number_format($min_hist, 0); ?></span>
                            <span class="text-primary font-black text-xs">$<?php echo number_format($costo_esperado, 0); ?></span>
                            <span>$<?php echo number_format($max_hist, 0); ?></span>
                        </div>
                    </div>

                    <div class="bg-surface-container rounded-[2rem] overflow-hidden shadow-sm border border-outline-variant/10 relative h-[320px]">
                        <img class="w-full h-full object-cover grayscale opacity-30" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBm5CwibVwJZDvEdvRV4H7irL_sQ1TU0n7E_c6hsBJJhrwA6P0enONgPOq7GIqiUUd1AM8vLpZssvpvX_cLT0haJ4c9h1LSXCzoPHY1J5-ZgltPR3G2phVzkjqlsPq_repbHrd9PKkenJVxmS5cZ6-DkXif4ySk9jSwq0jxtmUMdV9JwIXDs17lMD-sFCL7CCMve9x1FMb9Q4-fapAzPf-osptRK6to11dDlHRUx1uTP8iZNWYzPYDUNjnrh-UldoqBP6S-FeyXAHo"/>
                        <div class="absolute inset-0 bg-gradient-to-tr from-primary/30 via-transparent to-error/20 pointer-events-none"></div>
                        <div class="absolute top-4 left-4 glass-panel px-4 py-2 rounded-xl">
                            <h4 class="text-xs font-black text-on-surface uppercase tracking-wider">Mapa de Calor: Saturación</h4>
                        </div>
                        
                        <?php if($saturacion_zonas['Z1'] > 10): ?> <div class="absolute top-1/4 left-1/3 w-16 h-16 bg-error/60 rounded-full blur-xl animate-pulse"></div> <?php endif; ?>
                        <?php if($saturacion_zonas['Z2'] > 10): ?> <div class="absolute top-1/2 left-2/3 w-16 h-16 bg-error/60 rounded-full blur-xl animate-pulse"></div> <?php endif; ?>
                        <?php if($saturacion_zonas['Z3'] > 10): ?> <div class="absolute bottom-1/4 left-1/2 w-16 h-16 bg-error/60 rounded-full blur-xl animate-pulse"></div> <?php endif; ?>
                        <?php if($saturacion_zonas['Z4'] > 10): ?> <div class="absolute top-3/4 left-1/4 w-16 h-16 bg-error/60 rounded-full blur-xl animate-pulse"></div> <?php endif; ?>
                        <?php if($saturacion_zonas['Z5'] > 10): ?> <div class="absolute top-1/4 right-1/4 w-16 h-16 bg-error/60 rounded-full blur-xl animate-pulse"></div> <?php endif; ?>

                        <div class="absolute top-1/4 left-1/3 w-4 h-4 bg-tertiary rounded-full shadow-[0_0_15px_#005e53]"></div>
                        <div class="absolute top-1/2 left-2/3 w-4 h-4 bg-tertiary rounded-full shadow-[0_0_15px_#005e53]"></div>
                        <div class="absolute bottom-1/4 left-1/2 w-4 h-4 bg-tertiary rounded-full shadow-[0_0_15px_#005e53]"></div>
                    </div>
                </div>

                <div class="bg-white rounded-[2rem] overflow-hidden shadow-sm border border-outline-variant/10">
                    <div class="px-6 py-4 bg-primary flex justify-between items-center">
                        <h4 class="text-xs font-black text-white uppercase tracking-widest">Análisis de Riesgo y Sobrecosto por Zona</h4>
                        <span class="material-symbols-outlined text-white/50">filter_list</span>
                    </div>
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-surface-container text-on-surface-variant">
                                <th class="px-6 py-4 text-[10px] font-black uppercase">Zona / Demanda Base</th>
                                <th class="px-6 py-4 text-[10px] font-black uppercase text-center">Prob. Saturación (>Capacidad)</th>
                                <th class="px-6 py-4 text-[10px] font-black uppercase text-right">Multa Est. Promedio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-container font-body">
                            <?php foreach($saturacion_zonas as $z => $prob): 
                                $bg_badge = "bg-primary/10 text-primary";
                                if($prob > 15) $bg_badge = "bg-error/10 text-error";
                                else if($prob > 5) $bg_badge = "bg-yellow-100 text-yellow-700";
                                
                                // Multa estimada: prob * $25
                                $multa = ($prob / 100) * ($dem_base[$z] * ($var_demanda/100)) * 25;
                            ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-6 py-4">
                                    <span class="text-sm font-bold text-primary"><?php echo $z; ?></span>
                                    <span class="text-xs text-on-surface-variant ml-2">(<?php echo $dem_base[$z]; ?> pqt)</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-3 py-1 rounded-full <?php echo $bg_badge; ?> text-xs font-bold"><?php echo number_format($prob, 1); ?>%</span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-sm font-bold text-on-surface">+$<?php echo number_format($multa, 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </form>
</div>
</main>
</body></html>