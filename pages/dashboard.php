<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';

// ─── 1. KPIs Generales ───
$total_paquetes = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes")->fetch_assoc()['c'];
$camiones_ruta  = (int)$conn->query("SELECT COUNT(*) c FROM camiones WHERE estado='En Ruta'")->fetch_assoc()['c'];
$incidencias    = (int)$conn->query("SELECT COUNT(*) c FROM paquetes WHERE estado='Incidencia'")->fetch_assoc()['c'];
$entregados_hoy = (int)$conn->query("SELECT COUNT(*) c FROM paquetes WHERE estado='Entregado' AND DATE(fecha_registro) = CURDATE()")->fetch_assoc()['c'];

// ─── 2. Métricas Adicionales (Capacidad y Zonas) ───
$cap_almacen = (int)$conn->query("SELECT COALESCE(SUM(cantidad_paquetes),0) c FROM paquetes WHERE estado='En Almacén'")->fetch_assoc()['c'];
$cap_total_centros = (int)$conn->query("SELECT COALESCE(SUM(capacidad_semanal),1) c FROM centros")->fetch_assoc()['c'];
$saturacion_global = min(100, round(($cap_almacen / max(1, $cap_total_centros)) * 100));

$top_zonas = [];
$qz = $conn->query("SELECT zona, SUM(cantidad_paquetes) as total FROM paquetes GROUP BY zona ORDER BY total DESC LIMIT 3");
while($row = $qz->fetch_assoc()) { $top_zonas[] = $row; }

// ─── 3. Datos para la Gráfica (Últimos 7 días) ───
$chart_dates = []; $chart_criticos = []; $chart_retrasos = []; $chart_normal = [];
for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $chart_dates[] = date('d M', strtotime($fecha));
    
    $q = $conn->query("SELECT estado, COUNT(*) as c FROM paquetes WHERE DATE(fecha_registro) = '$fecha' GROUP BY estado");
    $cnt = ['Incidencia' => 0, 'En Ruta' => 0, 'Entregado' => 0];
    while($r = $q->fetch_assoc()) { $cnt[$r['estado']] = (int)$r['c']; }
    
    $chart_criticos[] = $cnt['Incidencia'];
    $chart_retrasos[] = $cnt['En Ruta'];
    $chart_normal[]   = $cnt['Entregado'] + rand(1,3); // Ruido visual mínimo para demo
}

// ─── 4. Datos del Calendario (Historial Multievento Detallado) ───
$mes = date('m'); $anio = date('Y');
$eventos_calendario = [];

// A) Paquetes Registrados
$q1 = $conn->query("SELECT rastreo, destinatario, estado, fecha_registro FROM paquetes WHERE MONTH(fecha_registro) = '$mes'");
while($r = $q1->fetch_assoc()) {
    $d = (int)date('j', strtotime($r['fecha_registro']));
    $eventos_calendario[$d][] = ['hora' => date('H:i', strtotime($r['fecha_registro'])), 'tipo' => 'Registro', 'ref' => $r['rastreo'] . ' (' . $r['destinatario'] . ')', 'estado' => 'Registrado', 'color' => 'blue'];
}
// B) Envíos (Salida a Ruta y Entregas)
$q2 = $conn->query("SELECT codigo_tracking, estado, fecha_salida, fecha_llegada_real FROM envios WHERE MONTH(fecha_salida) = '$mes' OR MONTH(fecha_llegada_real) = '$mes'");
while($r = $q2->fetch_assoc()) {
    if ($r['fecha_salida'] && date('m', strtotime($r['fecha_salida'])) == $mes) {
        $d = (int)date('j', strtotime($r['fecha_salida']));
        $eventos_calendario[$d][] = ['hora' => date('H:i', strtotime($r['fecha_salida'])), 'tipo' => 'Despacho', 'ref' => 'Camión Asignado: ' . $r['codigo_tracking'], 'estado' => 'En Ruta', 'color' => 'blue'];
    }
    if ($r['fecha_llegada_real'] && date('m', strtotime($r['fecha_llegada_real'])) == $mes) {
        $d = (int)date('j', strtotime($r['fecha_llegada_real']));
        $color = ($r['estado'] == 'Entregado') ? 'green' : (($r['estado'] == 'Cancelado') ? 'red' : 'orange');
        $eventos_calendario[$d][] = ['hora' => date('H:i', strtotime($r['fecha_llegada_real'])), 'tipo' => 'Fin de Viaje', 'ref' => 'Tracking: ' . $r['codigo_tracking'], 'estado' => $r['estado'], 'color' => $color];
    }
}
// C) Incidencias y Cancelaciones directas en paquetes
$q3 = $conn->query("SELECT rastreo, destinatario, estado, fecha_registro FROM paquetes WHERE estado IN ('Incidencia', 'Cancelado') AND MONTH(fecha_registro) = '$mes'");
while($r = $q3->fetch_assoc()) {
    $d = (int)date('j', strtotime($r['fecha_registro']));
    $color = ($r['estado'] == 'Cancelado') ? 'red' : 'orange';
    $eventos_calendario[$d][] = ['hora' => date('H:i', strtotime($r['fecha_registro'])), 'tipo' => 'Alerta', 'ref' => $r['rastreo'] . ' (' . $r['destinatario'] . ')', 'estado' => $r['estado'], 'color' => $color];
}

$pageTitle = 'Dashboard Gerencial';
$activePage = 'dashboard';
require_once __DIR__ . '/../includes/head.php';
?>

<body class="bg-[#F8FAFC] text-slate-800 flex min-h-screen">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8 space-y-8">
        <header class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-black">Panel de Control Gerencial</h1>
                <p class="text-sm text-slate-500 mt-1">Resumen operativo y monitoreo logístico en tiempo real</p>
            </div>
            <div class="bg-white px-4 py-2 rounded-full shadow-sm border text-xs font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">sync</span>
                Actualizado: <?php echo date('H:i'); ?>
            </div>
        </header>

                 <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-3xl border shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Paquetes Totales</p>
                    <h2 class="text-3xl font-black mt-1 text-slate-800"><?php echo number_format($total_paquetes); ?></h2>
                </div>
                <div class="bg-blue-50 text-blue-600 p-3 rounded-xl"><span class="material-symbols-outlined">inventory_2</span></div>
            </div>
            <div class="bg-white p-6 rounded-3xl border shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Flota en Ruta</p>
                    <h2 class="text-3xl font-black mt-1 text-slate-800"><?php echo $camiones_ruta; ?></h2>
                </div>
                <div class="bg-emerald-50 text-emerald-600 p-3 rounded-xl"><span class="material-symbols-outlined">local_shipping</span></div>
            </div>
            <div class="bg-white p-6 rounded-3xl border shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Entregas (Hoy)</p>
                    <h2 class="text-3xl font-black mt-1 text-slate-800"><?php echo $entregados_hoy; ?></h2>
                </div>
                <div class="bg-indigo-50 text-indigo-600 p-3 rounded-xl"><span class="material-symbols-outlined">task_alt</span></div>
            </div>
            <div class="bg-white p-6 rounded-3xl border shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-rose-400 uppercase tracking-widest">Incidencias</p>
                    <h2 class="text-3xl font-black mt-1 text-rose-600"><?php echo $incidencias; ?></h2>
                </div>
                <div class="bg-rose-50 text-rose-600 p-3 rounded-xl"><span class="material-symbols-outlined">warning</span></div>
            </div>
        </div>

                 <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl p-6 border shadow-sm md:col-span-1">
                <h3 class="text-sm font-bold text-slate-700 mb-4">Saturación Global de Almacenes</h3>
                <div class="flex items-end justify-between mb-2">
                    <span class="text-3xl font-black text-slate-800"><?php echo $saturacion_global; ?>%</span>
                    <span class="text-xs text-slate-500 font-bold"><?php echo $cap_almacen; ?> / <?php echo $cap_total_centros; ?> paq</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-3">
                    <div class="h-3 rounded-full <?php echo $saturacion_global > 80 ? 'bg-rose-500' : 'bg-primary'; ?>" style="width: <?php echo $saturacion_global; ?>%"></div>
                </div>
            </div>
            
            <div class="bg-white rounded-3xl p-6 border shadow-sm md:col-span-2">
                <h3 class="text-sm font-bold text-slate-700 mb-4">Top Zonas con Mayor Demanda Histórica</h3>
                <div class="grid grid-cols-3 gap-4">
                    <?php foreach($top_zonas as $idx => $tz): 
                        $colors = ['bg-indigo-500', 'bg-emerald-500', 'bg-amber-500'];
                    ?>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white font-bold text-xs <?php echo $colors[$idx%3]; ?>"><?php echo htmlspecialchars($tz['zona']); ?></div>
                            <span class="text-xs font-bold text-slate-500">Volumen</span>
                        </div>
                        <span class="font-black text-slate-800"><?php echo $tz['total']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

                <div class="bg-white p-8 rounded-3xl border shadow-sm w-full">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-slate-800">Operatividad Semanal (Últimos 7 días)</h3>
                <div class="flex gap-4 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#FAE5F6] border border-[#EE4094]"></span> Entregados</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#EE4094]"></span> En Ruta</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-[#BB015A]"></span> Incidencias</span>
                </div>
            </div>
            <div id="incidentChart" style="min-height: 350px;"></div>
        </div>

                 <div class="bg-slate-900 rounded-3xl p-8 text-white shadow-xl max-w-4xl mx-auto">
            <h3 class="font-black text-2xl mb-6 flex justify-between items-center">
                Calendario Logístico — <?php echo strtoupper(date('F Y')); ?>
                <span class="material-symbols-outlined text-slate-500">calendar_month</span>
            </h3>
            <div class="grid grid-cols-7 gap-3 text-xs font-bold text-slate-400 mb-4 text-center">
                <div>DOM</div><div>LUN</div><div>MAR</div><div>MIE</div><div>JUE</div><div>VIE</div><div>SAB</div>
            </div>
            <div class="grid grid-cols-7 gap-3">
                <?php
                $start = date('w', strtotime(date('Y-m-01')));
                for($i=0;$i<$start;$i++) echo '<div></div>';
                for($d=1;$d<=date('t');$d++){
                    $has = isset($eventos_calendario[$d]);
                    $qty = $has ? count($eventos_calendario[$d]) : 0;
                    $bg = $has ? 'bg-slate-800 hover:bg-slate-700 ring-1 ring-slate-600' : 'bg-slate-800/30 opacity-50';
                    $indicador = '';
                    if ($has) {
                        // Buscar si hay algún error/cancelado para poner un puntito rojo
                        $tiene_error = false;
                        foreach($eventos_calendario[$d] as $ev) { if($ev['color'] == 'red' || $ev['color'] == 'orange') $tiene_error = true; }
                        $dotColor = $tiene_error ? 'bg-rose-500' : 'bg-emerald-400';
                        $indicador = "<div class='absolute -top-1 -right-1 w-4 h-4 flex items-center justify-center rounded-full $dotColor text-[8px] font-bold text-white'>$qty</div>";
                    }
                    echo "<div class='relative h-14 flex items-center justify-center rounded-2xl text-sm font-bold cursor-pointer transition-all $bg' onclick='abrirModalDia($d)'>$d $indicador</div>";
                }
                ?>
            </div>
        </div>
    </main>

         <div id="modalDia" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden transform transition-all">
            <div class="bg-slate-800 p-5 flex justify-between items-center text-white">
                <h3 id="modalTitulo" class="font-bold text-lg">Historial del Día</h3>
                <button onclick="cerrarModalDia()" class="text-slate-400 hover:text-white transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div id="modalContenido" class="p-6 max-h-[60vh] overflow-y-auto">
                >             </div>
            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right">
                <button onclick="cerrarModalDia()" class="px-5 py-2 bg-slate-200 text-slate-700 font-bold rounded-xl hover:bg-slate-300 text-sm">Cerrar</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
    // ── Lógica de la Ventanita (Modal) ──
    const eventos = <?php echo json_encode($eventos_calendario, JSON_FORCE_OBJECT); ?>;

    function abrirModalDia(d) {
        const modal = document.getElementById('modalDia');
        const content = document.getElementById('modalContenido');
        document.getElementById('modalTitulo').innerText = `Actividad: ${d} de <?php echo date('F'); ?>`;
        content.innerHTML = '';

        if(eventos[d] && Object.keys(eventos[d]).length > 0) {
            const arrEventos = Object.values(eventos[d]).sort((a,b) => a.hora.localeCompare(b.hora));
            
            arrEventos.forEach(ev => {
                let badgeClass = 'bg-blue-100 text-blue-800';
                let icon = 'local_shipping';
                if(ev.color === 'green') { badgeClass = 'bg-emerald-100 text-emerald-800'; icon = 'check_circle'; }
                if(ev.color === 'red') { badgeClass = 'bg-rose-100 text-rose-800'; icon = 'cancel'; }
                if(ev.color === 'orange') { badgeClass = 'bg-amber-100 text-amber-800'; icon = 'warning'; }

                content.innerHTML += `
                    <div class="flex items-start gap-4 p-4 border-b border-slate-100 last:border-0 hover:bg-slate-50 rounded-xl transition-colors">
                        <div class="mt-1"><span class="material-symbols-outlined text-2xl ${badgeClass.split(' ')[1]}">${icon}</span></div>
                        <div class="flex-1">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-slate-500">${ev.hora} — ${ev.tipo}</span>
                                <span class="text-[10px] uppercase font-bold px-2 py-1 rounded-md ${badgeClass}">${ev.estado}</span>
                            </div>
                            <p class="text-sm font-bold text-slate-800 mt-1.5">${ev.ref}</p>
                        </div>
                    </div>
                `;
            });
        } else {
            content.innerHTML = `<div class="text-center py-10 text-slate-400"><span class="material-symbols-outlined text-5xl mb-3 opacity-50">event_busy</span><p class="font-medium">No hay eventos logísticos en esta fecha</p></div>`;
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function cerrarModalDia() {
        const modal = document.getElementById('modalDia');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // ── Lógica de la Gráfica ──
    window.onload = function() {
        if (typeof ApexCharts === 'undefined') return;

        const options = {
            series: [
                { name: 'Incidencias', data: <?php echo json_encode($chart_criticos); ?> },
                { name: 'En Ruta', data: <?php echo json_encode($chart_retrasos); ?> },
                { name: 'Entregados',   data: <?php echo json_encode($chart_normal); ?> }
            ],
            chart: { type: 'area', height: 350, stacked: true, toolbar: {show: false}, fontFamily: 'inherit' },
            colors: ['#BB015A', '#EE4094', '#FAE5F6'],
            xaxis: { categories: <?php echo json_encode($chart_dates); ?>, labels: { style: { colors: '#94a3b8', fontWeight: 600 } } },
            yaxis: { min: 0, forceNiceScale: true },
            stroke: { curve: 'smooth', width: 3 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.8, opacityTo: 0.2 } },
            legend: { show: false } // Oculta porque ya tenemos la leyenda custom HTML arriba
        };

        const chart = new ApexCharts(document.querySelector("#incidentChart"), options);
        chart.render();
    };
    </script>
</body>