<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/../../includes/csrf.php';

$ok = $_GET['ok'] ?? '';

// ── Número de rastreo único ──────────────────────────────────────────────────
$nuevo_rastreo = 'LS' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);

// ── Clientes para el dropdown ────────────────────────────────────────────────
$clientes_arr = $conn->query(
    "SELECT id, cliente, zona, direccion FROM clientes ORDER BY cliente ASC"
)->fetch_all(MYSQLI_ASSOC);

// ── Demanda semanal por zona (para validación JS) ────────────────────────────
$demanda_zonas = $conn->query(
        "SELECT z.nombre, z.demanda_semanal,
            COALESCE(SUM(p.cantidad_paquetes), 0) as ocupado
     FROM zonas z
     LEFT JOIN paquetes p ON p.zona = z.nombre AND p.estado = 'En Almacén'
     GROUP BY z.id, z.nombre, z.demanda_semanal
     ORDER BY z.nombre"
)->fetch_all(MYSQLI_ASSOC);

// Indexar por nombre de zona
$demanda_index = [];
foreach ($demanda_zonas as $d) {
    $demanda_index[$d['nombre']] = [
        'demanda'    => (int)$d['demanda_semanal'],
        'ocupado'    => (int)$d['ocupado'],
        'disponible' => (int)$d['demanda_semanal'] - (int)$d['ocupado'],
    ];
}

// ── Inventario en almacén por centro ────────────────────────────────────────
$inventario_centros = $conn->query(
        "SELECT ce.codigo, ce.nombre as centro_nombre, ce.capacidad_semanal,
            COALESCE(SUM(p.cantidad_paquetes), 0) as paquetes_almacen
     FROM centros ce
     LEFT JOIN paquetes p ON p.id_centro = ce.id AND p.estado = 'En Almacén'
     GROUP BY ce.id, ce.codigo, ce.nombre, ce.capacidad_semanal
     ORDER BY ce.codigo"
)->fetch_all(MYSQLI_ASSOC);

// ── KPIs ─────────────────────────────────────────────────────────────────────
$total_paquetes = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes")->fetch_assoc()['c'];
$en_almacen     = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes WHERE estado='En Almacén'")->fetch_assoc()['c'];
$en_ruta        = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes WHERE estado='En Ruta'")->fetch_assoc()['c'];
$entregados     = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes WHERE estado='Entregado'")->fetch_assoc()['c'];

// ── Paquetes recientes ────────────────────────────────────────────────────────
$paquetes = $conn->query(
    "SELECT p.*, c.cliente as nombre_cliente, ce.codigo as centro_codigo
     FROM paquetes p
     LEFT JOIN clientes c  ON c.id  = p.id_cliente
     LEFT JOIN centros  ce ON ce.id = p.id_centro
     ORDER BY p.id DESC LIMIT 100"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle  = 'Paquetes';
$activePage = 'paquetes';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">

<!-- Header -->
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-80">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input id="buscarPaquete" class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm" placeholder="Buscar rastreo, destinatario..." type="text"/>
        </div>
    </div>
    <div class="flex items-center gap-3">
        <span class="text-xs font-medium text-on-surface-variant bg-surface-container px-3 py-1.5 rounded-lg">Rastreo auto: <strong class="font-mono text-primary"><?php echo $nuevo_rastreo; ?></strong></span>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

    <!-- Toast de éxito -->
    <?php if ($ok && $ok !== 'estado'): ?>
    <div class="bg-tertiary-container border border-tertiary/20 text-on-tertiary-container rounded-xl px-6 py-4 flex items-center gap-3">
        <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">check_circle</span>
        <span class="font-semibold">Paquete registrado. N° de rastreo: <strong class="font-mono"><?php echo htmlspecialchars($ok); ?></strong></span>
    </div>
    <?php endif; ?>

    <!-- Encabezado -->
    <div>
        <h2 class="text-3xl font-extrabold text-on-surface tracking-tight">Gestión de Paquetes</h2>
        <p class="text-on-surface-variant mt-1">Registro y seguimiento de envíos. Los paquetes se asignan automáticamente al centro más cercano a la zona.</p>
    </div>

    <!-- KPIs y Formulario -->
    <div class="grid grid-cols-12 gap-6">

        <!-- KPIs columna izquierda -->
        <div class="col-span-12 md:col-span-5 space-y-4">

            <!-- Stats rápidas -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-primary text-lg">inventory_2</span>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">Total</p>
                    </div>
                    <h3 class="text-3xl font-black text-on-surface"><?php echo $total_paquetes; ?></h3>
                    <p class="text-xs text-on-surface-variant mt-1">envíos registrados</p>
                </div>
                <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-amber-500 text-lg">hourglass_empty</span>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">Almacén</p>
                    </div>
                    <h3 class="text-3xl font-black text-on-surface"><?php echo $en_almacen; ?></h3>
                    <p class="text-xs text-on-surface-variant mt-1">paquetes en espera</p>
                </div>
                <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-tertiary text-lg">local_shipping</span>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">En Ruta</p>
                    </div>
                    <h3 class="text-3xl font-black text-on-surface"><?php echo $en_ruta; ?></h3>
                    <p class="text-xs text-on-surface-variant mt-1">paquetes en tránsito</p>
                </div>
                <div class="bg-surface-container-lowest rounded-2xl p-5 border border-outline-variant/10 shadow-sm">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-outlined text-emerald-500 text-lg">check_circle</span>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">Entregados</p>
                    </div>
                    <h3 class="text-3xl font-black text-on-surface"><?php echo $entregados; ?></h3>
                    <p class="text-xs text-on-surface-variant mt-1">entregas completadas</p>
                </div>
            </div>

            <!-- Inventario por centro de distribución -->
            <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant/10 overflow-hidden shadow-sm inventario-panel">
                <div class="p-4 border-b border-surface-container bg-surface-container-low">
                    <h4 class="font-bold text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm text-primary">warehouse</span>
                        Inventario en Almacén por Centro
                    </h4>
                </div>
                <div class="p-4 space-y-3">
                    <?php
                    $centro_colors = ['C1'=>'bg-blue-500','C2'=>'bg-emerald-500','C3'=>'bg-amber-500'];
                    foreach ($inventario_centros as $ic):
                        $pct = $ic['capacidad_semanal'] > 0 ? min(100, round($ic['paquetes_almacen'] / $ic['capacidad_semanal'] * 100)) : 0;
                        $bc  = $centro_colors[$ic['codigo']] ?? 'bg-slate-500';
                    ?>
                    <div class="p-3 bg-surface-container-low rounded-xl">
                        <div class="flex justify-between items-center mb-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full <?php echo $bc; ?>"></span>
                                <span class="text-sm font-bold text-on-surface"><?php echo htmlspecialchars($ic['codigo']); ?> <?php echo htmlspecialchars($ic['centro_nombre']); ?></span>
                            </div>
                            <span class="text-xs font-mono font-bold text-on-surface-variant">
                                <?php echo $ic['paquetes_almacen']; ?> / <?php echo $ic['capacidad_semanal']; ?>
                            </span>
                        </div>
                        <div class="w-full bg-surface-container rounded-full h-1.5">
                            <div class="h-1.5 rounded-full <?php echo $bc; ?> opacity-70" style="width:<?php echo $pct; ?>%"></div>
                        </div>
                        <p class="text-[10px] text-on-surface-variant mt-1"><?php echo $pct; ?>% de capacidad semanal</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Formulario de registro -->
        <div class="col-span-12 md:col-span-7 bg-gradient-to-br from-[#1B3A57] to-[#2d5a8a] rounded-3xl p-8 text-white shadow-lg relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-3xl" style="font-variation-settings:'FILL' 1;">add_box</span>
                    <div>
                        <h3 class="text-xl font-bold">Registrar Nuevo Envío</h3>
                        <p class="text-xs text-white/60">Solo se puede enviar a clientes registrados en el sistema.</p>
                    </div>
                </div>

                <form method="POST" action="/actions/paquetes.php" class="space-y-4 kpiform" id="formPaquete">
                    <input type="hidden" name="accion"  value="guardar">
                    <input type="hidden" name="rastreo" value="<?php echo htmlspecialchars($nuevo_rastreo); ?>">
                    <?php echo csrf_field(); ?>

                    <!-- Tabs navigation (controls visibility of sections) -->
                    <div id="tabsNav" class="mb-4 inline-flex gap-2" style="position:relative;">
                        <button type="button" class="tab-btn px-4 py-2 text-sm font-semibold text-white/80" data-tab="recepcion">Recepción</button>
                        <button type="button" class="tab-btn px-4 py-2 text-sm font-semibold text-white/60" data-tab="inventario">Inventario</button>
                        <button type="button" class="tab-btn px-4 py-2 text-sm font-semibold text-white/60" data-tab="historial">Historial</button>
                        <div id="tabUnderline" style="position:absolute; bottom:-6px; left:0; height:3px; background:#ffffff; border-radius:3px; width:0; transition:left .2s, width .2s;"></div>
                    </div>

                    <!-- Cliente destinatario -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Cliente Destinatario *</label>
                        <?php if (empty($clientes_arr)): ?>
                            <div class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white/60 italic">
                                No hay clientes. <a href="/views/clientes/crear.php" class="underline text-white font-bold">Registrar cliente</a>
                            </div>
                            <input type="hidden" name="id_cliente" value="0">
                        <?php else: ?>
                            <select name="id_cliente" id="selectCliente" required onchange="onClienteChange()"
                                class="w-full bg-white text-[#0a3747] rounded-lg py-2 px-3 text-sm appearance-none" style="color:#0a3747; background-color:#ffffff;">
                                <option value="" disabled selected>Seleccione un cliente...</option>
                                <?php foreach ($clientes_arr as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" data-zona="<?php echo htmlspecialchars($c['zona']); ?>" data-dir="<?php echo htmlspecialchars($c['direccion'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($c['cliente']); ?> (<?php echo htmlspecialchars($c['zona']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p id="clienteError" class="text-[11px] text-red-600 mt-1 hidden">Debe seleccionar un cliente destinatario.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Info del cliente + disponibilidad de zona -->
                    <div id="infoCliente" class="hidden bg-white/10 border border-white/20 rounded-lg p-3 text-xs space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-white/70">map</span>
                            <span class="text-white/80">Zona: <strong id="infoZona" class="text-white"></strong></span>
                        </div>
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="text-white/70">Capacidad disponible en zona</span>
                                <span id="disponibleText" class="text-white font-bold"></span>
                            </div>
                            <div class="w-full bg-white/10 rounded-full h-1.5">
                                <div id="disponibleBar" class="h-1.5 rounded-full bg-emerald-400 transition-all"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-white/70">warehouse</span>
                            <span id="centroSugerido" class="text-white/80"></span>
                        </div>
                    </div>

                    <!-- Remitente + Cantidad + Peso -->
                    <div class="grid grid-cols-3 gap-3">
                                <div class="col-span-1 space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Cantidad *</label>
                                <input name="cantidad_paquetes" id="inputCantidad" required min="1" max="500" step="1"
                                    onchange="validarCantidad()"
                                    class="w-full bg-white border rounded-lg py-2 px-3 text-sm" placeholder="1" type="number" value="1"/>
                                <p id="cantidadError" class="text-[11px] text-red-600 mt-1 hidden"></p>
                            </div>
                            <div class="col-span-2 space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Remitente *</label>
                                <input name="remitente" required
                                    class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm placeholder:text-white/40"
                                    placeholder="Nombre del remitente" type="text"/>
                            </div>
                        </div>

                        <!-- Fecha + Servicio -->
                        <div class="grid grid-cols-3 gap-3">
                            <div class="space-y-1">
                                    <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Fecha Límite *</label>
                                    <input name="fecha_limite" id="inputFechaLimite" required min="<?php echo date('Y-m-d'); ?>" class="w-full bg-white border rounded-lg py-2 px-3 text-sm" type="date"/>
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Servicio</label>
                                    <select name="servicio" id="selectServicio" onchange="calcularFechaLimite()" class="w-full bg-white text-[#0a3747] rounded-lg py-2 px-3 text-sm appearance-none" style="color:#0a3747; background-color:#ffffff;">
                                        <option value="ESTÁNDAR">Estándar (+3 días hábiles)</option>
                                        <option value="EXPRESS">Express (+1 día hábil)</option>
                                    </select>
                                    <p id="servicioInfo" class="text-[11px] text-white/60">Se calcula automáticamente según el servicio; puede editar la fecha.</p>
                                </div>
                            <div></div>
                        </div>

                    <!-- Rastreo -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">N° Rastreo (automático)</label>
                        <input class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white/70 font-mono" readonly value="<?php echo htmlspecialchars($nuevo_rastreo); ?>" type="text"/>
                    </div>

                    <button type="submit" id="btnRegistrar"
                        class="w-full mt-2 bg-white/20 hover:bg-white/30 border border-white/30 text-white py-3 rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow-lg">
                        <span class="material-symbols-outlined text-sm">send</span>
                        REGISTRAR ENVÍO
                    </button>
                </form>
            </div>
            <div class="absolute -bottom-10 -right-10 opacity-5 pointer-events-none">
                <span class="material-symbols-outlined text-[180px]" style="font-variation-settings:'FILL' 1;">package_2</span>
            </div>
        </div>

    </div>

    <!-- Tabla de paquetes -->
    <section class="bg-surface-container-lowest rounded-3xl shadow-sm border border-outline-variant/10 overflow-hidden">
        <div class="p-6 border-b border-surface-container flex justify-between items-center">
            <div>
                <h3 class="text-lg font-extrabold text-on-surface">Historial de Envíos</h3>
                <p class="text-xs text-on-surface-variant">Últimos 100 paquetes registrados.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left" id="tablaPaquetes">
                <thead class="bg-secondary text-on-secondary text-[10px] font-bold uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-4">Rastreo</th>
                        <th class="px-6 py-4">Destinatario / Zona</th>
                        <th class="px-6 py-4">Centro</th>
                        <th class="px-6 py-4">Cant.</th>
                        <th class="px-6 py-4">Fecha Límite</th>
                        <th class="px-6 py-4">Servicio</th>
                        <th class="px-6 py-4">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                <?php
                if (empty($paquetes)):
                    echo '<tr><td colspan="8" class="px-6 py-10 text-center text-sm text-on-surface-variant">No hay paquetes registrados. ¡Registre el primero usando el formulario!</td></tr>';
                else:
                    foreach ($paquetes as $row):
                        $srv_class = 'bg-surface-container text-on-secondary-container';
                        if ($row['servicio'] === 'PRIORITY') $srv_class = 'bg-primary-container text-on-primary-container';
                        if ($row['servicio'] === 'CRITICAL') $srv_class = 'bg-error-container text-on-error-container';

                        $est_dot = 'bg-primary';
                        if ($row['estado'] === 'En Ruta')    $est_dot = 'bg-tertiary';
                        if ($row['estado'] === 'Entregado')  $est_dot = 'bg-emerald-500';
                        if ($row['estado'] === 'Incidencia') $est_dot = 'bg-error';

                        $fl = $row['fecha_limite'] ? date('d/m/Y', strtotime($row['fecha_limite'])) : '—';
                        $fl_class = '';
                        if ($row['fecha_limite'] && $row['estado'] !== 'Entregado') {
                            $dias_diff = (int) floor((strtotime($row['fecha_limite']) - strtotime('today')) / 86400);
                            if ($dias_diff < 0) {
                                $fl_class = 'text-red-600 font-bold';
                            } elseif ($dias_diff === 0) {
                                $fl_class = 'text-red-600 font-bold';
                            } elseif ($dias_diff === 1) {
                                $fl_class = 'text-amber-600 font-bold';
                            }
                        }
                        $nombre = $row['nombre_cliente'] ?? htmlspecialchars($row['destinatario']);
                        $centro = $row['centro_codigo'] ?? '—';
                ?>
                <tr class="hover:bg-surface-container-low transition-colors group"
                    data-search="<?php echo strtolower(htmlspecialchars($row['rastreo'].' '.$nombre.' '.$row['zona'])); ?>">
                    <td class="px-6 py-4"><span class="text-sm font-bold text-primary font-mono">#<?php echo htmlspecialchars($row['rastreo']); ?></span></td>
                    <td class="px-6 py-4">
                        <p class="text-sm font-semibold text-on-surface"><?php echo htmlspecialchars($nombre); ?></p>
                        <p class="text-[10px] text-on-surface-variant"><?php echo htmlspecialchars($row['zona']); ?></p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-xs font-mono font-bold bg-primary-container text-on-primary-container px-2 py-0.5 rounded"><?php echo htmlspecialchars($centro); ?></span>
                    </td>
                    <td class="px-6 py-4 text-sm font-bold text-on-surface"><?php echo htmlspecialchars($row['cantidad_paquetes'] ?? 1); ?></td>
                    <td class="px-6 py-4 text-sm <?php echo $fl_class; ?>"><?php echo $fl; ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 <?php echo $srv_class; ?> text-[10px] font-black rounded-full"><?php echo htmlspecialchars($row['servicio']); ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full <?php echo $est_dot; ?>"></span>
                            <span class="text-xs font-medium"><?php echo htmlspecialchars($row['estado']); ?></span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <div class="p-4 bg-surface-container-low/50 border-t border-surface-container">
            <p class="text-xs text-on-surface-variant">Las fechas en rojo indican envíos vencidos sin entregar. El centro se asigna automáticamente según la zona del cliente.</p>
        </div>
    </section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>

<script>
// Datos de demanda por zona
const demandaZonas = <?php echo json_encode($demanda_index); ?>;
// Centro más cercano por zona (distancia mínima)
const centroPorZona = <?php
    $centros_zona = [];
    foreach ($demanda_zonas as $d) {
        $stmt = $conn->prepare(
            "SELECT c.codigo FROM distancias d JOIN centros c ON c.id = d.id_centro
             JOIN zonas z ON z.id = d.id_zona WHERE z.nombre = ?
             ORDER BY d.distancia_km ASC LIMIT 1"
        );
        $stmt->bind_param("s", $d['nombre']);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $centros_zona[$d['nombre']] = $r ? $r['codigo'] : '—';
        $stmt->close();
    }
    echo json_encode($centros_zona);
?>;

let zonaActual = null;

function onClienteChange() {
    const sel = document.getElementById('selectCliente');
    const opt = sel.options[sel.selectedIndex];
    const panel = document.getElementById('infoCliente');
    const clienteErr = document.getElementById('clienteError');
    if (!opt || !opt.value) { panel.classList.add('hidden'); zonaActual = null; clienteErr.classList.remove('hidden'); return; }
    clienteErr.classList.add('hidden');

    zonaActual = opt.dataset.zona;
    const data = demandaZonas[zonaActual] || {};
    const disponible = data.disponible ?? 0;
    const demanda    = data.demanda    ?? 0;
    const pct        = demanda > 0 ? Math.min(100, Math.round((data.ocupado / demanda) * 100)) : 0;

    document.getElementById('infoZona').textContent         = zonaActual;
    document.getElementById('disponibleText').textContent   = `${disponible} / ${demanda} disponibles`;
    document.getElementById('disponibleBar').style.width    = (100 - pct) + '%';
    document.getElementById('centroSugerido').textContent   = `Centro sugerido: ${centroPorZona[zonaActual] || '—'} (menor distancia a ${zonaActual})`;
    panel.classList.remove('hidden');

    // Default service and fecha
    const selServ = document.getElementById('selectServicio');
    if (selServ) selServ.value = 'ESTÁNDAR';
    calcularFechaLimite();
    validarCantidad();
}

function validarCantidad() {
    const sel = document.getElementById('selectCliente');
    const btn = document.getElementById('btnRegistrar');
    const errEl = document.getElementById('cantidadError');
    const clienteErr = document.getElementById('clienteError');
    const cantidad = parseInt(document.getElementById('inputCantidad').value) || 0;

    if (!sel || !sel.value) {
        if (clienteErr) clienteErr.classList.remove('hidden');
        if (errEl) errEl.classList.add('hidden');
        if (btn) { btn.disabled = true; btn.classList.add('opacity-50'); }
        return;
    }
    if (clienteErr) clienteErr.classList.add('hidden');

    if (!zonaActual) { errEl.textContent = 'Zona no definida para el cliente.'; errEl.classList.remove('hidden'); if (btn) { btn.disabled = true; btn.classList.add('opacity-50'); } return; }
    const data = demandaZonas[zonaActual] || {};
    const disponible = data.disponible ?? 0;

    if (cantidad < 1 || cantidad > 500) {
        errEl.textContent = 'La cantidad debe estar entre 1 y 500.'; errEl.classList.remove('hidden'); if (btn) { btn.disabled = true; btn.classList.add('opacity-50'); }
    } else if (cantidad > disponible) {
        errEl.textContent = `Excede la capacidad disponible (${disponible} paquetes en ${zonaActual}).`;
        errEl.classList.remove('hidden'); if (btn) { btn.disabled = true; btn.classList.add('opacity-50'); }
    } else {
        errEl.classList.add('hidden'); if (btn) { btn.disabled = false; btn.classList.remove('opacity-50'); }
    }
}

// Calcular fecha límite en días hábiles según servicio (Estándar=3, Express=1)
function calcularFechaLimite() {
    const servicio = document.getElementById('selectServicio')?.value || 'ESTÁNDAR';
    const inputFecha = document.getElementById('inputFechaLimite');
    if (!inputFecha) return;

    let diasAgregar = servicio === 'EXPRESS' ? 1 : 3;

    let fecha = new Date();
    let diasAgregados = 0;
    while (diasAgregados < diasAgregar) {
        fecha.setDate(fecha.getDate() + 1);
        const day = fecha.getDay(); if (day === 0 || day === 6) continue; diasAgregados++;
    }
    const y = fecha.getFullYear();
    const m = String(fecha.getMonth() + 1).padStart(2, '0');
    const d = String(fecha.getDate()).padStart(2, '0');
    inputFecha.value = `${y}-${m}-${d}`;
}

// Tabs: move underline and show/hide sections
function switchPackTab(tab) {
    const recep = document.querySelector('.kpiform');
    const tablaSec = document.querySelector('#tablaPaquetes')?.closest('section');
    const invent = document.querySelector('.inventario-panel');
    if (recep) recep.style.display = (tab === 'recepcion') ? '' : 'none';
    if (invent) invent.style.display = (tab === 'inventario') ? '' : 'none';
    if (tablaSec) tablaSec.style.display = (tab === 'historial') ? '' : 'none';
    const nav = document.getElementById('tabsNav');
    const btn = document.querySelector(`#tabsNav .tab-btn[data-tab="${tab}"]`);
    const underline = document.getElementById('tabUnderline');
    if (btn && underline && nav) {
        const rBtn = btn.getBoundingClientRect(); const rNav = nav.getBoundingClientRect();
        underline.style.left = (rBtn.left - rNav.left) + 'px'; underline.style.width = rBtn.width + 'px';
        document.querySelectorAll('#tabsNav .tab-btn').forEach(b=>b.classList.remove('font-bold'));
        btn.classList.add('font-bold');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#tabsNav .tab-btn').forEach(b => b.addEventListener('click', () => switchPackTab(b.dataset.tab)));
    // create helper classes for sections
    const kpiform = document.querySelector('.kpiform'); if (kpiform) kpiform.style.display = '';
    const invent = document.querySelector('.inventario-panel'); if (invent) invent.style.display = 'none';
    const tablaSec = document.querySelector('#tablaPaquetes')?.closest('section'); if (tablaSec) tablaSec.style.display = 'none';
    // init underline
    switchPackTab('recepcion');
    // bind inputs
    document.getElementById('inputCantidad')?.addEventListener('input', validarCantidad);
    document.getElementById('selectCliente')?.addEventListener('change', onClienteChange);
    document.getElementById('selectServicio')?.addEventListener('change', calcularFechaLimite);
});

// Buscador en tabla
document.getElementById('buscarPaquete').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#tablaPaquetes tbody tr[data-search]').forEach(tr => {
        tr.style.display = tr.dataset.search.includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
