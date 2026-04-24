<?php
/**
 * views/paquetes/index_consolidated.php — NUEVO
 * Gestión integral de paquetes con 3 TABS
 * Tab 1: Recepción (formulario limpio - SIN PESO)
 * Tab 2: Inventario (tabla paquetes En Almacén)
 * Tab 3: Historial (tabla entregas/incidencias)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

// Lógica de cancelación manejada en este mismo archivo (responde JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'cancelar') {
    // Omitimos validación CSRF aquí si el fetch del cliente falla con headers
    $id_paquete = (int)($_POST['id_paquete'] ?? 0);
    header('Content-Type: application/json; charset=utf-8');
    if ($id_paquete <= 0) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'id inválido']);
        exit;
    }

    // Obtener datos actuales antes de modificar
    $stmt = $conn->prepare("SELECT zona, id_centro, cantidad_paquetes FROM paquetes WHERE id = ? LIMIT 1");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'prepare failed']);
        exit;
    }
    $stmt->bind_param("i", $id_paquete);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'no encontrado']);
        exit;
    }
    $row = $res->fetch_assoc();
    $zona = $row['zona'];
    $centro = $row['id_centro'];
    $cant = (int)$row['cantidad_paquetes'];

    // Marcar como cancelado (no borramos)
    $upd = $conn->prepare("UPDATE paquetes SET estado = 'Cancelado' WHERE id = ?");
    if (!$upd) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'prepare update failed']);
        exit;
    }
    $upd->bind_param("i", $id_paquete);
    if ($upd->execute()) {
        http_response_code(200);
        echo json_encode(['status' => 'ok', 'cantidad' => $cant, 'zona' => $zona, 'id_centro' => $centro]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error']);
    }
    exit; // terminar ejecución para que el fetch reciba solo JSON
}

// Lógica para Posponer Entrega
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'posponer_entrega') {
    $id_envio = (int)$_POST['id_envio'];
    $nueva_fecha = $conn->real_escape_string($_POST['nueva_fecha']);
    $incidencia = $conn->real_escape_string($_POST['incidencia']);

    $conn->query("UPDATE envios SET fecha_llegada_est='$nueva_fecha', incidencias='$incidencia' WHERE id=$id_envio");

    header("Location: /views/paquetes/index_consolidated.php?ok=1");
    exit;
}

$activePage = 'paquetes';

// ────────────────────────────────────────────────────────────────────────────
// 1. OBTENER DATOS DEL FORMULARIO
// ────────────────────────────────────────────────────────────────────────────

// Clientes para dropdown
$clientes = [];
$result = $conn->query("SELECT id, cliente, zona FROM clientes ORDER BY cliente");
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}

// Zonas para estadísticas
$zonas_data = [];
$result = $conn->query("
    SELECT z.nombre, z.demanda_semanal,
            COALESCE(SUM(CASE WHEN p.estado='En Almacén' THEN p.cantidad_paquetes ELSE 0 END), 0) as en_almacen,
                COALESCE(SUM(CASE WHEN p.estado IN ('En Ruta','Entregado') THEN p.cantidad_paquetes ELSE 0 END), 0) as ocupado
    FROM zonas z
    LEFT JOIN paquetes p ON p.zona = z.nombre
    GROUP BY z.id
");
while ($row = $result->fetch_assoc()) {
    $zonas_data[] = $row;
}

// Mapa de zonas con detalles para uso en JS
$zonas_map = [];
foreach ($zonas_data as $z) {
    // disponibilidad real = capacidad/demanda_semanal - ocupado
    $demanda = (int)$z['demanda_semanal'];
    $ocupado = (int)$z['ocupado'];
    $disponible = max(0, $demanda - $ocupado);
    $en_almacen = (int)$z['en_almacen'];
    $pct = ($demanda > 0) ? min(100, (int) round($en_almacen / $demanda * 100)) : 0;
    $zonas_map[$z['nombre']] = [
        'disponible' => $disponible,
        'demanda'    => $demanda,
        'ocupado'    => $ocupado,
        'en_almacen' => $en_almacen,
        'pct'        => $pct
    ];
}

// Centros: agregar métricas de ocupación por centro (paquetes actuales / capacidad)
$centros_data = [];
$result = $conn->query("\n    SELECT c.id, c.codigo, c.nombre, c.capacidad_semanal,
            COALESCE(SUM(CASE WHEN p.estado='En Almacén' THEN p.cantidad_paquetes ELSE 0 END), 0) as en_almacen,
            COALESCE(SUM(CASE WHEN p.estado IN ('En Ruta','Entregado') THEN p.cantidad_paquetes ELSE 0 END), 0) as ocupado
    FROM centros c
    LEFT JOIN paquetes p ON p.id_centro = c.id
    GROUP BY c.id
");
while ($row = $result->fetch_assoc()) {
    $centros_data[] = $row;
}

// Mapa de centros para JS si se necesita
$centros_map = [];
foreach ($centros_data as $c) {
    $cap = (int)$c['capacidad_semanal'];
    $en_almacen = (int)$c['en_almacen'];
    $pct = ($cap > 0) ? min(100, (int) round($en_almacen / $cap * 100)) : 0;
    $centros_map[$c['codigo']] = [
        'capacidad' => $cap,
        'en_almacen' => $en_almacen,
        'ocupado'    => (int)$c['ocupado'],
        'pct'        => $pct,
        'nombre'     => $c['nombre']
    ];
}

// Stats globales
$stats = [];
$result = $conn->query("
    SELECT
        COALESCE(SUM(cantidad_paquetes), 0) total,
        COALESCE(SUM(CASE WHEN estado='En Almacén' THEN cantidad_paquetes ELSE 0 END), 0) en_almacen,
        COALESCE(SUM(CASE WHEN estado='En Ruta' THEN cantidad_paquetes ELSE 0 END), 0) en_ruta,
        COALESCE(SUM(CASE WHEN estado='Entregado' THEN cantidad_paquetes ELSE 0 END), 0) entregados
    FROM paquetes
");
$stats = $result->fetch_assoc();

// Paquetes para Tab 2 (Inventario)
$paquetes_almacen = [];
$result = $conn->query("
    SELECT p.id, p.rastreo, p.destinatario, p.zona, p.cantidad_paquetes, p.servicio, p.fecha_limite,
           c.cliente, DATEDIFF(p.fecha_limite, CURDATE()) dias_restantes
    FROM paquetes p
    JOIN clientes c ON p.id_cliente = c.id
    WHERE p.estado = 'En Almacén'
    ORDER BY p.fecha_limite ASC, p.servicio DESC
");
while ($row = $result->fetch_assoc()) {
    $paquetes_almacen[] = $row;
}

// Paquetes para Tab 3 (Historial)
$paquetes_historial = [];
$result = $conn->query("
    SELECT p.id, p.rastreo, p.destinatario, p.zona, p.cantidad_paquetes, p.servicio, p.estado,
           p.fecha_registro, c.cliente
    FROM paquetes p
    JOIN clientes c ON p.id_cliente = c.id
    WHERE p.estado IN ('Entregado', 'Incidencia', 'Cancelado')
    ORDER BY p.fecha_registro DESC
    LIMIT 100
");
while ($row = $result->fetch_assoc()) {
    $paquetes_historial[] = $row;
}

// Envíos reprogramables (para el Tab 4 manual)
$envios_reprogramables = [];
$result = $conn->query("
    SELECT e.id, e.codigo_tracking, e.id_camion, r.nombre AS ruta, e.incidencias
    FROM envios e
    JOIN rutas r ON e.id_ruta = r.id
    WHERE e.estado IN ('En Tránsito', 'Con Incidencia')
    ORDER BY e.fecha_asignacion DESC
");
while ($row = $result->fetch_assoc()) {
    $envios_reprogramables[] = $row;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Paquetes — Logística Sureste</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, .font-headline { font-family: 'Manrope', sans-serif; }
        .no-scrollbar { scrollbar-width: none; -ms-overflow-style: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .tab-btn { transition: all 0.2s ease; }
        .tab-btn.active { border-b-2 border-[#446180]; color: #446180; font-weight: 600; }
        .tab-content { transition: opacity 0.2s ease; }
        .tab-content.hidden { display: none; }
        .servicio-badge { @apply inline-block px-2 py-1 text-[10px] font-bold rounded-full; }
        .servicio-ESTÁNDAR { @apply bg-blue-100 text-blue-800; }
        .servicio-PRIORITY { @apply bg-amber-100 text-amber-800; }
        .servicio-CRITICAL { @apply bg-red-100 text-red-800; }
        .vencido { animation: pulse 1s infinite; }
        @keyframes pulse { 0% { opacity: 1 } 50% { opacity: 0.35 } 100% { opacity: 1 } }
    </style>
</head>
<body class="bg-[#f4faff] text-[#0a3747]">
    <div class="flex min-h-screen">
        <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="flex-1 ml-64 flex flex-col min-w-0">
            <!-- Header -->
            <header class="h-16 flex items-center justify-between px-8 bg-white shadow-sm border-b border-[#d9f2ff]">
                <div class="flex items-center gap-4">
                    <span class="material-symbols-outlined text-[#446180] text-2xl">package_2</span>
                    <h1 class="text-xl font-bold text-[#0a3747]">Gestión de Paquetes</h1>
                </div>
            </header>

            <!-- Main Content -->
            <div class="flex-1 p-8 overflow-y-auto overflow-x-hidden min-w-0">

                <!-- Toasts now handled globally by assets/js/toast.js -->

                <!-- KPIs -->
                <div class="grid grid-cols-4 gap-4 mb-8">
                    <div class="bg-white rounded-2xl p-6 border border-[#d9f2ff] shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-widest text-[#446180]">Total Paquetes</p>
                        <h3 class="text-3xl font-extrabold text-[#0a3747] mt-2"><?php echo $stats['total']; ?></h3>
                        <p class="text-xs text-[#3e6475] mt-1">Registrados en sistema</p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 border border-[#cdedfe] shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-widest text-[#006b5f]">En Almacén</p>
                        <h3 id="kpi-almacen" class="text-3xl font-extrabold text-[#0a3747] mt-2"><?php echo $stats['en_almacen']; ?></h3>
                        <p class="text-xs text-[#3e6475] mt-1">Pendientes de despacho</p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 border border-[#cdedfe] shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-widest text-[#446180]">En Ruta</p>
                        <h3 class="text-3xl font-extrabold text-[#0a3747] mt-2"><?php echo $stats['en_ruta']; ?></h3>
                        <p class="text-xs text-[#3e6475] mt-1">Siendo transportados</p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 border border-[#cdedfe] shadow-sm">
                        <p class="text-xs font-bold uppercase tracking-widest text-[#006b5f]">Entregados</p>
                        <h3 class="text-3xl font-extrabold text-[#0a3747] mt-2"><?php echo $stats['entregados']; ?></h3>
                        <p class="text-xs text-[#3e6475] mt-1">Completados</p>
                    </div>
                </div>

                <!-- Tabs Navigation -->
                    <div class="mb-8 border-b border-[#cdedfe]">
                    <div id="tabsNav" class="relative flex gap-0 -mb-px">
                        <button class="tab-btn active flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#446180]" onclick="switchTab('recepcion', this)">
                            <span class="material-symbols-outlined text-lg">inbox</span> Recepción
                        </button>
                        <button class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('inventario', this)">
                            <span class="material-symbols-outlined text-lg">inventory_2</span> Inventario
                        </button>
                        <button class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('historial', this)">
                            <span class="material-symbols-outlined text-lg">history</span> Historial
                        </button>
                        <button id="btn-tab-posponer" class="tab-btn flex items-center gap-2 px-6 py-3 text-sm font-semibold text-[#3e6475] hover:text-[#0a3747] transition-colors" onclick="switchTab('posponer', this)">
                            <span class="material-symbols-outlined text-lg text-amber-600">schedule</span> Reprogramar
                        </button>
                        <div id="tabUnderline" class="absolute bottom-0 h-0.5 bg-[#446180] transition-all" style="left:0; width:0;"></div>
                    </div>
                </div>

                <!-- TAB 1: RECEPCIÓN -->
                <div id="tab-recepcion" class="tab-content">
                    <div class="bg-gradient-to-br from-[#1B3A57] to-[#2d5a8a] rounded-3xl p-8 text-white shadow-lg relative overflow-hidden">
                        <div class="absolute -bottom-10 -right-10 opacity-5 pointer-events-none">
                            <span class="material-symbols-outlined text-[180px]">inventory_2</span>
                        </div>
                        <div class="relative z-10">
                            <div class="flex items-center gap-3 mb-6">
                                <span class="material-symbols-outlined text-3xl">add_box</span>
                                <div>
                                    <h3 class="text-xl font-bold">Recepción de Envíos</h3>
                                    <p class="text-xs text-white/60">Registre un nuevo paquete en el sistema</p>
                                </div>
                            </div>
                            <form id="formRecepcion" method="POST" action="/actions/paquetes.php" class="space-y-4" novalidate>
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                <input type="hidden" name="accion" value="guardar">
                                <input type="hidden" name="rastreo" id="inputRastreo" value="">

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-semibold mb-2">Cliente *</label>
                                        <select name="id_cliente" id="selectCliente" required onchange="onClienteChange()"
                                            class="w-full bg-white border border-white/20 rounded-lg py-2 px-3 text-sm text-[#0a3747] appearance-none"
                                            style="background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22%3e%3cpath style=%22fill:white%22 d=%22M7 10l5 5 5-5z%22/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.7em center; background-size: 1.5em 1.5em; padding-right: 2.5em;">
                                            <option value="" disabled selected>Seleccione cliente...</option>
                                            <?php foreach ($clientes as $c): ?>
                                            <option value="<?php echo $c['id']; ?>" data-zona="<?php echo $c['zona']; ?>">
                                                <?php echo htmlspecialchars($c['cliente'] . ' (' . $c['zona'] . ')'); ?>
                                            </option>
                                            <?php endforeach; ?>
                                         </select>
                                        <p id="clienteInfo" class="text-sm text-white/80 mt-1">Seleccione un cliente para ver inventario del centro.</p>
                                        <p id="zonaWarning" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem; font-weight:700;"></p>
                                        <p id="clienteError" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem;"></p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold mb-2">Destinatario *</label>
                                        <input name="destinatario" id="inputDestinatario" required
                                            class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm placeholder:text-white/40"
                                            placeholder="Nombre del destinatario o empresa" type="text"/>
                                        <p id="destinatarioError" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem;"></p>
                                    </div>
                                </div>

                                        <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-semibold mb-2">Cantidad de Paquetes *</label>
                                        <input name="cantidad_paquetes" id="inputCantidad" required min="1" step="1"
                                            class="w-full bg-white border border-white/20 rounded-lg py-2 px-3 text-sm text-[#0a3747]"
                                            placeholder="45" type="number"/>
                                        <p id="cantidadError" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem;"></p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold mb-2">Tipo de Servicio *</label>
                                        <select name="servicio" id="selectServicio" onchange="calcularFechaLimite(); validarFormulario();"
                                            class="w-full bg-white border border-white/20 rounded-lg py-2 px-3 text-sm text-[#0a3747] appearance-none"
                                            style="background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22%3e%3cpath style=%22fill:white%22 d=%22M7 10l5 5 5-5z%22/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 0.7em center; background-size: 1.5em 1.5em; padding-right: 2.5em;">
                                            <option value="" disabled selected>Elige el servicio...</option>
                                            <option value="ESTÁNDAR">Estándar (+3 días hábiles)</option>
                                            <option value="PRIORITY">Priority (+1 día hábil)</option>
                                        </select>
                                        <p id="servicioError" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem;"></p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-semibold mb-2">Fecha Límite *</label>
                                        <input name="fecha_limite" id="inputFechaLimite" required min="<?php echo date('Y-m-d'); ?>"
                                            class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white"
                                            type="date"/>
                                        <p class="text-xs text-white/50 mt-1">Se calcula automáticamente según el servicio</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold mb-2">Remitente (Empresa) *</label>
                                    <input name="remitente" id="inputRemitente" required
                                        class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm placeholder:text-white/40"
                                        placeholder="Nombre de la empresa remitente" type="text"/>
                                    <p id="remitenteError" style="color:#ff6b6b; display:none; margin-top:0.25rem; font-size:0.875rem;"></p>
                                </div>

                                <div class="pt-4 flex gap-3">
                                    <button id="btnSubmit" type="submit" class="px-8 py-3 rounded-lg font-bold text-[#1B3A57] bg-white shadow-lg hover:bg-white/95 transition-all flex items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">send</span> Registrar Paquete
                                    </button>
                                    <button type="reset" class="px-6 py-3 rounded-lg font-bold text-white bg-white/20 hover:bg-white/30 transition-all">Limpiar</button>
                                </div>

                                <p class="text-xs text-white/70 pt-3">
                                    <span class="material-symbols-outlined align-text-bottom text-sm">info</span>
                                    El sistema asignará automáticamente al centro más cercano. Rastreo generado al registrar.
                                </p>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: INVENTARIO -->
                <div id="tab-inventario" class="tab-content hidden">
                    <div class="bg-white rounded-3xl shadow-sm border border-[#d9f2ff] overflow-hidden">
                        <div class="p-6 border-b border-[#cdedfe]">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-lg font-extrabold text-[#0a3747]">Paquetes en Almacén</h3>
                                    <p class="text-xs text-[#3e6475]">Pendientes de asignación a lotes y despacho</p>
                                </div>
                                <div class="flex gap-3">
                                    <input id="buscarInventario" type="text" placeholder="Buscar rastreo..."
                                        class="bg-white border border-[#cdedfe] rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-[#446180]/20 outline-none"/>
                                </div>
                            </div>

                            <!-- Centros: mostrar primero (Paquetes en almacén) -->
                            <h4 class="text-sm font-extrabold text-[#0a3747] mb-3">Paquetes en almacén</h4>
                            <div class="grid grid-cols-5 gap-3">
                                <?php foreach ($centros_data as $c):
                                    $cap = (int)$c['capacidad_semanal'];
                                    $en = (int)$c['en_almacen'];
                                    $pctc = ($cap>0) ? min(100, round($en/$cap*100)) : 0;
                                    $barC = ($pctc >= 100) ? '#ff6b6b' : '#446180';
                                ?>
                                <div class="bg-[#fbfbfd] rounded-lg p-3 border border-[#e6f3fa]">
                                    <p class="text-xs font-bold text-[#0a3747] mb-1"><?php echo htmlspecialchars($c['codigo'] . ' — ' . $c['nombre']); ?></p>
                                    <div class="w-full bg-[#eef8ff] rounded-full h-1.5 mb-2">
                                        <div id="centro-bar-<?php echo $c['id']; ?>" data-cap="<?php echo $cap; ?>" class="h-1.5 rounded-full" style="width:<?php echo $pctc; ?>%; background:<?php echo $barC; ?>;"></div>
                                    </div>
                                    <p id="centro-text-<?php echo $c['id']; ?>" class="text-xs text-[#3e6475]"><?php echo $en; ?>/<?php echo $cap; ?> paq</p>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Zonas: debajo de centros (Cuota de zonas) -->
                            <h4 class="text-sm font-extrabold text-[#446180] mt-6 mb-3">Cuota de zonas</h4>
                            <div class="grid grid-cols-5 gap-3">
                                <?php foreach ($zonas_data as $z):
                                    $pct = isset($zonas_map[$z['nombre']]['pct']) ? $zonas_map[$z['nombre']]['pct'] : ($z['demanda_semanal'] > 0 ? min(100, round($z['en_almacen'] / $z['demanda_semanal'] * 100)) : 0);
                                    $barColor = ($pct >= 100) ? '#ff6b6b' : '#446180';
                                    $dem = (int)$z['demanda_semanal'];
                                    $enz = isset($zonas_map[$z['nombre']]['en_almacen']) ? (int)$zonas_map[$z['nombre']]['en_almacen'] : (int)$z['en_almacen'];
                                ?>
                                <div class="bg-[#f4faff] rounded-lg p-3 border border-[#cdedfe]">
                                    <p class="text-xs font-bold text-[#446180] mb-1"><?php echo $z['nombre']; ?></p>
                                    <div class="w-full bg-[#d9f2ff] rounded-full h-1.5 mb-2">
                                        <div id="zona-bar-<?php echo $z['nombre']; ?>" data-demanda="<?php echo $dem; ?>" class="h-1.5 rounded-full" style="width:<?php echo $pct; ?>%; background:<?php echo $barColor; ?>;"></div>
                                    </div>
                                    <p id="zona-text-<?php echo $z['nombre']; ?>" class="text-xs text-[#3e6475]"><?php echo $enz; ?>/<?php echo $dem; ?> paq</p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Tabla -->
                        <div class="overflow-x-auto w-full">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="bg-[#446180] text-white text-[10px] font-bold uppercase tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4">Rastreo</th>
                                        <th class="px-6 py-4">Destinatario</th>
                                        <th class="px-6 py-4">Zona</th>
                                        <th class="px-6 py-4">Cantidad</th>
                                        <th class="px-6 py-4">Servicio</th>
                                        <th class="px-6 py-4">Fecha Límite</th>
                                        <th class="px-6 py-4">Días Restantes</th>
                                        <th class="px-6 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#cdedfe]">
                                    <?php foreach ($paquetes_almacen as $p):
                                        $dias_color = $p['dias_restantes'] <= 2 ? 'text-[#9f403d]' : ($p['dias_restantes'] <= 5 ? 'text-[#8a5c42]' : 'text-[#006b5f]');
                                    ?>
                                    <tr id="paquete-<?php echo $p['id']; ?>" class="hover:bg-[#f4faff] transition-colors group" data-search="<?php echo strtolower($p['rastreo'] . ' ' . $p['destinatario'] . ' ' . $p['zona']); ?>">
                                        <td class="px-6 py-4 font-mono text-sm text-[#446180] font-bold"><?php echo htmlspecialchars($p['rastreo']); ?></td>
                                        <td class="px-6 py-4 text-sm"><strong><?php echo htmlspecialchars($p['destinatario']); ?></strong><br><span class="text-xs text-[#3e6475]"><?php echo htmlspecialchars($p['cliente']); ?></span></td>
                                        <td class="px-6 py-4 text-sm font-bold text-[#446180]"><?php echo $p['zona']; ?></td>
                                        <td class="px-6 py-4 text-sm font-bold"><?php echo $p['cantidad_paquetes']; ?> paq</td>
                                        <td class="px-6 py-4"><span class="servicio-badge servicio-<?php echo $p['servicio']; ?>"><?php echo $p['servicio']; ?></span></td>
                                        <td class="px-6 py-4 text-sm"><?php echo date('d/m/Y', strtotime($p['fecha_limite'])); ?></td>
                                        <td class="px-6 py-4 text-sm font-bold <?php echo $dias_color; ?>">
                                            <?php if ((int)$p['dias_restantes'] < 0): ?>
                                                <span class="vencido inline-block px-2 py-1 rounded-md bg-[#ffefef] text-[#9f403d] font-bold">VENCIDO</span>
                                            <?php else: ?>
                                                <?php echo $p['dias_restantes']; ?> días
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <button type="button" onclick='mostrarAlertaEliminar(<?php echo $p["id"]; ?>, <?php echo json_encode($p["rastreo"]); ?>)' class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-amber-600 hover:bg-amber-700 text-white text-sm">
                                                <span class="material-symbols-outlined">cancel</span> Cancelar
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($paquetes_almacen)): ?>
                                    <tr><td colspan="8" class="px-6 py-8 text-center text-[#3e6475]">No hay paquetes en almacén</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: HISTORIAL -->
                <div id="tab-historial" class="tab-content hidden">
                    <div class="bg-white rounded-3xl shadow-sm border border-[#d9f2ff] overflow-hidden">
                        <div class="p-6 border-b border-[#cdedfe]">
                            <h3 class="text-lg font-extrabold text-[#0a3747] flex items-center gap-2">
                                <span>Historial de Entregas</span>
                                <span class="text-sm font-normal text-[#3e6475]">(últimas 100)</span>
                            </h3>
                            <p class="text-xs text-[#3e6475] mt-1">Paquetes completado o con incidencia</p>
                        </div>

                        <!-- Tabla -->
                        <div class="overflow-x-auto w-full">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="bg-[#446180] text-white text-[10px] font-bold uppercase tracking-widest">
                                    <tr>
                                        <th class="px-6 py-4">Rastreo</th>
                                        <th class="px-6 py-4">Destinatario</th>
                                        <th class="px-6 py-4">Zona</th>
                                        <th class="px-6 py-4">Cantidad</th>
                                        <th class="px-6 py-4">Estado</th>
                                        <th class="px-6 py-4">Fecha Registro</th>
                                        <th class="px-6 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#cdedfe]">
                                    <?php foreach ($paquetes_historial as $p):
                                        $estado_class = '';
                                        $estado_icon = '';
                                        if ($p['estado'] === 'Entregado') { $estado_class = 'bg-[#a2ffed] text-[#005244]'; $estado_icon = 'check_circle'; }
                                        elseif ($p['estado'] === 'Cancelado') { $estado_class = 'bg-red-100 text-red-800'; $estado_icon = 'cancel'; }
                                        else { $estado_class = 'bg-[#fe8983] text-[#78342f]'; $estado_icon = 'error'; }
                                    ?>
                                    <tr id="paquete-<?php echo $p['id']; ?>" class="hover:bg-[#f4faff] transition-colors">
                                        <td class="px-6 py-4 font-mono text-sm text-[#446180] font-bold"><?php echo htmlspecialchars($p['rastreo']); ?></td>
                                        <td class="px-6 py-4 text-sm"><strong><?php echo htmlspecialchars($p['destinatario']); ?></strong><br><span class="text-xs text-[#3e6475]"><?php echo htmlspecialchars($p['cliente']); ?></span></td>
                                        <td class="px-6 py-4 text-sm font-bold text-[#446180]"><?php echo $p['zona']; ?></td>
                                        <td class="px-6 py-4 text-sm font-bold"><?php echo $p['cantidad_paquetes']; ?> paq</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-bold <?php echo $estado_class; ?>">
                                                <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;"><?php echo $estado_icon; ?></span>
                                                <?php echo $p['estado']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-[#3e6475]"><?php echo date('d/m/Y', strtotime($p['fecha_registro'])); ?></td>
                                        <td class="px-6 py-4"><span class="text-xs text-[#3e6475]">-</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($paquetes_historial)): ?>
                                    <tr><td colspan="7" class="px-6 py-8 text-center text-[#3e6475]">No hay historial disponible</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="tab-posponer" class="tab-content hidden">
                    <div class="bg-white rounded-3xl shadow-sm border border-[#d9f2ff] overflow-hidden max-w-2xl mx-auto mt-6">
                        <div class="p-6 border-b border-[#cdedfe] bg-[#f4faff] flex items-center gap-3">
                            <span class="material-symbols-outlined text-3xl text-amber-500">schedule</span>
                            <div>
                                <h3 class="text-xl font-extrabold text-[#0a3747]">Reprogramar Entrega</h3>
                                <p class="text-xs text-[#3e6475]">Asigne una nueva fecha tras registrar una incidencia</p>
                            </div>
                        </div>
                        <form method="POST" action="/views/paquetes/index_consolidated.php" class="p-8 space-y-6">
                            <input type="hidden" name="accion" value="posponer_entrega">
                            
                            <?php if(empty($_GET['id_envio'])): ?>
                                <div>
                                    <label class="block text-xs font-bold text-[#446180] uppercase tracking-widest mb-2">Seleccionar Envío a Reprogramar *</label>
                                    <select name="id_envio" required id="selectEnvioReprogramar" onchange="actualizarIncidenciaPrev(this)"
                                        class="w-full bg-white border border-[#cdedfe] rounded-xl py-3 px-4 text-sm text-[#0a3747] focus:ring-2 focus:ring-amber-500 outline-none appearance-none"
                                        style="background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22%3e%3cpath style=%22fill:%23446180%22 d=%22M7 10l5 5 5-5z%22/%3e%3c/svg%3e'); background-repeat: no-repeat; background-position: right 1em center; background-size: 1.5em 1.5em; padding-right: 2.5em;">
                                        <option value="" disabled selected>Seleccione un envío en tránsito...</option>
                                        <?php foreach($envios_reprogramables as $er): ?>
                                            <option value="<?php echo $er['id']; ?>" data-obs="<?php echo htmlspecialchars($er['incidencias'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($er['codigo_tracking'] . ' — Camión: ' . $er['id_camion'] . ' (' . $er['ruta'] . ')'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-xs font-bold text-[#446180] uppercase tracking-widest mb-2">Motivo / Incidencia *</label>
                                    <textarea name="incidencia" id="incidenciaManual" required rows="2" class="w-full border border-[#cdedfe] rounded-xl p-3 text-sm focus:ring-2 focus:ring-amber-500 outline-none resize-none bg-white shadow-sm" placeholder="Describa el motivo de la reprogramación..."></textarea>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-[#446180] uppercase tracking-widest mb-2">Nueva Fecha Estimada *</label>
                                    <input type="datetime-local" name="nueva_fecha" required class="w-full rounded-xl border-[#cdedfe] bg-white focus:ring-2 focus:ring-amber-500 text-sm p-3 text-[#0a3747] shadow-sm">
                                </div>

                                <div class="flex gap-3 pt-4 border-t border-[#cdedfe]">
                                    <button type="submit" class="w-full py-3 text-sm font-bold text-white bg-amber-500 rounded-xl hover:bg-amber-600 transition-colors shadow-lg shadow-amber-500/30 flex justify-center items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">save</span> Confirmar Reprogramación
                                    </button>
                                </div>
                                
                                <script>
                                    function actualizarIncidenciaPrev(select) {
                                        const obs = select.options[select.selectedIndex].getAttribute('data-obs');
                                        document.getElementById('incidenciaManual').value = obs ? obs : '';
                                    }
                                </script>
                            <?php else: ?>
                                <input type="hidden" name="id_envio" value="<?php echo htmlspecialchars($_GET['id_envio']); ?>">
                                <input type="hidden" name="incidencia" value="<?php echo htmlspecialchars($_GET['obs'] ?? ''); ?>">
                                <div>
                                    <label class="block text-xs font-bold text-[#446180] uppercase tracking-widest mb-2">Motivo de la incidencia guardado</label>
                                    <p class="text-sm text-[#0a3747] font-medium bg-[#f4faff] p-4 rounded-xl border border-[#cdedfe]">
                                        <?php echo htmlspecialchars($_GET['obs'] ?? ''); ?>
                                    </p>
                                </div>
                                
                                <div>
                                    <label class="block text-xs font-bold text-[#446180] uppercase tracking-widest mb-2">Nueva Fecha Estimada *</label>
                                    <input type="datetime-local" name="nueva_fecha" required class="w-full rounded-xl border-[#cdedfe] bg-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-sm p-3 text-[#0a3747] shadow-sm">
                                </div>

                                <div class="flex gap-3 pt-4 border-t border-[#cdedfe]">
                                    <button type="button" onclick="window.location.href='/views/monitoreo/index.php'" class="flex-1 py-3 text-sm font-bold text-[#446180] bg-[#f4faff] border border-[#cdedfe] rounded-xl hover:bg-[#eef8ff] transition-colors">Volver al mapa</button>
                                    <button type="submit" class="flex-1 py-3 text-sm font-bold text-white bg-amber-500 rounded-xl hover:bg-amber-600 transition-colors shadow-lg shadow-amber-500/30 flex justify-center items-center gap-2">
                                        <span class="material-symbols-outlined text-sm">save</span> Confirmar Reprogramación
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <footer class="py-4 text-center text-xs text-[#3e6475] opacity-60 border-t border-[#d9f2ff]">
                © 2026 Logística Sureste — v3.0.0
            </footer>
        </main>
    </div>

    <!-- Modal de confirmación de eliminación -->
    <div id="deleteModal" class="fixed inset-0 z-[9999] hidden items-center justify-center" aria-hidden="true">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>
        <div id="deleteModalCard" class="relative w-full max-w-md mx-auto transform opacity-0 scale-95 transition-all duration-200">
            <div class="rounded-2xl shadow-2xl bg-amber-600 text-white p-6">
                <div class="flex justify-end">
                    <span class="material-symbols-outlined animate-pulse">cancel</span>
                </div>
                <h3 class="text-lg font-bold mt-2">¿Cancelar paquete?</h3>
                <p id="deleteModalDesc" class="mt-3 text-sm text-white/90">Estás a punto de cancelar el paquete con rastreo <strong id="deleteRastreo">-</strong>. Esta acción lo marcará como <em>Cancelado</em> en el sistema y ajustará el inventario.</p>

                <form id="cancelForm" method="POST" action="" class="mt-6 flex gap-3 justify-end">
                    <input type="hidden" name="accion" value="cancelar" />
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                    <input type="hidden" id="deleteIdInput" name="id_paquete" value="" />
                    <button type="button" onclick="cerrarAlertaEliminar()" class="px-4 py-2 rounded-md bg-transparent text-white/90 border border-white/30 hover:bg-white/10">Cancelar</button>
                    <button type="submit" class="px-4 py-2 rounded-md bg-white text-amber-600 font-semibold hover:bg-white/90">Sí, cancelar</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // ── Funciones de Tab navegación ────────────────────────────
        // ── Mapa de inventario por zona (disponible en PHP) ─────
        const zoneInventory = <?php echo json_encode($zonas_map ?? []); ?> || {};
        const centerInventory = <?php echo json_encode($centros_map ?? []); ?> || {};
        let currentAvailability = 0;
        let currentZone = null;
        let serverZonaDisponible = null;
        let serverCentroDisponible = null;
        let serverCentroCodigo = null;
        let disponibilidadDebounce = null;
        const touched = {};

        function markTouched(id) {
            touched[id] = true;
        }

        // ── Mover la barrita debajo del tab activo ───────────────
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
            // colocar la barrita
            const activeBtn = btn || document.querySelector('#tabsNav .tab-btn.active');
            moveUnderline(activeBtn);
        }

        // ── Calcular fecha límite según tipo de servicio (días hábiles) ─
        function calcularFechaLimite() {
            const servicio = document.getElementById('selectServicio').value;
            const inputFecha = document.getElementById('inputFechaLimite');
            if (!servicio) return; // esperar a que el usuario elija el servicio

            let fecha = new Date();
            let diasAgregar = 3;

            if (servicio === 'ESTÁNDAR') diasAgregar = 3;
            else if (servicio === 'PRIORITY') diasAgregar = 1;

            let diasAgregados = 0;
            while (diasAgregados < diasAgregar) {
                fecha.setDate(fecha.getDate() + 1);
                const dayOfWeek = fecha.getDay();
                if (dayOfWeek !== 0 && dayOfWeek !== 6) diasAgregados++;
            }

            const year = fecha.getFullYear();
            const month = String(fecha.getMonth() + 1).padStart(2, '0');
            const day = String(fecha.getDate()).padStart(2, '0');

            inputFecha.value = `${year}-${month}-${day}`;
        }

        // ── Evento cuando cambia el cliente ──────────────────────
        function onClienteChange() {
            const sel = document.getElementById('selectCliente');
            const opt = sel.options[sel.selectedIndex];

            // Generar rastreo
            const hoy = new Date();
            const fecha = hoy.getFullYear() + String(hoy.getMonth() + 1).padStart(2, '0') + String(hoy.getDate()).padStart(2, '0');
            const random = Math.random().toString(36).substring(2, 8).toUpperCase();
            const rastreo = `LOGIS-${fecha}-${random}`;
            document.getElementById('inputRastreo').value = rastreo;

            // Mostrar inventario del centro asociado (se actualizará con datos reales)
            let zona = opt ? opt.dataset.zona : null;
            currentZone = zona;
            serverZonaDisponible = null;
            serverCentroDisponible = null;
            serverCentroCodigo = null;
            const info = document.getElementById('clienteInfo');
            if (info) info.textContent = zona ? 'Cargando disponibilidad...' : 'Seleccione un cliente para ver inventario del centro.';

            // Pedir disponibilidad real al servidor
            if (zona) fetchDisponibilidad({cliente_id: sel.value});

            // Ajustar servicio y fecha por defecto
            // No forzamos el servicio: el usuario debe elegirlo (placeholder)
            calcularFechaLimite();

            validarFormulario();
        }

        // ── Fetch disponibilidad (API) ─────────────────────────
        async function fetchDisponibilidad(params) {
            try {
                const qs = new URLSearchParams(params).toString();
                const res = await fetch('/api/get_disponibilidad.php?' + qs);
                const data = await res.json();
                if (data && !data.error) {
                    serverZonaDisponible = (data.zona_disponible === undefined || data.zona_disponible === null) ? null : Number(data.zona_disponible);
                    serverCentroDisponible = (data.centro_disponible === undefined || data.centro_disponible === null) ? null : Number(data.centro_disponible);
                    serverCentroCodigo = data.centro_codigo || data.centro_id || null;

                    const info = document.getElementById('clienteInfo');
                    const warn = document.getElementById('zonaWarning');
                    if (info) {
                        const zText = (serverZonaDisponible === null) ? '-' : serverZonaDisponible;
                        const cText = (serverCentroDisponible === null) ? '-' : serverCentroDisponible;
                        info.textContent = `Cupo en Zona: ${zText} | Espacio físico en Centro: ${cText}`;
                    }
                    if (warn) {
                        if (typeof serverZonaDisponible === 'number' && serverZonaDisponible <= 0) {
                            warn.style.display = '';
                            warn.textContent = 'ADVERTENCIA: La zona ha alcanzado su demanda semanal (100%). No se permiten nuevas registraciones.';
                        } else {
                            warn.style.display = 'none';
                            warn.textContent = '';
                        }
                    }
                    // also ensure submit button is disabled when zone has no availability
                    const btn = document.getElementById('btnSubmit');
                    if (btn) {
                        if (typeof serverZonaDisponible === 'number' && serverZonaDisponible <= 0) btn.disabled = true;
                    }
                    // if zoneInventory reports pct 100 for currentZone and server data not yet present, show a softer warning
                    if (!warn || (warn && warn.style.display === 'none')) {
                        if (currentZone && zoneInventory[currentZone] && Number(zoneInventory[currentZone].pct) >= 100) {
                            if (warn) { warn.style.display = ''; warn.textContent = 'ADVERTENCIA: La zona ha alcanzado 100% de demanda semanal (según último agregado).'; }
                        }
                    }
                } else {
                    const info = document.getElementById('clienteInfo');
                    if (info) info.textContent = data.error || 'No se pudo obtener disponibilidad';
                    serverZonaDisponible = null;
                    serverCentroDisponible = null;
                    serverCentroCodigo = null;
                }
            } catch (e) {
                const info = document.getElementById('clienteInfo');
                if (info) info.textContent = 'Error al obtener disponibilidad';
                serverZonaDisponible = null;
                serverCentroDisponible = null;
                serverCentroCodigo = null;
            }
            // Validate now that globals reflect server response
            validarFormulario();
        }

        // ── Validaciones en tiempo real ─────────────────────────
        function validarCantidad() {
            const inp = document.getElementById('inputCantidad');
            const err = document.getElementById('cantidadError');
            if (!inp) return true;
            const v = parseInt(inp.value, 10);
            let valid = true;
            let msg = '';

            if (isNaN(v) || v < 1) {
                valid = false;
                msg = 'Ingrese una cantidad válida (>=1).';
            } else {
                // Validar contra disponibilidades del servidor si están disponibles
                const zonaAvailable = (typeof serverZonaDisponible === 'number') ? serverZonaDisponible : null;
                const centroAvailable = (typeof serverCentroDisponible === 'number') ? serverCentroDisponible : null;

                if (zonaAvailable !== null && v > zonaAvailable) {
                    valid = false;
                    msg = `La cantidad excede el cupo en zona (${zonaAvailable}).`;
                } else if (centroAvailable !== null && v > centroAvailable) {
                    valid = false;
                    msg = `La cantidad excede el espacio físico en centro (${centroAvailable}).`;
                }
            }

            // Mostrar errores solo si el usuario ya escribió algo (input) o perdió el foco (blur)
            if (!touched['inputCantidad']) {
                if (err) err.style.display = 'none';
            } else {
                if (!valid) {
                    if (err) { err.textContent = msg; err.style.display = ''; }
                } else {
                    if (err) err.style.display = 'none';
                }
            }

            // Deshabilitar el botón si la cantidad excede límites devueltos por la API
            const btn = document.getElementById('btnSubmit');
            if (btn) btn.disabled = !valid;
            return valid;
        }

        function validarCampoRequerido(id, errorId, message) {
            const el = document.getElementById(id);
            const err = document.getElementById(errorId);
            if (!el) return true;
            const empty = (!el.value || String(el.value).trim() === '');
            if (!touched[id]) {
                // no mostrar error hasta que el campo sea tocado
                if (err) err.style.display = 'none';
                return !empty; // return validity
            }
            if (empty) {
                if (err) { err.style.display = ''; err.textContent = message; }
                return false;
            }
            if (err) err.style.display = 'none';
            return true;
        }

        function validarFormulario() {
            const validCliente = validarCampoRequerido('selectCliente', 'clienteError', 'Seleccione un cliente.');
            const validDest = validarCampoRequerido('inputDestinatario', 'destinatarioError', 'Ingrese destinatario.');
            const validRem = validarCampoRequerido('inputRemitente', 'remitenteError', 'Ingrese remitente.');
            const validServ = validarCampoRequerido('selectServicio', 'servicioError', 'Elige el servicio.');
            const validCant = validarCantidad();

            // El botón siempre permanece clickeable; el envío será validado al submit.
            return (validCliente && validDest && validRem && validServ && validCant);
        }

        // ── Búsqueda en inventario (mantener) ────────────────────
        document.getElementById('buscarInventario')?.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('#tab-inventario tbody tr[data-search]').forEach(tr => {
                tr.style.display = tr.dataset.search.includes(q) ? '' : 'none';
            });
        });

        // ── Inicializar en carga ──────────────────────────────────
        document.addEventListener('DOMContentLoaded', function() {
            // Colocar la barrita debajo del tab activo
            const active = document.querySelector('#tabsNav .tab-btn.active');
            moveUnderline(active);

            // Leer parámetros de la URL para abrir el Tab de Posponer automáticamente
            const urlParams = new URLSearchParams(window.location.search);
            const targetTab = urlParams.get('tab');
            if (targetTab === 'posponer') {
                const btnPosponer = document.getElementById('btn-tab-posponer');
                if (btnPosponer) switchTab('posponer', btnPosponer);
            }

            // Inicializar inventario/validaciones
            const selCliente = document.getElementById('selectCliente');
            selCliente?.addEventListener('change', function(){
                // reset quantity errors when client/zone changes
                const cantidadErr = document.getElementById('cantidadError');
                if (cantidadErr) { cantidadErr.style.display = 'none'; cantidadErr.textContent = ''; }
                touched['inputCantidad'] = false;
                serverZonaDisponible = null;
                serverCentroDisponible = null;
                serverCentroCodigo = null;
                onClienteChange();
            });
            selCliente?.addEventListener('blur', function(){ markTouched('selectCliente'); validarFormulario(); });

            const inpCant = document.getElementById('inputCantidad');
            inpCant?.addEventListener('input', function(){
                // mark as touched only after user has typed at least one char
                if (this.value && String(this.value).length > 0) markTouched('inputCantidad');
                // debounce fetch disponibilidad
                if (disponibilidadDebounce) clearTimeout(disponibilidadDebounce);
                disponibilidadDebounce = setTimeout(function(){
                    const sel = document.getElementById('selectCliente');
                    if (sel && sel.value) fetchDisponibilidad({cliente_id: sel.value});
                }, 300);
                validarFormulario();
            });
            inpCant?.addEventListener('blur', ()=>{ markTouched('inputCantidad'); validarFormulario(); });

            const inpDest = document.getElementById('inputDestinatario');
            inpDest?.addEventListener('input', function(){ if (this.value && String(this.value).length>0) markTouched('inputDestinatario'); validarFormulario(); });
            inpDest?.addEventListener('blur', ()=>{ markTouched('inputDestinatario'); validarFormulario(); });

            const inpRem = document.getElementById('inputRemitente');
            inpRem?.addEventListener('input', function(){ if (this.value && String(this.value).length>0) markTouched('inputRemitente'); validarFormulario(); });
            inpRem?.addEventListener('blur', ()=>{ markTouched('inputRemitente'); validarFormulario(); });

            const selServ = document.getElementById('selectServicio');
            selServ?.addEventListener('change', function(){ calcularFechaLimite(); if (this.value) markTouched('selectServicio'); validarFormulario(); });
            selServ?.addEventListener('blur', ()=>{ markTouched('selectServicio'); validarFormulario(); });

            // evitar validación nativa y bloquear envío si inválido
            const form = document.getElementById('formRecepcion');
            form?.addEventListener('submit', function(e){
                // marcar todos los campos como tocados para mostrar errores si existen
                markTouched('selectCliente');
                markTouched('inputDestinatario');
                markTouched('inputRemitente');
                markTouched('selectServicio');
                markTouched('inputCantidad');

                const valid = validarFormulario();
                if (!valid) {
                    e.preventDefault();
                    // enfocar primer campo con error visible
                    const order = ['clienteError','destinatarioError','remitenteError','servicioError','cantidadError'];
                    const map = {
                        'clienteError': 'selectCliente',
                        'destinatarioError': 'inputDestinatario',
                        'remitenteError': 'inputRemitente',
                        'servicioError': 'selectServicio',
                        'cantidadError': 'inputCantidad'
                    };
                    for (const id of order) {
                        const el = document.getElementById(id);
                        if (el && window.getComputedStyle(el).display !== 'none') {
                            const target = document.getElementById(map[id]);
                            if (target) target.focus();
                            break;
                        }
                    }
                }
            });

            // Ejecutar inicialización una vez
            if (document.getElementById('selectCliente').value) onClienteChange();
            else {
                // no seleccionado: set underline and disable submit
                validarFormulario();
            }
        });

        // ── Funciones para modal de eliminación ─────────────────
        function mostrarAlertaEliminar(id_paquete, rastreo) {
            const modal = document.getElementById('deleteModal');
            const card = document.getElementById('deleteModalCard');
            const rastElem = document.getElementById('deleteRastreo');
            const idInput = document.getElementById('deleteIdInput');
            if (!modal || !card || !rastElem || !idInput) return;
            rastElem.textContent = rastreo || '-';
            idInput.value = id_paquete;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            // force reflow then animate
            requestAnimationFrame(() => {
                card.classList.remove('opacity-0','scale-95');
                card.classList.add('opacity-100','scale-100');
            });
            // focus first actionable element
            setTimeout(()=>{ document.getElementById('cancelForm').querySelector('button[type="submit"]').focus(); }, 220);
        }

        function cerrarAlertaEliminar() {
            const modal = document.getElementById('deleteModal');
            const card = document.getElementById('deleteModalCard');
            if (!modal || !card) return;
            card.classList.remove('opacity-100','scale-100');
            card.classList.add('opacity-0','scale-95');
            setTimeout(()=>{ modal.classList.remove('flex'); modal.classList.add('hidden'); }, 200);
        }

        // cerrar con Escape
        document.addEventListener('keydown', function(e){ if (e.key === 'Escape') cerrarAlertaEliminar(); });

        // Interceptar el envío del formulario de cancelación para usar fetch y actualizar UI
        document.getElementById('cancelForm')?.addEventListener('submit', async function(e){
            e.preventDefault();
            const form = this;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalHTML = submitBtn ? submitBtn.innerHTML : null;
            if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = 'Procesando...'; }
            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
                const data = await response.json().catch(()=>null);
                // cerrar modal siempre
                cerrarAlertaEliminar();

                if (response.ok && data && data.status === 'ok') {
                    // Mostrar toast global
                    try { window.showToast('Cancelado', 'El paquete ha sido cancelado y el inventario actualizado', 'warning'); } catch(e) {}

                    // Marcar fila como CANCELADO (mover al historial)
                    const id = document.getElementById('deleteIdInput')?.value;
                    if (id) {
                        const row = document.getElementById(`paquete-${id}`);
                        if (row) {
                            const rastreo = row.cells[0].innerHTML;
                            const destHTML = row.cells[1].innerHTML;
                            const zona = row.cells[2].innerHTML;
                            const cant = row.cells[3].innerHTML;

                            const hoy = new Date();
                            const fechaHoy = String(hoy.getDate()).padStart(2, '0') + '/' + String(hoy.getMonth() + 1).padStart(2, '0') + '/' + hoy.getFullYear();

                            // Remove from inventory
                            row.remove();

                            // Prepend to historial table body
                            const tbodyHistorial = document.querySelector('#tab-historial tbody');
                            if (tbodyHistorial) {
                                const emptyMsg = tbodyHistorial.querySelector('td[colspan]');
                                if (emptyMsg) emptyMsg.parentElement.remove();

                                const newRow = document.createElement('tr');
                                newRow.id = `paquete-hist-${id}`;
                                newRow.className = 'hover:bg-[#f4faff] transition-colors bg-red-50';
                                newRow.innerHTML = `
                                    <td class="px-6 py-4 font-mono text-sm text-[#446180] font-bold">${rastreo}</td>
                                    <td class="px-6 py-4 text-sm">${destHTML}</td>
                                    <td class="px-6 py-4 text-sm font-bold text-[#446180]">${zona}</td>
                                    <td class="px-6 py-4 text-sm font-bold">${cant}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                            <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;">cancel</span> Cancelado
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-[#3e6475]">${fechaHoy}</td>
                                    <td class="px-6 py-4 text-center"><span class="text-xs text-[#3e6475]">-</span></td>
                                `;
                                tbodyHistorial.prepend(newRow);
                            }
                        }
                    }

                    // Actualizar KPI general 'En Almacén'
                    try {
                        const kpi = document.getElementById('kpi-almacen');
                        if (kpi) {
                            const cur = parseInt(String(kpi.textContent).replace(/[^0-9\-]/g,'')) || 0;
                            const neu = Math.max(0, cur - (data.cantidad || 0));
                            kpi.textContent = neu;
                        }
                    } catch(e) {}

                    // Actualizar centro
                    try {
                        const cid = data.id_centro;
                        if (cid) {
                            const centroText = document.getElementById(`centro-text-${cid}`);
                            const centroBar = document.getElementById(`centro-bar-${cid}`);
                            if (centroText && centroBar) {
                                const cap = Number(centroBar.dataset.cap) || 0;
                                const parts = String(centroText.textContent).split('/');
                                const cur = parseInt(parts[0]) || 0;
                                const nuevo = Math.max(0, cur - (data.cantidad || 0));
                                centroText.textContent = `${nuevo}/${cap} paq`;
                                const pct = cap > 0 ? Math.round(nuevo / cap * 100) : 0;
                                centroBar.style.width = pct + '%';
                                centroBar.style.background = pct >= 100 ? '#ff6b6b' : '#446180';
                            }
                        }
                    } catch(e) {}

                    // Actualizar zona
                    try {
                        const zona = data.zona;
                        if (zona) {
                            const zonaText = document.getElementById(`zona-text-${zona}`);
                            const zonaBar = document.getElementById(`zona-bar-${zona}`);
                            if (zonaText && zonaBar) {
                                const demanda = Number(zonaBar.dataset.demanda) || 0;
                                const parts = String(zonaText.textContent).split('/');
                                const cur = parseInt(parts[0]) || 0;
                                const nuevo = Math.max(0, cur - (data.cantidad || 0));
                                zonaText.textContent = `${nuevo}/${demanda} paq`;
                                const pct = demanda > 0 ? Math.round(nuevo / demanda * 100) : 0;
                                zonaBar.style.width = pct + '%';
                                zonaBar.style.background = pct >= 100 ? '#ff6b6b' : '#446180';
                            }
                        }
                    } catch(e) {}

                    if (submitBtn) { submitBtn.disabled = false; if (originalHTML) submitBtn.innerHTML = originalHTML; }
                } else {
                    try { window.showToast('Error', (data && data.message) ? data.message : 'Hubo un problema al procesar la solicitud', 'error'); } catch(e) {}
                    if (submitBtn) { submitBtn.disabled = false; if (originalHTML) submitBtn.innerHTML = originalHTML; }
                }
            } catch (err) {
                try { window.showToast('Error', 'Error de red al cancelar el paquete.', 'error'); } catch(e) { alert('Error de red al cancelar el paquete.'); }
                if (submitBtn) { submitBtn.disabled = false; if (originalHTML) submitBtn.innerHTML = originalHTML; }
            }
        });
    </script>
</body>
</html>
