<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("INSERT INTO arbol_decisiones (pregunta, alt_a_nombre, alt_b_nombre, prob_alta, costo_a, costo_b, ingreso_a_alto, ingreso_a_bajo, ingreso_b_alto, ingreso_b_bajo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssddddddd", $_POST['pregunta'], $_POST['alt_a'], $_POST['alt_b'], $_POST['prob_alta'], $_POST['costo_a'], $_POST['costo_b'], $_POST['ingreso_a_alto'], $_POST['ingreso_a_bajo'], $_POST['ingreso_b_alto'], $_POST['ingreso_b_bajo']);
    $stmt->execute();
    header("Location: /views/io/arbol.php?ok=1");
    exit;
}

$ultimo = $conn->query("SELECT * FROM arbol_decisiones ORDER BY fecha_analisis DESC LIMIT 1")->fetch_assoc() ?: [];

$pregunta = $ultimo['pregunta'] ?? '¿Qué decisión de inversión debemos tomar?';
$alt_a = $ultimo['alt_a_nombre'] ?? 'Alternativa A';
$alt_b = $ultimo['alt_b_nombre'] ?? 'Alternativa B';
$prob_alta = (float)($ultimo['prob_alta'] ?? 0.70);
$prob_baja = 1 - $prob_alta;

$costo_a = (float)($ultimo['costo_a'] ?? 12000);
$costo_b = (float)($ultimo['costo_b'] ?? 45000);
$ingreso_a_alto = (float)($ultimo['ingreso_a_alto'] ?? 42000);
$ingreso_a_bajo = (float)($ultimo['ingreso_a_bajo'] ?? 16000);
$ingreso_b_alto = (float)($ultimo['ingreso_b_alto'] ?? 68000);
$ingreso_b_bajo = (float)($ultimo['ingreso_b_bajo'] ?? -12500);

$vme_a = ($ingreso_a_alto * $prob_alta) + ($ingreso_a_bajo * $prob_baja) - $costo_a;
$vme_b = ($ingreso_b_alto * $prob_alta) + ($ingreso_b_bajo * $prob_baja) - $costo_b;

$optima = $vme_a >= $vme_b ? 'A' : 'B';
$nombre_optima = $optima === 'A' ? $alt_a : $alt_b;
$diferencia = abs($vme_a - $vme_b);

$A = ($ingreso_a_alto - $ingreso_a_bajo) - ($ingreso_b_alto - $ingreso_b_bajo);
$B = ($ingreso_a_bajo - $costo_a) - ($ingreso_b_bajo - $costo_b);
$p_eq = ($A != 0) ? max(0, min(1, -$B / $A)) : null;

$pageTitle = 'Árbol de Decisión';
$activePage = 'arbol';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Árbol de Decisión — VME</h1>
        <p class="text-xs text-on-surface-variant">Calculadora genérica de decisiones 2x2 para expansión de capacidad</p>
    </div>
    <div class="px-4 py-2 bg-<?php echo $optima === 'A' ? 'primary' : 'tertiary'; ?>-container rounded-xl">
        <span class="text-sm font-bold text-on-<?php echo $optima === 'A' ? 'primary' : 'tertiary'; ?>-container">
            Decisión óptima: <?php echo htmlspecialchars($nombre_optima); ?>
        </span>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

    <div>
        <h2 class="text-3xl font-extrabold text-on-surface">Análisis de Árbol de Decisión</h2>
        <p class="text-on-surface-variant mt-1">Decisión: <?php echo htmlspecialchars($pregunta); ?></p>
    </div>

    <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-lg font-extrabold text-on-surface">Parámetros del Modelo</h3>
            <p class="text-xs text-on-surface-variant">Ajuste los textos y valores para el análisis 2x2.</p>
        </div>
        <form method="POST" action="/views/io/arbol.php" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6 pb-6 border-b border-surface-container">
                <div class="space-y-2 col-span-1 md:col-span-3">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Pregunta del Dilema</label>
                    <input type="text" name="pregunta" value="<?php echo htmlspecialchars($pregunta); ?>" required
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Nombre Alternativa A</label>
                    <input type="text" name="alt_a" value="<?php echo htmlspecialchars($alt_a); ?>" required
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Nombre Alternativa B</label>
                    <input type="text" name="alt_b" value="<?php echo htmlspecialchars($alt_b); ?>" required
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">P(Éxito/Alta) [0-1]</label>
                    <input type="number" name="prob_alta" step="0.01" min="0" max="1" value="<?php echo $prob_alta; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Costo Alt A ($)</label>
                    <input type="number" name="costo_a" step="100" value="<?php echo $costo_a; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Costo Alt B ($)</label>
                    <input type="number" name="costo_b" step="100" value="<?php echo $costo_b; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso Alt A (Alta)</label>
                    <input type="number" name="ingreso_a_alto" step="100" value="<?php echo $ingreso_a_alto; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso Alt A (Baja)</label>
                    <input type="number" name="ingreso_a_bajo" step="100" value="<?php echo $ingreso_a_bajo; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso Alt B (Alta)</label>
                    <input type="number" name="ingreso_b_alto" step="100" value="<?php echo $ingreso_b_alto; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-bold text-on-surface-variant uppercase">Ingreso Alt B (Baja)</label>
                    <input type="number" name="ingreso_b_bajo" step="100" value="<?php echo $ingreso_b_bajo; ?>"
                        class="w-full bg-surface-container-low rounded-xl px-4 py-2 border-none focus:ring-2 focus:ring-primary text-sm"/>
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="flex items-center gap-2 px-6 py-3 bg-primary text-white rounded-xl font-bold text-sm hover:bg-primary-dim transition-colors">
                    <span class="material-symbols-outlined text-sm">save</span> Guardar y Recalcular
                </button>
            </div>
        </form>
    </div>

    <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden mt-6">
        <div class="p-6 border-b border-surface-container flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">analytics</span>
            <h3 class="text-lg font-extrabold text-on-surface">Análisis de Sensibilidad y Conclusión</h3>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">

            <div class="flex flex-col justify-center">
                <?php if ($p_eq !== null): ?>
                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 h-full flex flex-col justify-center">
                    <p class="text-sm font-bold text-amber-800 mb-2 uppercase tracking-widest">Punto de Equilibrio</p>
                    <p class="text-5xl font-black text-amber-700 font-mono my-2"><?php echo number_format($p_eq * 100, 1); ?>%</p>
                    <p class="text-sm text-amber-700/80 mt-2 leading-relaxed">
                        Si P(éxito/alta) > <strong><?php echo number_format($p_eq * 100, 1); ?>%</strong>, es matemáticamente mejor 
                        <?php echo ($prob_alta > $p_eq) ? 'mantener la decisión actual' : 'reconsiderar la alternativa'; ?>. 
                        Con la probabilidad actual (<?php echo number_format($prob_alta*100,0); ?>%), la decisión sugerida es <strong><?php echo htmlspecialchars($nombre_optima); ?></strong>.
                    </p>
                </div>
                <?php else: ?>
                <div class="bg-surface-container rounded-2xl p-6 h-full flex items-center justify-center text-center">
                    <p class="text-sm text-on-surface-variant">No hay punto de equilibrio cruzado entre estas dos alternativas.</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="flex flex-col justify-between space-y-6">
                <div class="bg-primary-container rounded-2xl p-6 flex-1 flex flex-col justify-center">
                    <p class="text-sm font-bold text-on-primary-container mb-3 uppercase tracking-widest">Decisión Recomendada</p>
                    <p class="text-base text-on-primary-container leading-relaxed">
                        Con una probabilidad configurada del <strong><?php echo number_format($prob_alta*100,0); ?>%</strong> para el mejor escenario, la alternativa óptima que maximiza el valor es
                        <strong class="text-lg bg-white/40 px-2 py-1 rounded mx-1"><?php echo htmlspecialchars($nombre_optima); ?></strong>.
                    </p>
                    <p class="text-sm text-on-primary-container/80 mt-4">
                        El Valor Monetario Esperado (VME) de esta opción es de <strong>$<?php echo number_format(max($vme_a,$vme_b),0); ?></strong>, 
                        superando a la opción contraria por una diferencia de <strong>$<?php echo number_format($diferencia,0); ?></strong>.
                    </p>
                </div>
                <div class="text-xs text-on-surface-variant bg-surface-container-lowest border border-outline-variant/20 rounded-xl p-4">
                    <p class="font-bold mb-1">Fórmula utilizada (Criterio VME):</p>
                    <p class="font-mono">VME = Σ P(estado) × Ingreso(estado) − Costo Inversión</p>
                </div>
            </div>

        </div>
    </div>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
</body>
</html>
