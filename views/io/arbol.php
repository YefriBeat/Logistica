<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// ── Parámetros ajustables por el usuario ──────────────────────────────────────
$prob_alta  = (float)($_POST['prob_alta']  ?? 0.70);    // P(demanda alta)
$costo_he   = (float)($_POST['costo_he']   ?? 12000);   // Costo horas extra T1/T2
$capex_t7   = (float)($_POST['capex_t7']   ?? 45000);   // Inversión camión T7
$ingreso_he_alto= (float)($_POST['ingreso_he_alto'] ?? 42000);
$ingreso_he_bajo= (float)($_POST['ingreso_he_bajo'] ?? 16000);
$ingreso_t7_alto= (float)($_POST['ingreso_t7_alto'] ?? 68000);
$ingreso_t7_bajo= (float)($_POST['ingreso_t7_bajo'] ?? -12500);

$prob_baja  = 1 - $prob_alta;

// ── Cálculo VME (Valor Monetario Esperado) ────────────────────────────────────
$vme_he = ($ingreso_he_alto * $prob_alta) + ($ingreso_he_bajo * $prob_baja) - $costo_he;
$vme_t7 = ($ingreso_t7_alto * $prob_alta) + ($ingreso_t7_bajo * $prob_baja) - $capex_t7;

$optima = $vme_he >= $vme_t7 ? 'HE' : 'T7';
$diferencia = abs($vme_he - $vme_t7);

// ── Análisis de sensibilidad: punto de equilibrio ────────────────────────────
// p* donde VME_HE = VME_T7:
// (inHE_a - inHE_b)*p + inHE_b - costo_he = (inT7_a - inT7_b)*p + inT7_b - capex_t7
$A = ($ingreso_he_alto - $ingreso_he_bajo) - ($ingreso_t7_alto - $ingreso_t7_bajo);
$B = ($ingreso_he_bajo - $costo_he) - ($ingreso_t7_bajo - $capex_t7);
$p_eq = ($A != 0) ? max(0, min(1, -$B / $A)) : null;

// ── Contexto real: camiones disponibles, carga actual ────────────────────────
$total_camiones   = (int)$conn->query("SELECT COUNT(*) c FROM camiones")->fetch_assoc()['c'];
$cap_total        = (int)$conn->query("SELECT SUM(capacidad) c FROM camiones")->fetch_assoc()['c'];
$paquetes_semana  = (int)$conn->query("SELECT COALESCE(SUM(cantidad),0) c FROM paquetes WHERE estado != 'Entregado'")->fetch_assoc()['c'];
$utilizacion      = $cap_total > 0 ? round($paquetes_semana / $cap_total * 100, 1) : 0;

$pageTitle  = 'Árbol de Decisión';
$activePage = 'arbol';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Árbol de Decisión — VME</h1>
        <p class="text-xs text-on-surface-variant">Valor Monetario Esperado para expansión de capacidad de flota</p>
    </div>
    <div class="px-4 py-2 bg-<?php echo $optima==='HE'?'primary':'tertiary'; ?>-container rounded-xl">
        <span class="text-sm font-bold text-on-<?php echo $optima==='HE'?'primary':'tertiary'; ?>-container">
            Decisión óptima: <?php echo $optima==='HE'?'Horas Extra (T1/T2)':'Comprar Camión T7'; ?>
        </span>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

    <div>
        <h2 class="text-3xl font-extrabold text-on-surface">Análisis de Árbol de Decisión</h2>
        <p class="text-on-surface-variant mt-1">Decisión: ¿cómo ampliar la capacidad de distribución ante un aumento de demanda?</p>
    </div>

    <!-- Contexto de operación actual -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10">
            <p class="text-xs text-on-surface-variant font-bold uppercase tracking-widest">Camiones</p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $total_camiones; ?></h3>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10">
            <p class="text-xs text-on-surface-variant font-bold uppercase tracking-widest">Cap. Total Flota</p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $cap_total; ?></h3>
            <p class="text-xs text-on-surface-variant mt-1">paq/semana</p>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10">
            <p class="text-xs text-on-surface-variant font-bold uppercase tracking-widest">Carga Actual</p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $paquetes_semana; ?></h3>
            <p class="text-xs text-on-surface-variant mt-1">paq activos</p>
        </div>
        <div class="bg-<?php echo $utilizacion>85?'error':'primary'; ?>-container rounded-2xl p-5">
            <p class="text-xs text-on-surface-variant font-bold uppercase tracking-widest">Utilización</p>
            <h3 class="text-3xl font-black text-on-surface mt-2"><?php echo $utilizacion; ?>%</h3>
            <?php if ($utilizacion > 85): ?>
            <p class="text-xs text-error font-bold mt-1">Alerta: capacidad crítica</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Formulario de parámetros -->
    <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-lg font-extrabold text-on-surface">Parámetros del Modelo</h3>
            <p class="text-xs text-on-surface-variant">Ajuste los parámetros para el análisis de sensibilidad.</p>
        </div>
        <form method="POST" action="/views/io/arbol.php" class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">P(demanda alta) [0-1]</label>
                    <input type="number" name="prob_alta" step="0.01" min="0" max="1" value="<?php echo $prob_alta; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Costo HE ($)</label>
                    <input type="number" name="costo_he" step="100" value="<?php echo $costo_he; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">CapEx T7 ($)</label>
                    <input type="number" name="capex_t7" step="100" value="<?php echo $capex_t7; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso HE (dem. alta)</label>
                    <input type="number" name="ingreso_he_alto" step="100" value="<?php echo $ingreso_he_alto; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso HE (dem. baja)</label>
                    <input type="number" name="ingreso_he_bajo" step="100" value="<?php echo $ingreso_he_bajo; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso T7 (dem. alta)</label>
                    <input type="number" name="ingreso_t7_alto" step="100" value="<?php echo $ingreso_t7_alto; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso T7 (dem. baja)</label>
                    <input type="number" name="ingreso_t7_bajo" step="100" value="<?php echo $ingreso_t7_bajo; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="flex items-center gap-2 px-6 py-3 bg-primary text-white rounded-xl font-bold text-sm hover:bg-primary-dim transition-colors">
                    <span class="material-symbols-outlined text-sm">calculate</span> Recalcular VME
                </button>
            </div>
        </form>
    </div>

    <!-- Árbol de decisión visual -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Rama HE -->
        <div class="bg-surface-container-lowest rounded-3xl border-2 <?php echo $optima==='HE'?'border-primary':'border-outline-variant/20'; ?> overflow-hidden shadow-sm">
            <div class="p-6 <?php echo $optima==='HE'?'bg-primary text-white':'bg-surface-container'; ?>">
                <div class="flex justify-between items-start">
                    <div>
                        <h4 class="text-lg font-extrabold <?php echo $optima==='HE'?'text-white':'text-on-surface'; ?>">Alternativa A: Horas Extra</h4>
                        <p class="text-xs <?php echo $optima==='HE'?'text-white/70':'text-on-surface-variant'; ?>">Usar T1 y T2 en jornada extendida</p>
                    </div>
                    <?php if ($optima==='HE'): ?>
                    <span class="bg-white text-primary text-[10px] font-black px-2 py-1 rounded-full">ÓPTIMO ★</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex justify-between text-sm">
                    <span class="text-on-surface-variant">Costo de operación</span>
                    <span class="font-bold text-on-surface">$<?php echo number_format($costo_he, 0); ?></span>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-sm">Demanda alta (p=<?php echo number_format($prob_alta*100,0); ?>%)</span>
                        </div>
                        <span class="font-bold text-emerald-700 text-sm">$<?php echo number_format($ingreso_he_alto,0); ?></span>
                    </div>
                    <div class="text-xs text-on-surface-variant pl-4">Ingreso neto: $<?php echo number_format($ingreso_he_alto - $costo_he, 0); ?></div>

                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-error"></span>
                            <span class="text-sm">Demanda baja (p=<?php echo number_format($prob_baja*100,0); ?>%)</span>
                        </div>
                        <span class="font-bold text-error text-sm">$<?php echo number_format($ingreso_he_bajo,0); ?></span>
                    </div>
                    <div class="text-xs text-on-surface-variant pl-4">Ingreso neto: $<?php echo number_format($ingreso_he_bajo - $costo_he, 0); ?></div>
                </div>

                <div class="border-t border-surface-container pt-4">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-on-surface">VME Horas Extra</span>
                        <span class="text-xl font-black <?php echo $vme_he>=0?'text-emerald-700':'text-error'; ?>">
                            $<?php echo number_format($vme_he, 0); ?>
                        </span>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1">
                        VME = (<?php echo number_format($ingreso_he_alto,0); ?> × <?php echo $prob_alta; ?>) + (<?php echo number_format($ingreso_he_bajo,0); ?> × <?php echo $prob_baja; ?>) − <?php echo number_format($costo_he,0); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Rama T7 -->
        <div class="bg-surface-container-lowest rounded-3xl border-2 <?php echo $optima==='T7'?'border-tertiary':'border-outline-variant/20'; ?> overflow-hidden shadow-sm">
            <div class="p-6 <?php echo $optima==='T7'?'bg-tertiary text-on-tertiary':'bg-surface-container'; ?>">
                <div class="flex justify-between items-start">
                    <div>
                        <h4 class="text-lg font-extrabold <?php echo $optima==='T7'?'text-on-tertiary':'text-on-surface'; ?>">Alternativa B: Comprar T7</h4>
                        <p class="text-xs <?php echo $optima==='T7'?'text-on-tertiary/70':'text-on-surface-variant'; ?>">Adquirir nuevo camión de 60 paquetes</p>
                    </div>
                    <?php if ($optima==='T7'): ?>
                    <span class="bg-white text-tertiary text-[10px] font-black px-2 py-1 rounded-full">ÓPTIMO ★</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex justify-between text-sm">
                    <span class="text-on-surface-variant">Inversión (CapEx)</span>
                    <span class="font-bold text-on-surface">$<?php echo number_format($capex_t7, 0); ?></span>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-sm">Demanda alta (p=<?php echo number_format($prob_alta*100,0); ?>%)</span>
                        </div>
                        <span class="font-bold text-emerald-700 text-sm">$<?php echo number_format($ingreso_t7_alto,0); ?></span>
                    </div>
                    <div class="text-xs text-on-surface-variant pl-4">Ingreso neto: $<?php echo number_format($ingreso_t7_alto - $capex_t7, 0); ?></div>

                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-error"></span>
                            <span class="text-sm">Demanda baja (p=<?php echo number_format($prob_baja*100,0); ?>%)</span>
                        </div>
                        <span class="font-bold text-error text-sm">$<?php echo number_format($ingreso_t7_bajo,0); ?></span>
                    </div>
                    <div class="text-xs text-on-surface-variant pl-4">Ingreso neto: $<?php echo number_format($ingreso_t7_bajo - $capex_t7, 0); ?></div>
                </div>

                <div class="border-t border-surface-container pt-4">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-on-surface">VME Comprar T7</span>
                        <span class="text-xl font-black <?php echo $vme_t7>=0?'text-emerald-700':'text-error'; ?>">
                            $<?php echo number_format($vme_t7, 0); ?>
                        </span>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1">
                        VME = (<?php echo number_format($ingreso_t7_alto,0); ?> × <?php echo $prob_alta; ?>) + (<?php echo number_format($ingreso_t7_bajo,0); ?> × <?php echo $prob_baja; ?>) − <?php echo number_format($capex_t7,0); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de valor esperado + conclusión -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Tabla resumen -->
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Tabla de Valor Esperado</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-secondary text-on-secondary text-[10px] font-bold uppercase tracking-widest">
                        <tr>
                            <th class="px-4 py-3 text-left">Alternativa</th>
                            <th class="px-4 py-3 text-right">VE(alta, <?php echo $prob_alta; ?>)</th>
                            <th class="px-4 py-3 text-right">VE(baja, <?php echo $prob_baja; ?>)</th>
                            <th class="px-4 py-3 text-right">Costo</th>
                            <th class="px-4 py-3 text-right">VME</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container">
                        <tr class="<?php echo $optima==='HE'?'bg-primary-container/20':''; ?>">
                            <td class="px-4 py-3 font-bold text-on-surface">Horas Extra</td>
                            <td class="px-4 py-3 text-right"><?php echo number_format($ingreso_he_alto * $prob_alta, 0); ?></td>
                            <td class="px-4 py-3 text-right"><?php echo number_format($ingreso_he_bajo * $prob_baja, 0); ?></td>
                            <td class="px-4 py-3 text-right text-error">-<?php echo number_format($costo_he, 0); ?></td>
                            <td class="px-4 py-3 text-right font-black <?php echo $optima==='HE'?'text-primary':'text-on-surface'; ?>">
                                $<?php echo number_format($vme_he, 0); ?>
                            </td>
                        </tr>
                        <tr class="<?php echo $optima==='T7'?'bg-tertiary-container/20':''; ?>">
                            <td class="px-4 py-3 font-bold text-on-surface">Comprar T7</td>
                            <td class="px-4 py-3 text-right"><?php echo number_format($ingreso_t7_alto * $prob_alta, 0); ?></td>
                            <td class="px-4 py-3 text-right"><?php echo number_format($ingreso_t7_bajo * $prob_baja, 0); ?></td>
                            <td class="px-4 py-3 text-right text-error">-<?php echo number_format($capex_t7, 0); ?></td>
                            <td class="px-4 py-3 text-right font-black <?php echo $optima==='T7'?'text-tertiary':'text-on-surface'; ?>">
                                $<?php echo number_format($vme_t7, 0); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Análisis de sensibilidad -->
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Análisis de Sensibilidad</h3>
            </div>
            <div class="p-6 space-y-4">
                <?php if ($p_eq !== null): ?>
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                    <p class="text-sm font-bold text-amber-800 mb-1">Punto de Equilibrio</p>
                    <p class="text-2xl font-black text-amber-700 font-mono"><?php echo number_format($p_eq * 100, 1); ?>%</p>
                    <p class="text-xs text-amber-600 mt-1">
                        Si P(demanda alta) > <?php echo number_format($p_eq * 100, 1); ?>%, es mejor
                        <?php echo ($prob_alta > $p_eq) ? 'mantener la decisión actual' : 'reconsiderar la alternativa'; ?>.
                        Con p=<?php echo number_format($prob_alta*100,0); ?>%, la decisión es <strong><?php echo $optima==='HE'?'Horas Extra':'Comprar T7'; ?></strong>.
                    </p>
                </div>
                <?php endif; ?>

                <div class="bg-primary-container rounded-xl p-4">
                    <p class="text-sm font-bold text-on-primary-container mb-2">Conclusión</p>
                    <p class="text-xs text-on-primary-container leading-relaxed">
                        Con una probabilidad de demanda alta de <?php echo number_format($prob_alta*100,0); ?>%, la alternativa óptima es
                        <strong><?php echo $optima==='HE'?'usar horas extra en T1/T2':'adquirir el camión T7'; ?></strong>
                        con un VME de <strong>$<?php echo number_format(max($vme_he,$vme_t7),0); ?></strong>,
                        superando a la alternativa en $<?php echo number_format($diferencia,0); ?>.
                    </p>
                </div>

                <div class="text-xs text-on-surface-variant">
                    <p class="font-bold mb-1">Fórmula VME:</p>
                    <p class="font-mono bg-surface-container rounded p-2">VME = Σ P(estado) × Ingreso(estado) − Costo</p>
                </div>
            </div>
        </div>
    </div>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
</body>
</html>
