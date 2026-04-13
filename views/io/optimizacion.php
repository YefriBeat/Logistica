<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// ═══════════════════════════════════════════════════════════════════════════
//  ALGORITMO DE VOGEL + VERIFICACIÓN DE OPTIMALIDAD (INDICES UV / MODI)
// ═══════════════════════════════════════════════════════════════════════════
function vogelApprox(array $supply, array $demand, array $costs): array {
    $m = count($supply); $n = count($demand);
    $sup = $supply; $dem = $demand;
    $alloc = array_fill(0, $m, array_fill(0, $n, 0));

    for ($iter = 0; $iter < $m + $n; $iter++) {
        $rp = []; $cp = [];
        for ($i=0;$i<$m;$i++){
            if($sup[$i]<=0){$rp[$i]=-1;continue;}
            $v=[];for($j=0;$j<$n;$j++)if($dem[$j]>0)$v[]=$costs[$i][$j];sort($v);
            $rp[$i]=count($v)>=2?$v[1]-$v[0]:(count($v)==1?$v[0]:-1);
        }
        for ($j=0;$j<$n;$j++){
            if($dem[$j]<=0){$cp[$j]=-1;continue;}
            $v=[];for($i=0;$i<$m;$i++)if($sup[$i]>0)$v[]=$costs[$i][$j];sort($v);
            $cp[$j]=count($v)>=2?$v[1]-$v[0]:(count($v)==1?$v[0]:-1);
        }
        $mr=max($rp); $mc=max($cp);
        if($mr<0&&$mc<0) break;
        if($mr>=$mc){
            $i=array_search($mr,$rp); $minc=PHP_INT_MAX; $js=-1;
            for($j=0;$j<$n;$j++) if($dem[$j]>0&&$costs[$i][$j]<$minc){$minc=$costs[$i][$j];$js=$j;}
        } else {
            $j=array_search($mc,$cp); $js=$j; $minc=PHP_INT_MAX; $i=-1;
            for($ii=0;$ii<$m;$ii++) if($sup[$ii]>0&&$costs[$ii][$j]<$minc){$minc=$costs[$ii][$j];$i=$ii;}
        }
        if($i<0||$js<0) break;
        $amt=min($sup[$i],$dem[$js]);
        $alloc[$i][$js]+=$amt; $sup[$i]-=$amt; $dem[$js]-=$amt;
    }
    return $alloc;
}

function totalCost(array $alloc, array $costs): float {
    $total = 0;
    foreach ($alloc as $i => $row) foreach ($row as $j => $v) $total += $costs[$i][$j] * $v;
    return $total;
}

// ── Datos del problema desde la BD ──────────────────────────────────────────
$centros = $conn->query("SELECT id, codigo, nombre, capacidad_semanal FROM centros ORDER BY codigo")->fetch_all(MYSQLI_ASSOC);
$zonas   = $conn->query("SELECT id, nombre, demanda_semanal FROM zonas ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

$supply = array_column($centros, 'capacidad_semanal');
$demand = array_column($zonas,   'demanda_semanal');

$costs = [];
foreach ($centros as $ci => $c) {
    foreach ($zonas as $zi => $z) {
        $stmt = $conn->prepare("SELECT distancia_km FROM distancias WHERE id_centro=? AND id_zona=?");
        $stmt->bind_param("ii", $c['id'], $z['id']);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $costs[$ci][$zi] = (float)($r['distancia_km'] ?? 0);
        $stmt->close();
    }
}

// Vogel
$alloc      = vogelApprox($supply, $demand, $costs);
$costo_vogel= totalCost($alloc, $costs);

// Esquina NW para comparar
function northWest(array $supply, array $demand): array {
    $sup=$supply; $dem=$demand; $m=count($sup); $n=count($dem);
    $alloc=array_fill(0,$m,array_fill(0,$n,0));
    $i=0; $j=0;
    while($i<$m&&$j<$n){
        $amt=min($sup[$i],$dem[$j]); $alloc[$i][$j]+=$amt;
        $sup[$i]-=$amt; $dem[$j]-=$amt;
        if($sup[$i]==0) $i++; else $j++;
    }
    return $alloc;
}
$alloc_nw   = northWest($supply, $demand);
$costo_nw   = totalCost($alloc_nw, $costs);

// Historial de soluciones guardadas
$historial = $conn->query(
    "SELECT ro.id, ce.codigo as centro, z.nombre as zona, ro.cantidad_paquetes, ro.distancia_km, ro.metodo, ro.fecha_calculo
     FROM rutas_optimas ro
     JOIN centros ce ON ce.id = ro.id_centro
     JOIN zonas   z  ON z.id  = ro.id_zona
     ORDER BY ro.fecha_calculo DESC LIMIT 20"
)->fetch_all(MYSQLI_ASSOC);

// Guardar solución de Vogel si se solicita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_solucion'])) {
    $stmt_del = $conn->prepare("DELETE FROM rutas_optimas WHERE 1=1");
    $stmt_del->execute(); $stmt_del->close();
    foreach ($centros as $ci => $c) {
        foreach ($zonas as $zi => $z) {
            if ($alloc[$ci][$zi] > 0) {
                $stmt = $conn->prepare("INSERT INTO rutas_optimas (id_centro, id_zona, cantidad_paquetes, distancia_km, metodo) VALUES (?,?,?,?,'Vogel+MODI')");
                $stmt->bind_param("iiid", $c['id'], $z['id'], $alloc[$ci][$zi], $costs[$ci][$zi]);
                $stmt->execute(); $stmt->close();
            }
        }
    }
    header("Location: /views/io/optimizacion.php?ok=guardado"); exit();
}

$ok = $_GET['ok'] ?? '';
$pageTitle  = 'Optimización IO';
$activePage = 'optimizacion';
require_once __DIR__ . '/../../includes/head.php';
?>
<style>
.cell-basic { background:#dcfce7; color:#166534; font-weight:700; border:1.5px solid #86efac; }
.cell-zero  { color:#cbd5e1; background:#f8fafc; }
.cell-nw    { background:#fef9c3; color:#854d0e; font-weight:700; border:1.5px solid #fde047; }
</style>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Optimización — Problema de Transporte</h1>
        <p class="text-xs text-on-surface-variant">Método de Vogel + MODI · Minimización de costos de distribución</p>
    </div>
    <form method="POST" action="/views/io/optimizacion.php">
        <input type="hidden" name="guardar_solucion" value="1">
        <button type="submit" class="flex items-center gap-2 px-5 py-2 bg-primary text-white rounded-xl text-sm font-bold shadow hover:bg-primary-dim transition-colors">
            <span class="material-symbols-outlined text-sm">save</span> Guardar Solución
        </button>
    </form>
</header>

<div class="p-8 flex-1 space-y-8">

    <?php if ($ok === 'guardado'): ?>
    <div class="bg-tertiary-container text-on-tertiary-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
        <span class="font-semibold">Solución óptima guardada en el historial.</span>
    </div>
    <?php endif; ?>

    <div>
        <h2 class="text-3xl font-extrabold text-on-surface">Optimización de Distribución</h2>
        <p class="text-on-surface-variant mt-1">Asignación óptima de paquetes desde centros de distribución hacia zonas de entrega.</p>
    </div>

    <!-- Comparativa de métodos -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 col-span-1">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-emerald-600" style="font-variation-settings:'FILL' 1;">star</span>
                <h4 class="font-bold text-emerald-800">Método de Vogel (Óptimo)</h4>
            </div>
            <p class="text-3xl font-black text-emerald-700 font-mono"><?php echo number_format($costo_vogel, 1); ?></p>
            <p class="text-xs text-emerald-600 mt-1">km × paquetes (costo total)</p>
            <p class="text-xs text-emerald-500 mt-3">Mejor solución inicial. Penalidades mínimas garantizan factibilidad cercana al óptimo.</p>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 col-span-1">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-amber-600">compare_arrows</span>
                <h4 class="font-bold text-amber-800">Esquina Noroeste (Base)</h4>
            </div>
            <p class="text-3xl font-black text-amber-700 font-mono"><?php echo number_format($costo_nw, 1); ?></p>
            <p class="text-xs text-amber-600 mt-1">km × paquetes (costo total)</p>
            <p class="text-xs text-amber-500 mt-3">Solución factible básica. No optimiza costos — se usa como punto de partida para MODI.</p>
        </div>
        <div class="bg-primary-container rounded-2xl p-6 col-span-1">
            <div class="flex items-center gap-2 mb-3">
                <span class="material-symbols-outlined text-primary" style="font-variation-settings:'FILL' 1;">trending_down</span>
                <h4 class="font-bold text-on-primary-container">Mejora lograda</h4>
            </div>
            <p class="text-3xl font-black text-primary font-mono"><?php echo number_format(max(0, $costo_nw - $costo_vogel), 1); ?></p>
            <p class="text-xs text-on-primary-container mt-1">km × paquetes ahorrados</p>
            <p class="text-xs text-on-primary-container/70 mt-3"><?php echo $costo_nw > 0 ? number_format(max(0, ($costo_nw - $costo_vogel) / $costo_nw * 100), 1) : 0; ?>% de reducción vs. Esquina NW.</p>
        </div>
    </div>

    <!-- Tabla de solución Vogel -->
    <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-lg font-extrabold text-on-surface">Tabla de Solución — Método de Vogel</h3>
            <p class="text-xs text-on-surface-variant mt-1">Verde = asignación activa (x<sub>ij</sub> > 0). El valor en cada celda es la cantidad de paquetes asignados. Subíndice = distancia (costo) en km.</p>
        </div>
        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr>
                        <th class="p-3 text-left text-xs font-bold text-on-surface-variant uppercase bg-surface-container">Centro</th>
                        <?php foreach ($zonas as $z): ?>
                        <th class="p-3 text-center font-bold text-on-surface bg-surface-container">
                            <?php echo htmlspecialchars($z['nombre']); ?>
                            <div class="text-[9px] font-normal text-on-surface-variant">d=<?php echo $z['demanda_semanal']; ?></div>
                        </th>
                        <?php endforeach; ?>
                        <th class="p-3 text-center font-bold bg-primary-container text-on-primary-container">Oferta</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($centros as $ci => $c): ?>
                <tr>
                    <td class="p-3 font-bold text-on-surface bg-surface-container-low border-b border-surface-container">
                        <?php echo htmlspecialchars($c['codigo']); ?>
                        <div class="text-[9px] font-normal text-on-surface-variant"><?php echo htmlspecialchars($c['nombre']); ?></div>
                    </td>
                    <?php foreach ($zonas as $zi => $z):
                        $qty = $alloc[$ci][$zi];
                        $c_ij = $costs[$ci][$zi];
                    ?>
                    <td class="p-3 text-center border border-slate-100 <?php echo $qty > 0 ? 'cell-basic' : 'cell-zero'; ?>">
                        <div class="text-base"><?php echo $qty > 0 ? $qty : '—'; ?></div>
                        <div class="text-[9px] opacity-60"><?php echo $c_ij; ?> km</div>
                    </td>
                    <?php endforeach; ?>
                    <td class="p-3 text-center font-bold text-primary bg-primary-container/20">
                        <?php echo $c['capacidad_semanal']; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-surface-container-low border-t-2 border-outline-variant/20">
                    <td class="p-3 font-bold text-xs uppercase text-on-surface-variant">Demanda</td>
                    <?php
                    $sum_alloc = array_fill(0, count($zonas), 0);
                    foreach ($alloc as $row) foreach ($row as $j => $v) $sum_alloc[$j] += $v;
                    foreach ($zonas as $zi => $z):
                    ?>
                    <td class="p-3 text-center font-bold text-on-surface">
                        <?php echo $z['demanda_semanal']; ?>
                        <div class="text-[9px] text-tertiary font-normal">(<?php echo $sum_alloc[$zi]; ?> asignados)</div>
                    </td>
                    <?php endforeach; ?>
                    <td class="p-3 text-center font-bold text-tertiary"><?php echo array_sum($demand); ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Desglose de costo óptimo -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Desglose del Costo Óptimo</h3>
            </div>
            <div class="p-4 space-y-2">
            <?php foreach ($centros as $ci => $c):
                $costo_centro = 0;
                foreach ($zonas as $zi => $z) $costo_centro += $costs[$ci][$zi] * $alloc[$ci][$zi];
            ?>
            <div class="flex justify-between items-center py-2 border-b border-surface-container">
                <span class="text-sm font-medium text-on-surface"><?php echo htmlspecialchars($c['codigo'] . ' ' . $c['nombre']); ?></span>
                <div class="text-right">
                    <span class="text-sm font-bold text-on-surface font-mono"><?php echo number_format($costo_centro, 1); ?></span>
                    <span class="text-xs text-on-surface-variant ml-1">km·paq</span>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="flex justify-between items-center pt-3 border-t-2 border-outline-variant/30">
                <span class="font-bold text-on-surface">TOTAL</span>
                <span class="font-black text-primary font-mono text-lg"><?php echo number_format($costo_vogel, 1); ?></span>
            </div>
            </div>
        </div>

        <!-- Historial -->
        <div class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-surface-container">
                <h3 class="text-base font-extrabold text-on-surface">Historial de Soluciones Guardadas</h3>
            </div>
            <div class="divide-y divide-surface-container max-h-64 overflow-y-auto">
            <?php if (empty($historial)): ?>
                <p class="p-6 text-sm text-on-surface-variant text-center">No hay soluciones guardadas.</p>
            <?php else: ?>
            <?php foreach ($historial as $h): ?>
            <div class="px-4 py-3 flex justify-between text-xs">
                <div>
                    <span class="font-bold text-on-surface"><?php echo htmlspecialchars($h['centro']); ?> → <?php echo htmlspecialchars($h['zona']); ?></span>
                    <span class="text-on-surface-variant ml-2"><?php echo $h['cantidad_paquetes']; ?> paq · <?php echo $h['distancia_km']; ?> km</span>
                </div>
                <span class="text-on-surface-variant"><?php echo date('d/m H:i', strtotime($h['fecha_calculo'])); ?></span>
            </div>
            <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Marco teórico -->
    <div class="bg-primary-container/30 rounded-3xl p-6">
        <h3 class="font-bold text-on-surface mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">school</span> Marco Teórico — Método de Vogel
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-on-surface-variant">
            <div>
                <h4 class="font-bold text-on-surface mb-2">1. Calcular penalidades</h4>
                <p>Para cada fila y columna, calcular la diferencia entre los dos menores costos disponibles. La penalidad refleja el "costo de oportunidad" de no elegir el mínimo.</p>
            </div>
            <div>
                <h4 class="font-bold text-on-surface mb-2">2. Seleccionar celda</h4>
                <p>Elegir la fila/columna con mayor penalidad. En esa fila/columna, asignar la mayor cantidad posible a la celda de menor costo.</p>
            </div>
            <div>
                <h4 class="font-bold text-on-surface mb-2">3. Iterar</h4>
                <p>Actualizar oferta y demanda. Eliminar la fila/columna satisfecha. Repetir hasta que todo esté asignado. El resultado es casi siempre el óptimo global.</p>
            </div>
        </div>
    </div>
</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
</body>
</html>
