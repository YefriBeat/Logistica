<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// ── Parámetros ────────────────────────────────────────────────────────────────
$iteraciones  = min(50000, max(1000, (int)($_POST['iteraciones']  ?? 25000)));
$var_demanda  = min(0.3, max(0.01, (float)($_POST['var_demanda']  ?? 0.12)));
$var_tiempo   = min(0.2, max(0.01, (float)($_POST['var_tiempo']   ?? 0.08)));

// ── Datos reales del problema (del PDF) ───────────────────────────────────────
$supply     = [180, 170, 150];  // Oferta centros C1, C2, C3
$demand_base= [120, 90, 110, 80, 100]; // Demanda zonas Z1-Z5
$costs_base = [
    [10,15,20,18,25], // C1
    [12, 8,14,16,10], // C2
    [20,18,12,10, 8], // C3
];
$costo_base = 11540; // km·paq (solución Vogel precalculada)
$cap_total  = 500;

// ── Simulación Monte Carlo ────────────────────────────────────────────────────
srand(42); // Seed reproducible
$costos_sim      = [];
$saturaciones    = 0;
$sat_por_zona    = array_fill(0, 5, 0);
$hist_bins       = 10;
$costo_min_obs   = PHP_INT_MAX;
$costo_max_obs   = 0;

for ($it = 0; $it < $iteraciones; $it++) {
    // Variar demanda ±var_demanda % aleatoriamente por zona
    $dem_sim = [];
    $saturado = false;
    for ($j = 0; $j < 5; $j++) {
        $factor = 1 + ($var_demanda * (mt_rand(-1000,1000)/1000));
        $dem_sim[$j] = $demand_base[$j] * $factor;
        if ($dem_sim[$j] > $supply[0] + $supply[1] + $supply[2]) $saturado = true;
        if ($dem_sim[$j] > $demand_base[$j] * 1.05) $sat_por_zona[$j]++;
    }

    // Factor de tiempo aleatorio (afecta costo)
    $factor_tiempo = 1 + ($var_tiempo * (mt_rand(-1000,1000)/1000));
    $costo_it = $costo_base * $factor_tiempo;

    // Ajustar por demanda total
    $dem_total = array_sum($dem_sim);
    if ($dem_total > $cap_total) { $saturaciones++; $costo_it *= 1.15; }

    $costos_sim[] = $costo_it;
    if ($costo_it < $costo_min_obs) $costo_min_obs = $costo_it;
    if ($costo_it > $costo_max_obs) $costo_max_obs = $costo_it;
}

sort($costos_sim);

// Estadísticas
$costo_medio = array_sum($costos_sim) / $iteraciones;
$idx_p5  = (int)($iteraciones * 0.025);
$idx_p95 = (int)($iteraciones * 0.975);
$costo_p5  = $costos_sim[$idx_p5];
$costo_p95 = $costos_sim[$idx_p95];
$prob_sat  = round($saturaciones / $iteraciones * 100, 2);

// Histograma
$rango = $costo_max_obs - $costo_min_obs;
$bin_w = $rango / $hist_bins;
$hist  = array_fill(0, $hist_bins, 0);
foreach ($costos_sim as $c) {
    $b = min($hist_bins - 1, (int)(($c - $costo_min_obs) / $bin_w));
    $hist[$b]++;
}
$max_freq = max($hist);

// Desviación estándar
$variance = 0;
foreach ($costos_sim as $c) $variance += ($c - $costo_medio) ** 2;
$std_dev = sqrt($variance / $iteraciones);

$pageTitle  = 'Simulación Monte Carlo';
$activePage = 'simulacion';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Simulación Monte Carlo</h1>
        <p class="text-xs text-on-surface-variant"><?php echo number_format($iteraciones); ?> iteraciones · Variación demanda ±<?php echo ($var_demanda*100); ?>% · Variación tiempo ±<?php echo ($var_tiempo*100); ?>%</p>
    </div>
    <div class="flex items-center gap-2 px-4 py-2 bg-primary-container rounded-xl">
        <span class="material-symbols-outlined text-primary text-sm" style="font-variation-settings:'FILL' 1;">query_stats</span>
        <span class="text-sm font-bold text-on-primary-container">Costo esperado: $<?php echo number_format($costo_medio, 1); ?></span>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

    <div>
        <h2 class="text-3xl font-extrabold text-on-surface">Simulación Monte Carlo — Riesgo Logístico</h2>
        <p class="text-on-surface-variant mt-1">Análisis estocástico de <?php echo number_format($iteraciones); ?> escenarios de demanda y tiempo para el sistema de distribución.</p>
    </div>

    <!-- Parámetros -->
    <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-base font-extrabold text-on-surface">Parámetros de Simulación</h3>
        </div>
        <form method="POST" action="/views/io/simulacion.php" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Iteraciones (1,000 – 50,000)</label>
                    <input type="number" name="iteraciones" min="1000" max="50000" step="1000" value="<?php echo $iteraciones; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Variación demanda (0.01–0.30)</label>
                    <input type="number" name="var_demanda" step="0.01" min="0.01" max="0.30" value="<?php echo $var_demanda; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Variación tiempo (0.01–0.20)</label>
                    <input type="number" name="var_tiempo" step="0.01" min="0.01" max="0.20" value="<?php echo $var_tiempo; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="flex items-center gap-2 px-6 py-3 bg-primary text-white rounded-xl font-bold text-sm hover:bg-primary-dim transition-colors">
                    <span class="material-symbols-outlined text-sm">play_arrow</span> Ejecutar Simulación
                </button>
            </div>
        </form>
    </div>

    <!-- KPIs de resultados -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-primary-container rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-on-primary-container">Costo Esperado (μ)</p>
            <h3 class="text-2xl font-black text-primary mt-2 font-mono"><?php echo number_format($costo_medio, 1); ?></h3>
            <p class="text-xs text-on-primary-container mt-1">km·paquetes</p>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10">
            <p class="text-xs font-bold uppercase tracking-widest text-on-surface-variant">Desv. Estándar (σ)</p>
            <h3 class="text-2xl font-black text-on-surface mt-2 font-mono"><?php echo number_format($std_dev, 1); ?></h3>
            <p class="text-xs text-on-surface-variant mt-1">km·paquetes</p>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10">
            <p class="text-xs font-bold uppercase tracking-widest text-on-surface-variant">IC 95% (P2.5 – P97.5)</p>
            <h3 class="text-lg font-black text-on-surface mt-2 font-mono">[<?php echo number_format($costo_p5,0); ?> – <?php echo number_format($costo_p95,0); ?>]</h3>
            <p class="text-xs text-on-surface-variant mt-1">Intervalo de confianza</p>
        </div>
        <div class="bg-<?php echo $prob_sat > 20?'error':'tertiary'; ?>-container rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-on-<?php echo $prob_sat>20?'error':'tertiary'; ?>-container">P(Saturación)</p>
            <h3 class="text-2xl font-black text-<?php echo $prob_sat>20?'error':'tertiary'; ?> mt-2 font-mono"><?php echo $prob_sat; ?>%</h3>
            <p class="text-xs text-on-<?php echo $prob_sat>20?'error':'tertiary'; ?>-container mt-1">de escenarios saturados</p>
        </div>
    </div>

    <!-- Histograma + Saturación por zona -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Histograma de costos -->
        <div class="lg:col-span-2 bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Distribución de Costos Simulados</h3>
                <p class="text-xs text-on-surface-variant">Histograma de <?php echo $hist_bins; ?> intervalos — <?php echo number_format($iteraciones); ?> escenarios</p>
            </div>
            <div class="p-6">
                <!-- Histograma SVG-like con divs -->
                <div class="flex items-end gap-1 h-40">
                    <?php foreach ($hist as $i => $freq):
                        $pct_h = $max_freq > 0 ? round($freq / $max_freq * 100) : 0;
                        $bin_start = $costo_min_obs + $i * $bin_w;
                        $bin_end   = $bin_start + $bin_w;
                        $is_mean   = ($bin_start <= $costo_medio && $costo_medio < $bin_end);
                        $is_p5     = ($bin_start <= $costo_p5  && $costo_p5  < $bin_end);
                        $is_p95    = ($bin_start <= $costo_p95 && $costo_p95 < $bin_end);
                        $bar_color = $is_mean ? 'bg-primary' : ($is_p5 || $is_p95 ? 'bg-amber-400' : 'bg-primary-container border border-primary/20');
                    ?>
                    <div class="flex-1 flex flex-col items-center gap-1 group">
                        <div class="w-full rounded-t-sm <?php echo $bar_color; ?> transition-all"
                            style="height:<?php echo max(4, $pct_h); ?>%"
                            title="[<?php echo number_format($bin_start,0); ?>–<?php echo number_format($bin_end,0); ?>]: <?php echo $freq; ?> casos (<?php echo number_format($freq/$iteraciones*100,1); ?>%)">
                        </div>
                        <span class="text-[7px] text-on-surface-variant opacity-0 group-hover:opacity-100"><?php echo number_format($bin_start,0); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="flex justify-between text-[10px] text-on-surface-variant mt-1">
                    <span><?php echo number_format($costo_min_obs,0); ?></span>
                    <span class="text-primary font-bold">μ=<?php echo number_format($costo_medio,1); ?></span>
                    <span><?php echo number_format($costo_max_obs,0); ?></span>
                </div>
                <div class="mt-3 flex items-center gap-4 text-[10px]">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-primary rounded-sm"></span>Media (μ)</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-amber-400 rounded-sm"></span>P2.5 / P97.5</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-primary-container rounded-sm border border-primary/20"></span>Distribución</span>
                </div>
            </div>
        </div>

        <!-- Saturación por zona -->
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Riesgo por Zona</h3>
                <p class="text-xs text-on-surface-variant">% de escenarios con demanda >5% sobre lo nominal</p>
            </div>
            <div class="p-6 space-y-4">
                <?php
                $zona_names = ['Z1','Z2','Z3','Z4','Z5'];
                foreach ($zona_names as $zi => $zn):
                    $pct_z = round($sat_por_zona[$zi] / $iteraciones * 100, 1);
                    $bar_c = $pct_z > 40 ? 'bg-error' : ($pct_z > 25 ? 'bg-amber-400' : 'bg-tertiary');
                ?>
                <div>
                    <div class="flex justify-between text-sm font-medium mb-1">
                        <span class="font-bold text-on-surface"><?php echo $zn; ?></span>
                        <span class="<?php echo $pct_z>40?'text-error':($pct_z>25?'text-amber-600':'text-tertiary'); ?> font-bold"><?php echo $pct_z; ?>%</span>
                    </div>
                    <div class="w-full bg-surface-container rounded-full h-2">
                        <div class="h-2 rounded-full <?php echo $bar_c; ?> transition-all" style="width:<?php echo min(100,$pct_z); ?>%"></div>
                    </div>
                    <p class="text-[9px] text-on-surface-variant mt-0.5"><?php echo $sat_por_zona[$zi]; ?> / <?php echo $iteraciones; ?> escenarios</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Marco teórico + tabla de resultados -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Resumen estadístico -->
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Resumen Estadístico</h3>
            </div>
            <div class="divide-y divide-surface-container">
                <?php $stats = [
                    ['Iteraciones',number_format($iteraciones),''],
                    ['Costo base (Vogel)',number_format($costo_base,1),'km·paq'],
                    ['Media (μ)',number_format($costo_medio,2),'km·paq'],
                    ['Desv. estándar (σ)',number_format($std_dev,2),'km·paq'],
                    ['Coef. variación (CV)',number_format($std_dev/$costo_medio*100,1),'%'],
                    ['Mínimo observado',number_format($costo_min_obs,1),'km·paq'],
                    ['Máximo observado',number_format($costo_max_obs,1),'km·paq'],
                    ['P2.5 (límite inferior IC)',number_format($costo_p5,1),'km·paq'],
                    ['P97.5 (límite superior IC)',number_format($costo_p95,1),'km·paq'],
                    ['P(saturación del sistema)',$prob_sat,'%'],
                    ['Escenarios saturados',number_format($saturaciones),''],
                ];
                foreach ($stats as [$lbl,$val,$unit]): ?>
                <div class="px-6 py-3 flex justify-between text-sm">
                    <span class="text-on-surface-variant"><?php echo $lbl; ?></span>
                    <span class="font-bold text-on-surface font-mono"><?php echo $val; ?> <span class="font-normal text-on-surface-variant text-xs"><?php echo $unit; ?></span></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Marco teórico -->
        <div class="bg-primary-container/30 rounded-3xl p-6">
            <h3 class="font-bold text-on-surface mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">school</span> Simulación Monte Carlo
            </h3>
            <div class="space-y-4 text-sm text-on-surface-variant">
                <div>
                    <h4 class="font-bold text-on-surface mb-1">¿Qué es?</h4>
                    <p>Técnica numérica que usa números aleatorios para simular el comportamiento de variables inciertas (demanda, tiempo) y obtener distribuciones de probabilidad del costo de distribución.</p>
                </div>
                <div>
                    <h4 class="font-bold text-on-surface mb-1">Proceso</h4>
                    <ol class="list-decimal list-inside space-y-1">
                        <li>Muestrear demanda aleatoria: d_j' = d_j × (1 ± U[-v,v])</li>
                        <li>Calcular costo con factor tiempo: Z' = Z₀ × (1 ± U[-t,t])</li>
                        <li>Detectar saturación: Σd_j' > Σs_i</li>
                        <li>Agregar penalización del 15% si hay saturación</li>
                        <li>Repetir n veces y analizar distribución resultante</li>
                    </ol>
                </div>
                <div>
                    <h4 class="font-bold text-on-surface mb-1">Interpretación IC 95%</h4>
                    <p>El costo de distribución estará entre <strong class="text-on-surface"><?php echo number_format($costo_p5,0); ?></strong> y <strong class="text-on-surface"><?php echo number_format($costo_p95,0); ?></strong> km·paq en el 95% de los escenarios posibles.</p>
                </div>
            </div>
        </div>
    </div>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
</body>
</html>
