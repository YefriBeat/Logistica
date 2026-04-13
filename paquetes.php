<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit();
}

require_once 'includes/conexion.php';
require_once 'includes/csrf.php';

// ── Procesar registro de paquete ────────────────────────────────────────────
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['form_paquete'])) {
    csrf_verify();

    $id_cliente  = (int)($_POST['id_cliente'] ?? 0);
    $remitente   = trim($_POST['remitente']   ?? '');
    $peso        = (float)($_POST['peso']     ?? 0);
    $servicio    = trim($_POST['servicio']    ?? 'ESTÁNDAR');
    $fecha_limite= trim($_POST['fecha_limite'] ?? '');
    $rastreo     = trim($_POST['rastreo']     ?? '');

    // Validación básica
    $errores = [];
    if ($id_cliente <= 0)     $errores[] = 'Debe seleccionar un cliente destinatario.';
    if (empty($remitente))    $errores[] = 'El remitente es obligatorio.';
    if ($peso <= 0)           $errores[] = 'El peso debe ser mayor a 0.';
    if (empty($fecha_limite)) $errores[] = 'La fecha límite de entrega es obligatoria.';
    if (strtotime($fecha_limite) < strtotime('today')) $errores[] = 'La fecha límite no puede ser en el pasado.';

    if (!empty($errores)) {
        $msg = addslashes(implode('\n', $errores));
        echo "<script>alert('{$msg}'); history.back();</script>";
        exit();
    }

    // Obtener datos del cliente para zona y destinatario
    $stmt = $conn->prepare("SELECT cliente, zona FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $cli = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cli) {
        echo "<script>alert('Cliente no encontrado.'); history.back();</script>";
        exit();
    }

    $destinatario = $cli['cliente'];
    $zona         = $cli['zona'];
    $estado       = 'En Almacén';

    $stmt = $conn->prepare(
        "INSERT INTO paquetes (id_cliente, remitente, destinatario, peso, zona, rastreo, servicio, estado, fecha_limite)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("issdsssss", $id_cliente, $remitente, $destinatario, $peso, $zona, $rastreo, $servicio, $estado, $fecha_limite);

    if ($stmt->execute()) {
        echo "<script>alert('Paquete registrado. Número de rastreo: {$rastreo}'); window.location.href='paquetes.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error al registrar: " . addslashes($stmt->error) . "'); history.back();</script>";
    }
    $stmt->close();
}

// ── Consultas de datos ──────────────────────────────────────────────────────
$nuevo_rastreo = "LS" . date('Ymd') . rand(1000, 9999);

// Clientes para el dropdown
$clientes_lista = $conn->query(
    "SELECT id, cliente, zona, direccion FROM clientes ORDER BY cliente ASC"
);
$clientes_arr = [];
while ($c = $clientes_lista->fetch_assoc()) {
    $clientes_arr[] = $c;
}

// Paquetes con nombre de cliente
$resultado_paquetes = $conn->query(
    "SELECT p.*, c.cliente as nombre_cliente
     FROM paquetes p
     LEFT JOIN clientes c ON c.id = p.id_cliente
     ORDER BY p.id DESC
     LIMIT 100"
);

$total_paquetes = $conn->query("SELECT COUNT(*) c FROM paquetes")->fetch_assoc()['c'];
$pendientes     = $conn->query("SELECT COUNT(*) c FROM paquetes WHERE estado='En Almacén'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Gestión de Paquetes</title>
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
    h1,h2,h3,h4,.headline { font-family: 'Manrope', sans-serif; }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
</style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<!-- Sidebar -->
<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 flex flex-col p-4 z-50">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57]">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="dashboard.php">
            <span class="material-symbols-outlined">dashboard</span>Dashboard
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="clientes.php">
            <span class="material-symbols-outlined">group</span>Clientes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg text-sm" href="paquetes.php">
            <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">package_2</span>Paquetes
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="optimizacion.php">
            <span class="material-symbols-outlined">leaderboard</span>Optimización
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="ruta_critica.php">
            <span class="material-symbols-outlined">alt_route</span>Asignación de Flota
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="arbol_decision.php">
            <span class="material-symbols-outlined">account_tree</span>Árboles de Decisión
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg text-sm font-medium" href="simulacion.php">
            <span class="material-symbols-outlined">precision_manufacturing</span>Simulación
        </a>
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
        <div class="relative w-96 max-w-full">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input id="buscarPaquete" class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar por número de rastreo o destinatario..." type="text"/>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-2 px-4 py-2 bg-surface-container rounded-xl">
            <span class="w-2 h-2 bg-tertiary rounded-full animate-pulse"></span>
            <span class="text-sm font-bold text-on-tertiary-container">Sistemas Online</span>
        </div>
    </div>
</header>

<div class="p-8 flex-1 bg-surface space-y-8">

    <!-- Encabezado -->
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-extrabold text-on-surface tracking-tight">Gestión de Paquetes</h2>
            <p class="text-on-surface-variant mt-1 font-medium">Registro y seguimiento de envíos activos.</p>
        </div>
    </div>

    <!-- KPIs + Formulario -->
    <div class="grid grid-cols-12 gap-6">

        <!-- KPI: Total paquetes -->
        <div class="col-span-12 md:col-span-3 bg-surface-container-lowest p-6 rounded-[2rem] shadow-sm flex flex-col justify-between border border-outline-variant/10">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-primary-container rounded-lg">
                    <span class="material-symbols-outlined text-on-primary-container">inventory_2</span>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-on-surface-variant text-xs font-semibold uppercase tracking-widest">Total Registrados</p>
                <h3 class="text-2xl font-black text-on-surface"><?php echo $total_paquetes; ?> <span class="text-sm font-normal text-on-surface-variant">paquetes</span></h3>
            </div>
        </div>

        <!-- KPI: Pendientes -->
        <div class="col-span-12 md:col-span-3 bg-surface-container-lowest p-6 rounded-[2rem] shadow-sm flex flex-col justify-between border border-outline-variant/10">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-tertiary-container rounded-lg">
                    <span class="material-symbols-outlined text-on-tertiary-container">hourglass_empty</span>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-on-surface-variant text-xs font-semibold uppercase tracking-widest">En Almacén</p>
                <h3 class="text-2xl font-black text-on-surface"><?php echo $pendientes; ?> <span class="text-sm font-normal text-on-surface-variant">pendientes</span></h3>
            </div>
        </div>

        <!-- Formulario de Registro -->
        <div class="col-span-12 md:col-span-6 row-span-2 bg-gradient-to-br from-[#1B3A57] to-[#375573] p-8 rounded-[2.5rem] shadow-lg text-white relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-6">
                    <span class="material-symbols-outlined text-3xl">add_box</span>
                    <div>
                        <h3 class="text-xl font-bold">Registrar Nuevo Paquete</h3>
                        <p class="text-xs text-white/60">Solo se puede enviar a clientes registrados.</p>
                    </div>
                </div>

                <form method="POST" action="paquetes.php" class="space-y-4">
                    <input type="hidden" name="form_paquete" value="1">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="rastreo" value="<?php echo htmlspecialchars($nuevo_rastreo); ?>">

                    <!-- Destinatario (cliente) -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Cliente Destinatario *</label>
                        <?php if (empty($clientes_arr)): ?>
                            <div class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white/60 italic">
                                No hay clientes registrados.
                                <a href="agregar_cliente.php" class="underline text-white">Agregar uno</a>
                            </div>
                            <input type="hidden" name="id_cliente" value="0">
                        <?php else: ?>
                            <select name="id_cliente" id="selectCliente" onchange="mostrarInfoCliente()" required
                                class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white focus:ring-white/20 appearance-none">
                                <option value="" disabled selected class="text-slate-800">Seleccione un cliente...</option>
                                <?php foreach ($clientes_arr as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"
                                        data-zona="<?php echo htmlspecialchars($c['zona']); ?>"
                                        data-dir="<?php echo htmlspecialchars($c['direccion'] ?? 'Sin dirección'); ?>"
                                        class="text-slate-800">
                                        <?php echo htmlspecialchars($c['cliente']); ?> (<?php echo htmlspecialchars($c['zona']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <!-- Info del cliente seleccionado -->
                    <div id="infoCliente" class="hidden bg-white/10 border border-white/20 rounded-lg p-3 text-xs space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-white/70">location_on</span>
                            <span id="infoDir" class="text-white/80"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-white/70">map</span>
                            <span class="text-white/80">Zona de entrega: <strong id="infoZona" class="text-white"></strong></span>
                        </div>
                    </div>

                    <!-- Remitente + Peso -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Remitente *</label>
                            <input name="remitente" required class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm placeholder:text-white/40 focus:ring-white/20" placeholder="Nombre del remitente" type="text"/>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Peso (kg) *</label>
                            <input name="peso" required step="0.01" min="0.01" class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm placeholder:text-white/40 focus:ring-white/20" placeholder="0.00" type="number"/>
                        </div>
                    </div>

                    <!-- Fecha límite + Nivel de servicio -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Fecha Límite de Entrega *</label>
                            <input name="fecha_limite" required min="<?php echo date('Y-m-d'); ?>"
                                class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white focus:ring-white/20"
                                type="date"/>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Servicio</label>
                            <select name="servicio" class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white focus:ring-white/20 appearance-none">
                                <option value="ESTÁNDAR" class="text-slate-800">Estándar</option>
                                <option value="PRIORITY" class="text-slate-800">Priority</option>
                                <option value="CRITICAL" class="text-slate-800">Crítico</option>
                            </select>
                        </div>
                    </div>

                    <!-- Rastreo (solo lectura) -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Número de Rastreo (generado automáticamente)</label>
                        <input class="w-full bg-white/10 border border-white/20 rounded-lg py-2 px-3 text-sm text-white/70 font-mono" readonly type="text" value="<?php echo htmlspecialchars($nuevo_rastreo); ?>"/>
                    </div>

                    <button type="submit" class="w-full mt-2 bg-white/20 hover:bg-white/30 border border-white/30 text-white py-3 rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow-lg">
                        <span class="material-symbols-outlined text-sm">send</span>
                        REGISTRAR PAQUETE
                    </button>
                </form>
            </div>
            <div class="absolute -bottom-10 -right-10 opacity-5 pointer-events-none">
                <span class="material-symbols-outlined text-[200px]" style="font-variation-settings:'FILL' 1;">package_2</span>
            </div>
        </div>

        <!-- KPI adicionales -->
        <div class="col-span-12 md:col-span-3 bg-surface-container-low p-6 rounded-[2rem] border border-outline-variant/5">
            <p class="text-[10px] font-black text-on-surface-variant uppercase tracking-widest mb-1">Clientes Registrados</p>
            <h4 class="text-3xl font-black text-on-surface"><?php echo count($clientes_arr); ?></h4>
            <a href="agregar_cliente.php" class="mt-4 text-[10px] font-bold text-primary flex items-center gap-1 hover:underline">
                <span class="material-symbols-outlined text-sm">add</span> Agregar cliente
            </a>
        </div>

        <div class="col-span-12 md:col-span-3 bg-surface-container-low p-6 rounded-[2rem] border border-outline-variant/5">
            <p class="text-[10px] font-black text-on-surface-variant uppercase tracking-widest mb-1">Tasa de Éxito</p>
            <h4 class="text-3xl font-black text-error">98.4%</h4>
            <p class="text-[10px] text-on-surface-variant mt-2">Entregas sin incidencias</p>
        </div>
    </div>

    <!-- Tabla de paquetes -->
    <section class="bg-surface-container-lowest rounded-3xl shadow-sm border border-outline-variant/10 overflow-hidden">
        <div class="p-6 border-b border-surface-container flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h3 class="text-lg font-extrabold text-on-surface">Envíos Registrados</h3>
                <p class="text-xs text-on-surface-variant">Historial completo de paquetes en el sistema.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left" id="tablaPaquetes">
                <thead class="bg-secondary text-on-secondary uppercase text-[10px] font-bold tracking-widest">
                    <tr>
                        <th class="px-6 py-4">Rastreo</th>
                        <th class="px-6 py-4">Destinatario / Zona</th>
                        <th class="px-6 py-4">Remitente</th>
                        <th class="px-6 py-4">Peso</th>
                        <th class="px-6 py-4">Fecha Límite</th>
                        <th class="px-6 py-4">Servicio</th>
                        <th class="px-6 py-4">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                <?php
                if ($resultado_paquetes && $resultado_paquetes->num_rows > 0) {
                    while ($row = $resultado_paquetes->fetch_assoc()) {
                        $srv_class = "bg-surface-container text-on-secondary-container";
                        if ($row['servicio'] === 'PRIORITY') $srv_class = "bg-primary-container text-on-primary-container";
                        if ($row['servicio'] === 'CRITICAL') $srv_class = "bg-error-container text-on-error-container";

                        $est_color = "bg-primary";
                        if ($row['estado'] === 'En Ruta')    $est_color = "bg-tertiary";
                        if ($row['estado'] === 'Entregado')  $est_color = "bg-emerald-500";
                        if ($row['estado'] === 'Incidencia') $est_color = "bg-error";

                        $fl = $row['fecha_limite'] ? date('d/m/Y', strtotime($row['fecha_limite'])) : '—';
                        $nombre_dest = $row['nombre_cliente'] ?? htmlspecialchars($row['destinatario']);

                        $hoy = strtotime('today');
                        $fl_warn = '';
                        if ($row['fecha_limite'] && strtotime($row['fecha_limite']) < $hoy && $row['estado'] !== 'Entregado') {
                            $fl_warn = ' text-red-600 font-bold';
                        }

                        echo '<tr class="hover:bg-surface-container-low transition-colors group" data-search="'.strtolower(htmlspecialchars($row['rastreo'].' '.$nombre_dest)).'">
                            <td class="px-6 py-4"><span class="text-sm font-bold text-primary font-mono">#'.htmlspecialchars($row['rastreo']).'</span></td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-semibold text-on-surface">'.htmlspecialchars($nombre_dest).'</p>
                                <p class="text-[10px] text-on-surface-variant">'.htmlspecialchars($row['zona']).'</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-on-surface-variant">'.htmlspecialchars($row['remitente']).'</td>
                            <td class="px-6 py-4 text-sm">'.htmlspecialchars($row['peso']).' kg</td>
                            <td class="px-6 py-4 text-sm'.$fl_warn.'">'.$fl.'</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 '.$srv_class.' text-[10px] font-black rounded-full">'.htmlspecialchars($row['servicio']).'</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full '.$est_color.'"></span>
                                    <span class="text-xs font-medium">'.htmlspecialchars($row['estado']).'</span>
                                </div>
                            </td>
                        </tr>';
                    }
                } else {
                    echo '<tr><td colspan="7" class="px-6 py-8 text-center text-sm text-on-surface-variant">No hay paquetes registrados. ¡Registra el primero usando el formulario!</td></tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
        <div class="p-4 bg-surface-container-low/50 border-t border-surface-container">
            <p class="text-xs text-on-surface-variant font-medium">Las fechas en rojo indican paquetes vencidos sin entregar.</p>
        </div>
    </section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">
    © 2026 Logistica Sureste - Sistema de Gestión Logística. v2.5.0
</footer>
</main>

<script>
// Datos de clientes para info en tiempo real
const clientesData = <?php echo json_encode($clientes_arr); ?>;

function mostrarInfoCliente() {
    const sel = document.getElementById('selectCliente');
    const opt = sel.options[sel.selectedIndex];
    const panel = document.getElementById('infoCliente');
    if (!opt || !opt.value) { panel.classList.add('hidden'); return; }
    document.getElementById('infoDir').textContent  = opt.dataset.dir  || 'Sin dirección registrada';
    document.getElementById('infoZona').textContent = opt.dataset.zona || '—';
    panel.classList.remove('hidden');
}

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
