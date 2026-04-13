<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/../../includes/csrf.php';

// ── Red PERT/CPM — Ruta Crítica ───────────────────────────────────────────────
// Actividades del proyecto de distribución semanal
// Basado en los datos del PDF: 3 centros, 5 zonas, 6 camiones
$actividades = [
    ['id'=>'A','nombre'=>'Recepción de paquetes en C1','dur'=>1,'deps'=>[]],
    ['id'=>'B','nombre'=>'Recepción de paquetes en C2','dur'=>1,'deps'=>[]],
    ['id'=>'C','nombre'=>'Recepción de paquetes en C3','dur'=>1,'deps'=>[]],
    ['id'=>'D','nombre'=>'Clasificación y asignación de rutas C1','dur'=>2,'deps'=>['A']],
    ['id'=>'E','nombre'=>'Clasificación y asignación de rutas C2','dur'=>2,'deps'=>['B']],
    ['id'=>'F','nombre'=>'Clasificación y asignación de rutas C3','dur'=>2,'deps'=>['C']],
    ['id'=>'G','nombre'=>'Carga en T1 y T2 (C1 Norte)','dur'=>1,'deps'=>['D']],
    ['id'=>'H','nombre'=>'Carga en T3 y T4 (C2 Centro)','dur'=>1,'deps'=>['E']],
    ['id'=>'I','nombre'=>'Carga en T5 y T6 (C3 Sur)','dur'=>1,'deps'=>['F']],
    ['id'=>'J','nombre'=>'Entrega Z1 (120 paq, 10 km)','dur'=>3,'deps'=>['G']],
    ['id'=>'K','nombre'=>'Entrega Z2 (90 paq, 8 km)','dur'=>2,'deps'=>['H']],
    ['id'=>'L','nombre'=>'Entrega Z3 (110 paq, 14 km)','dur'=>3,'deps'=>['G','I']],
    ['id'=>'M','nombre'=>'Entrega Z4 (80 paq, 10 km)','dur'=>2,'deps'=>['I']],
    ['id'=>'N','nombre'=>'Entrega Z5 (100 paq, 8 km)','dur'=>2,'deps'=>['H','I']],
    ['id'=>'O','nombre'=>'Confirmación y cierre de ruta','dur'=>1,'deps'=>['J','K','L','M','N']],
];

// Algoritmo CPM: Paso Adelante + Paso Atrás
$actos = []; foreach($actividades as $a) $actos[$a['id']] = $a;
// Early Start / Early Finish
$ES=[]; $EF=[];
foreach($actos as $id=>$a){
    $es = 0;
    foreach($a['deps'] as $dep) $es = max($es, $EF[$dep] ?? 0);
    $ES[$id] = $es;
    $EF[$id] = $es + $a['dur'];
}
$proj_dur = max($EF);
// Late Finish / Late Start
$LF=[]; $LS=[];
foreach(array_reverse(array_keys($actos)) as $id){
    $succs = []; foreach($actos as $jid=>$ja) if(in_array($id,$ja['deps'])) $succs[]=$jid;
    $LF[$id] = empty($succs) ? $proj_dur : min(array_map(fn($s)=>$LS[$s]??$proj_dur, $succs));
    $LS[$id] = $LF[$id] - $actos[$id]['dur'];
}
$holgura = []; $ruta_critica = [];
foreach($actos as $id=>$a){
    $holgura[$id] = $LS[$id] - $ES[$id];
    if($holgura[$id]==0) $ruta_critica[] = $id;
}

// ── Datos de flota desde BD ───────────────────────────────────────────────────
$camiones = $conn->query(
    "SELECT ca.id_camion, ca.capacidad, ca.estado, ca.ruta_asignada, ca.id_ruta,
            ce.codigo as centro_codigo, ce.nombre as centro_nombre,
            r.nombre as ruta_nombre, r.distancia_km
     FROM camiones ca
     LEFT JOIN centros ce ON ce.id = ca.id_centro
     LEFT JOIN rutas r    ON r.id  = ca.id_ruta
     ORDER BY ce.codigo, ca.capacidad DESC"
)->fetch_all(MYSQLI_ASSOC);

$activos    = count(array_filter($camiones, fn($c)=>$c['estado']==='En Ruta'));
$libres     = count(array_filter($camiones, fn($c)=>$c['estado']==='En Espera'));
$mantenimiento = count(array_filter($camiones, fn($c)=>$c['estado']==='Mantenimiento'));

$pageTitle  = 'Flota & Ruta Crítica';
$activePage = 'flota';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Flota & Ruta Crítica</h1>
        <p class="text-xs text-on-surface-variant">Red PERT/CPM — Distribución semanal de <?php echo array_sum(array_column($camiones,'capacidad')); ?> paquetes</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="flex items-center gap-2 px-4 py-2 bg-error-container rounded-xl">
            <span class="material-symbols-outlined text-sm text-on-error-container" style="font-variation-settings:'FILL' 1;">timeline</span>
            <span class="text-sm font-bold text-on-error-container">Duración crítica: <?php echo $proj_dur; ?> días</span>
        </div>
    </div>
</header>

<div class="p-8 flex-1 space-y-8">

    <div>
        <h2 class="text-3xl font-extrabold text-on-surface">Gestión de Flota y Red PERT/CPM</h2>
        <p class="text-on-surface-variant mt-1">Seguimiento de camiones y análisis de la ruta crítica del proceso de distribución.</p>
    </div>

    <!-- KPIs Flota -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Disponibles</p>
            <h3 class="text-4xl font-black text-emerald-600 mt-2"><?php echo $libres; ?></h3>
            <p class="text-xs text-emerald-500 mt-1">camiones en espera</p>
        </div>
        <div class="bg-tertiary-container rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-tertiary">En Ruta</p>
            <h3 class="text-4xl font-black text-tertiary mt-2"><?php echo $activos; ?></h3>
            <p class="text-xs text-on-tertiary-container mt-1">camiones activos</p>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Mantenimiento</p>
            <h3 class="text-4xl font-black text-amber-600 mt-2"><?php echo $mantenimiento; ?></h3>
            <p class="text-xs text-amber-500 mt-1">fuera de servicio</p>
        </div>
        <div class="bg-error-container rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-widest text-on-error-container">Ruta Crítica</p>
            <h3 class="text-4xl font-black text-on-error-container mt-2"><?php echo $proj_dur; ?> d</h3>
            <p class="text-xs text-on-error-container/70 mt-1"><?php echo count($ruta_critica); ?> actividades críticas</p>
        </div>
    </div>

    <!-- Tabla de flota -->
    <section class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-lg font-extrabold text-on-surface">Estado de la Flota</h3>
            <p class="text-xs text-on-surface-variant">Para asignar rutas, ve a <a href="/views/rutas/index.php" class="text-primary font-bold hover:underline">Asignación de Rutas</a>.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-secondary text-on-secondary text-[10px] font-bold uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-4">Camión</th>
                        <th class="px-6 py-4">Centro Base</th>
                        <th class="px-6 py-4">Capacidad</th>
                        <th class="px-6 py-4">Estado</th>
                        <th class="px-6 py-4">Ruta Asignada</th>
                        <th class="px-6 py-4">Distancia</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                <?php foreach ($camiones as $cam):
                    $st_dot = ['En Espera'=>'bg-emerald-400','En Ruta'=>'bg-tertiary animate-pulse','Mantenimiento'=>'bg-error'][$cam['estado']] ?? 'bg-slate-400';
                    $st_txt = ['En Espera'=>'text-emerald-700','En Ruta'=>'text-tertiary','Mantenimiento'=>'text-error'][$cam['estado']] ?? 'text-slate-600';
                ?>
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-6 py-4">
                        <span class="text-sm font-bold text-on-surface font-mono"><?php echo htmlspecialchars($cam['id_camion']); ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-sm font-medium text-on-surface"><?php echo htmlspecialchars($cam['centro_codigo'] . ' — ' . $cam['centro_nombre']); ?></span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-sm font-bold text-on-surface"><?php echo $cam['capacidad']; ?> paq.</span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full <?php echo $st_dot; ?>"></span>
                            <span class="text-xs font-bold <?php echo $st_txt; ?>"><?php echo htmlspecialchars($cam['estado']); ?></span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-on-surface-variant"><?php echo htmlspecialchars($cam['ruta_nombre'] ?? $cam['ruta_asignada'] ?? 'Sin asignar'); ?></td>
                    <td class="px-6 py-4 text-sm text-on-surface-variant">
                        <?php echo $cam['distancia_km'] ? number_format($cam['distancia_km'],1).' km' : '—'; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Diagrama PERT/CPM -->
    <section class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container flex justify-between items-start">
            <div>
                <h3 class="text-lg font-extrabold text-on-surface">Red PERT/CPM — Proceso de Distribución Semanal</h3>
                <p class="text-xs text-on-surface-variant mt-1">
                    Duración del proyecto: <strong><?php echo $proj_dur; ?> días</strong>.
                    Ruta crítica: <strong class="text-error"><?php echo implode(' → ', $ruta_critica); ?></strong>
                </p>
            </div>
            <div class="flex gap-2 text-xs">
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-error rounded-sm"></span>Crítica</span>
                <span class="flex items-center gap-1"><span class="w-3 h-3 bg-primary-container rounded-sm border border-primary/20"></span>No crítica</span>
            </div>
        </div>
        <div class="p-6 overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-surface-container-low">
                        <th class="p-3 text-left font-bold text-on-surface-variant">ID</th>
                        <th class="p-3 text-left font-bold text-on-surface-variant">Actividad</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">Duración (días)</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">Predecesoras</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">IC (ES)</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">TC (EF)</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">IT (LS)</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">TT (LF)</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">Holgura</th>
                        <th class="p-3 text-center font-bold text-on-surface-variant">¿Crítica?</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container">
                <?php foreach ($actividades as $a):
                    $id = $a['id'];
                    $esCritica = in_array($id, $ruta_critica);
                    $rowClass = $esCritica ? 'bg-red-50' : '';
                ?>
                <tr class="hover:bg-surface-container-low transition-colors <?php echo $rowClass; ?>">
                    <td class="p-3 font-black <?php echo $esCritica ? 'text-error' : 'text-primary'; ?>"><?php echo $id; ?></td>
                    <td class="p-3 text-on-surface font-medium"><?php echo htmlspecialchars($a['nombre']); ?></td>
                    <td class="p-3 text-center font-bold text-on-surface"><?php echo $a['dur']; ?></td>
                    <td class="p-3 text-center text-on-surface-variant"><?php echo empty($a['deps']) ? '—' : implode(', ', $a['deps']); ?></td>
                    <td class="p-3 text-center font-mono font-bold text-on-surface"><?php echo $ES[$id]; ?></td>
                    <td class="p-3 text-center font-mono font-bold text-on-surface"><?php echo $EF[$id]; ?></td>
                    <td class="p-3 text-center font-mono text-on-surface-variant"><?php echo $LS[$id]; ?></td>
                    <td class="p-3 text-center font-mono text-on-surface-variant"><?php echo $LF[$id]; ?></td>
                    <td class="p-3 text-center font-bold <?php echo $holgura[$id]==0?'text-error':'text-on-surface-variant'; ?>"><?php echo $holgura[$id]; ?></td>
                    <td class="p-3 text-center">
                        <?php if ($esCritica): ?>
                        <span class="bg-error text-white text-[9px] font-black px-2 py-0.5 rounded-full">SÍ</span>
                        <?php else: ?>
                        <span class="bg-surface-container text-on-surface-variant text-[9px] font-bold px-2 py-0.5 rounded-full">NO</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-4 bg-error-container/20 border-t border-surface-container">
            <p class="text-xs text-on-error-container font-medium">
                <strong>Ruta crítica completa:</strong> <?php echo implode(' → ', $ruta_critica); ?> — Cualquier retraso en estas actividades retrasará todo el proyecto de distribución.
            </p>
        </div>
    </section>

    <!-- Diagrama de Gantt visual -->
    <section class="bg-surface-container-lowest rounded-3xl border border-outline-variant/10 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-surface-container">
            <h3 class="text-lg font-extrabold text-on-surface">Diagrama de Gantt</h3>
        </div>
        <div class="p-6 overflow-x-auto">
            <div class="min-w-[700px]">
                <!-- Encabezado de días -->
                <div class="flex mb-2">
                    <div class="w-56 shrink-0 text-xs font-bold text-on-surface-variant">Actividad</div>
                    <div class="flex-1 grid text-xs text-center text-on-surface-variant font-medium" style="grid-template-columns: repeat(<?php echo $proj_dur; ?>, 1fr);">
                        <?php for($d=1;$d<=$proj_dur;$d++): ?>
                        <div class="border-l border-surface-container">Día <?php echo $d; ?></div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php foreach ($actividades as $a):
                    $id = $a['id'];
                    $esCritica = in_array($id, $ruta_critica);
                    $bar_color = $esCritica ? 'bg-error' : 'bg-primary';
                    $hol_color = 'bg-amber-200';
                    $hol = $holgura[$id];
                    $dur = $a['dur'];
                    $es  = $ES[$id];
                    $gap_left  = $es;
                    $gap_right = $proj_dur - $es - $dur - $hol;
                ?>
                <div class="flex items-center mb-1.5 h-7">
                    <div class="w-56 shrink-0 text-[10px] font-medium text-on-surface pr-2 truncate"><?php echo $id; ?>. <?php echo htmlspecialchars($a['nombre']); ?></div>
                    <div class="flex-1 grid h-full" style="grid-template-columns: repeat(<?php echo $proj_dur; ?>, 1fr);">
                        <?php for($d=0;$d<$proj_dur;$d++):
                            $in_dur = ($d >= $ES[$id] && $d < $EF[$id]);
                            $in_hol = (!$in_dur && $d >= $EF[$id] && $d < $EF[$id] + $hol);
                        ?>
                        <div class="border-l border-surface-container/50 flex items-center justify-center <?php echo $in_dur?$bar_color.' rounded-sm':($in_hol?$hol_color:''); ?> h-5">
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="mt-3 flex items-center gap-4 text-[10px] text-on-surface-variant">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-error rounded-sm"></span>Ruta crítica</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-primary rounded-sm"></span>Actividad normal</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 bg-amber-200 rounded-sm border border-amber-300"></span>Holgura disponible</span>
                </div>
            </div>
        </div>
    </section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
</body>
</html>
