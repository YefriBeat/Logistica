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
            // 1. Obtener capacidad del camión
            $qCam = $conn->query("SELECT capacidad FROM camiones WHERE id_camion = '$id_camion'");
            $capacidad = (int)($qCam->fetch_assoc()['capacidad'] ?? 0);

            // 2. Actualizar estado del camión
            $stmt = $conn->prepare("UPDATE camiones SET estado='en ruta' WHERE id_camion=?");
            $stmt->bind_param("s", $id_camion);
            $stmt->execute(); $stmt->close();
            
            // 3. Buscar ruta maestra, zona y crear el Envío
            $q = $conn->query("SELECT id_centro, id_zona FROM rutas_optimas WHERE id = $id_ruta");
            $ro = $q->fetch_assoc();
            $ruta_master = 1;
            $zonaNombre = '';
            if ($ro) {
                $q2 = $conn->query("SELECT id FROM rutas WHERE id_centro = {$ro['id_centro']} AND id_zona = {$ro['id_zona']}");
                if ($rm = $q2->fetch_assoc()) $ruta_master = $rm['id'];
                
                $qZ = $conn->query("SELECT nombre FROM zonas WHERE id = {$ro['id_zona']}");
                if ($zRow = $qZ->fetch_assoc()) $zonaNombre = $zRow['nombre'];
            }
            
            // 3. Obtener minutos simulados del POST
            $minutos_p95 = (int)($_POST['minutos_simulados'] ?? 30); // Default 30 si falla

            // 4. Insertar en tabla envios (LLENANDO CAMPOS PARA EVITAR NULL)
            $id_chofer = 1;
            $id_lote = $id_ruta;
            $id_ruta = $ruta_master;
            $tracking = 'ENV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $stmt_env = $conn->prepare("
                INSERT INTO envios 
                (codigo_tracking, id_camion, id_chofer, id_ruta, id_lote, estado, fecha_salida, fecha_llegada_est, kilometraje_inicial) 
                VALUES (?, ?, ?, ?, ?, 'En Tránsito', NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), 0)
            ");
            $stmt_env->bind_param("ssiiid", $tracking, $id_camion, $id_chofer, $id_ruta, $id_lote, $minutos_p95);
            $stmt_env->execute();
            $id_envio = $stmt_env->insert_id;
            $stmt_env->close();

            // 4. Descontar la demanda: Pasar paquetes a 'En Ruta' hasta llenar la capacidad del camión
            if ($zonaNombre && $capacidad > 0 && $id_envio) {
                $stmt3 = $conn->prepare("UPDATE paquetes SET estado='En Ruta', despacho_id=? WHERE zona=? AND estado='En Almacén' LIMIT ?");
                $stmt3->bind_param("isi", $id_envio, $zonaNombre, $capacidad);
                $stmt3->execute(); $stmt3->close();
            }
        }
    }
    header("Location: /views/rutas/index.php?ok=asignado"); exit();
}

// ── POST: liberar camión ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['liberar_camion'])) {
    csrf_verify();
    $id_camion = trim($_POST['camion'] ?? '');
    if ($id_camion) {
        // 1. Obtener el ID del envío antes de cerrarlo
        $qEnv = $conn->query("SELECT id FROM envios WHERE id_camion='$id_camion' AND estado='En Tránsito'");
        $env = $qEnv->fetch_assoc();
        $id_envio = $env ? $env['id'] : null;

        // 2. Liberar el camión
        $stmt = $conn->prepare("UPDATE camiones SET estado='disponible' WHERE id_camion=?");
        $stmt->bind_param("s", $id_camion);
        $stmt->execute();
        $stmt->close();
        
        // 3. Cerrar el envío
        $stmt2 = $conn->prepare("UPDATE envios SET estado='Entregado', fecha_llegada_real=NOW() WHERE id_camion=? AND estado='En Tránsito'");
        $stmt2->bind_param("s", $id_camion);
        $stmt2->execute(); $stmt2->close();

        // 4. Marcar los paquetes como Entregados
        if ($id_envio) {
            $conn->query("UPDATE paquetes SET estado='Entregado' WHERE despacho_id=$id_envio");
        }
    }
    header("Location: /views/rutas/index.php?ok=liberado"); exit();
}

// Fetch Base Data
$camiones = [];
$res_cam = $conn->query("SELECT c.*, COALESCE(r.nombre, 'Sin Asignar') AS ruta_asignada FROM camiones c LEFT JOIN envios e ON c.id_camion = e.id_camion AND e.estado = 'En Tránsito' LEFT JOIN rutas r ON e.id_ruta = r.id ORDER BY c.id_camion");
while($row = $res_cam->fetch_assoc()) $camiones[] = $row;
$n_libres = count(array_filter($camiones, fn($c) => strtolower($c['estado']) === 'disponible' || $c['estado'] === 'En Espera'));
$n_ruta   = count(array_filter($camiones, fn($c) => strtolower($c['estado']) === 'en ruta' || $c['estado'] === 'En Ruta'));

// ── Restaurar lógica de Investigación de Operaciones (Vogel + preprocesamiento)
// Cargamos centros, zonas, matriz de costos y demanda real (solo 'En Almacén')
$umbral_rentable = 20;

$centros = [];
$r = $conn->query("SELECT id, codigo, nombre, capacidad_semanal FROM centros ORDER BY id");
while ($row = $r->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['capacidad_semanal'] = (int)$row['capacidad_semanal'];
    $centros[] = $row;
}

$zonas = [];
$r = $conn->query("SELECT id, nombre, demanda_semanal FROM zonas ORDER BY id");
while ($row = $r->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['demanda_semanal'] = (int)$row['demanda_semanal'];
    $zonas[] = $row;
}

// Matriz de distancias/costos (centro index -> zona index)
$dist_raw = [];
$r = $conn->query("SELECT id_centro, id_zona, distancia_km FROM distancias ORDER BY id_centro, id_zona");
while ($row = $r->fetch_assoc()) {
    $dist_raw[(int)$row['id_centro']][(int)$row['id_zona']] = (float)$row['distancia_km'];
}

$costs = [];
foreach ($centros as $ci => $c) {
    $costs[$ci] = [];
    foreach ($zonas as $zi => $z) {
        $costs[$ci][$zi] = $dist_raw[$c['id']][$z['id']] ?? 0;
    }
}

// Demanda real: solo paquetes en 'En Almacén' por zona. También contamos 'urgentes'
$zonas_reales = [];
$demand = array_fill(0, count($zonas), 0);
$stmt = $conn->query(
    "SELECT z.id AS id_z, z.nombre, z.demanda_semanal,
            COALESCE(SUM(CASE WHEN p.estado='En Almacén' THEN p.cantidad_paquetes ELSE 0 END),0) AS en_almacen,
            COALESCE(SUM(CASE WHEN p.estado='En Almacén' AND (p.servicio IN ('PRIORITY', 'CRITICAL') OR DATEDIFF(p.fecha_limite, CURDATE()) <= 1) THEN p.cantidad_paquetes ELSE 0 END),0) AS urgentes
     FROM zonas z
     LEFT JOIN paquetes p ON p.zona = z.nombre
     GROUP BY z.id
     ORDER BY z.id"
);
while ($row = $stmt->fetch_assoc()) {
    $idx = null;
    // encontrar índice en $zonas (ordenado por id)
    foreach ($zonas as $zi => $zz) if ($zz['id'] == (int)$row['id_z']) { $idx = $zi; break; }
    if ($idx === null) continue;
    $total_bultos = (int)$row['en_almacen'];
    $urgentes = (int)$row['urgentes'];
    // Regla Matemática: 50% de la cap. mínima (20) o paquetes urgentes
    $filtrado = ($total_bultos >= $umbral_rentable || $urgentes > 0) ? $total_bultos : 0;
    $zonas_reales[$idx] = ['total'=>$total_bultos, 'filtrado'=>$filtrado, 'urgentes'=>$urgentes];
    $demand[$idx] = $filtrado;
}

// Suministros: oferta por centro (capacidad semanal)
$supply = [];
foreach ($centros as $ci => $c) $supply[$ci] = max(0, (int)$c['capacidad_semanal']);

// Vogel Approximation implementation (returns allocation matrix and total cost)
function vogelApproximation(array $costs, array $supply, array $demand) : array {
    $m = count($costs);
    $n = $m ? count($costs[0]) : 0;
    $alloc = array_fill(0, $m, []);
    for ($i=0;$i<$m;$i++) for ($j=0;$j<$n;$j++) $alloc[$i][$j]=0;
    $s = $supply; $d = $demand;
    $total_cost = 0.0;

    while (array_sum($s) > 0 && array_sum($d) > 0) {
        // compute penalties
        $row_pen = array_fill(0, $m, -1);
        $col_pen = array_fill(0, $n, -1);

        for ($i=0;$i<$m;$i++) {
            if ($s[$i] <= 0) { $row_pen[$i] = -1; continue; }
            $vals = [];
            for ($j=0;$j<$n;$j++) if ($d[$j] > 0) $vals[] = $costs[$i][$j];
            if (count($vals) == 0) { $row_pen[$i] = -1; continue; }
            sort($vals, SORT_NUMERIC);
            $row_pen[$i] = (count($vals) == 1) ? 0 : ($vals[1] - $vals[0]);
        }

        for ($j=0;$j<$n;$j++) {
            if ($d[$j] <= 0) { $col_pen[$j] = -1; continue; }
            $vals = [];
            for ($i=0;$i<$m;$i++) if ($s[$i] > 0) $vals[] = $costs[$i][$j];
            if (count($vals) == 0) { $col_pen[$j] = -1; continue; }
            sort($vals, SORT_NUMERIC);
            $col_pen[$j] = (count($vals) == 1) ? 0 : ($vals[1] - $vals[0]);
        }

        // find max penalty
        $max_row_pen = max($row_pen);
        $max_col_pen = max($col_pen);
        $use_row = $max_row_pen >= $max_col_pen;

        if ($use_row) {
            $i = array_search($max_row_pen, $row_pen);
            // pick j with minimal cost among columns with demand
            $bestJ = null; $bestCost = PHP_INT_MAX;
            for ($j=0;$j<$n;$j++) if ($d[$j] > 0 && $costs[$i][$j] < $bestCost) { $bestCost = $costs[$i][$j]; $bestJ = $j; }
            if ($bestJ === null) break;
            $q = min($s[$i], $d[$bestJ]);
            $alloc[$i][$bestJ] += $q;
            $s[$i] -= $q; $d[$bestJ] -= $q;
            $total_cost += $q * $costs[$i][$bestJ];
        } else {
            $j = array_search($max_col_pen, $col_pen);
            $bestI = null; $bestCost = PHP_INT_MAX;
            for ($i=0;$i<$m;$i++) if ($s[$i] > 0 && $costs[$i][$j] < $bestCost) { $bestCost = $costs[$i][$j]; $bestI = $i; }
            if ($bestI === null) break;
            $q = min($s[$bestI], $d[$j]);
            $alloc[$bestI][$j] += $q;
            $s[$bestI] -= $q; $d[$j] -= $q;
            $total_cost += $q * $costs[$bestI][$j];
        }
    }

    return ['alloc'=>$alloc, 'total_cost'=>$total_cost];
}

// Ejecutar Vogel
$vogel = vogelApproximation($costs, $supply, $demand);
$alloc = $vogel['alloc'];
$total_cost = $vogel['total_cost'];

// Rutas guardadas (rutas_optimas) y lookup
$rutas_raw = [];
$r = $conn->query(
    "SELECT ro.id, ro.id_centro, ro.id_zona, ro.cantidad_paquetes, ro.distancia_km,
            c.codigo AS centro_codigo, z.nombre AS zona_nombre
     FROM rutas_optimas ro
     JOIN centros c ON c.id = ro.id_centro
     JOIN zonas   z ON z.id = ro.id_zona
     ORDER BY ro.id_centro, ro.id_zona"
);
while ($row = $r->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['id_centro'] = (int)$row['id_centro'];
    $row['id_zona'] = (int)$row['id_zona'];
    $row['cantidad_paquetes'] = (int)$row['cantidad_paquetes'];
    $rutas_raw[] = $row;
}

$ruta_lookup = [];
foreach ($rutas_raw as $rr) $ruta_lookup[$rr['centro_codigo']][$rr['zona_nombre']] = $rr;

// Camiones por ruta (group by id_ruta) — obtener desde envios activos
$cam_por_ruta = [];
$r = $conn->query("SELECT c.id_camion, c.capacidad, c.centro_base, c.estado, r.nombre AS ruta_asignada, e.id_lote as id_ruta, (SELECT COALESCE(SUM(cantidad_paquetes),0) FROM paquetes p WHERE p.despacho_id = e.id) as carga_actual FROM camiones c JOIN envios e ON c.id_camion = e.id_camion AND e.estado = 'En Tránsito' JOIN rutas r ON e.id_ruta = r.id");
while ($row = $r->fetch_assoc()) {
    $idr = (int)$row['id_ruta'];
    $cam_por_ruta[$idr][] = $row;
}

// Rutas para JS: combinar allocation con distancias y metadatos
$rutas_js = [];
foreach ($centros as $ci => $c) {
    foreach ($zonas as $zi => $z) {
        $qty = $alloc[$ci][$zi] ?? 0;
        if ($qty <= 0) continue;
        $ruta = $ruta_lookup[$c['codigo']][$z['nombre']] ?? null;
        $rutas_js[] = [
            'id' => $ruta['id'] ?? null,
            'centro' => $c['codigo'],
            'zona'   => $z['nombre'],
            'dist'   => $costs[$ci][$zi],
            'alloc'  => (int)$qty,
            'optima' => true
        ];
    }
}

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

<!-- MapLibre CSS/JS (map preview en Flota) -->
<link href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>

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
/* Tabs (shared with paquetes view) */
.tab-btn { transition: all 0.2s ease; }
.tab-btn.active { border-bottom: 2px solid #446180; color: #446180; font-weight: 600; }
.tab-content { transition: opacity 0.2s ease; }
.tab-content.hidden { display: none; }
</style>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">

<!-- ── Header ─────────────────────────────────────────────────────────────── -->
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Asignación de Rutas</h1>
    </div>
    <div class="flex items-center gap-3">
        <div class="flex items-center gap-2 px-4 py-2 bg-emerald-50 border border-emerald-200 rounded-xl">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="text-sm font-bold text-emerald-700"><?php echo $n_libres; ?> disponibles</span>
        </div>
        <div class="flex items-center gap-2 px-4 py-2 bg-amber-50 border border-amber-200 rounded-xl">
            <span class="material-symbols-outlined text-amber-600 text-sm" style="font-variation-settings:'FILL' 1;">local_shipping</span>
            <span class="text-sm font-bold text-amber-700"><?php echo $n_ruta; ?> en ruta</span>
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

<!-- Tabs navigation -->
<div class="mb-8 border-b border-[#cdedfe]">
    <div id="tabsNav" class="relative flex gap-0 -mb-px">
        <button class="tab-btn active flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#446180]" onclick="switchTab('solucion', this)">
            <span class="material-symbols-outlined text-lg">grid_view</span> Solución Óptima
        </button>
        <button class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('red', this)">
            <span class="material-symbols-outlined text-lg">hub</span> Red Visual
        </button>
        <button class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('flota', this)">
            <span class="material-symbols-outlined text-lg">local_shipping</span> Flota y Asignación
        </button>
        <button class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('liberar', this)">
            <span class="material-symbols-outlined text-lg">remove_road</span> Liberar Camión
        </button>
        <div id="tabUnderline" class="absolute bottom-0 h-0.5 bg-[#446180] transition-all" style="left:0; width:0;"></div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 1: Solución Óptima + KPIs                                        -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div id="tab-solucion" class="tab-content">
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
                        <?php foreach ($zonas as $zi => $z): ?>
                        <th class="p-3 text-center font-bold text-on-surface">
                            <?php echo htmlspecialchars($z['nombre']); ?>
                            <div class="text-[9px] <?php echo ($zonas_reales[$zi]['urgentes'] ?? 0) > 0 ? 'text-amber-600 font-bold' : 'text-on-surface-variant font-normal'; ?>">
                                paq: <?php echo $zonas_reales[$zi]['filtrado'] ?? 0; ?>
                                <?php if (($zonas_reales[$zi]['total'] ?? 0) > 0 && ($zonas_reales[$zi]['filtrado'] ?? 0) == 0): ?>
                                    <span class="text-error" title="Retenidos por no alcanzar el 50% de cupo">(<?php echo $zonas_reales[$zi]['total']; ?> ret.)</span>
                                <?php endif; ?>
                            </div>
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
                    <td class="p-3 text-center font-bold text-on-surface"><?php echo $zonas_reales[$zi]['filtrado'] ?? 0; ?></td>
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
            $cams_centro = array_filter($camiones, fn($x) => $x['centro_base'] === $c['codigo']);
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
                    $dot = (strtolower($tc['estado']) === 'en ruta' || $tc['estado'] === 'En Ruta') ? 'bg-amber-500' : ((strtolower($tc['estado']) === 'disponible' || $tc['estado'] === 'En Espera') ? 'bg-emerald-400' : 'bg-error');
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

<!-- Close solución tab -->
</div>
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!--  SECCIÓN 2: Red Visual de Distribución                                     -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div id="tab-red" class="tab-content hidden">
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
        <style><![CDATA[
            @keyframes pulse-flow { from { stroke-dashoffset: 1000; } to { stroke-dashoffset: -1000; } }
            .pipe-static { stroke-linecap: round; opacity: 0.2; transition: opacity 0.2s; }
            .pipe-pulse  { stroke-linecap: round; stroke-dasharray: 80 1000; animation: pulse-flow 3.6s linear infinite; }
            .node-pill { fill: #0a0a0a; stroke-width: 1.5px; }
            .node-text { font-weight:800; fill: #f8fafc; }
            .zone-pill { fill: #0a0a0a; stroke-width: 1.2px; }
        ]]></style>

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
                $ruta = $ruta_lookup[$c['codigo']][$z['nombre']] ?? null;
                $trucks_here = $ruta ? ($cam_por_ruta[(int)$ruta['id']] ?? []) : [];
                
                // Mantener la ruta encendida si hay demanda O si hay un camión transitándola
                if ($qty <= 0 && empty($trucks_here)) continue;
                $y1 = $centerY[$ci]; $y2 = $zoneY[$zi];
                // Exact edge-to-edge endpoints
                $dx = (float)($rx - $lx); $dy = (float)($y2 - $y1);
                $dist = sqrt($dx*$dx + $dy*$dy);
                $ux = $dx/$dist; $uy = $dy/$dist;
                $x1e = round($lx + $cR * $ux, 1); $y1e = round($y1 + $cR * $uy, 1);
                $x2e = round($rx - $zR * $ux, 1); $y2e = round($y2 - $zR * $uy, 1);
                $sw = min(3.5, 1.8 + $qty / 55);

                // Bezier handle calculation
                $handle = max(60, abs($x2e - $x1e) * 0.5);
                $c1x = $x1e + $handle; $c1y = $y1e;
                $c2x = $x2e - $handle; $c2y = $y2e;
                $d_attr = "M {$x1e} {$y1e} C {$c1x} {$c1y}, {$c2x} {$c2y}, {$x2e} {$y2e}";

                // Static pipe (subtle)
                echo "<path d='" . $d_attr . "' class='route-path pipe-static' stroke='" . $hx . "' stroke-width='" . $sw . "' fill='none'>";
                echo "<title>" . htmlspecialchars($c['codigo'] . ' → ' . $z['nombre'] . ': ' . $qty . ' paq · ' . $costs[$ci][$zi] . ' km') . "</title>";
                echo "</path>\n";

                // Pulse path (animated)
                $sw_pulse = max(2.4, $sw * 1.6);
                echo "<path d='" . $d_attr . "' class='route-path pipe-pulse' stroke='" . $hx . "' stroke-width='" . $sw_pulse . "' fill='none' opacity='1'></path>\n";

                // Quantity pill at curve midpoint (approximate by averaging control points)
                if ($qty > 0) {
                    $mx = round(($x1e + $c1x + $c2x + $x2e) / 4);
                    $my = round(($y1e + $c1y + $c2y + $y2e) / 4);
                    echo "<rect x='" . ($mx-20) . "' y='" . ($my-10) . "' width='40' height='20' rx='10' fill='" . $hx . "' opacity='0.95'/>\n+";
                    echo "<text x='" . $mx . "' y='" . ($my+6) . "' text-anchor='middle' font-size='10' font-weight='800' fill='rgba(0,0,0,0.9)'>" . intval($qty) . " paq</text>\n";
                }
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
                    // Contenedor estático para la ESCALA (Doble tamaño)
                    // Obtener la carga real del camión desde la BD, no de la demanda pendiente
                    $carga_real = $truck['carga_actual'] ?? 0;
                    echo "<g transform='translate({$tx} {$ty}) scale(2.0) translate(-{$tx} -{$ty})'>";
                    // Contenedor dinámico para la ANIMACIÓN con Tooltip Data
                    echo "<g class='truck-anim has-tooltip cursor-pointer' data-camion='" . htmlspecialchars($truck['id_camion']) . "' data-tipo='" . tipoCamion((int)$truck['capacidad']) . "' data-ruta='" . htmlspecialchars($c['codigo'] . ' → ' . $z['nombre']) . "' data-paquetes='" . $carga_real . "'>";

                    // Sombra base
                    echo "<ellipse cx='{$tx}' cy='" . ($ty+12) . "' rx='14' ry='2' fill='rgba(0,0,0,0.2)'/>";
                    // Caja trasera (con ángulo superior izquierdo)
                    echo "<path d='M" . ($tx-12) . " " . ($ty-6) . " l2 -3 h10 v11 h-12 z' fill='{$tcolor}'/>";
                    // 3 Líneas horizontales de la caja
                    echo "<path d='M" . ($tx-8) . " " . ($ty-5) . " h6 M" . ($tx-8) . " " . ($ty-2) . " h6 M" . ($tx-8) . " " . ($ty+1) . " h6' stroke='rgba(255,255,255,0.8)' stroke-width='1.5' stroke-linecap='round'/>";
                    // Cabina frontal
                    echo "<path d='M" . ($tx+1) . " " . ($ty-5) . " h3 l3 4 v5 h-6 z' fill='{$tcolor}'/>";
                    // Ventana de la cabina
                    echo "<path d='M" . ($tx+2) . " " . ($ty-3) . " h1.5 l1.5 2 h-3 z' fill='rgba(255,255,255,0.9)'/>";
                    // 3 Ejes (ruedas)
                    echo "<circle cx='" . ($tx-8) . "' cy='" . ($ty+8) . "' r='2.5' fill='#0f172a'/>";
                    echo "<circle cx='" . ($tx-2) . "' cy='" . ($ty+8) . "' r='2.5' fill='#0f172a'/>";
                    echo "<circle cx='" . ($tx+5) . "' cy='" . ($ty+8) . "' r='2.5' fill='#0f172a'/>";
                    // Etiqueta ID flotante arriba del camión
                    echo "<rect x='" . ($tx-6) . "' y='" . ($ty-16) . "' width='14' height='7' rx='2' fill='#ffffff' opacity='0.95'/>";
                    echo "<text x='" . ($tx+1) . "' y='" . ($ty-11) . "' text-anchor='middle' font-size='5.5' font-weight='900' fill='{$tcolor}'>" . htmlspecialchars($truck['id_camion']) . "</text>";
                    
                    echo "</g></g>\n"; // Cierre de los dos contenedores
                }
            }
        }

        // ── Center nodes (pill style)
        foreach ($centros as $ci => $c) {
            $y     = $centerY[$ci];
            $ccode = $c['codigo'];
            $hx    = $centro_colors[$ccode] ?? '#4d88d9';
            $pw = 140; $ph = 40; $px = $lx - ($pw/2); $py = $y - ($ph/2);
            // soft outer ring as translucent rounded rect
            echo "<rect x='" . ($px-8) . "' y='" . ($py-8) . "' rx='22' ry='22' width='" . ($pw+16) . "' height='" . ($ph+16) . "' fill='" . $hx . "' opacity='0.10'/>\n";
            // main pill (dark background) with colored border
            echo "<rect x='{$px}' y='{$py}' width='{$pw}' height='{$ph}' rx='20' class='node-pill' stroke='" . $hx . "'/>\n";
            echo "<text x='{$lx}' y='" . ($y-2) . "' text-anchor='middle' font-size='14' class='node-text'>{$ccode}</text>\n";
            echo "<text x='{$lx}' y='" . ($y+14) . "' text-anchor='middle' font-size='10' fill='rgba(255,255,255,0.65)'>" . htmlspecialchars($centro_labels[$ccode] ?? '') . "</text>\n";
            echo "<text x='{$lx}' y='" . ($y+$ph/2 + 18) . "' text-anchor='middle' font-size='9' font-weight='600' fill='" . $hx . "' opacity='0.85'>" . $c['capacidad_semanal'] . " paq</text>\n";
        }

        // ── Zone nodes (pill style)
        foreach ($zonas as $zi => $z) {
            $y  = $zoneY[$zi];
            $hx = $zona_colors[$z['nombre']] ?? '#64748b';
            $ocupado = 0;
            foreach ($rutas_raw as $rr) {
                // Se corrige a 'cantidad_paquetes' según el query de la tabla
                if ($rr['zona_nombre'] === $z['nombre']) $ocupado += (int)$rr['cantidad_paquetes'];
            }
            $pw = 110; $ph = 34; $px = $rx - ($pw/2); $py = $y - ($ph/2);
            echo "<rect x='" . ($px-6) . "' y='" . ($py-6) . "' rx='18' ry='18' width='" . ($pw+12) . "' height='" . ($ph+12) . "' fill='" . $hx . "' opacity='0.09'/>\n";
            echo "<rect x='{$px}' y='{$py}' width='{$pw}' height='{$ph}' rx='16' class='zone-pill' stroke='" . $hx . "'/>\n";
            echo "<text x='{$rx}' y='" . ($y+3) . "' text-anchor='middle' font-size='12' font-weight='800' class='node-text'>" . htmlspecialchars($z['nombre']) . "</text>\n";
            echo "<text x='{$rx}' y='" . ($y+$ph/2 + 16) . "' text-anchor='middle' font-size='9' font-weight='600' fill='" . $hx . "' opacity='0.8'>{$ocupado}/{$z['demanda_semanal']}</text>\n";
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
</div>
<div id="tab-flota" class="tab-content hidden">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2">
            <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-6 border-b border-outline-variant/10 pb-4">
                    <span class="material-symbols-outlined text-primary text-3xl" style="font-variation-settings:'FILL' 1;">route</span>
                    <div>
                        <h3 class="text-xl font-extrabold text-on-surface">Asignar Ruta a Unidad</h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">Selecciona un camión disponible y asígnale su ruta de distribución.</p>
                    </div>
                </div>

                <form method="POST" action="/views/rutas/index.php" class="space-y-6" id="formAsignar">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="asignar_camion" value="1">
                    <input type="hidden" name="minutos_simulados" id="inputMinutosSimulados" value="">

                    <div class="space-y-5">
                        <div>
                            <label class="block text-sm font-bold text-on-surface mb-2">1. Seleccionar Camión Disponible *</label>
                            <select name="camion" id="selectCamion" required onchange="actualizarRutasDisponibles()"
                                class="w-full bg-white border border-outline-variant/30 rounded-xl py-3 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary/20 outline-none">
                                <option value="" disabled selected>Elige un camión en espera...</option>
                                <?php
                                $available_trucks = array_filter($camiones, fn($c) => strtolower($c['estado']) === 'disponible' || $c['estado'] === 'En Espera');
                                foreach ($available_trucks as $cam):
                                ?>
                                <option value="<?php echo htmlspecialchars($cam['id_camion']); ?>" data-centro="<?php echo htmlspecialchars($cam['centro_base']); ?>">
                                    <?php echo htmlspecialchars($cam['id_camion']); ?> — Centro <?php echo htmlspecialchars($cam['centro_base']); ?> (Cap: <?php echo $cam['capacidad']; ?> paq)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-on-surface mb-2">2. Seleccionar Ruta Óptima *</label>
                            <select name="id_ruta" id="selectRuta" required
                                class="w-full bg-surface-container border border-outline-variant/30 rounded-xl py-3 px-4 text-sm text-on-surface focus:ring-2 focus:ring-primary/20 outline-none transition-colors">
                                <option value="" disabled selected>Primero selecciona un camión arriba...</option>
                            </select>
                            <p class="text-[10px] text-on-surface-variant mt-1.5 ml-1"><span class="font-bold text-primary">★</span> Las rutas se filtran automáticamente según el centro del camión seleccionado.</p>
                        </div>
                    </div>

                    <!-- Map preview container: aparece cuando se selecciona una ruta -->
                    <div id="mapPreviewContainer" class="hidden overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest mt-4 shadow-inner relative transition-all">
                        <div id="mapPreviewCanvas" class="w-full h-[220px] bg-slate-100 z-0"></div>
                        <div id="mapLoading" class="absolute inset-0 bg-white/60 backdrop-blur-sm z-10 flex flex-col items-center justify-center hidden">
                            <span class="material-symbols-outlined text-primary text-3xl animate-spin">sync</span>
                            <span class="text-xs font-bold text-primary mt-2">Trazando ruta...</span>
                        </div>
                        <div class="p-3 bg-white border-t border-outline-variant/20 flex items-center justify-between z-20 relative">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-emerald-600 text-lg">route</span>
                                <div>
                                    <p id="mapRouteTitle" class="text-xs font-bold text-on-surface uppercase tracking-wide">C1 Norte → Z1</p>
                                    <p id="mapRouteDist" class="text-[10px] font-medium text-on-surface-variant">Distancia: 0 km</p>
                                </div>
                            </div>
                            <div class="px-2 py-1 bg-primary-container text-on-primary-container text-[10px] font-bold rounded-lg uppercase tracking-wide">
                                OSRM Ready
                            </div>
                        </div>
                    </div>

                    <div id="simulacionPanel" class="hidden border border-tertiary/30 bg-tertiary-container/10 rounded-2xl p-5 mt-4 shadow-sm transition-all">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="material-symbols-outlined text-tertiary text-xl">model_training</span>
                            <div>
                                <h4 class="text-sm font-extrabold text-on-surface">Simulación Estocástica de Tiempos (Monte Carlo)</h4>
                                <p class="text-[10px] text-on-surface-variant mt-0.5">10,000 iteraciones paramétricas: Tráfico + Semáforos + Accidentes</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4">
                            <div class="bg-white rounded-xl p-3 border border-outline-variant/20 text-center">
                                <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wide">Base (OSRM)</p>
                                <p id="simBase" class="text-xl font-black text-on-surface mt-1">-- min</p>
                            </div>
                            <div class="bg-white rounded-xl p-3 border border-tertiary/40 shadow-sm text-center">
                                <p class="text-[10px] font-bold text-tertiary uppercase tracking-wide">Promedio (µ)</p>
                                <p id="simAvg" class="text-xl font-black text-tertiary mt-1">-- min</p>
                            </div>
                            <div class="bg-error-container/20 rounded-xl p-3 border border-error/20 text-center">
                                <p class="text-[10px] font-bold text-error uppercase tracking-wide">Peor Caso (P95)</p>
                                <p id="simP95" class="text-xl font-black text-error mt-1">-- min</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 mt-2">
                        <button type="submit" id="btnAsignar"
                            class="w-full bg-primary hover:bg-primary/90 text-white py-3.5 rounded-xl font-bold text-sm transition-colors flex items-center justify-center gap-2 shadow-md">
                            <span class="material-symbols-outlined text-sm">send</span> Confirmar Asignación
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="lg:col-span-1">
            <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-3xl p-6 shadow-sm flex flex-col h-[500px]">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-outline-variant/10">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-on-surface-variant text-xl">list_alt</span>
                        <h3 class="font-bold text-on-surface text-sm">Estado de Flota</h3>
                    </div>
                    <span class="text-[10px] font-bold bg-surface-container px-2 py-1 rounded text-on-surface-variant"><?php echo count($camiones); ?> total</span>
                </div>

                <div class="space-y-3 overflow-y-auto pr-2 custom-scrollbar flex-1">
                    <?php foreach ($camiones as $cam):
                        $libre = strtolower($cam['estado']) === 'disponible' || $cam['estado'] === 'En Espera';
                        $enruta = strtolower($cam['estado']) === 'en ruta' || $cam['estado'] === 'En Ruta';
                        $st_color = $enruta ? 'text-amber-600' : ($libre ? 'text-emerald-600' : 'text-error');
                        $st_dot = $enruta ? 'bg-amber-500' : ($libre ? 'bg-emerald-400' : 'bg-error');
                        $bg_card = $enruta ? 'bg-amber-50 border-amber-200' : ($libre ? 'bg-emerald-50 border-emerald-100' : 'bg-surface-container border-outline-variant/10');
                    ?>
                    <div class="flex items-start gap-3 p-3 rounded-xl border <?php echo $bg_card; ?>">
                        <div class="relative mt-1">
                            <span class="w-2.5 h-2.5 rounded-full <?php echo $st_dot; ?> block <?php echo $enruta ? 'animate-pulse' : ''; ?>"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-center mb-0.5">
                                <p class="font-black text-sm text-on-surface"><?php echo htmlspecialchars($cam['id_camion']); ?></p>
                                <span class="text-[9px] font-bold <?php echo $st_color; ?> uppercase tracking-wide"><?php echo $cam['estado']; ?></span>
                            </div>
                            <p class="text-[10px] text-on-surface-variant">Cap: <?php echo $cam['capacidad']; ?> paq · Centro <?php echo htmlspecialchars($cam['centro_base']); ?></p>
                            <?php if ($enruta && $cam['ruta_asignada'] !== 'Sin Asignar'): ?>
                            <p class="text-[10px] text-amber-600 font-bold mt-1 truncate">→ <?php echo htmlspecialchars($cam['ruta_asignada']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="tab-liberar" class="tab-content hidden">
    <div class="bg-surface-container-lowest border border-outline-variant/10 rounded-3xl p-6 shadow-sm flex flex-col">
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-amber-500" style="font-variation-settings:'FILL' 1;">remove_road</span>
            <div>
                <h4 class="font-bold text-on-surface">Liberar Camión</h4>
                <p class="text-xs text-on-surface-variant">Devuelve el camión a disponible.</p>
            </div>
        </div>

        <div class="space-y-2 flex-1 mb-4">
            <?php
            $en_ruta_list = array_filter($camiones, fn($c) => strtolower($c['estado']) === 'en ruta' || $c['estado'] === 'En Ruta');
            if (empty($en_ruta_list)):
            ?>
            <div class="flex flex-col items-center justify-center py-8 text-center text-on-surface-variant opacity-60">
                <span class="material-symbols-outlined text-3xl mb-2">check_circle</span>
                <p class="text-sm font-medium">Todos los camiones están disponibles</p>
            </div>
            <?php else: foreach ($en_ruta_list as $cam):
                $cfg   = $centro_card_cfg[$cam['centro_base']] ?? ['badge'=>'bg-surface-container text-on-surface border-outline','icon'=>'text-primary'];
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

        <div class="border-t border-surface-container pt-4">
            <div class="grid grid-cols-2 gap-2">
                <div class="text-center p-2 bg-emerald-50 border border-emerald-200 rounded-xl">
                    <p class="text-2xl font-black text-emerald-700"><?php echo $n_libres; ?></p>
                    <p class="text-[9px] text-emerald-600 font-bold uppercase tracking-wide">Disponibles</p>
                </div>
                <div class="text-center p-2 bg-amber-50 border border-amber-200 rounded-xl">
                    <p class="text-2xl font-black text-amber-600"><?php echo $n_ruta; ?></p>
                    <p class="text-[9px] text-amber-600 font-bold uppercase tracking-wide">En Ruta</p>
                </div>
            </div>
        </div>
    </div>
</div>
</div><!-- /p-8 -->

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>

<!-- Shadcn-style Tooltip para camiones (fuera del flujo principal) -->
<div id="shadcn-tooltip" class="fixed z-50 hidden opacity-0 transition-opacity duration-200 pointer-events-none w-56 rounded-lg border border-outline-variant/30 bg-surface-container-lowest px-4 py-3 shadow-lg">
    <ul class="grid gap-3 text-xs" id="shadcn-tooltip-content">
    </ul>
</div>

<script>
// Datos de rutas por centro (JSON desde PHP)
const todosLasRutas = <?php echo json_encode($rutas_js); ?>;
const rutasPorCentro = {};
todosLasRutas.forEach(r => {
    if (!rutasPorCentro[r.centro]) rutasPorCentro[r.centro] = [];
    rutasPorCentro[r.centro].push(r);
});

// Coordenadas geográficas estáticas de los Nodos
const MAP_NODES = {
  C1: { lng:-89.6230, lat:21.0050 }, C2: { lng:-89.6800, lat:20.9380 }, C3: { lng:-89.5620, lat:20.9250 },
  Z1: { lng:-89.6380, lat:21.0520 }, Z2: { lng:-89.7200, lat:21.0050 }, Z3: { lng:-89.4920, lat:20.9150 },
  Z4: { lng:-89.5280, lat:20.8780 }, Z5: { lng:-89.6430, lat:20.8560 }
};

let mapPreview = null;
let mapMarkers = [];

const selectRutaEl = document.getElementById('selectRuta');
if (selectRutaEl) {
  selectRutaEl.addEventListener('change', async function(e) {
    const rutaId = parseInt(this.value);
    const rutaData = todosLasRutas.find(r => r.id === rutaId);
    if(!rutaData) return;
    
    // Mostrar contenedor y loading
    document.getElementById('mapPreviewContainer').classList.remove('hidden');
    document.getElementById('mapLoading').classList.remove('hidden');
    document.getElementById('mapRouteTitle').textContent = `${rutaData.centro} → ${rutaData.zona}`;
    document.getElementById('mapRouteDist').textContent = `Distancia: ${rutaData.dist} km | Carga: ${rutaData.alloc} paq`;

    // Inicializar mapa si no existe
    if (!mapPreview) {
        mapPreview = new maplibregl.Map({
            container: 'mapPreviewCanvas',
            style: 'https://basemaps.cartocdn.com/gl/positron-gl-style/style.json',
            center: [-89.6230, 20.9580],
            zoom: 10,
            interactive: false
        });
        await new Promise(resolve => mapPreview.on('load', resolve));
    }

    // Limpiar capa anterior
    if (mapPreview.getLayer && mapPreview.getLayer('route-line')) mapPreview.removeLayer('route-line');
    if (mapPreview.getSource && mapPreview.getSource('route')) mapPreview.removeSource('route');
    mapMarkers.forEach(m => m.remove()); mapMarkers = [];

    const from = MAP_NODES[rutaData.centro];
    const to = MAP_NODES[rutaData.zona.split(' ')[0]] || MAP_NODES[rutaData.zona] || MAP_NODES['Z1']; 
    if (!from || !to) { document.getElementById('mapLoading').classList.add('hidden'); return; }

        // Crear elemento DOM para el Centro (Cuadrado Azul Oscuro)
        const elCentro = document.createElement('div');
        elCentro.innerHTML = `
            <div style="
                width:34px;height:34px;
                background:#1B3A57;
                border-radius:8px;
                border:2px solid white;
                box-shadow:0 4px 12px rgba(27,58,87,.4);
                display:flex;align-items:center;justify-content:center;
                font-family:Manrope, sans-serif;
            ">
                <span style="color:white;font-size:11px;font-weight:900;">${rutaData.centro}</span>
            </div>`;

        // Crear elemento DOM para la Zona (Círculo Esmeralda)
        const elZona = document.createElement('div');
        const zonaId = rutaData.zona.split(' ')[0]; // Extrae 'Z1' del string completo
        elZona.innerHTML = `
            <div style="
                width:28px;height:28px;
                background:#10B981;
                border-radius:50%;
                border:2px solid white;
                box-shadow:0 4px 12px rgba(16,185,129,.4);
                display:flex;align-items:center;justify-content:center;
                font-family:Manrope, sans-serif;
            ">
                <span style="color:white;font-size:9px;font-weight:900;">${zonaId}</span>
            </div>`;

        // Dibujar Marcadores Personalizados
        mapMarkers.push(new maplibregl.Marker({element: elCentro}).setLngLat([from.lng, from.lat]).addTo(mapPreview));
        mapMarkers.push(new maplibregl.Marker({element: elZona}).setLngLat([to.lng, to.lat]).addTo(mapPreview));

    // Ajustar cámara a los dos puntos
    const bounds = new maplibregl.LngLatBounds([from.lng, from.lat], [from.lng, from.lat]).extend([to.lng, to.lat]);
    mapPreview.fitBounds(bounds, { padding: 40, duration: 0 });

    // Fetch OSRM
    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${to.lng},${to.lat}?overview=full&geometries=geojson`;
        const res = await fetch(url);
        const data = await res.json();
        const coords = data.routes[0].geometry.coordinates;
        const durationSec = data.routes[0].duration || 0;
        const baseMin = durationSec / 60;

        // ─── Simulación Monte Carlo de Tiempos de Entrega ───
        const iterations = 10000;
        let results = [];
        for(let i=0; i<iterations; i++) {
            let simTime = baseMin;
            // 1. Semáforos e intersecciones (0 a 5 mins)
            simTime += Math.random() * 5;
            // 2. Tráfico / Hora pico (0 a 15 mins, sesgado hacia tiempos bajos)
            simTime += (Math.random() * 15) * (Math.random() > 0.6 ? 1 : 0.3);
            // 3. Evento fortuito / Accidente (3% chance de añadir 20 a 45 mins)
            if (Math.random() < 0.03) {
                simTime += 20 + (Math.random() * 25);
            }
            results.push(simTime);
        }

        results.sort((a,b) => a-b);
        const avgSim = results.reduce((a,b)=>a+b, 0) / iterations;
        const p95Sim = results[Math.floor(iterations * 0.95)]; // Percentil 95
        document.getElementById('inputMinutosSimulados').value = Math.round(p95Sim);

        // Mostrar resultados en la UI
        document.getElementById('simulacionPanel').classList.remove('hidden');
        document.getElementById('simBase').textContent = Math.round(baseMin) + ' min';
        document.getElementById('simAvg').textContent = Math.round(avgSim) + ' min';
        document.getElementById('simP95').textContent = Math.round(p95Sim) + ' min';
        // ────────────────────────────────────────────────────

        mapPreview.addSource('route', { type: 'geojson', data: { type: 'Feature', geometry: { type: 'LineString', coordinates: coords } } });
        mapPreview.addLayer({
            id: 'route-line', type: 'line', source: 'route',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: { 'line-color': '#4285F4', 'line-width': 5, 'line-opacity': 0.8 }
        });
    } catch (err) {
        console.error("OSRM Error", err);
    }
    document.getElementById('mapLoading').classList.add('hidden');
  });
}

/**
 * Actualiza el dropdown de rutas según el camión seleccionado
 */
function actualizarRutasDisponibles() {
    const selectCamion = document.getElementById('selectCamion');
    const selectRuta = document.getElementById('selectRuta');
    const option = selectCamion.options[selectCamion.selectedIndex];
    // Ocultar el mapa siempre que se cambie de camión para limpiar el contexto visual
    const mapContainer = document.getElementById('mapPreviewContainer');
    if (mapContainer) {
        mapContainer.classList.add('hidden');
    }
    const simulacionPanel = document.getElementById('simulacionPanel');
    if (simulacionPanel) simulacionPanel.classList.add('hidden');
    
    if (!option || !option.value) {
        selectRuta.innerHTML = '<option value="" disabled selected>Primero selecciona un camión...</option>';
        selectRuta.classList.add('bg-surface-container');
        selectRuta.classList.remove('bg-white');
        return;
    }

    const centro = option.dataset.centro;
    selectRuta.classList.remove('bg-surface-container');
    selectRuta.classList.add('bg-white');
    selectRuta.innerHTML = '<option value="" disabled selected>Elige una ruta recomendada para la zona...</option>';

    // Filtrar rutas óptimas para este centro y ordenarlas por carga
    const rutasOptimas = (rutasPorCentro[centro] || []).filter(r => r.optima).sort((a, b) => b.alloc - a.alloc);

    if (rutasOptimas.length === 0) {
        selectRuta.innerHTML = '<option value="" disabled selected>No hay rutas óptimas pendientes para este centro hoy.</option>';
        return;
    }

    rutasOptimas.forEach(ruta => {
        const opt = document.createElement('option');
        opt.value = ruta.id;
        opt.textContent = `★ Hacia ${ruta.zona} (${ruta.dist} km) — Carga: ${ruta.alloc} paquetes`;
        selectRuta.appendChild(opt);
    });
}

// ── Funciones de Tab navegación ────────────────────────────
function moveUnderline(btn) {
    const underline = document.getElementById('tabUnderline');
    if (!btn || !underline) return;
    underline.style.width = btn.offsetWidth + 'px';
    underline.style.left = btn.offsetLeft + 'px';
}

function switchTab(tab, btn) {
    const tabs = document.querySelectorAll('.tab-content');
    const btns = document.querySelectorAll('#tabsNav .tab-btn');

    tabs.forEach(t => t.classList.add('hidden'));
    btns.forEach(b => b.classList.remove('active'));

    document.getElementById('tab-' + tab).classList.remove('hidden');
    if (btn) btn.classList.add('active');
    moveUnderline(btn || document.querySelector('#tabsNav .tab-btn.active'));
}

document.addEventListener('DOMContentLoaded', function() {
    const activeTab = document.querySelector('#tabsNav .tab-btn.active');
    moveUnderline(activeTab);
});

// ── Lógica de Tooltip estilo Shadcn para SVG ────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const tooltip = document.getElementById('shadcn-tooltip');
    const content = document.getElementById('shadcn-tooltip-content');

    if (!tooltip || !content) return;

    document.querySelectorAll('.has-tooltip').forEach(el => {
        el.addEventListener('mouseenter', (e) => {
            const camion = el.dataset.camion;
            const tipo = el.dataset.tipo;
            const ruta = el.dataset.ruta;
            const paq = el.dataset.paquetes;

            content.innerHTML = `
                <li class="grid gap-0.5">
                    <span class="text-on-surface-variant font-medium">Unidad en Tránsito</span>
                    <span class="font-bold text-on-surface text-sm">${camion} <span class="font-normal text-xs opacity-70">(${tipo})</span></span>
                </li>
                <li class="grid gap-0.5">
                    <span class="text-on-surface-variant font-medium">Ruta Asignada</span>
                    <span class="font-bold text-primary">${ruta}</span>
                </li>
                <li class="grid gap-0.5">
                    <span class="text-on-surface-variant font-medium">Carga Óptima</span>
                    <span class="font-bold text-emerald-600">${paq} paquetes transportados</span>
                </li>
            `;
            
            tooltip.classList.remove('hidden');
            // Pequeño delay para permitir que el display block aplique antes de la opacidad (Fade-in)
            setTimeout(() => tooltip.classList.remove('opacity-0'), 10);
        });

        el.addEventListener('mousemove', (e) => {
            // Posicionar el tooltip un poco a la derecha y abajo del cursor
            tooltip.style.left = (e.clientX + 15) + 'px';
            tooltip.style.top = (e.clientY + 15) + 'px';
        });

        el.addEventListener('mouseleave', () => {
            tooltip.classList.add('opacity-0');
            // Esperar a que termine la transición para ocultarlo
            setTimeout(() => tooltip.classList.add('hidden'), 200);
        });
    });
});

</script>
</body>
</html>