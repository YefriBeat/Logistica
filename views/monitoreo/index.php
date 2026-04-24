<?php
/**
 * views/monitoreo/index.php — Monitoreo de Flota en Tiempo Real
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';

$activePage = 'monitoreo';

// 1. Consultar camiones EN RUTA con informacion de ruta y destino
$camiones_ruta = [];
$result = $conn->query("
    SELECT c.id_camion, c.centro_base, c.capacidad, c.estado, ch.nombre AS chofer,
           r.nombre AS ruta_asignada, z.nombre AS zona_destino,
        DATE_FORMAT(e.fecha_llegada_est, '%H:%i') as eta_simulada,
           (SELECT COALESCE(SUM(cantidad_paquetes),0) FROM paquetes p WHERE p.despacho_id = e.id AND p.estado IN ('En Ruta', 'Incidencia')) AS paquetes_a_bordo
    FROM camiones c
    JOIN envios e ON c.id_camion = e.id_camion AND e.estado = 'En Tránsito'
    JOIN choferes ch ON e.id_chofer = ch.id
    JOIN rutas r ON e.id_ruta = r.id
    JOIN zonas z ON r.id_zona = z.id
    ORDER BY c.centro_base, c.id_camion
");
while ($row = $result->fetch_assoc()) {
    $camiones_ruta[] = $row;
}

// 2. Consultar todos los paquetes en ruta y agruparlos por camion (para pasar a JS)
$paquetes_json = [];
$qPaq = $conn->query("
    SELECT p.id, p.rastreo, p.destinatario, p.zona, p.cantidad_paquetes, p.servicio, p.estado, e.id_camion
    FROM paquetes p
    JOIN envios e ON p.despacho_id = e.id
    WHERE e.estado = 'En Tránsito' AND p.estado IN ('En Ruta', 'Incidencia')
    ORDER BY p.zona ASC
");
while ($pq = $qPaq->fetch_assoc()) {
    $paquetes_json[$pq['id_camion']][] = $pq;
}

// 3. Consultar camiones disponibles en el centro
$camiones_disponibles = [];
$qDisp = $conn->query("SELECT id_camion, centro_base, capacidad, estado, placa, modelo, DATE_FORMAT(mantenimiento_fecha, '%d %b %Y') as mant_fmt FROM camiones WHERE estado IN ('disponible', 'En Espera') ORDER BY centro_base, id_camion");
while ($d = $qDisp->fetch_assoc()) {
    $camiones_disponibles[] = $d;
}

// Alertas
$toast_msg = '';
$toast_type = '';
if (isset($_GET['ok'])) {
    $toast_msg = 'Actualizado exitosamente.';
    $toast_type = 'success';
} elseif (isset($_GET['error'])) {
    // Limpiar texto y usar tipo 'info' para que no salga en rojo
    $toast_msg = str_replace('Error: ', '', htmlspecialchars($_GET['error']));
    $toast_type = 'info'; 
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoreo de Flota — Logistica Sureste</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, .font-headline { font-family: 'Manrope', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }
    </style>
</head>
<body class="bg-[#f4faff] text-[#0a3747]">
    <div class="flex min-h-screen">
        <?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="flex-1 ml-64 flex flex-col h-screen overflow-hidden">
            <header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md shadow-sm border-b border-[#d9f2ff] flex-shrink-0 z-10">
                <div class="flex items-center gap-4">
                    <span class="material-symbols-outlined text-[#446180] text-2xl" style="font-variation-settings:'FILL' 1;">local_shipping</span>
                    <h1 class="text-xl font-bold text-[#0a3747]">Monitoreo de Flota Activa</h1>
                </div>
                <span class="px-3 py-1.5 bg-[#d9f2ff] text-[#0a3747] font-bold rounded-lg text-sm">
                    <?php echo count($camiones_ruta); ?> en ruta
                </span>
            </header>

            <div class="flex-1 p-8 overflow-y-auto custom-scrollbar relative">
                <?php if ($toast_msg): ?>
                <?php 
                    $bg_color = 'bg-[#d9f2ff] text-[#0a3747]'; // Info (Azul)
                    if ($toast_type === 'success') $bg_color = 'bg-[#a2ffed] text-[#005244]'; // Success (Verde)
                ?>
                <div class="mb-6 p-4 rounded-xl flex items-center gap-3 <?php echo $bg_color; ?>">
                    <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">info</span>
                    <span class="font-bold"><?php echo $toast_msg; ?></span>
                </div>
                <?php endif; ?>

                <div class="flex border-b border-[#cdedfe] mb-6">
                    <button onclick="switchTab('ruta')" id="btn-ruta" class="px-6 py-3 font-bold text-[#1B3A57] border-b-2 border-[#1B3A57] transition-all">
                        Camiones en Ruta (<span class="text-amber-600"><?php echo count($camiones_ruta); ?></span>)
                    </button>
                    <button onclick="switchTab('centro')" id="btn-centro" class="px-6 py-3 font-bold text-[#3e6475] border-b-2 border-transparent hover:text-[#1B3A57] transition-all">
                        Camiones en Centro (<span class="text-emerald-600"><?php echo count($camiones_disponibles); ?></span>)
                    </button>
                </div>

                <div id="tab-ruta">
                    <?php if (empty($camiones_ruta)): ?>
                    <div class="text-center py-32">
                        <span class="material-symbols-outlined text-6xl text-[#cdedfe] block mb-4">local_shipping</span>
                        <p class="text-xl font-bold text-[#3e6475]">Flota inactiva en este momento</p>
                        <p class="text-sm text-[#3e6475] mt-2">Los camiones despachados aparecerán aquí.</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        <?php foreach ($camiones_ruta as $c):
                            $pct = $c['capacidad'] > 0 ? round(($c['paquetes_a_bordo'] / $c['capacidad']) * 100) : 0;
                        ?>
                        <div class="truck-card bg-white border border-[#cdedfe] rounded-2xl p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 transition-all duration-300 cursor-pointer"
                             data-id="<?php echo htmlspecialchars($c['id_camion']); ?>"
                             data-chofer="<?php echo htmlspecialchars($c['chofer'] ?? 'Sin Chofer'); ?>"
                             data-origen="<?php echo htmlspecialchars($c['centro_base']); ?>"
                             data-destino="<?php echo htmlspecialchars($c['zona_destino']); ?>"
                             data-ruta="<?php echo htmlspecialchars($c['ruta_asignada']); ?>"
                                data-eta="<?php echo htmlspecialchars($c['eta_simulada'] ?? ''); ?>"
                             data-capacidad="<?php echo $c['capacidad']; ?>"
                             data-abordo="<?php echo $c['paquetes_a_bordo']; ?>"
                             data-pct="<?php echo $pct; ?>">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-2xl font-black font-headline text-[#1B3A57]"><?php echo htmlspecialchars($c['id_camion']); ?></h3>
                                    <p class="text-xs font-bold text-[#3e6475] uppercase tracking-wider flex items-center gap-1 mt-1">
                                        <span class="material-symbols-outlined text-[14px]">person</span> <?php echo htmlspecialchars($c['chofer']); ?>
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 bg-amber-100 text-amber-700 text-xs font-black uppercase tracking-widest rounded-lg flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> En Ruta
                                </span>
                            </div>
                            <p class="text-sm font-bold text-[#1B3A57] bg-[#f4faff] px-3 py-2 rounded-lg inline-block mb-6">
                                <?php echo htmlspecialchars($c['ruta_asignada']); ?>
                            </p>
                            <div>
                                <div class="flex justify-between text-xs font-bold text-[#3e6475] mb-2">
                                    <span>Ocupación</span>
                                    <span><?php echo $c['paquetes_a_bordo']; ?> / <?php echo $c['capacidad']; ?> paq</span>
                                </div>
                                <div class="w-full bg-[#d9f2ff] rounded-full h-2 overflow-hidden">
                                    <div class="h-full bg-[#10B981] rounded-full" style="width: <?php echo $pct; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div id="tab-centro" class="hidden">
                    <?php if (empty($camiones_disponibles)): ?>
                    <div class="text-center py-32">
                        <span class="material-symbols-outlined text-6xl text-[#cdedfe] block mb-4">warehouse</span>
                        <p class="text-xl font-bold text-[#3e6475]">No hay camiones en el almacén</p>
                        <p class="text-sm text-[#3e6475] mt-2">Toda la flota se encuentra despachada.</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                        <?php foreach ($camiones_disponibles as $cd): ?>
                            <div class="truck-card bg-white border border-[#cdedfe] rounded-2xl p-5 shadow-sm opacity-80 hover:opacity-100 hover:shadow-lg hover:-translate-y-1 transition-all cursor-pointer"
                                data-id="<?php echo htmlspecialchars($cd['id_camion']); ?>"
                                data-chofer="En Base"
                                data-origen="<?php echo htmlspecialchars($cd['centro_base']); ?>"
                                data-destino=""
                                data-ruta="Sin Asignar"
                                data-eta=""
                                data-placa="<?php echo htmlspecialchars($cd['placa']); ?>"
                                data-modelo="<?php echo htmlspecialchars($cd['modelo']); ?>"
                                data-mantenimiento="<?php echo htmlspecialchars($cd['mant_fmt']); ?>"
                                data-capacidad="<?php echo htmlspecialchars($cd['capacidad']); ?>"
                                data-abordo="0"
                                data-pct="0">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="text-xl font-black font-headline text-[#1B3A57]"><?php echo htmlspecialchars($cd['id_camion']); ?></h3>
                                    <p class="text-xs font-bold text-[#3e6475] bg-[#f4faff] px-2 py-1 rounded mt-1 border border-[#cdedfe]">
                                        <?php echo htmlspecialchars($cd['placa']); ?>
                                    </p>
                                </div>
                                <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-widest rounded-lg">Base <?php echo htmlspecialchars($cd['centro_base']); ?></span>
                            </div>
                            <div class="flex items-center gap-1 mt-4 text-[11px] font-bold text-amber-600 bg-amber-50 px-2 py-1.5 rounded-lg border border-amber-200">
                                <span class="material-symbols-outlined text-[14px]">build</span> Mant: <?php echo htmlspecialchars($cd['mant_fmt']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="truckExpandModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300 px-4 py-6">
        <div id="truckExpandCard" class="bg-white w-full max-w-5xl rounded-3xl shadow-2xl overflow-hidden transform scale-95 opacity-0 transition-all duration-300 max-h-full flex flex-col relative">

            <div class="bg-[#1B3A57] p-6 text-white flex justify-between items-center flex-shrink-0">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-white/10 rounded-2xl flex items-center justify-center border border-white/20">
                        <span class="material-symbols-outlined text-3xl">local_shipping</span>
                    </div>
                    <div>
                        <h2 id="modalTruckId" class="text-3xl font-black font-headline tracking-tight">--</h2>
                        <p id="modalTruckRoute" class="text-sm font-medium text-white/70">--</p>
                        <p id="modalTruckEta" class="hidden text-xs font-bold text-amber-200 mt-1">--</p>
                    </div>
                </div>
                <button id="closeModal" class="w-10 h-10 bg-white/10 hover:bg-white/20 rounded-full flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto custom-scrollbar p-6 bg-[#f4faff]">

                <div class="grid grid-cols-3 gap-4 mb-6">
                    <div class="bg-white p-4 rounded-2xl border border-[#cdedfe]">
                        <p id="lblModalBox1" class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest mb-1">Chofer</p>
                        <p id="modalChofer" class="text-lg font-bold text-[#0a3747]">--</p>
                    </div>
                    <div class="bg-white p-4 rounded-2xl border border-[#cdedfe] col-span-2">
                        <div class="flex justify-between mb-1">
                            <p id="lblModalBox2" class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest">Ocupacion Fisica</p>
                            <p id="modalOcupacionText" class="text-[10px] font-black text-[#10B981] uppercase tracking-widest">--</p>
                        </div>
                        <div class="w-full bg-[#d9f2ff] rounded-full h-3 mt-2 overflow-hidden">
                            <div id="modalOcupacionBar" class="h-full bg-[#10B981] rounded-full transition-all duration-500" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-2 rounded-2xl border border-[#cdedfe] mb-6 shadow-sm">
                    <div id="mapPreviewCanvas" class="w-full h-64 rounded-xl bg-slate-100 relative"></div>
                </div>

                <div id="modalDetallesUnidad" class="hidden bg-white rounded-2xl border border-[#cdedfe] overflow-hidden shadow-sm mb-6">
                    <div class="px-5 py-3 border-b border-[#cdedfe] bg-[#f4faff]">
                        <h4 class="font-bold text-[#0a3747] flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm text-[#1B3A57]">settings_suggest</span> Ficha Técnica y Estado
                        </h4>
                    </div>
                    <div class="p-6 grid grid-cols-2 gap-6">
                        <div>
                            <p class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest mb-1">Capacidad Máxima</p>
                            <p class="text-base font-bold text-[#0a3747]" id="detCapacidad">--</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest mb-1">Centro de Asignación</p>
                            <p class="text-base font-bold text-[#0a3747]" id="detCentro">--</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest mb-1">Estado Operativo</p>
                            <span class="px-2 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-black uppercase tracking-widest rounded-lg inline-block mt-1">Óptimo / Disponible</span>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-[#3e6475] uppercase tracking-widest mb-1">Seguro Vehicular</p>
                            <p class="text-sm font-bold text-[#3e6475] mt-1 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px] text-emerald-600">verified_user</span> Vigente (Cobertura Amplia)
                            </p>
                        </div>
                    </div>
                </div>

                <div id="modalPaquetesContainer" class="bg-white rounded-2xl border border-[#cdedfe] overflow-hidden shadow-sm">
                    <div class="px-5 py-3 border-b border-[#cdedfe] bg-slate-50">
                        <h4 class="font-bold text-[#0a3747] flex items-center gap-2">
                            <span class="material-symbols-outlined text-sm">inventory_2</span> Paquetes a Bordo
                        </h4>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-[#f4faff] text-[#3e6475] text-[10px] font-black uppercase tracking-widest border-b border-[#cdedfe]">
                                <tr>
                                    <th class="px-5 py-3">Rastreo</th>
                                    <th class="px-5 py-3">Destinatario</th>
                                    <th class="px-5 py-3">Cant.</th>
                                    <th class="px-5 py-3">Servicio</th>
                                    <th class="px-5 py-3 text-right">Accion Rapida</th>
                                </tr>
                            </thead>
                            <tbody id="modalTableBody" class="divide-y divide-[#cdedfe]">
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div id="modalIncidenciaText" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300 px-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-6 transform scale-95 opacity-0 transition-all duration-300" id="cardIncidenciaText">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-[#0a3747] flex items-center gap-2"><span class="material-symbols-outlined text-rose-500">warning</span> Reportar Incidencia</h3>
                <button onclick="closeIncidenciaText()" class="text-slate-400 hover:text-slate-600"><span class="material-symbols-outlined">close</span></button>
            </div>
            <p class="text-sm text-[#3e6475] mb-4">Describe de forma detallada el problema ocurrido con el paquete.</p>
            <textarea id="incidenciaObs" class="w-full border border-[#cdedfe] rounded-xl p-3 text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500 outline-none resize-none h-32 bg-[#f4faff]" placeholder="Ej: El cliente no se encontraba en el domicilio indicado..."></textarea>
            <p id="incidenciaError" class="text-rose-600 text-[11px] font-bold mt-1 hidden">Para enviar se tiene que llenar el reporte.</p>
            <div class="flex justify-end mt-5 gap-3">
                <button onclick="closeIncidenciaText()" class="px-5 py-2.5 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-colors">Cancelar</button>
                <button onclick="openIncidenciaConfirm()" class="px-5 py-2.5 bg-rose-600 text-white font-bold rounded-xl hover:bg-rose-700 transition-colors shadow-md shadow-rose-600/30">Enviar reporte</button>
            </div>
        </div>
    </div>

    <div id="modalIncidenciaConfirm" class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 backdrop-blur-md opacity-0 pointer-events-none transition-opacity duration-300 px-4">
        <div class="bg-rose-600 w-full max-w-lg rounded-[2rem] shadow-2xl p-8 transform scale-95 opacity-0 transition-all duration-300 border border-rose-500" id="cardIncidenciaConfirm">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center">
                            <span class="material-symbols-outlined text-rose-600">error</span>
                        </div>
                        <h3 class="text-2xl font-black text-white font-headline">¿Que accion deseas tomar?</h3>
                    </div>
                    <p class="text-rose-100 text-sm mt-2">La incidencia ha sido redactada. Selecciona el impacto logistico que esta situacion tendra sobre el envio actual.</p>
                </div>
                <button onclick="closeIncidenciaConfirm()" class="text-rose-200 hover:text-white mt-1"><span class="material-symbols-outlined">close</span></button>
            </div>

            <div class="flex flex-col gap-3">
                <button onclick="submitIncidencia('cancelar_envio')" class="w-full bg-white text-rose-700 font-black py-3.5 rounded-xl hover:bg-rose-50 transition-colors shadow-lg">Generar incidencia y Cancelar Envio</button>
                <button onclick="submitIncidencia('solo_generar')" class="w-full bg-rose-700/50 text-white font-bold py-3 rounded-xl hover:bg-rose-800 border border-rose-400 transition-colors">Solo generar incidencia</button>
                <button onclick="submitIncidencia('posponer')" class="w-full bg-rose-700/50 text-white font-bold py-3 rounded-xl hover:bg-rose-800 border border-rose-400 transition-colors">Posponer entrega</button>
                <button onclick="closeIncidenciaConfirm()" class="w-full text-rose-200 font-bold py-2 mt-3 hover:text-white transition-colors">Cancelar accion</button>
            </div>
        </div>
    </div>

    <script>
    // Función para cambiar de pestañas (Tabs)
    window.switchTab = function(tabName) {
        const tabRuta = document.getElementById('tab-ruta');
        const tabCentro = document.getElementById('tab-centro');
        const btnRuta = document.getElementById('btn-ruta');
        const btnCentro = document.getElementById('btn-centro');

        if (tabName === 'ruta') {
            tabRuta.classList.remove('hidden');
            tabCentro.classList.add('hidden');
            btnRuta.className = "px-6 py-3 font-bold text-[#1B3A57] border-b-2 border-[#1B3A57] transition-all";
            btnCentro.className = "px-6 py-3 font-bold text-[#3e6475] border-b-2 border-transparent hover:text-[#1B3A57] transition-all";
        } else {
            tabRuta.classList.add('hidden');
            tabCentro.classList.remove('hidden');
            btnCentro.className = "px-6 py-3 font-bold text-[#1B3A57] border-b-2 border-[#1B3A57] transition-all";
            btnRuta.className = "px-6 py-3 font-bold text-[#3e6475] border-b-2 border-transparent hover:text-[#1B3A57] transition-all";
        }
    };

    // Funciones Globales para Modales de Incidencia
    let currentPaqueteId = null;

    window.openIncidenciaModal = function(id) {
        currentPaqueteId = id;
        document.getElementById('incidenciaObs').value = '';
        const m = document.getElementById('modalIncidenciaText');
        const c = document.getElementById('cardIncidenciaText');
        m.classList.remove('opacity-0', 'pointer-events-none');
        requestAnimationFrame(() => {
            c.classList.remove('scale-95', 'opacity-0');
            c.classList.add('scale-100', 'opacity-100');
        });
    };

    window.closeIncidenciaText = function() {
        const m = document.getElementById('modalIncidenciaText');
        const c = document.getElementById('cardIncidenciaText');
        c.classList.remove('scale-100', 'opacity-100');
        c.classList.add('scale-95', 'opacity-0');
        setTimeout(() => m.classList.add('opacity-0', 'pointer-events-none'), 200);
    };

    window.openIncidenciaConfirm = function() {
        const obsInput = document.getElementById('incidenciaObs');
        const obs = obsInput.value.trim();
        const err = document.getElementById('incidenciaError');

        if (!obs) {
            err.classList.remove('hidden');
            obsInput.classList.add('border-rose-500', 'ring-rose-500', 'bg-rose-50');
            return;
        }

        err.classList.add('hidden');
        obsInput.classList.remove('border-rose-500', 'ring-rose-500', 'bg-rose-50');
        closeIncidenciaText();

        const m = document.getElementById('modalIncidenciaConfirm');
        const c = document.getElementById('cardIncidenciaConfirm');
        setTimeout(() => {
            m.classList.remove('opacity-0', 'pointer-events-none');
            requestAnimationFrame(() => {
                c.classList.remove('scale-95', 'opacity-0');
                c.classList.add('scale-100', 'opacity-100');
            });
        }, 250);
    };

    window.closeIncidenciaConfirm = function() {
        const m = document.getElementById('modalIncidenciaConfirm');
        const c = document.getElementById('cardIncidenciaConfirm');
        c.classList.remove('scale-100', 'opacity-100');
        c.classList.add('scale-95', 'opacity-0');
        setTimeout(() => m.classList.add('opacity-0', 'pointer-events-none'), 200);
    };

    window.submitIncidencia = function(accion) {
        const obs = document.getElementById('incidenciaObs').value.trim();
        // Redirigir al controlador backend (que debes tener en actions/monitoreo.php)
        window.location.href = `/actions/monitoreo.php?registrar_incidencia=1&id_paquete=${currentPaqueteId}&accion=${accion}&obs=${encodeURIComponent(obs)}&redirect=/views/monitoreo/index.php`;
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Datos del backend
        const MAP_NODES = {
            C1: { lng:-89.6230, lat:21.0050 }, C2: { lng:-89.6800, lat:20.9380 }, C3: { lng:-89.5620, lat:20.9250 },
            Z1: { lng:-89.6380, lat:21.0520 }, Z2: { lng:-89.7200, lat:21.0050 }, Z3: { lng:-89.4920, lat:20.9150 },
            Z4: { lng:-89.5280, lat:20.8780 }, Z5: { lng:-89.6430, lat:20.8560 }
        };
        const paquetesData = <?php echo json_encode($paquetes_json); ?>;

        // Elementos del DOM
        const modal = document.getElementById('truckExpandModal');
        const card = document.getElementById('truckExpandCard');
        const closeBtn = document.getElementById('closeModal');

        let mapMonitoreo = null;
        let mapLayers = []; // Para limpiar ruta anterior

        // Funcion para abrir modal
        document.querySelectorAll('.truck-card').forEach(el => {
            el.addEventListener('click', () => {
                const ds = el.dataset;

                // Llenar textos base
                document.getElementById('modalTruckId').textContent = ds.id;
                document.getElementById('modalTruckRoute').textContent = ds.ruta;
                const modalEta = document.getElementById('modalTruckEta');
                if (ds.eta) {
                    modalEta.textContent = `Llegada estimada: ${ds.eta} hrs (Simulación P95)`;
                    modalEta.classList.remove('hidden');
                } else {
                    modalEta.textContent = '';
                    modalEta.classList.add('hidden');
                }

                // Cambiar modal dependiendo de si está en base o en ruta
                if (!ds.destino || ds.ruta === 'Sin Asignar') {
                    // Vista: En Centro (Mecánica)
                    document.getElementById('lblModalBox1').textContent = 'Placas / Modelo';
                    document.getElementById('modalChofer').textContent = `${ds.placa} • ${ds.modelo}`;

                    document.getElementById('lblModalBox2').textContent = 'Mantenimiento Programado';
                    document.getElementById('modalOcupacionText').textContent = ds.mantenimiento;
                    document.getElementById('modalOcupacionText').className = 'text-[12px] font-black text-amber-600 uppercase tracking-widest';

                    document.getElementById('modalOcupacionBar').parentElement.classList.add('hidden');

                    // Mostrar Ficha Técnica y ocultar Tabla de Paquetes
                    document.getElementById('modalPaquetesContainer').classList.add('hidden');
                    document.getElementById('modalDetallesUnidad').classList.remove('hidden');

                    // Llenar Ficha Técnica
                    document.getElementById('detCapacidad').textContent = ds.capacidad + ' paquetes';
                    document.getElementById('detCentro').textContent = 'Base ' + ds.origen;

                } else {
                    // Vista: En Ruta (Logística)
                    document.getElementById('lblModalBox1').textContent = 'Chofer';
                    document.getElementById('modalChofer').textContent = ds.chofer;

                    document.getElementById('lblModalBox2').textContent = 'Ocupación Física';
                    document.getElementById('modalOcupacionText').textContent = `${ds.abordo} de ${ds.capacidad} paq (${ds.pct}%)`;
                    document.getElementById('modalOcupacionText').className = 'text-[10px] font-black text-[#10B981] uppercase tracking-widest';

                    document.getElementById('modalOcupacionBar').parentElement.classList.remove('hidden');

                    // Mostrar Tabla de Paquetes y ocultar Ficha Técnica
                    document.getElementById('modalPaquetesContainer').classList.remove('hidden');
                    document.getElementById('modalDetallesUnidad').classList.add('hidden');

                    setTimeout(() => {
                        document.getElementById('modalOcupacionBar').style.width = ds.pct + '%';
                    }, 300);
                }

                // Construir Tabla
                const paqs = paquetesData[ds.id] || [];
                let tbody = '';
                if (paqs.length === 0) {
                    tbody = `<tr><td colspan="5" class="px-5 py-8 text-center text-[#3e6475] text-sm">Sin paquetes</td></tr>`;
                } else {
                    paqs.forEach(p => {
                        const badgeColor = p.servicio === 'PRIORITY' ? 'bg-amber-100 text-amber-700' : (p.servicio === 'CRITICAL' ? 'bg-red-100 text-red-700' : 'bg-[#d9f2ff] text-[#0a3747]');
                        tbody += `
                            <tr class="hover:bg-[#f9fbfc] transition-colors">
                                <td class="px-5 py-3 font-mono text-sm font-bold text-[#1B3A57]">${p.rastreo}</td>
                                <td class="px-5 py-3 text-sm font-medium">${p.destinatario}</td>
                                <td class="px-5 py-3 text-sm font-black">${p.cantidad_paquetes}</td>
                                <td class="px-5 py-3"><span class="text-[10px] font-bold px-2 py-1 rounded-md ${badgeColor}">${p.servicio}</span></td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" onclick="openIncidenciaModal(${p.id})" class="px-3 py-1.5 bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold rounded-lg text-xs transition-colors">Incidencia</button>
                                        <a href="/actions/monitoreo.php?cambiar_estado&id_paquete=${p.id}&estado=Entregado&redirect=/views/monitoreo/index.php" class="px-3 py-1.5 bg-[#10B981] hover:bg-[#0ea5e9] text-white font-bold rounded-lg text-xs transition-colors">Entregar</a>
                                    </div>
                                </td>
                            </tr>`;
                    });
                }
                document.getElementById('modalTableBody').innerHTML = tbody;

                // Animar apertura
                modal.classList.remove('opacity-0', 'pointer-events-none');
                requestAnimationFrame(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                });

                // Inicializar / Dibujar Mapa condicionalmente
                const mapContainer = document.getElementById('mapPreviewCanvas').parentElement;
                const origin = MAP_NODES[ds.origen];
                const dest = MAP_NODES[ds.destino];

                if (!dest || ds.ruta === 'Sin Asignar') {
                    // Es un camión en centro, ocultar el mapa
                    mapContainer.classList.add('hidden');
                } else {
                    // Es un camión en ruta, mostrar el mapa
                    mapContainer.classList.remove('hidden');

                    setTimeout(async () => {
                        if (!mapMonitoreo) {
                            mapMonitoreo = new maplibregl.Map({
                                container: 'mapPreviewCanvas',
                                style: 'https://basemaps.cartocdn.com/gl/positron-gl-style/style.json',
                                center: [-89.6230, 20.9580], zoom: 10
                            });
                        }
                        mapMonitoreo.resize();

                        mapLayers.forEach(l => l.remove());
                        mapLayers = [];
                        if (mapMonitoreo.getLayer('route-line')) mapMonitoreo.removeLayer('route-line');
                        if (mapMonitoreo.getSource('route')) mapMonitoreo.removeSource('route');

                        if (origin && dest) {
                            const elCentro = document.createElement('div');
                            elCentro.innerHTML = `<div style="width:34px;height:34px;background:#1B3A57;border-radius:8px;border:2px solid white;box-shadow:0 4px 12px rgba(27,58,87,.4);display:flex;align-items:center;justify-content:center;font-family:Manrope, sans-serif;"><span style="color:white;font-size:11px;font-weight:900;">${ds.origen}</span></div>`;

                            const elZona = document.createElement('div');
                            elZona.innerHTML = `<div style="width:28px;height:28px;background:#10B981;border-radius:50%;border:2px solid white;box-shadow:0 4px 12px rgba(16,185,129,.4);display:flex;align-items:center;justify-content:center;font-family:Manrope, sans-serif;"><span style="color:white;font-size:9px;font-weight:900;">${ds.destino}</span></div>`;

                            mapLayers.push(new maplibregl.Marker({element: elCentro}).setLngLat([origin.lng, origin.lat]).addTo(mapMonitoreo));
                            mapLayers.push(new maplibregl.Marker({element: elZona}).setLngLat([dest.lng, dest.lat]).addTo(mapMonitoreo));

                            const bounds = new maplibregl.LngLatBounds([origin.lng, origin.lat], [origin.lng, origin.lat]).extend([dest.lng, dest.lat]);
                            mapMonitoreo.fitBounds(bounds, { padding: 40, duration: 0 });

                            try {
                                const url = `https://router.project-osrm.org/route/v1/driving/${origin.lng},${origin.lat};${dest.lng},${dest.lat}?overview=full&geometries=geojson`;
                                const res = await fetch(url);
                                const data = await res.json();
                                const coords = data.routes[0].geometry.coordinates;

                                mapMonitoreo.addSource('route', { type: 'geojson', data: { type: 'Feature', geometry: { type: 'LineString', coordinates: coords } } });

                                const midIndex = Math.floor(coords.length / 2);
                                const midPoint = coords[midIndex];
                                const elTruck = document.createElement('div');
                                elTruck.innerHTML = `<div style="background:white; border-radius:50%; padding:6px; box-shadow:0 4px 14px rgba(0,0,0,0.3); display:flex;"><span class="material-symbols-outlined" style="color:#0ea5e9;font-size:22px;font-variation-settings:'FILL' 1;">local_shipping</span></div>`;
                                mapLayers.push(new maplibregl.Marker({element: elTruck}).setLngLat(midPoint).addTo(mapMonitoreo));

                                mapMonitoreo.addLayer({
                                    id: 'route-line', type: 'line', source: 'route',
                                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                                    paint: { 'line-color': '#10B981', 'line-width': 5, 'line-opacity': 0.8 }
                                });
                            } catch (e) { console.error('No se pudo trazar la ruta'); }
                        }
                    }, 350);
                }
            });
        });

        // Cerrar modal
        const closeFn = () => {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('opacity-0', 'pointer-events-none');
                document.getElementById('modalOcupacionBar').style.width = '0%';
            }, 200);
        };
        closeBtn.addEventListener('click', closeFn);
        modal.addEventListener('click', (e) => { if (e.target === modal) closeFn(); });
    });
    </script>
</body>
</html>
