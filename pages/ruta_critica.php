<?php
require_once __DIR__ . '/../includes/auth.php';
$activePage = 'ruta_critica';
require_once __DIR__ . '/../includes/head.php';
?>
<body class="bg-[#F8FAFC] text-slate-800 flex min-h-screen font-sans">
    
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8 flex flex-col h-screen overflow-hidden">
        <header class="flex justify-between items-start mb-4 shrink-0 border-b border-slate-200 pb-4">
            <div>
                <h1 class="text-2xl font-black text-[#1B314B]">Flota & Ruta Crítica</h1>
                <p class="text-sm text-slate-500 mt-1">Red PERT/CPM — Distribución semanal de 300 paquetes</p>
            </div>
            <div class="bg-[#F68A8A] px-4 py-2 rounded-lg shadow-sm text-sm font-bold text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">trending_up</span>
                Duración crítica: 8 días
            </div>
        </header>

        <div class="flex gap-6 mb-6 shrink-0 border-b border-slate-200">
            <button onclick="switchTab('tabla')" id="tab-tabla" class="pb-3 px-2 border-b-4 border-[#A53A3A] text-[#A53A3A] font-bold text-sm transition-colors">
                Red PERT/CPM
            </button>
            <button onclick="switchTab('gantt')" id="tab-gantt" class="pb-3 px-2 border-b-4 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition-colors">
                Diagrama de Gantt
            </button>
        </div>

        <div class="flex-1 overflow-y-auto custom-scrollbar pr-2 pb-10">

            <div id="content-tabla" class="space-y-6">
                
                <div class="flex justify-between items-center px-2">
                    <h2 class="text-lg font-bold text-[#1B314B]">Red PERT/CPM — Proceso de Distribución Semanal</h2>
                    <div class="flex gap-4 text-sm">
                        <div class="flex items-center gap-2"><div class="w-4 h-4 bg-[#A53A3A] rounded-sm"></div> Crítica</div>
                        <div class="flex items-center gap-2"><div class="w-4 h-4 bg-[#DDF2F9] rounded-sm"></div> No crítica</div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden mt-4">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[1000px]">
                            <thead>
                                <tr class="bg-[#F4F8FA] text-[#1B314B] text-xs font-bold border-b border-slate-200">
                                    <th class="p-4">ID</th>
                                    <th class="p-4">Actividad</th>
                                    <th class="p-4 text-center">Duración<br>(días)</th>
                                    <th class="p-4">Predecesoras</th>
                                    <th class="p-4 text-center">IC<br>(ES)</th>
                                    <th class="p-4 text-center">TC<br>(EF)</th>
                                    <th class="p-4 text-center text-slate-500">IT<br>(LS)</th>
                                    <th class="p-4 text-center text-slate-500">TT<br>(LF)</th>
                                    <th class="p-4 text-center">Holgura</th>
                                    <th class="p-4 text-center">¿Crítica?</th>
                                </tr>
                            </thead>
                            <tbody id="cpm-tbody" class="text-sm divide-y divide-white">
                                </tbody>
                        </table>
                    </div>
                </div>

                <div id="critical-path-alert" class="bg-[#FFF5F5] text-[#A53A3A] p-4 rounded-xl text-sm font-bold border border-red-100 shadow-sm mt-6">
                    </div>
            </div>

            <div id="content-gantt" class="hidden space-y-6">
                <h2 class="text-lg font-bold text-[#1B314B] px-2 mb-4">Diagrama de Gantt</h2>
                
                <div class="bg-white p-6 rounded-lg shadow-sm border border-slate-200 overflow-x-auto">
                    <div id="gantt-container" class="min-w-[900px]">
                        </div>
                </div>
                
                <div class="mt-6 flex gap-8 text-sm text-slate-600 px-2">
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-[#A53A3A] rounded"></div> Ruta crítica
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-[#425C77] rounded"></div> Actividad normal
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-[#FDE08B] rounded"></div> Holgura disponible
                    </div>
                </div>
            </div>

        </div>
    </main>

<script>
// ─── DATOS INICIALES (A-O idéntico a las imágenes) ───
let tasks = [
    { id: 'A', desc: 'Recepción de paquetes en C1', pred: '', time: 1 },
    { id: 'B', desc: 'Recepción de paquetes en C2', pred: '', time: 1 },
    { id: 'C', desc: 'Recepción de paquetes en C3', pred: '', time: 1 },
    { id: 'D', desc: 'Clasificación y asignación de rutas C1', pred: 'A', time: 2 },
    { id: 'E', desc: 'Clasificación y asignación de rutas C2', pred: 'B', time: 2 },
    { id: 'F', desc: 'Clasificación y asignación de rutas C3', pred: 'C', time: 2 },
    { id: 'G', desc: 'Carga en T1 y T2 (C1 Norte)', pred: 'D', time: 1 },
    { id: 'H', desc: 'Carga en T3 y T4 (C2 Centro)', pred: 'E', time: 1 },
    { id: 'I', desc: 'Carga en T5 y T6 (C3 Sur)', pred: 'F', time: 1 },
    { id: 'J', desc: 'Entrega Z1 (120 paq, 10 km)', pred: 'G', time: 3 },
    { id: 'K', desc: 'Entrega Z2 (90 paq, 8 km)', pred: 'H', time: 2 },
    { id: 'L', desc: 'Entrega Z3 (110 paq, 14 km)', pred: 'G, I', time: 3 },
    { id: 'M', desc: 'Entrega Z4 (80 paq, 10 km)', pred: 'I', time: 2 },
    { id: 'N', desc: 'Entrega Z5 (100 paq, 8 km)', pred: 'H, I', time: 2 },
    { id: 'O', desc: 'Confirmación y cierre de ruta', pred: 'J, K, L, M, N', time: 1 }
];

// ─── MATEMÁTICAS CPM / PERT ───
function calculateCPM() {
    let nodes = {};
    tasks.forEach(t => {
        nodes[t.id] = { ...t, pred: t.pred ? t.pred.split(',').map(s=>s.trim().toUpperCase()) : [], es: 0, ef: 0, ls: 0, lf: 0, slack: 0 };
    });

    // Forward Pass (ES, EF)
    let maxEF = 0;
    for(let id in nodes) {
        let node = nodes[id];
        if(node.pred.length === 0) {
            node.es = 0;
            node.ef = node.time;
        } else {
            let maxPredEF = 0;
            node.pred.forEach(p => { if(nodes[p] && nodes[p].ef > maxPredEF) maxPredEF = nodes[p].ef; });
            node.es = maxPredEF;
            node.ef = node.es + node.time;
        }
        if(node.ef > maxEF) maxEF = node.ef;
    }

    // Backward Pass (LF, LS)
    let hasSuccessor = {};
    for(let id in nodes) { nodes[id].pred.forEach(p => hasSuccessor[p] = true); }
    
    let reversedKeys = Object.keys(nodes).reverse();
    reversedKeys.forEach(id => {
        let node = nodes[id];
        if(!hasSuccessor[id]) {
            node.lf = maxEF;
            node.ls = node.lf - node.time;
        } else {
            let minSuccLS = Infinity;
            for(let sid in nodes) {
                if(nodes[sid].pred.includes(id) && nodes[sid].ls < minSuccLS) minSuccLS = nodes[sid].ls;
            }
            node.lf = minSuccLS;
            node.ls = node.lf - node.time;
        }
        node.slack = node.ls - node.es;
    });

    return { nodes, maxEF };
}

// ─── RENDERIZADO DE LA TABLA ───
function renderTable() {
    const { nodes } = calculateCPM();
    const tbody = document.getElementById('cpm-tbody');
    let criticalPathIds = [];
    tbody.innerHTML = '';

    Object.values(nodes).forEach(n => {
        let isCritical = n.slack === 0;
        if(isCritical) criticalPathIds.push(n.id);

        let rowClass = isCritical ? 'bg-[#FFF5F5] text-[#A53A3A]' : 'bg-white text-slate-700';
        let badge = isCritical 
            ? '<span class="px-3 py-1 bg-[#9E3F3F] text-white rounded-full text-[11px] tracking-wide font-bold">sí</span>' 
            : '<span class="px-3 py-1 bg-[#DDF2F9] text-slate-700 rounded-full text-[11px] tracking-wide font-bold">NO</span>';
        
        let predecesorasTxt = n.pred.length > 0 ? n.pred.join(', ') : '—';
        let slackTxtColor = isCritical ? 'text-[#A53A3A]' : 'text-[#3B82F6]';

        tbody.innerHTML += `
            <tr class="${rowClass} transition-colors">
                <td class="p-4 font-bold">${n.id}</td>
                <td class="p-4">${n.desc}</td>
                <td class="p-4 text-center font-bold text-[#1B314B]">${n.time}</td>
                <td class="p-4 text-[#1B314B]">${predecesorasTxt}</td>
                <td class="p-4 text-center font-bold text-[#1B314B]">${n.es}</td>
                <td class="p-4 text-center font-bold text-[#1B314B]">${n.ef}</td>
                <td class="p-4 text-center text-slate-400 font-medium">${n.ls}</td>
                <td class="p-4 text-center text-slate-400 font-medium">${n.lf}</td>
                <td class="p-4 text-center font-bold ${slackTxtColor}">${n.slack}</td>
                <td class="p-4 text-center">${badge}</td>
            </tr>
        `;
    });

    // Actualizar Alerta Roja Inferior
    document.getElementById('critical-path-alert').innerHTML = 
        `Ruta crítica completa: ${criticalPathIds.join(' → ')} — Cualquier retraso en estas actividades retrasará todo el proyecto de distribución.`;
}

// ─── RENDERIZADO DEL DIAGRAMA DE GANTT ───
function renderGantt() {
    const { nodes, maxEF } = calculateCPM();
    const container = document.getElementById('gantt-container');
    container.innerHTML = '';

    // Crear Header de Días
    let headerHTML = '<div class="flex mb-4 border-b border-slate-100 pb-3"><div class="w-80 shrink-0 font-bold text-sm text-[#1B314B]">Actividad</div><div class="flex-1 flex relative">';
    for(let i=1; i<=maxEF; i++) {
        headerHTML += `<div class="flex-1 text-center text-sm font-medium text-[#1B314B]">Día ${i}</div>`;
    }
    headerHTML += '</div></div>';
    container.innerHTML += headerHTML;

    // Contenedor de Filas
    let rowsContainer = '<div class="relative">';
    
    // Grid de fondo (Líneas verticales)
    let gridHTML = '<div class="absolute inset-0 left-80 flex pointer-events-none">';
    for(let i=0; i<maxEF; i++) { 
        gridHTML += `<div class="flex-1 border-l border-slate-100 border-dashed"></div>`; 
    }
    gridHTML += '</div>';
    rowsContainer += gridHTML;

    // Crear Filas
    Object.values(nodes).forEach(n => {
        let isCritical = n.slack === 0;
        let mainColor = isCritical ? 'bg-[#A53A3A]' : 'bg-[#425C77]';
        
        let rowHTML = `<div class="flex items-center mb-4 relative z-10"><div class="w-80 shrink-0 text-sm text-[#1B314B] pr-4">${n.id}. ${n.desc}</div><div class="flex-1 relative h-6">`;

        let leftPct = (n.es / maxEF) * 100;
        let widthPct = (n.time / maxEF) * 100;
        
        // Bloque Principal
        rowHTML += `<div class="absolute top-0 bottom-0 ${mainColor} border-r border-white/20 transition-all hover:opacity-90" style="left: ${leftPct}%; width: ${widthPct}%;">`;
        
        // Separadores de días internos para el bloque
        rowHTML += `<div class="flex w-full h-full">`;
        for(let d=0; d<n.time; d++){
            rowHTML += `<div class="flex-1 border-r border-white/20 last:border-0"></div>`;
        }
        rowHTML += `</div></div>`;
        
        // Bloque de Holgura (Slack)
        if(!isCritical && n.slack > 0) {
            let slackWidth = (n.slack / maxEF) * 100;
            let slackLeft = ((n.es + n.time) / maxEF) * 100;
            rowHTML += `<div class="absolute top-0 bottom-0 bg-[#FDE08B] border-r border-white/20" style="left: ${slackLeft}%; width: ${slackWidth}%;">`;
            // Separadores para holgura
            rowHTML += `<div class="flex w-full h-full">`;
            for(let d=0; d<n.slack; d++){
                rowHTML += `<div class="flex-1 border-r border-white/30 last:border-0"></div>`;
            }
            rowHTML += `</div></div>`;
        }

        rowHTML += `</div></div>`;
        rowsContainer += rowHTML;
    });

    rowsContainer += '</div>';
    container.innerHTML += rowsContainer;
}

// ─── CONTROL DE TABS ───
window.switchTab = function(tab) {
    const tTabla = document.getElementById('tab-tabla');
    const tGantt = document.getElementById('tab-gantt');
    const cTabla = document.getElementById('content-tabla');
    const cGantt = document.getElementById('content-gantt');

    if(tab === 'tabla') {
        tTabla.className = "pb-3 px-2 border-b-4 border-[#A53A3A] text-[#A53A3A] font-bold text-sm transition-colors";
        tGantt.className = "pb-3 px-2 border-b-4 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition-colors";
        cTabla.classList.remove('hidden');
        cGantt.classList.add('hidden');
    } else {
        tGantt.className = "pb-3 px-2 border-b-4 border-[#A53A3A] text-[#A53A3A] font-bold text-sm transition-colors";
        tTabla.className = "pb-3 px-2 border-b-4 border-transparent text-slate-500 hover:text-slate-700 font-bold text-sm transition-colors";
        cGantt.classList.remove('hidden');
        cTabla.classList.add('hidden');
        renderGantt(); 
    }
}

// Init
window.onload = () => {
    renderTable();
    renderGantt();
};
</script>
<style>
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
.custom-scrollbar:hover::-webkit-scrollbar-thumb { background: #94a3b8; }
</style>
</body>
</html>