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
    "SELECT ca.id_camion, ca.capacidad, ca.estado,
            ce.codigo as centro_codigo, ce.nombre as centro_nombre,
            r.nombre as ruta_nombre, r.distancia_km
     FROM camiones ca
     LEFT JOIN centros ce ON ce.id = ca.id_centro
     LEFT JOIN envios e ON ca.id_camion = e.id_camion AND e.estado = 'En Tránsito'
     LEFT JOIN rutas r ON e.id_ruta = r.id
     ORDER BY ce.codigo, ca.capacidad DESC"
)->fetch_all(MYSQLI_ASSOC);

$activos    = count(array_filter($camiones, fn($c)=>$c['estado']==='En Ruta'));
$libres     = count(array_filter($camiones, fn($c)=>$c['estado']==='En Espera'));
$mantenimiento = count(array_filter($camiones, fn($c)=>$c['estado']==='Mantenimiento'));

$pageTitle  = 'Ruta Crítica';
$activePage = 'flota';
require_once __DIR__ . '/../../includes/head.php';
?>
<body class="bg-surface text-on-surface flex min-h-screen">
<?php require_once __DIR__ . '/../../includes/sidebar.php'; ?>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div>
        <h1 class="text-lg font-bold text-on-surface">Flota & Ruta Crítica</h1>
        <p class="text-xs text-on-surface-variant">Red PERT/CPM — Distribución aproximada semanal de <?php echo array_sum(array_column($camiones,'capacidad')); ?> paquetes</p>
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
        <h2 class="text-3xl font-extrabold text-on-surface">Gestión de Red PERT/CPM</h2>
        <p class="text-on-surface-variant mt-1">Análisis de la ruta crítica del proceso de distribución.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-error-container rounded-2xl p-6 border border-error/20">
            <p class="text-xs font-bold uppercase tracking-widest text-on-error-container">Tiempo Total del Ciclo</p>
            <h3 class="text-5xl font-black text-error mt-2"><?php echo $proj_dur; ?> <span class="text-2xl font-bold">días</span></h3>
            <p class="text-sm text-on-error-container/80 mt-2">Duración mínima estimada del proyecto</p>
        </div>
        <div class="bg-surface-container-lowest rounded-2xl p-6 border border-outline-variant/20 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-on-surface-variant">Actividades Críticas</p>
            <h3 class="text-5xl font-black text-primary mt-2"><?php echo count($ruta_critica); ?></h3>
            <p class="text-sm text-on-surface-variant mt-2">Tareas con cero margen de holgura</p>
        </div>
        <div class="bg-amber-50 rounded-2xl p-6 border border-amber-200">
            <p class="text-xs font-bold uppercase tracking-widest text-amber-800">Tareas Flexibles</p>
            <h3 class="text-5xl font-black text-amber-600 mt-2"><?php echo count($actividades) - count($ruta_critica); ?></h3>
            <p class="text-sm text-amber-700/80 mt-2">Tareas con holgura para reasignar recursos</p>
        </div>
    </div>

    <div class="flex border-b border-outline-variant/30 mb-6">
        <button onclick="switchTab('pert')" id="btn-pert" class="px-6 py-3 text-sm font-bold text-primary border-b-2 border-primary transition-all">
            <span class="flex items-center gap-2"><span class="material-symbols-outlined text-lg">table_chart</span> Tabla PERT/CPM</span>
        </button>
        <button onclick="switchTab('gantt')" id="btn-gantt" class="px-6 py-3 text-sm font-bold text-on-surface-variant border-b-2 border-transparent hover:text-on-surface transition-all">
            <span class="flex items-center gap-2"><span class="material-symbols-outlined text-lg">bar_chart</span> Diagrama de Gantt</span>
        </button>
    </div>

    <div id="tab-pert">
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
    </div>

    <!-- Diagrama de Gantt visual -->
    <div id="tab-gantt" class="hidden">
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

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">© 2026 Logistica Sureste — v3.0.0</footer>
</main>
<script>
    function switchTab(tabName) {
        const tabPert = document.getElementById('tab-pert');
        const tabGantt = document.getElementById('tab-gantt');
        const btnPert = document.getElementById('btn-pert');
        const btnGantt = document.getElementById('btn-gantt');

        if (tabName === 'pert') {
            tabPert.classList.remove('hidden');
            tabGantt.classList.add('hidden');
            btnPert.className = "px-6 py-3 text-sm font-bold text-primary border-b-2 border-primary transition-all";
            btnGantt.className = "px-6 py-3 text-sm font-bold text-on-surface-variant border-b-2 border-transparent hover:text-on-surface transition-all";
        } else {
            tabPert.classList.add('hidden');
            tabGantt.classList.remove('hidden');
            btnGantt.className = "px-6 py-3 text-sm font-bold text-primary border-b-2 border-primary transition-all";
            btnPert.className = "px-6 py-3 text-sm font-bold text-on-surface-variant border-b-2 border-transparent hover:text-on-surface transition-all";
        }
    }
</script>
</body>
</html>
