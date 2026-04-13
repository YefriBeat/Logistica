<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ── POST: asignar camión ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar_camion'])) {
    csrf_verify();
    $id_camion = trim($_POST['camion'] ?? '');
    $id_ruta   = (int)($_POST['id_ruta'] ?? 0);
    if ($id_camion && $id_ruta > 0) {
        $stmt_r = $conn->prepare("SELECT nombre FROM rutas WHERE id = ?");
        $stmt_r->bind_param("i", $id_ruta);
        $stmt_r->execute();
        $ruta_info = $stmt_r->get_result()->fetch_assoc();
        $stmt_r->close();
        if ($ruta_info) {
            $stmt = $conn->prepare("UPDATE camiones SET id_ruta=?, ruta_asignada=?, estado='En Ruta' WHERE id_camion=?");
            $stmt->bind_param("iss", $id_ruta, $ruta_info['nombre'], $id_camion);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: /views/rutas/index.php?ok=asignado"); exit();
}

// ── POST: liberar camión ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['liberar_camion'])) {
    csrf_verify();
    $id_camion = trim($_POST['camion'] ?? '');
    if ($id_camion) {
        $stmt = $conn->prepare("UPDATE camiones SET id_ruta=NULL, ruta_asignada='Sin Asignar', estado='En Espera' WHERE id_camion=?");
        $stmt->bind_param("s", $id_camion);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: /views/rutas/index.php?ok=liberado"); exit();
}

// ══════════════════════════════════════════════════════════════════════════════
//  ALGORITMO DE VOGEL — Problema de Transporte
// ══════════════════════════════════════════════════════════════════════════════
function vogelApproximation(array $supply, array $demand, array $costs): array {
    $m = count($supply); $n = count($demand);
    $sup = $supply; $dem = $demand;
    $alloc = array_fill(0, $m, array_fill(0, $n, 0));
    for ($iter = 0; $iter < $m + $n - 1; $iter++) {
        $row_pen = [];
        for ($i = 0; $i < $m; $i++) {
            if ($sup[$i] <= 0) { $row_pen[$i] = -1; continue; }
            $vals = [];
            for ($j = 0; $j < $n; $j++) if ($dem[$j] > 0) $vals[] = $costs[$i][$j];
            sort($vals);
            $row_pen[$i] = count($vals) >= 2 ? $vals[1] - $vals[0] : (count($vals) == 1 ? $vals[0] : -1);
        }
        $col_pen = [];
        for ($j = 0; $j < $n; $j++) {
            if ($dem[$j] <= 0) { $col_pen[$j] = -1; continue; }
            $vals = [];
            for ($i = 0; $i < $m; $i++) if ($sup[$i] > 0) $vals[] = $costs[$i][$j];
            sort($vals);
            $col_pen[$j] = count($vals) >= 2 ? $vals[1] - $vals[0] : (count($vals) == 1 ? $vals[0] : -1);
        }
        $max_row = max($row_pen); $max_col = max($col_pen);
        if ($max_row < 0 && $max_col < 0) break;
        if ($max_row >= $max_col) {
            $i = array_search($max_row, $row_pen); $min_c = PHP_INT_MAX; $j_sel = -1;
            for ($j = 0; $j < $n; $j++) if ($dem[$j] > 0 && $costs[$i][$j] < $min_c) { $min_c = $costs[$i][$j]; $j_sel = $j; }
        } else {
            $j = array_search($max_col, $col_pen); $j_sel = $j; $min_c = PHP_INT_MAX; $i = -1;
            for ($ii = 0; $ii < $m; $ii++) if ($sup[$ii] > 0 && $costs[$ii][$j] < $min_c) { $min_c = $costs[$ii][$j]; $i = $ii; }
        }
        if ($i < 0 || $j_sel < 0) break;
        $amount = min($sup[$i], $dem[$j_sel]);
        $alloc[$i][$j_sel] += $amount; $sup[$i] -= $amount; $dem[$j_sel] -= $amount;
    }
    return $alloc;
}

// ── Datos del problema ────────────────────────────────────────────────────────
$centros = $conn->query("SELECT id, codigo, nombre, capacidad_semanal FROM centros ORDER BY codigo")->fetch_all(MYSQLI_ASSOC);
$zonas   = $conn->query("SELECT id, nombre, demanda_semanal FROM zonas ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$supply  = array_column($centros, 'capacidad_semanal');
$demand  = array_column($zonas,   'demanda_semanal');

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

$alloc = vogelApproximation($supply, $demand, $costs);
$total_cost = 0;
foreach ($centros as $ci => $c) foreach ($zonas as $zi => $z) $total_cost += $costs[$ci][$zi] * $alloc[$ci][$zi];

// ── Rutas con paquetes activos ────────────────────────────────────────────────
$rutas_raw = $conn->query(
    "SELECT r.id, r.nombre, r.distancia_km, r.estado,
            c.codigo as centro_codigo, c.id as centro_id, c.nombre as centro_nombre,
            z.nombre as zona_nombre, z.id as zona_id, z.demanda_semanal,
            COALESCE(SUM(p.cantidad),0) as paquetes_activos
     FROM rutas r
     JOIN centros c ON c.id = r.id_centro
     JOIN zonas   z ON z.id = r.id_zona
     LEFT JOIN paquetes p ON p.zona=z.nombre AND p.id_centro=c.id AND p.estado IN ('En Almacén','En Ruta')
     GROUP BY r.id,r.nombre,r.distancia_km,r.estado,c.codigo,c.id,c.nombre,z.nombre,z.id,z.demanda_semanal
     ORDER BY c.codigo, z.nombre"
)->fetch_all(MYSQLI_ASSOC);

// ── Camiones ──────────────────────────────────────────────────────────────────
$camiones = $conn->query(
    "SELECT ca.id_camion, ca.capacidad, ca.estado, ca.ruta_asignada, ca.id_ruta,
            ce.codigo as centro_codigo, ce.nombre as centro_nombre
     FROM camiones ca
     LEFT JOIN centros ce ON ce.id = ca.id_centro
     ORDER BY ce.codigo, ca.id_camion"
)->fetch_all(MYSQLI_ASSOC);

// Índices auxiliares
$cam_por_ruta = [];
foreach ($camiones as $cam) {
    if ($cam['id_ruta']) $cam_por_ruta[(int)$cam['id_ruta']][] = $cam;
}

$ruta_lookup = [];
foreach ($rutas_raw as $r) $ruta_lookup[$r['centro_codigo']][$r['zona_nombre']] = $r;

// Rutas por centro (para el selector JS), con alloc y ordenadas: óptimas primero
$rutas_js = [];
foreach ($rutas_raw as $r) {
    if ($r['estado'] !== 'Activa') continue;
    $ci = array_search($r['centro_codigo'], array_column($centros, 'codigo'));
    $zi = array_search($r['zona_nombre'],   array_column($zonas,   'nombre'));
    $alloc_qty = ($ci !== false && $zi !== false) ? $alloc[$ci][$zi] : 0;
    $rutas_js[] = [
        'id'      => (int)$r['id'],
        'centro'  => $r['centro_codigo'],
        'zona'    => $r['zona_nombre'],
        'dist'    => (float)$r['distancia_km'],
        'alloc'   => $alloc_qty,
        'optima'  => $alloc_qty > 0,
        'paquetes' => (int)$r['paquetes_activos'],
        'label'   => ($alloc_qty > 0 ? '★ ' : '') . $r['centro_codigo'] . ' → ' . $r['zona_nombre'] . ' · ' . number_format($r['distancia_km'],1) . ' km'
                   . ((int)$r['paquetes_activos'] > 0 ? ' · ' . (int)$r['paquetes_activos'] . ' paq' : ' · sin paquetes'),
    ];
}
usort($rutas_js, fn($a,$b) => $b['alloc'] <=> $a['alloc'] ?: $a['dist'] <=> $b['dist']);

// Estadísticas
$n_libres = count(array_filter($camiones, fn($c) => $c['estado'] === 'En Espera'));
$n_ruta   = count(array_filter($camiones, fn($c) => $c['estado'] === 'En Ruta'));

// Tipo de camión
function tipoCamion(int $cap): string {
    if ($cap <= 40) return 'Mediano';
    if ($cap <= 50) return 'Grande';
    return 'Extra Grande';
}

$ok = $_GET['ok'] ?? '';
$pageTitle  = 'Asignación de Rutas';
$activePage = 'rutas';
require_once __DIR__ . '/../../includes/head.php';
?>
<style>
/* Tabla Vogel */
.cell-optimal { background: #dcfce7; color: #166534; font-weight: 700; }
.cell-zero    { color: #94a3b8; }
/* Animación camión */
@keyframes truck-move { 0%,100%{transform:translateX(0)} 50%{transform:translateX(4px)} }
.truck-anim { animation: truck-move 1.5s ease-in-out infinite; }
/* Truck card seleccionado */
.truck-card-selected {
    ring: 2px; outline: 3px solid #446180; background: #d0e4ff !important;
}
/* Route map hover */
.route-row:hover { background: rgba(68,97,128,0.06); }
/* SVG transition */
.route-path { transition: stroke-width 0.2s, opacity 0.2s; }
</style>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">

<!-- ── Header ─────────────────────────────────────────────────────────────── -->
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Asignación de Rutas</h1>
        <p class="text-xs text-on-surface-variant">Distribución óptima · <?php echo $n_libres; ?> camiones disponibles · <?php echo $n_ruta; ?> en ruta</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="flex items-center gap-2 px-4 py-2 bg-emerald-50 border border-emerald-200 rounded-xl">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="text-sm font-bold text-emerald-700"><?php echo $n_libres; ?> disponibles</span>
        </div>
        <div class="flex items-center gap-2 px-4 py-2 bg-tertiary-container rounded-xl">
            <span class="material-symbols-outlined text-tertiary text-sm" style="font-variation-settings:'FILL' 1;">local_shipping</span>
            <span class="text-sm font-bold text-on-tertiary-container"><?php echo $n_ruta; ?> en ruta</span>
        </div>
        <div class="flex items-center gap-2 px-4 py-2 bg-primary-container rounded-xl">
            <span class="material-symbols-outlined text-primary text-sm">straighten</span>
            <span class="text-sm font-bold text-on-primary-container"><?php echo number_format($total_cost,1); ?> km·paq</span>
        </div>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

<!-- Toast -->
<?php if ($ok === 'asignado'): ?>
<div class="bg-tertiary-container text-on-tertiary-container rounded-xl px-6 py-4 flex items-center gap-3">
    <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
    <span class="font-semibold">Camión asignado a la ruta exitosamente.</span>
</div>
<?php elseif ($ok === 'liberado'): ?>
<div class="bg-surface-container text-on-surface rounded-xl px-6 py-4 flex items-center gap-3">
    <span class="material-symbols-outlined">info</span>
    <span class="font-semibold">Camión liberado y disponible para nueva asignación.</span>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 1: Solución Óptima + KPIs                                        -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div class="grid grid-cols-12 gap-6">

    <!-- Tabla de asignación -->
    <div class="col-span-12 lg:col-span-8 bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container flex items-center gap-3">
            <span class="material-symbols-outlined text-primary" style="font-variation-settings:'FILL' 1;">grid_view</span>
            <div>
                <h3 class="text-lg font-extrabold text-on-surface">Solución Óptima de Distribución</h3>
                <p class="text-xs text-on-surface-variant mt-0.5">Asignación de paquetes por centro y zona · Celdas verdes = rutas activas</p>
            </div>
        </div>
        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr>
                        <th class="p-3 text-left text-on-surface-variant text-xs font-bold uppercase tracking-wide">Centro \ Zona</th>
                        <?php foreach ($zonas as $z): ?>
                        <th class="p-3 text-center font-bold text-on-surface">
                            <?php echo htmlspecialchars($z['nombre']); ?>
                            <div class="text-[9px] text-on-surface-variant font-normal">dem. <?php echo $z['demanda_semanal']; ?></div>
                        </th>
                        <?php endforeach; ?>
                        <th class="p-3 text-center font-bold text-on-surface-variant text-xs">Oferta</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($centros as $ci => $c):
                    $cfg_colors = ['C1'=>'text-blue-700','C2'=>'text-emerald-700','C3'=>'text-amber-700'];
                ?>
                <tr class="border-t border-surface-container">
                    <td class="p-3 font-bold <?php echo $cfg_colors[$c['codigo']] ?? 'text-on-surface'; ?>">
                        <?php echo htmlspecialchars($c['codigo']); ?>
                        <div class="text-[9px] text-on-surface-variant font-normal"><?php echo htmlspecialchars($c['nombre']); ?></div>
                    </td>
                    <?php foreach ($zonas as $zi => $z):
                        $qty  = $alloc[$ci][$zi];
                        $dist = $costs[$ci][$zi];
                        $ruta = $ruta_lookup[$c['codigo']][$z['nombre']] ?? null;
                        $trucks_here = $ruta ? ($cam_por_ruta[$ruta['id']] ?? []) : [];
                    ?>
                    <td class="p-2 text-center border border-surface-container/60 <?php echo $qty > 0 ? 'cell-optimal' : 'cell-zero'; ?>" style="min-width:72px">
                        <div class="text-base font-bold"><?php echo $qty > 0 ? $qty : '—'; ?></div>
                        <div class="text-[9px] opacity-50"><?php echo $dist; ?> km</div>
                        <?php if (!empty($trucks_here)): ?>
                        <div class="flex flex-wrap justify-center gap-0.5 mt-1">
                            <?php foreach ($trucks_here as $tc): ?>
                            <span class="text-[8px] bg-primary text-white font-bold px-1 rounded"><?php echo htmlspecialchars($tc['id_camion']); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                    <td class="p-3 text-center font-bold text-primary bg-primary-container/20 text-sm"><?php echo $c['capacidad_semanal']; ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="border-t-2 border-outline-variant/30 bg-surface-container-low">
                    <td class="p-3 font-bold text-on-surface-variant text-xs uppercase tracking-wide">Demanda</td>
                    <?php foreach ($zonas as $zi => $z): ?>
                    <td class="p-3 text-center font-bold text-on-surface"><?php echo $z['demanda_semanal']; ?></td>
                    <?php endforeach; ?>
                    <td class="p-3 text-center font-bold text-tertiary"><?php echo array_sum($demand); ?></td>
                </tr>
                </tbody>
            </table>
            <div class="flex items-center gap-4 mt-4 text-xs text-on-surface-variant">
                <span class="flex items-center gap-1.5"><span class="inline-block w-3 h-3 bg-green-200 border border-green-500 rounded-sm"></span> Ruta con asignación activa</span>
                <span class="flex items-center gap-1.5"><span class="inline-block px-1.5 py-0.5 bg-primary text-white text-[8px] font-bold rounded">Tx</span> Camión asignado</span>
                <span class="ml-auto font-bold text-on-surface">Costo total: <?php echo number_format($total_cost,1); ?> km × paquetes</span>
            </div>
        </div>
    </div>

    <!-- KPI panel lateral -->
    <div class="col-span-12 lg:col-span-4 space-y-4">
        <?php
        $centro_cfg = [
            'C1' => ['light'=>'bg-blue-50',   'border'=>'border-blue-200',   'text'=>'text-blue-700',   'bar'=>'bg-blue-500'],
            'C2' => ['light'=>'bg-emerald-50', 'border'=>'border-emerald-200','text'=>'text-emerald-700','bar'=>'bg-emerald-500'],
            'C3' => ['light'=>'bg-amber-50',   'border'=>'border-amber-200',  'text'=>'text-amber-700',  'bar'=>'bg-amber-500'],
        ];
        foreach ($centros as $ci => $c):
            $cfg = $centro_cfg[$c['codigo']] ?? ['light'=>'bg-surface-container','border'=>'border-outline-variant','text'=>'text-on-surface','bar'=>'bg-primary'];
            $usado = array_sum($alloc[$ci]);
            $pct   = $c['capacidad_semanal'] > 0 ? round($usado / $c['capacidad_semanal'] * 100) : 0;
            // Camiones de este centro
            $cams_centro = array_filter($camiones, fn($x) => $x['centro_codigo'] === $c['codigo']);
        ?>
        <div class="<?php echo $cfg['light']; ?> <?php echo $cfg['border']; ?> border rounded-2xl p-4">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm <?php echo $cfg['text']; ?>" style="font-variation-settings:'FILL' 1;">warehouse</span>
                    <span class="font-bold <?php echo $cfg['text']; ?>"><?php echo htmlspecialchars($c['codigo']); ?> — <?php echo htmlspecialchars($c['nombre']); ?></span>
                </div>
                <span class="text-xs font-mono font-bold <?php echo $cfg['text']; ?>"><?php echo $usado; ?>/<?php echo $c['capacidad_semanal']; ?></span>
            </div>
            <div class="w-full bg-white/60 rounded-full h-2 mb-2">
                <div class="h-2 rounded-full <?php echo $cfg['bar']; ?>" style="width:<?php echo $pct; ?>%"></div>
            </div>
            <div class="flex gap-1 flex-wrap">
                <?php foreach ($cams_centro as $tc):
                    $dot = $tc['estado'] === 'En Ruta' ? 'bg-tertiary' : ($tc['estado'] === 'En Espera' ? 'bg-emerald-400' : 'bg-error');
                ?>
                <span class="flex items-center gap-1 text-[10px] bg-white/80 border px-2 py-0.5 rounded-full font-bold <?php echo $cfg['text']; ?> <?php echo $cfg['border']; ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?php echo $dot; ?>"></span>
                    <?php echo htmlspecialchars($tc['id_camion']); ?>
                </span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-2xl p-4 text-center shadow-sm">
            <p class="text-xs text-on-surface-variant uppercase tracking-widest font-bold mb-1">Costo óptimo total</p>
            <p class="text-3xl font-black text-primary font-mono"><?php echo number_format($total_cost,1); ?></p>
            <p class="text-xs text-on-surface-variant">km × paquetes/semana</p>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 2: Red Visual de Distribución                                     -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<section class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-surface-container flex items-center gap-3">
        <span class="material-symbols-outlined text-primary" style="font-variation-settings:'FILL' 1;">hub</span>
        <div>
            <h3 class="text-lg font-extrabold text-on-surface">Red Visual de Distribución</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">
                Rutas activas coloreadas por centro de distribución. Las inactivas se muestran atenuadas.
            </p>
        </div>
    </div>

    <!-- SVG Network Diagram -->
    <div class="px-6 pb-6 relative">
    <svg viewBox="0 0 960 390" xmlns="http://www.w3.org/2000/svg"
         style="width:100%;height:auto;max-height:450px;display:block;border-radius:16px">
        <defs>
            <linearGradient id="bg-g" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#1e2540"/>
                <stop offset="100%" stop-color="#131720"/>
            </linearGradient>
            <pattern id="dots" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="2" cy="2" r="1" fill="#ffffff" opacity="0.05"/>
            </pattern>
        </defs>

        <rect width="960" height="390" fill="url(#bg-g)" rx="16"/>
        <rect width="960" height="390" fill="url(#dots)" rx="16"/>

        <?php
        $lx = 100; $rx = 860;
        $cR = 28;  // center node radius
        $zR = 22;  // zone node radius
        $centerY = [62, 192, 322];          // C1, C2, C3
        $zoneY   = [50, 122, 195, 268, 340]; // Z1-Z5

        $centro_colors = ['C1'=>'#4d88d9', 'C2'=>'#25a87a', 'C3'=>'#d4962a'];
        $zona_colors   = ['Z1'=>'#7060e8', 'Z2'=>'#a050cc', 'Z3'=>'#d04888', 'Z4'=>'#20a095', 'Z5'=>'#d07228'];
        $centro_labels = ['C1'=>'Norte', 'C2'=>'Centro', 'C3'=>'Sur'];

        // ── Column labels at top ───────────────────────────────────────────────
        echo "<text x='{$lx}' y='18' text-anchor='middle' font-size='8' font-weight='700' fill='rgba(255,255,255,0.3)' letter-spacing='0.8'>CENTROS</text>\n";
        echo "<text x='{$rx}' y='18' text-anchor='middle' font-size='8' font-weight='700' fill='rgba(255,255,255,0.3)' letter-spacing='0.8'>ZONAS DE ENTREGA</text>\n";

        // ── Active routes only — straight lines colored by source center ───────
        foreach ($centros as $ci => $c) {
            $ccode = $c['codigo'];
            $hx = $centro_colors[$ccode] ?? '#4d88d9';
            foreach ($zonas as $zi => $z) {
                $qty = $alloc[$ci][$zi];
                if ($qty <= 0) continue;
                $y1 = $centerY[$ci]; $y2 = $zoneY[$zi];
                // Exact edge-to-edge endpoints
                $dx = (float)($rx - $lx); $dy = (float)($y2 - $y1);
                $dist = sqrt($dx*$dx + $dy*$dy);
                $ux = $dx/$dist; $uy = $dy/$dist;
                $x1e = round($lx + $cR * $ux, 1); $y1e = round($y1 + $cR * $uy, 1);
                $x2e = round($rx - $zR * $ux, 1); $y2e = round($y2 - $zR * $uy, 1);
                $sw = min(3.5, 1.8 + $qty / 55);
                echo "<line x1='{$x1e}' y1='{$y1e}' x2='{$x2e}' y2='{$y2e}'
                      stroke='{$hx}' stroke-width='{$sw}' opacity='0.65' stroke-linecap='round'>
                          <title>" . htmlspecialchars($c['codigo'] . ' → ' . $z['nombre'] . ': ' . $qty . ' paq · ' . $costs[$ci][$zi] . ' km') . "</title>
                      </line>\n";
                // Quantity pill at midpoint
                $mx = round(($lx + $rx) / 2);
                $my = round(($y1 + $y2) / 2);
                echo "<rect x='" . ($mx-16) . "' y='" . ($my-8) . "' width='32' height='16' rx='8' fill='{$hx}' opacity='0.85'/>\n";
                echo "<text x='{$mx}' y='" . ($my+4) . "' text-anchor='middle' font-size='9' font-weight='700' fill='rgba(0,0,0,0.85)'>{$qty}paq</text>\n";
            }
        }

        // ── Trucks on their routes ─────────────────────────────────────────────
        foreach ($centros as $ci => $c) {
            $ccode  = $c['codigo'];
            $tcolor = $centro_colors[$ccode] ?? '#4d88d9';
            foreach ($zonas as $zi => $z) {
                $ruta = $ruta_lookup[$c['codigo']][$z['nombre']] ?? null;
                if (!$ruta) continue;
                $trucks_here = $cam_por_ruta[(int)$ruta['id']] ?? [];
                if (empty($trucks_here)) continue;
                $y1 = $centerY[$ci]; $y2 = $zoneY[$zi];
                foreach ($trucks_here as $ti => $truck) {
                    $t  = 0.28 + $ti * 0.15;
                    $tx = round($lx + $t * ($rx - $lx));
                    $ty = round($y1  + $t * ($y2  - $y1));
                    echo "<g>";
                    echo "<ellipse cx='{$tx}' cy='" . ($ty+13) . "' rx='14' ry='3' fill='rgba(0,0,0,0.3)'/>";
                    echo "<rect x='" . ($tx-13) . "' y='" . ($ty-9) . "' width='26' height='14' rx='4' fill='{$tcolor}'/>";
                    echo "<rect x='" . ($tx+5)  . "' y='" . ($ty-13) . "' width='11' height='11' rx='3' fill='{$tcolor}' opacity='0.85'/>";
                    echo "<rect x='" . ($tx+7)  . "' y='" . ($ty-11) . "' width='7' height='5' rx='1' fill='rgba(255,255,255,0.25)'/>";
                    echo "<circle cx='" . ($tx-6) . "' cy='" . ($ty+7) . "' r='3.5' fill='#0f172a'/>";
                    echo "<circle cx='" . ($tx+7) . "' cy='" . ($ty+7) . "' r='3.5' fill='#0f172a'/>";
                    echo "<text x='{$tx}' y='" . ($ty+1) . "' text-anchor='middle' font-size='7' font-weight='800' fill='rgba(0,0,0,0.85)'>" . htmlspecialchars($truck['id_camion']) . "</text>";
                    echo "<title>" . htmlspecialchars($truck['id_camion'] . ' · ' . tipoCamion((int)$truck['capacidad']) . ' · En Ruta') . "</title>";
                    echo "</g>\n";
                }
            }
        }

        // ── Center nodes ──────────────────────────────────────────────────────
        foreach ($centros as $ci => $c) {
            $y     = $centerY[$ci];
            $ccode = $c['codigo'];
            $hx    = $centro_colors[$ccode] ?? '#4d88d9';
            // Soft outer ring (subtle, no glow blur)
            echo "<circle cx='{$lx}' cy='{$y}' r='" . ($cR+8) . "' fill='{$hx}' opacity='0.12'/>\n";
            // Main node — solid fill, white highlight arc
            echo "<circle cx='{$lx}' cy='{$y}' r='{$cR}' fill='{$hx}'/>\n";
            echo "<circle cx='" . ($lx-7) . "' cy='" . ($y-9) . "' r='6' fill='rgba(255,255,255,0.18)'/>\n";
            echo "<circle cx='{$lx}' cy='{$y}' r='{$cR}' fill='none' stroke='rgba(255,255,255,0.22)' stroke-width='1.5'/>\n";
            echo "<text x='{$lx}' y='" . ($y-3) . "' text-anchor='middle' font-size='12' font-weight='800' fill='rgba(255,255,255,0.95)'>{$ccode}</text>\n";
            echo "<text x='{$lx}' y='" . ($y+10) . "' text-anchor='middle' font-size='7.5' fill='rgba(255,255,255,0.6)'>" . htmlspecialchars($centro_labels[$ccode] ?? '') . "</text>\n";
            // Capacity text below node (no badge box)
            echo "<text x='{$lx}' y='" . ($y+$cR+14) . "' text-anchor='middle' font-size='8' font-weight='600' fill='{$hx}' opacity='0.75'>" . $c['capacidad_semanal'] . " paq</text>\n";
        }

        // ── Zone nodes ────────────────────────────────────────────────────────
        foreach ($zonas as $zi => $z) {
            $y  = $zoneY[$zi];
            $hx = $zona_colors[$z['nombre']] ?? '#64748b';
            $ocupado = 0;
            foreach ($rutas_raw as $rr) {
                if ($rr['zona_nombre'] === $z['nombre']) $ocupado += (int)$rr['paquetes_activos'];
            }
            // Soft outer ring
            echo "<circle cx='{$rx}' cy='{$y}' r='" . ($zR+7) . "' fill='{$hx}' opacity='0.11'/>\n";
            // Main node
            echo "<circle cx='{$rx}' cy='{$y}' r='{$zR}' fill='{$hx}'/>\n";
            echo "<circle cx='" . ($rx-5) . "' cy='" . ($y-7) . "' r='4.5' fill='rgba(255,255,255,0.18)'/>\n";
            echo "<circle cx='{$rx}' cy='{$y}' r='{$zR}' fill='none' stroke='rgba(255,255,255,0.2)' stroke-width='1.5'/>\n";
            echo "<text x='{$rx}' y='" . ($y+5) . "' text-anchor='middle' font-size='11' font-weight='800' fill='rgba(255,255,255,0.95)'>" . htmlspecialchars($z['nombre']) . "</text>\n";
            // Demand text below node
            echo "<text x='{$rx}' y='" . ($y+$zR+13) . "' text-anchor='middle' font-size='8' font-weight='600' fill='{$hx}' opacity='0.75'>{$ocupado}/{$z['demanda_semanal']}</text>\n";
        }
        ?>
    </svg>
    </div>

    <!-- Leyenda de colores de centros y zonas -->
    <div class="px-6 pb-5 flex flex-wrap gap-3 text-xs">
        <?php foreach ($centros as $c):
            $clr = ['C1'=>'bg-blue-500','C2'=>'bg-emerald-500','C3'=>'bg-amber-500'];
        ?>
        <span class="flex items-center gap-1.5 font-semibold text-on-surface-variant">
            <span class="w-3 h-3 rounded-full <?php echo $clr[$c['codigo']] ?? 'bg-slate-400'; ?>"></span>
            <?php echo htmlspecialchars($c['codigo'] . ' ' . $c['nombre']); ?>
        </span>
        <?php endforeach; ?>
        <?php
        $zona_clr = ['Z1'=>'bg-indigo-500','Z2'=>'bg-purple-500','Z3'=>'bg-pink-500','Z4'=>'bg-teal-500','Z5'=>'bg-orange-500'];
        foreach ($zonas as $z): ?>
        <span class="flex items-center gap-1.5 font-semibold text-on-surface-variant">
            <span class="w-3 h-3 rounded-full <?php echo $zona_clr[$z['nombre']] ?? 'bg-slate-400'; ?>"></span>
            <?php echo htmlspecialchars($z['nombre']); ?> (<?php echo $z['demanda_semanal']; ?> paq)
        </span>
        <?php endforeach; ?>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 3: Flota de Camiones                                              -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<section>
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-xl font-extrabold text-on-surface">Flota de Camiones</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Estado actual de la flota de distribución.</p>
        </div>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
    <?php
    $centro_card_cfg = [
        'C1' => ['badge'=>'bg-blue-100 text-blue-700 border-blue-200',  'icon'=>'text-blue-500',   'ring'=>'ring-blue-400',   'bg'=>'bg-blue-50'],
        'C2' => ['badge'=>'bg-emerald-100 text-emerald-700 border-emerald-200','icon'=>'text-emerald-500','ring'=>'ring-emerald-400','bg'=>'bg-emerald-50'],
        'C3' => ['badge'=>'bg-amber-100 text-amber-700 border-amber-200','icon'=>'text-amber-500',  'ring'=>'ring-amber-400',  'bg'=>'bg-amber-50'],
    ];
    foreach ($camiones as $cam):
        $cfg   = $centro_card_cfg[$cam['centro_codigo']] ?? ['badge'=>'bg-surface-container text-on-surface border-outline','icon'=>'text-primary','ring'=>'ring-primary','bg'=>'bg-surface-container-low'];
        $tipo  = tipoCamion((int)$cam['capacidad']);
        $libre = $cam['estado'] === 'En Espera';
        $enruta= $cam['estado'] === 'En Ruta';
        $icon_size = (int)$cam['capacidad'] <= 40 ? 'text-4xl' : ((int)$cam['capacidad'] <= 50 ? 'text-5xl' : 'text-6xl');
        $st_dot = $enruta ? 'bg-tertiary animate-pulse' : ($libre ? 'bg-emerald-400' : 'bg-error');
        $st_label = $enruta ? 'En Ruta' : ($libre ? 'Disponible' : $cam['estado']);
        $st_color = $enruta ? 'text-tertiary' : ($libre ? 'text-emerald-600' : 'text-error');
    ?>
    <div id="truck-card-<?php echo htmlspecialchars($cam['id_camion']); ?>"
         class="truck-card bg-surface-container-lowest border border-outline-variant/10 rounded-2xl p-4 shadow-sm
                flex flex-col items-center text-center gap-2 transition-all duration-200
                <?php echo $libre ? '' : 'opacity-75'; ?>"
         data-id="<?php echo htmlspecialchars($cam['id_camion']); ?>"
         data-centro="<?php echo htmlspecialchars($cam['centro_codigo']); ?>"
         data-libre="<?php echo $libre ? '1' : '0'; ?>">

        <!-- Icono del camión -->
        <div class="relative">
            <span class="material-symbols-outlined <?php echo $icon_size; ?> <?php echo $cfg['icon']; ?> <?php echo $enruta ? 'truck-anim' : ''; ?>"
                  style="font-variation-settings:'FILL' 1;">local_shipping</span>
            <span class="absolute -top-1 -right-1 w-3 h-3 rounded-full border-2 border-white <?php echo $st_dot; ?>"></span>
        </div>

        <!-- ID y tipo -->
        <div>
            <p class="text-2xl font-black text-on-surface"><?php echo htmlspecialchars($cam['id_camion']); ?></p>
            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wide"><?php echo $tipo; ?></p>
        </div>

        <!-- Centro -->
        <span class="text-[10px] font-bold border px-2 py-0.5 rounded-full <?php echo $cfg['badge']; ?>">
            <?php echo htmlspecialchars($cam['centro_codigo']); ?> <?php echo htmlspecialchars($cam['centro_nombre']); ?>
        </span>

        <!-- Capacidad -->
        <div class="w-full bg-surface-container rounded-full h-1.5">
            <div class="h-1.5 rounded-full <?php echo str_replace('text-','bg-', $cfg['icon']); ?>" style="width:<?php echo min(100, round($cam['capacidad'] / 60 * 100)); ?>%"></div>
        </div>
        <p class="text-[9px] text-on-surface-variant"><?php echo $cam['capacidad']; ?> paq cap.</p>

        <!-- Estado -->
        <p class="text-xs font-bold <?php echo $st_color; ?>"><?php echo $st_label; ?></p>

        <?php if ($enruta && $cam['ruta_asignada'] !== 'Sin Asignar'): ?>
        <p class="text-[9px] text-on-surface-variant text-center leading-tight"><?php echo htmlspecialchars($cam['ruta_asignada']); ?></p>
        <?php endif; ?>

    </div>
    <?php endforeach; ?>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 4: Asignar / Liberar                                              -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Asignar camión -->
    <div class="lg:col-span-2 bg-gradient-to-br from-[#1B3A57] to-[#2d5a8a] rounded-3xl p-6 text-white shadow-lg relative overflow-hidden">
        <div class="relative z-10">
            <div class="flex items-center gap-3 mb-5">
                <span class="material-symbols-outlined text-2xl" style="font-variation-settings:'FILL' 1;">add_road</span>
                <div>
                    <h4 class="text-lg font-bold">Asignar Camión a Ruta</h4>
                    <p class="text-xs text-white/60" id="formSubtitle">Selecciona un camión de arriba o desde el menú.</p>
                </div>
            </div>

            <!-- Camión seleccionado (visual) -->
            <div id="truckPreview" class="hidden mb-4 bg-white/10 border border-white/20 rounded-2xl p-4 flex items-center gap-4">
                <span class="material-symbols-outlined text-4xl" id="truckPreviewIcon" style="font-variation-settings:'FILL' 1;">local_shipping</span>
                <div class="flex-1">
                    <p class="font-bold text-lg" id="truckPreviewId">—</p>
                    <p class="text-xs text-white/70" id="truckPreviewDetail">—</p>
                </div>
                <button type="button" onclick="clearTruckSelection()" class="text-white/60 hover:text-white">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>

            <form method="POST" action="/views/rutas/index.php" class="space-y-4" id="formAsignar">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="asignar_camion" value="1">
                <input type="hidden" name="camion" id="hiddenCamion" value="">

                <!-- Selección de camión -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Camión</label>
                    <select name="camion_select" id="selectCamion" required
                        onchange="onSelectCamionChange()"
                        class="w-full bg-white/10 border border-white/20 rounded-xl py-2.5 px-3 text-sm text-white appearance-none focus:ring-2 focus:ring-white/30">
                        <option value="" disabled selected class="text-slate-800">Seleccionar camión disponible...</option>
                        <?php foreach ($camiones as $cam): if ($cam['estado'] !== 'En Espera') continue; ?>
                        <option value="<?php echo htmlspecialchars($cam['id_camion']); ?>"
                                data-centro="<?php echo htmlspecialchars($cam['centro_codigo']); ?>"
                                data-tipo="<?php echo tipoCamion((int)$cam['capacidad']); ?>"
                                data-cap="<?php echo $cam['capacidad']; ?>"
                                class="text-slate-800">
                            <?php echo htmlspecialchars($cam['id_camion']); ?> — <?php echo tipoCamion((int)$cam['capacidad']); ?> · <?php echo $cam['capacidad']; ?> paq · <?php echo htmlspecialchars($cam['centro_codigo']); ?> <?php echo htmlspecialchars($cam['centro_nombre']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Ruta (filtrada por centro del camión) -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">
                        Ruta recomendada
                        <span id="rutaFilterHint" class="ml-2 text-white/50 normal-case font-normal">(selecciona un camión primero)</span>
                    </label>
                    <select name="id_ruta" id="selectRuta" required
                        class="w-full bg-white/10 border border-white/20 rounded-xl py-2.5 px-3 text-sm text-white appearance-none focus:ring-2 focus:ring-white/30">
                        <option value="" disabled selected class="text-slate-800">Selecciona un camión para ver sus rutas...</option>
                        <?php foreach ($rutas_js as $rj): ?>
                        <option value="<?php echo $rj['id']; ?>"
                                data-centro="<?php echo htmlspecialchars($rj['centro']); ?>"
                                data-optima="<?php echo $rj['optima'] ? '1' : '0'; ?>"
                                data-paquetes="<?php echo $rj['paquetes']; ?>"
                                class="text-slate-800">
                            <?php echo htmlspecialchars($rj['label']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-[9px] text-white/50">★ = ruta con mayor demanda activa para ese centro</p>
                </div>

                <button type="submit" id="btnAsignar"
                    class="w-full bg-white/20 hover:bg-white/30 border border-white/30 text-white py-3 rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow">
                    <span class="material-symbols-outlined text-sm">send</span> Confirmar Asignación
                </button>
            </form>
        </div>
        <div class="absolute -bottom-8 -right-8 opacity-5 pointer-events-none">
            <span class="material-symbols-outlined text-[160px]" style="font-variation-settings:'FILL' 1;">add_road</span>
        </div>
    </div>

    <!-- Liberar camión -->
    <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-3xl p-6 shadow-sm flex flex-col">
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-amber-500" style="font-variation-settings:'FILL' 1;">remove_road</span>
            <div>
                <h4 class="font-bold text-on-surface">Liberar Camión</h4>
                <p class="text-xs text-on-surface-variant">Devuelve el camión a disponible.</p>
            </div>
        </div>

        <!-- Lista de camiones en ruta -->
        <div class="space-y-2 flex-1 mb-4">
            <?php
            $en_ruta_list = array_filter($camiones, fn($c) => $c['estado'] === 'En Ruta');
            if (empty($en_ruta_list)):
            ?>
            <div class="flex flex-col items-center justify-center py-8 text-center text-on-surface-variant opacity-60">
                <span class="material-symbols-outlined text-3xl mb-2">check_circle</span>
                <p class="text-sm font-medium">Todos los camiones están disponibles</p>
            </div>
            <?php else: foreach ($en_ruta_list as $cam):
                $cfg   = $centro_card_cfg[$cam['centro_codigo']] ?? ['badge'=>'bg-surface-container text-on-surface border-outline','icon'=>'text-primary'];
            ?>
            <div class="flex items-center gap-3 p-3 bg-tertiary-container/20 border border-tertiary/20 rounded-xl">
                <span class="material-symbols-outlined <?php echo $cfg['icon']; ?> truck-anim" style="font-variation-settings:'FILL' 1;">local_shipping</span>
                <div class="flex-1 min-w-0">
                    <p class="font-bold text-on-surface text-sm"><?php echo htmlspecialchars($cam['id_camion']); ?>
                        <span class="text-[9px] font-normal text-on-surface-variant ml-1"><?php echo tipoCamion((int)$cam['capacidad']); ?></span>
                    </p>
                    <p class="text-[10px] text-on-surface-variant truncate"><?php echo htmlspecialchars($cam['ruta_asignada']); ?></p>
                </div>
                <form method="POST" action="/views/rutas/index.php">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="liberar_camion" value="1">
                    <input type="hidden" name="camion" value="<?php echo htmlspecialchars($cam['id_camion']); ?>">
                    <button type="submit"
                        class="text-xs font-bold bg-amber-100 hover:bg-amber-200 border border-amber-300 text-amber-800 px-3 py-1.5 rounded-lg transition-colors whitespace-nowrap">
                        Liberar
                    </button>
                </form>
            </div>
            <?php endforeach; endif; ?>
        </div>

        <!-- Estado de la flota -->
        <div class="border-t border-surface-container pt-4">
            <div class="grid grid-cols-2 gap-2">
                <div class="text-center p-2 bg-emerald-50 border border-emerald-200 rounded-xl">
                    <p class="text-2xl font-black text-emerald-700"><?php echo $n_libres; ?></p>
                    <p class="text-[9px] text-emerald-600 font-bold uppercase tracking-wide">Disponibles</p>
                </div>
                <div class="text-center p-2 bg-tertiary-container/30 border border-tertiary/20 rounded-xl">
                    <p class="text-2xl font-black text-tertiary"><?php echo $n_ruta; ?></p>
                    <p class="text-[9px] text-tertiary font-bold uppercase tracking-wide">En Ruta</p>
                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /p-8 -->

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>

<script>
// Datos de rutas por centro (JSON desde PHP)
const rutasPorCentro = <?php
    $grouped = [];
    foreach ($rutas_js as $rj) {
        $grouped[$rj['centro']][] = $rj;
    }
    echo json_encode($grouped);
?>;

let selectedTruckId = null;
let selectedTruckCentro = null;

/**
 * Seleccionar camión desde tarjeta visual
 */
function selectTruck(id, centro) {
    selectedTruckId = id;
    selectedTruckCentro = centro;

    // Highlight card
    document.querySelectorAll('.truck-card').forEach(c => {
        c.style.outline = 'none';
        c.style.background = '';
    });
    const card = document.getElementById('truck-card-' + id);
    if (card) {
        card.style.outline = '3px solid #446180';
        card.style.background = '#d0e4ff';
    }

    // Sync select
    const sel = document.getElementById('selectCamion');
    for (let o of sel.options) {
        if (o.value === id) { sel.value = id; break; }
    }

    // Update preview
    updateTruckPreview(id, centro);
    filterRoutes(centro);
}

/**
 * Cambio en el select de camión
 */
function onSelectCamionChange() {
    const sel  = document.getElementById('selectCamion');
    const opt  = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) { clearTruckSelection(); return; }
    const id     = opt.value;
    const centro = opt.dataset.centro;
    selectTruck(id, centro);
}

/**
 * Actualizar el preview del camión seleccionado
 */
function updateTruckPreview(id, centro) {
    const sel = document.getElementById('selectCamion');
    let tipo = '', cap = '';
    for (let o of sel.options) {
        if (o.value === id) { tipo = o.dataset.tipo; cap = o.dataset.cap; break; }
    }
    const colorMap = { C1: '#3b82f6', C2: '#10b981', C3: '#f59e0b' };
    const iconEl = document.getElementById('truckPreviewIcon');
    iconEl.style.color = colorMap[centro] || '#446180';
    document.getElementById('truckPreviewId').textContent = id;
    document.getElementById('truckPreviewDetail').textContent = tipo + ' · ' + cap + ' paq · Centro ' + centro;
    document.getElementById('truckPreview').classList.remove('hidden');
    document.getElementById('hiddenCamion').value = id;
    document.getElementById('formSubtitle').textContent = 'Camión ' + id + ' seleccionado. Elige su ruta óptima.';
}

/**
 * Filtrar rutas al centro del camión seleccionado
 */
function filterRoutes(centro) {
    const sel = document.getElementById('selectRuta');
    const hint = document.getElementById('rutaFilterHint');

    // Mostrar solo rutas óptimas del centro del camión
    for (let o of sel.options) {
        if (o.value === '') continue;
        o.hidden = o.dataset.centro !== centro || o.dataset.optima !== '1';
    }
    // Si no hay rutas óptimas para ese centro, mostrar al menos todas las del centro
    const visibles = [...sel.options].filter(o => o.value && !o.hidden);
    if (visibles.length === 0) {
        for (let o of sel.options) {
            if (o.value === '') continue;
            o.hidden = o.dataset.centro !== centro;
        }
    }
    // Reset y seleccionar la primera disponible
    sel.value = '';
    const primera = [...sel.options].find(o => o.value && !o.hidden);
    if (primera) sel.value = primera.value;

    const tieneOptimas = visibles.length > 0;
    hint.textContent = tieneOptimas
        ? '★ ' + visibles.length + ' ruta(s) óptima(s) para ' + centro
        : '→ rutas disponibles de ' + centro + ' (sin demanda activa)';
}

/**
 * Limpiar selección de camión
 */
function clearTruckSelection() {
    selectedTruckId = null;
    selectedTruckCentro = null;
    document.querySelectorAll('.truck-card').forEach(c => { c.style.outline=''; c.style.background=''; });
    document.getElementById('selectCamion').value = '';
    document.getElementById('hiddenCamion').value = '';
    document.getElementById('truckPreview').classList.add('hidden');
    document.getElementById('formSubtitle').textContent = 'Selecciona un camión de arriba o desde el menú.';
    document.getElementById('rutaFilterHint').textContent = '(selecciona un camión primero)';
    // Mostrar todas las rutas
    document.querySelectorAll('#selectRuta option').forEach(o => o.hidden = false);
}

// Submit: validar camión + paquetes en ruta
document.getElementById('formAsignar').addEventListener('submit', function(e) {
    const camId = document.getElementById('hiddenCamion').value;
    if (!camId) {
        e.preventDefault();
        showFormError('Selecciona un camión antes de asignar.');
        return;
    }
    const sel = document.getElementById('selectRuta');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
        e.preventDefault();
        showFormError('Selecciona una ruta de destino.');
        return;
    }
    const paq = parseInt(opt.dataset.paquetes || '0');
    if (paq === 0) {
        e.preventDefault();
        showFormError('No se puede asignar: esta ruta no tiene paquetes activos. Registra clientes primero.');
    }
});

function showFormError(msg) {
    let warn = document.getElementById('form-assign-warn');
    if (!warn) {
        warn = document.createElement('p');
        warn.id = 'form-assign-warn';
        warn.className = 'text-xs font-bold mt-2 text-red-300 animate-pulse';
        document.getElementById('btnAsignar').insertAdjacentElement('afterend', warn);
    }
    warn.textContent = msg;
    warn.classList.remove('hidden');
    setTimeout(() => { if(warn) warn.classList.add('hidden'); }, 5000);
}
</script>
</body>
</html>
