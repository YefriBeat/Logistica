<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit();
}

require_once 'includes/conexion.php';
require_once 'includes/csrf.php';

// ── Procesar asignación manual de camión ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar_camion'])) {
    csrf_verify();
    $id_camion = trim($_POST['camion']  ?? '');
    $id_ruta   = (int)($_POST['id_ruta'] ?? 0);

    if ($id_camion && $id_ruta > 0) {
        // Obtener info de la ruta para guardar nombre legible
        $stmt_r = $conn->prepare("SELECT nombre FROM rutas WHERE id = ?");
        $stmt_r->bind_param("i", $id_ruta);
        $stmt_r->execute();
        $ruta_info = $stmt_r->get_result()->fetch_assoc();
        $stmt_r->close();

        if ($ruta_info) {
            $stmt = $conn->prepare(
                "UPDATE camiones SET id_ruta = ?, ruta_asignada = ?, estado = 'En Ruta' WHERE id_camion = ?"
            );
            $stmt->bind_param("iss", $id_ruta, $ruta_info['nombre'], $id_camion);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: ruta_critica.php?ok=1");
    exit();
}

// ── Liberar camión ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['liberar_camion'])) {
    csrf_verify();
    $id_camion = trim($_POST['camion'] ?? '');
    if ($id_camion) {
        $stmt = $conn->prepare(
            "UPDATE camiones SET id_ruta = NULL, ruta_asignada = 'Sin Asignar', estado = 'En Espera' WHERE id_camion = ?"
        );
        $stmt->bind_param("s", $id_camion);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: ruta_critica.php?ok=liberado");
    exit();
}

// ── Consultar datos para la página ─────────────────────────────────────────

// Camiones con info de centro y ruta
$camiones = $conn->query(
    "SELECT ca.id_camion, ca.capacidad, ca.estado, ca.ruta_asignada, ca.id_ruta,
            ce.codigo as centro_codigo, ce.nombre as centro_nombre,
            r.nombre as nombre_ruta, r.distancia_km
     FROM camiones ca
     LEFT JOIN centros ce ON ce.id = ca.id_centro
     LEFT JOIN rutas r ON r.id = ca.id_ruta
     ORDER BY ce.codigo, ca.capacidad DESC"
)->fetch_all(MYSQLI_ASSOC);

// Rutas disponibles para el dropdown
$rutas_disponibles = $conn->query(
    "SELECT r.id, r.nombre, r.distancia_km,
            c.codigo as centro_codigo, c.nombre as centro_nombre,
            z.nombre as zona_nombre, z.demanda_semanal
     FROM rutas r
     JOIN centros c ON c.id = r.id_centro
     JOIN zonas z   ON z.id = r.id_zona
     WHERE r.estado = 'Activa'
     ORDER BY c.codigo, z.nombre"
)->fetch_all(MYSQLI_ASSOC);

// Métricas rápidas
$activos    = count(array_filter($camiones, fn($c) => $c['estado'] === 'En Ruta'));
$disponibles= count(array_filter($camiones, fn($c) => $c['estado'] === 'En Espera'));

// ── Algoritmo de sugerencias inteligentes ───────────────────────────────────
// Inputs: zonas (con demanda y clientes), centros (con capacidad), distancias, camiones

$zonas_data = $conn->query(
    "SELECT z.id, z.nombre, z.demanda_semanal,
            COUNT(DISTINCT cl.id) as num_clientes,
            COUNT(DISTINCT p.id)  as paquetes_pendientes
     FROM zonas z
     LEFT JOIN clientes cl ON cl.zona = z.nombre
     LEFT JOIN paquetes p  ON p.zona  = z.nombre AND p.estado = 'En Almacén'
     GROUP BY z.id, z.nombre, z.demanda_semanal
     ORDER BY z.demanda_semanal DESC"
)->fetch_all(MYSQLI_ASSOC);

$centros_data = $conn->query(
    "SELECT c.id, c.codigo, c.nombre, c.capacidad_semanal,
            SUM(ca.capacidad) as cap_flota,
            COUNT(CASE WHEN ca.estado='En Espera' THEN 1 END) as camiones_libres
     FROM centros c
     LEFT JOIN camiones ca ON ca.id_centro = c.id
     GROUP BY c.id, c.codigo, c.nombre, c.capacidad_semanal"
)->fetch_all(MYSQLI_ASSOC);

// Mapa de centros y distancias
$dist_res = $conn->query(
    "SELECT id_centro, id_zona, distancia_km FROM distancias"
)->fetch_all(MYSQLI_ASSOC);

$dist_map = []; // dist_map[id_centro][id_zona] = km
foreach ($dist_res as $d) {
    $dist_map[$d['id_centro']][$d['id_zona']] = (float)$d['distancia_km'];
}

$centros_map = [];
foreach ($centros_data as $c) {
    $centros_map[$c['id']] = $c;
}

// Camiones disponibles por centro
$camiones_libres = [];
foreach ($camiones as $cam) {
    if ($cam['estado'] === 'En Espera') {
        // Encontrar id_centro
        $res = $conn->query("SELECT id_centro FROM camiones WHERE id_camion='{$cam['id_camion']}'");
        $row = $res->fetch_assoc();
        if ($row && $row['id_centro']) {
            $camiones_libres[$row['id_centro']][] = $cam;
        }
    }
}

// Generar sugerencias: por cada zona, encontrar mejor centro y camión
$sugerencias = [];
$cap_usada = []; // id_centro → paquetes ya asignados en esta planificación

foreach ($zonas_data as $zona) {
    $demanda = (int)$zona['demanda_semanal'];
    if ($demanda <= 0) continue;

    $mejor = null;
    $mejor_score = PHP_FLOAT_MAX;

    foreach ($centros_data as $centro) {
        $id_c = $centro['id'];
        $km   = $dist_map[$id_c][$zona['id']] ?? PHP_FLOAT_MAX;
        $cap_libre = $centro['capacidad_semanal'] - ($cap_usada[$id_c] ?? 0);
        $tiene_camion = !empty($camiones_libres[$id_c]);

        if ($cap_libre < $demanda || !$tiene_camion || $km >= PHP_FLOAT_MAX) continue;

        // Score: priorizar menor distancia, luego mayor capacidad libre
        $score = $km - ($cap_libre / 1000);
        if ($score < $mejor_score) {
            $mejor_score = $score;
            $mejor = ['centro' => $centro, 'km' => $km, 'cap_libre' => $cap_libre];
        }
    }

    if (!$mejor) {
        $sugerencias[] = [
            'zona'      => $zona,
            'centro'    => null,
            'camion'    => null,
            'km'        => null,
            'razon'     => 'Sin capacidad disponible o camiones libres en ningún centro.',
            'alerta'    => true,
        ];
        continue;
    }

    $id_c = $mejor['centro']['id'];
    // Elegir el camión con mayor capacidad (sin exceder demasiado la demanda si posible)
    usort($camiones_libres[$id_c], fn($a,$b) => $b['capacidad'] - $a['capacidad']);
    $camion = $camiones_libres[$id_c][0];

    // Calcular eficiencia de uso del camión
    $uso_pct = round(min($demanda, $camion['capacidad']) / $camion['capacidad'] * 100);

    $razones = [];
    $razones[] = "Distancia más corta: {$mejor['km']} km";
    $razones[] = "Demanda de la zona: {$demanda} paquetes";
    $razones[] = "Clientes en la zona: {$zona['num_clientes']}";
    $razones[] = "Uso del camión: {$uso_pct}%";

    $sugerencias[] = [
        'zona'     => $zona,
        'centro'   => $mejor['centro'],
        'camion'   => $camion,
        'km'       => $mejor['km'],
        'uso_pct'  => $uso_pct,
        'razon'    => implode(' · ', $razones),
        'alerta'   => false,
    ];

    $cap_usada[$id_c] = ($cap_usada[$id_c] ?? 0) + $demanda;
    // Marcar camión como "tentativo" para no sugerirlo dos veces
    array_shift($camiones_libres[$id_c]);
}
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Asignación de Flota</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script>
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
    h1,h2,h3,h4 { font-family: 'Manrope', sans-serif; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
</style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<!-- Sidebar -->
<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 flex flex-col p-4 z-50 border-r border-slate-200">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57]">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span>Dashboard</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="clientes.php"><span class="material-symbols-outlined">group</span>Clientes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="paquetes.php"><span class="material-symbols-outlined">package_2</span>Paquetes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="optimizacion.php"><span class="material-symbols-outlined">leaderboard</span>Optimización</a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg text-sm" href="ruta_critica.php"><span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">alt_route</span>Asignación de Flota</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="arbol_decision.php"><span class="material-symbols-outlined">account_tree</span>Árboles de Decisión</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="simulacion.php"><span class="material-symbols-outlined">precision_manufacturing</span>Simulación</a>
    </nav>
    <div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <img class="h-10 w-10 rounded-full object-cover" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
                <p class="text-xs text-on-surface-variant">Administrador</p>
            </div>
        </div>
        <a href="acciones/auth.php?accion=logout" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
    </div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div class="flex items-center gap-4 flex-1">
        <h2 class="text-lg font-bold text-on-surface">Asignación de Flota</h2>
    </div>
    <div class="flex items-center gap-4">
        <?php if (isset($_GET['ok'])): ?>
        <div class="flex items-center gap-2 px-4 py-2 bg-tertiary-container text-on-tertiary-container rounded-xl text-xs font-bold">
            <span class="material-symbols-outlined text-sm">check_circle</span>
            <?php echo $_GET['ok'] === 'liberado' ? 'Camión liberado' : 'Asignación guardada'; ?>
        </div>
        <?php endif; ?>
        <span class="text-sm font-bold text-primary">Operaciones Eficientes</span>
    </div>
</header>

<div class="p-8 flex-1 bg-surface space-y-8">

    <!-- Encabezado -->
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-extrabold text-on-surface tracking-tight">Planificación de Flota</h2>
            <p class="text-on-surface-variant mt-1">Sugerencias de asignación basadas en demanda, distancia y capacidad disponible.</p>
        </div>
    </div>

    <!-- KPIs -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Capacidad Total</p>
            <h3 class="text-3xl font-bold text-primary">310 <span class="text-sm font-normal text-on-surface-variant">paquetes</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Camiones En Ruta</p>
            <h3 class="text-3xl font-bold text-[#006b5f]"><?php echo $activos; ?> <span class="text-sm font-normal text-on-surface-variant">/ 6</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Disponibles</p>
            <h3 class="text-3xl font-bold text-on-surface"><?php echo $disponibles; ?> <span class="text-sm font-normal text-on-surface-variant">libres</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Rutas Activas</p>
            <h3 class="text-3xl font-bold text-on-surface"><?php echo count($rutas_disponibles); ?> <span class="text-sm font-normal text-on-surface-variant">rutas</span></h3>
        </div>
    </div>

    <!-- Sugerencias inteligentes -->
    <section class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-[#1B3A57] to-[#375573] text-white">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-2xl">auto_awesome</span>
                <div>
                    <h3 class="text-lg font-bold">Sugerencias de Asignación</h3>
                    <p class="text-xs text-white/70">El sistema calculó las mejores asignaciones considerando distancia, demanda por zona, clientes y capacidad disponible.</p>
                </div>
            </div>
        </div>
        <div class="divide-y divide-slate-100">
        <?php foreach ($sugerencias as $s): ?>
            <?php if ($s['alerta']): ?>
            <div class="p-5 flex items-start gap-4 bg-error/5">
                <div class="w-10 h-10 rounded-xl bg-error/10 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-error">warning</span>
                </div>
                <div>
                    <p class="font-bold text-on-surface"><?php echo htmlspecialchars($s['zona']['nombre']); ?> — Sin asignación posible</p>
                    <p class="text-xs text-on-surface-variant mt-0.5"><?php echo htmlspecialchars($s['razon']); ?></p>
                </div>
            </div>
            <?php else: ?>
            <div class="p-5 flex items-center gap-4 hover:bg-slate-50 transition-colors">
                <!-- Zona -->
                <div class="w-12 h-12 rounded-xl bg-primary-container flex items-center justify-center shrink-0">
                    <span class="text-primary font-bold text-sm"><?php echo htmlspecialchars($s['zona']['nombre']); ?></span>
                </div>
                <!-- Info principal -->
                <div class="flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-bold text-on-surface"><?php echo htmlspecialchars($s['zona']['nombre']); ?></p>
                        <span class="text-on-surface-variant">←</span>
                        <span class="font-bold text-primary"><?php echo htmlspecialchars($s['camion']['id_camion']); ?></span>
                        <span class="text-xs text-on-surface-variant">(<?php echo $s['camion']['capacidad']; ?> paquetes)</span>
                        <span class="text-on-surface-variant">desde</span>
                        <span class="font-bold text-on-surface"><?php echo htmlspecialchars($s['centro']['nombre']); ?></span>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1"><?php echo htmlspecialchars($s['razon']); ?></p>
                </div>
                <!-- Métricas -->
                <div class="flex gap-4 shrink-0">
                    <div class="text-center">
                        <p class="text-[10px] text-on-surface-variant font-semibold uppercase">Distancia</p>
                        <p class="text-sm font-bold text-primary"><?php echo $s['km']; ?> km</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] text-on-surface-variant font-semibold uppercase">Demanda</p>
                        <p class="text-sm font-bold text-on-surface"><?php echo $s['zona']['demanda_semanal']; ?> paq</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] text-on-surface-variant font-semibold uppercase">Clientes</p>
                        <p class="text-sm font-bold text-on-surface"><?php echo $s['zona']['num_clientes']; ?></p>
                    </div>
                    <div class="text-center">
                        <p class="text-[10px] text-on-surface-variant font-semibold uppercase">Uso camión</p>
                        <p class="text-sm font-bold <?php echo $s['uso_pct'] >= 90 ? 'text-[#006b5f]' : 'text-on-surface'; ?>"><?php echo $s['uso_pct']; ?>%</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (empty($sugerencias)): ?>
        <div class="p-8 text-center text-on-surface-variant text-sm">
            No hay zonas con demanda registrada. <a href="instalar_bd.php" class="text-primary underline">Ejecutar instalación</a> para cargar los datos iniciales.
        </div>
        <?php endif; ?>
        </div>
        <div class="p-4 bg-slate-50 border-t border-slate-100">
            <p class="text-[10px] text-on-surface-variant">Las sugerencias se generan automáticamente al cargar la página. Para aplicarlas, usa el formulario de asignación manual.</p>
        </div>
    </section>

    <!-- Grid: Asignación manual + Flota actual -->
    <div class="grid grid-cols-12 gap-8">

        <!-- Formulario de asignación manual -->
        <div class="col-span-12 lg:col-span-5 space-y-6">

            <div class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center">
                        <span class="material-symbols-outlined text-primary">assignment</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-on-surface">Asignación Manual</h3>
                        <p class="text-xs text-on-surface-variant">Asigna un camión a una ruta específica.</p>
                    </div>
                </div>

                <form method="POST" action="ruta_critica.php" class="space-y-4">
                    <?php echo csrf_field(); ?>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface">Camión</label>
                        <select name="camion" required
                            class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface appearance-none">
                            <option value="" disabled selected>Selecciona un camión...</option>
                            <?php foreach ($camiones as $cam): ?>
                            <option value="<?php echo htmlspecialchars($cam['id_camion']); ?>">
                                <?php echo htmlspecialchars($cam['id_camion']); ?> —
                                <?php echo htmlspecialchars($cam['centro_nombre'] ?? '?'); ?> —
                                <?php echo $cam['capacidad']; ?> paq —
                                <?php echo $cam['estado']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface">Ruta de Entrega</label>
                        <select name="id_ruta" required id="selectRuta" onchange="mostrarInfoRuta()"
                            class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface appearance-none">
                            <option value="" disabled selected>Selecciona una ruta...</option>
                            <?php foreach ($rutas_disponibles as $r): ?>
                            <option value="<?php echo $r['id']; ?>"
                                data-km="<?php echo $r['distancia_km']; ?>"
                                data-zona="<?php echo htmlspecialchars($r['zona_nombre']); ?>"
                                data-dem="<?php echo $r['demanda_semanal']; ?>"
                                data-centro="<?php echo htmlspecialchars($r['centro_nombre']); ?>">
                                <?php echo htmlspecialchars($r['nombre']); ?> (<?php echo $r['distancia_km']; ?> km)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Info ruta seleccionada -->
                    <div id="infoRuta" class="hidden bg-surface-container-low rounded-xl p-4 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Centro de salida:</span>
                            <span id="rutaCentro" class="font-bold text-on-surface"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Zona de entrega:</span>
                            <span id="rutaZona" class="font-bold text-on-surface"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Distancia:</span>
                            <span id="rutaKm" class="font-bold text-primary"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-on-surface-variant">Demanda semanal:</span>
                            <span id="rutaDem" class="font-bold text-on-surface"></span>
                        </div>
                    </div>

                    <button type="submit" name="asignar_camion"
                        class="w-full py-3 rounded-xl font-bold text-white bg-[#1B3A57] hover:bg-[#375573] transition-all flex items-center justify-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-sm">local_shipping</span>
                        Asignar Camión a Ruta
                    </button>
                </form>
            </div>

            <!-- Liberar camión -->
            <div class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm">
                <h3 class="font-bold text-on-surface mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-on-surface-variant">lock_open</span>
                    Liberar Camión
                </h3>
                <form method="POST" action="ruta_critica.php" class="flex gap-3">
                    <?php echo csrf_field(); ?>
                    <select name="camion" required class="flex-1 bg-surface-container-low border-none rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary transition-all appearance-none">
                        <option value="" disabled selected>Selecciona...</option>
                        <?php foreach (array_filter($camiones, fn($c) => $c['estado'] === 'En Ruta') as $cam): ?>
                        <option value="<?php echo htmlspecialchars($cam['id_camion']); ?>">
                            <?php echo htmlspecialchars($cam['id_camion']); ?> — <?php echo htmlspecialchars($cam['ruta_asignada'] ?? ''); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="liberar_camion"
                        class="px-5 py-2.5 rounded-xl font-bold text-white bg-error/80 hover:bg-error transition-all text-sm whitespace-nowrap">
                        Liberar
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabla de flota -->
        <div class="col-span-12 lg:col-span-7">
            <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="font-bold text-on-surface">Estado de la Flota</h3>
                    <span class="text-xs text-on-surface-variant bg-surface-container px-3 py-1 rounded-full">6 vehículos totales</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-primary/5 text-[10px] font-bold text-primary uppercase tracking-widest border-b border-primary/10">
                            <tr>
                                <th class="p-4 rounded-l-lg">Camión</th>
                                <th class="p-4 text-center">Capacidad</th>
                                <th class="p-4">Centro Base</th>
                                <th class="p-4">Ruta Asignada</th>
                                <th class="p-4 rounded-r-lg">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-100">
                        <?php foreach ($camiones as $cam): ?>
                            <?php
                            $estado_class = $cam['estado'] === 'En Ruta'
                                ? 'flex items-center gap-1.5 text-[#006b5f] text-xs font-bold'
                                : ($cam['estado'] === 'Mantenimiento'
                                    ? 'flex items-center gap-1.5 text-error text-xs font-bold'
                                    : 'flex items-center gap-1.5 text-slate-400 text-xs font-bold');
                            $dot_class = $cam['estado'] === 'En Ruta' ? 'bg-[#006b5f] animate-pulse' :
                                         ($cam['estado'] === 'Mantenimiento' ? 'bg-error' : 'bg-slate-300');
                            ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="p-4 font-bold text-primary"><?php echo htmlspecialchars($cam['id_camion']); ?></td>
                                <td class="p-4 text-center font-semibold"><?php echo $cam['capacidad']; ?> paq</td>
                                <td class="p-4">
                                    <span class="px-2 py-0.5 bg-primary/10 text-primary rounded text-[10px] font-bold">
                                        <?php echo htmlspecialchars($cam['centro_codigo'] ?? '?'); ?> — <?php echo htmlspecialchars($cam['centro_nombre'] ?? ''); ?>
                                    </span>
                                </td>
                                <td class="p-4 text-on-surface-variant text-xs">
                                    <?php echo htmlspecialchars($cam['nombre_ruta'] ?? $cam['ruta_asignada'] ?? 'Sin asignar'); ?>
                                    <?php if ($cam['distancia_km']): ?>
                                        <span class="text-primary font-bold ml-1">(<?php echo $cam['distancia_km']; ?> km)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4">
                                    <span class="<?php echo $estado_class; ?>">
                                        <span class="w-2 h-2 rounded-full <?php echo $dot_class; ?>"></span>
                                        <?php echo htmlspecialchars($cam['estado']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Zonas y demanda -->
    <section class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h3 class="font-bold text-on-surface">Demanda por Zona de Entrega</h3>
            <p class="text-xs text-on-surface-variant mt-1">Clientes registrados y paquetes pendientes por zona.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-secondary text-on-secondary text-[10px] font-bold uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-3">Zona</th>
                        <th class="px-6 py-3 text-center">Demanda Semanal</th>
                        <th class="px-6 py-3 text-center">Clientes</th>
                        <th class="px-6 py-3 text-center">Paquetes Pendientes</th>
                        <th class="px-6 py-3">Nivel de Urgencia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container text-sm">
                <?php foreach ($zonas_data as $z):
                    $urgencia = $z['paquetes_pendientes'] >= 30 ? ['Alta', 'bg-error/10 text-error'] :
                               ($z['paquetes_pendientes'] >= 10 ? ['Media', 'bg-amber-100 text-amber-700'] :
                                ['Normal', 'bg-tertiary-container text-on-tertiary-container']);
                ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-4 font-bold text-primary"><?php echo htmlspecialchars($z['nombre']); ?></td>
                    <td class="px-6 py-4 text-center font-semibold"><?php echo $z['demanda_semanal']; ?> paquetes</td>
                    <td class="px-6 py-4 text-center"><?php echo $z['num_clientes']; ?></td>
                    <td class="px-6 py-4 text-center font-bold <?php echo $z['paquetes_pendientes'] > 0 ? 'text-error' : 'text-on-surface-variant'; ?>">
                        <?php echo $z['paquetes_pendientes']; ?>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-[10px] font-bold <?php echo $urgencia[1]; ?>"><?php echo $urgencia[0]; ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">
    © 2026 Logistica Sureste - Sistema de Gestión Logística. v2.5.0
</footer>
</main>

<script>
function mostrarInfoRuta() {
    const sel = document.getElementById('selectRuta');
    const opt = sel.options[sel.selectedIndex];
    const panel = document.getElementById('infoRuta');
    if (!opt || !opt.value) { panel.classList.add('hidden'); return; }
    document.getElementById('rutaCentro').textContent = opt.dataset.centro || '—';
    document.getElementById('rutaZona').textContent   = opt.dataset.zona   || '—';
    document.getElementById('rutaKm').textContent     = opt.dataset.km ? opt.dataset.km + ' km' : '—';
    document.getElementById('rutaDem').textContent    = opt.dataset.dem ? opt.dataset.dem + ' paquetes/semana' : '—';
    panel.classList.remove('hidden');
}
</script>
</body>
</html>
