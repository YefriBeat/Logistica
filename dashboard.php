<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// 1. Incluimos la conexión a la base de datos
include("conexiones/conexion.php");

// 2. Consultamos el total de paquetes para el KPI principal
$sql_count = "SELECT COUNT(*) as total FROM paquetes";
$resultado_count = $conn->query($sql_count);
$fila_count = $resultado_count->fetch_assoc();
$total_paquetes_bd = $fila_count['total'];

// 3. Consultamos los últimos 5 paquetes para la tabla de "Envíos Recientes"
$sql_recientes = "SELECT * FROM paquetes ORDER BY id DESC LIMIT 5";
$resultado_recientes = $conn->query($sql_recientes);

// 4. DATOS DEL PROYECTO (Límites/Capacidades de tu imagen PDF)
$limite_z1 = 120;
$limite_z2 = 90;
$limite_z3 = 110;
$limite_z4 = 80;
$limite_z5 = 100;
$max_limite = 120; // Usado para calcular el 100% de la altura de la gráfica

// 5. DEMANDA REAL (Leemos cuántos paquetes hay por zona en la Base de Datos)
$sql_zonas = "SELECT zona, COUNT(*) as cantidad FROM paquetes GROUP BY zona";
$res_zonas = $conn->query($sql_zonas);

// Iniciamos los contadores reales en 0
$act_z1 = 0; $act_z2 = 0; $act_z3 = 0; $act_z4 = 0; $act_z5 = 0;

if ($res_zonas->num_rows > 0) {
    while($row = $res_zonas->fetch_assoc()){
        // Mapeamos las zonas del formulario a las Zonas de tu proyecto
        if($row['zona'] == 'Norte-A' || $row['zona'] == 'Z1') $act_z1 = $row['cantidad'];
        if($row['zona'] == 'Centro-X' || $row['zona'] == 'Z2') $act_z2 = $row['cantidad'];
        if($row['zona'] == 'Sur-B' || $row['zona'] == 'Z3') $act_z3 = $row['cantidad'];
        if($row['zona'] == 'Este-C' || $row['zona'] == 'Z4') $act_z4 = $row['cantidad'];
        if($row['zona'] == 'Oeste-D' || $row['zona'] == 'Z5') $act_z5 = $row['cantidad'];
    }
}

// 6. CÁLCULO DE ALTURAS PARA LA GRÁFICA (Porcentajes)
// Altura de las barras de límite (Azul claro)
$h_lim_z1 = ($limite_z1 / $max_limite) * 100;
$h_lim_z2 = ($limite_z2 / $max_limite) * 100;
$h_lim_z3 = ($limite_z3 / $max_limite) * 100;
$h_lim_z4 = ($limite_z4 / $max_limite) * 100;
$h_lim_z5 = ($limite_z5 / $max_limite) * 100;

// Altura de las barras de demanda real (Azul oscuro). 
// Usamos min() para que si te pasas del límite, la gráfica no se rompa (se topa al 100%)
$h_act_z1 = $act_z1 > 0 ? min(100, max(5, ($act_z1 / $max_limite) * 100)) : 0;
$h_act_z2 = $act_z2 > 0 ? min(100, max(5, ($act_z2 / $max_limite) * 100)) : 0;
$h_act_z3 = $act_z3 > 0 ? min(100, max(5, ($act_z3 / $max_limite) * 100)) : 0;
$h_act_z4 = $act_z4 > 0 ? min(100, max(5, ($act_z4 / $max_limite) * 100)) : 0;
$h_act_z5 = $act_z5 > 0 ? min(100, max(5, ($act_z5 / $max_limite) * 100)) : 0;

?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste- Panel de Control Operativo</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "secondary-fixed-dim": "#c1d8e4", "tertiary-dim": "#005e53", "on-secondary-fixed": "#2d424c",
                        "on-primary": "#f5f8ff", "on-primary-container": "#375472", "outline": "#5a8092",
                        "on-surface": "#0a3747", "surface": "#f4faff", "on-primary-fixed-variant": "#415e7d",
                        "error-container": "#fe8983", "surface-container-highest": "#c1e8fd", "on-primary-fixed": "#23415f",
                        "on-background": "#0a3747", "secondary-dim": "#415660", "primary-fixed-dim": "#b9d7fb",
                        "error-dim": "#4e0309", "surface-tint": "#446180", "surface-container-lowest": "#ffffff",
                        "surface-dim": "#b2e1f8", "inverse-on-surface": "#929fa6", "tertiary-fixed": "#a2ffed",
                        "on-tertiary": "#e3fff7", "on-surface-variant": "#3e6475", "on-tertiary-fixed-variant": "#006f62",
                        "on-secondary-fixed-variant": "#495f69", "primary-container": "#d0e4ff", "primary": "#446180",
                        "secondary-container": "#cfe6f2", "background": "#f4faff", "on-tertiary-fixed": "#005046",
                        "inverse-primary": "#b1cff3", "primary-dim": "#375573", "primary-fixed": "#d0e4ff",
                        "on-tertiary-container": "#006458", "surface-container-high": "#cdedfe", "on-error-container": "#752121",
                        "on-error": "#fff7f6", "tertiary-container": "#a2ffed", "surface-bright": "#f4faff",
                        "surface-container": "#d9f2ff", "tertiary-fixed-dim": "#94f0df", "surface-variant": "#c1e8fd",
                        "surface-container-low": "#e7f6ff", "inverse-surface": "#041015", "error": "#9f403d",
                        "secondary-fixed": "#cfe6f2", "outline-variant": "#91b8cb", "secondary": "#4d626c",
                        "on-secondary-container": "#40555f", "on-secondary": "#f2faff", "tertiary": "#006b5f"
                    }
                }
            }
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>
<body class="bg-surface text-on-surface">
<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 dark:bg-slate-900 flex flex-col p-4 z-50">
<div class="mb-10 px-4">
<h1 class="text-xl font-bold text-[#1B3A57] dark:text-white">Logistica Sureste</h1>
<p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
</div>
<nav class="flex-1 space-y-1">
<a class="flex items-center gap-3 p-3 text-[#1B3A57] dark:text-white font-bold bg-[#d9f2ff] dark:bg-blue-900/30 rounded-lg scale-95 active:scale-100 transition-all" href="dashboard.php">
<span class="material-symbols-outlined" data-icon="dashboard">dashboard</span>
<span class="font-['Manrope'] text-sm font-medium">Dashboard</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="clientes.php">
<span class="material-symbols-outlined" data-icon="group">group</span>
<span class="font-['Manrope'] text-sm font-medium">Clientes</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="paquetes.php">
<span class="material-symbols-outlined" data-icon="package_2">package_2</span>
<span class="font-['Manrope'] text-sm font-medium">Paquetes</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="optimizacion.php">
<span class="material-symbols-outlined" data-icon="leaderboard">leaderboard</span>
<span class="font-['Manrope'] text-sm font-medium">Optimización</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="ruta_critica.php">
<span class="material-symbols-outlined" data-icon="alt_route">alt_route</span>
<span class="font-['Manrope'] text-sm font-medium">Ruta Crítica</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="arbol_decision.php">
<span class="material-symbols-outlined" data-icon="account_tree">account_tree</span>
<span class="font-['Manrope'] text-sm font-medium">Árboles de Decisión</span>
</a>
<a class="flex items-center gap-3 p-3 text-slate-500 dark:text-slate-400 hover:bg-[#e7f6ff] dark:hover:bg-slate-800 rounded-lg scale-95 active:scale-100 transition-all" href="simulacion.php">
<span class="material-symbols-outlined" data-icon="precision_manufacturing">precision_manufacturing</span>
<span class="font-['Manrope'] text-sm font-medium">Simulación</span>
</a>
</nav>
<div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
<div class="flex items-center gap-3 mb-3">
<img class="h-10 w-10 rounded-full object-cover" data-alt="Portrait of a logistics coordinator" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
<div class="overflow-hidden">
<p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email']); ?></p>
<p class="text-xs text-on-surface-variant truncate">Administrador</p>
</div>
</div>
<a href="./conexiones/logout.php" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
</div>
</aside>

<main class="ml-64 min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 dark:bg-slate-950/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 dark:border-slate-800 shadow-sm dark:shadow-none">
<div class="flex items-center gap-4 flex-1">
<div class="relative w-96 max-w-full">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg" data-icon="search">search</span>
<input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar envíos, rutas o clientes..." type="text"/>
</div>
</div>
<div class="flex items-center gap-4">
<button class="p-2 text-on-surface-variant hover:text-primary transition-colors relative">
<span class="material-symbols-outlined" data-icon="notifications">notifications</span>
<span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-full"></span>
</button>
<div class="h-6 w-px bg-slate-200 mx-2"></div>
<span class="text-sm font-bold text-primary">Operaciones Eficientes</span>
</div>
</header>

<div class="p-8 space-y-8">
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10 shadow-sm flex flex-col justify-between">
<div class="flex justify-between items-start">
<span class="text-on-surface-variant font-semibold text-xs tracking-wider uppercase">Paquetes Totales</span>
<div class="bg-primary-container p-2 rounded-lg text-primary">
<span class="material-symbols-outlined text-xl" data-icon="inventory_2">inventory_2</span>
</div>
</div>
<div class="mt-4">
<h2 class="text-3xl font-extrabold text-on-surface"><?php echo $total_paquetes_bd; ?></h2>
<div class="flex items-center gap-1 text-tertiary mt-1 text-sm font-medium">
<span class="material-symbols-outlined text-sm" data-icon="trending_up">trending_up</span>
<span>Activos en red</span>
</div>
</div>
</div>
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10 shadow-sm flex flex-col justify-between">
<div class="flex justify-between items-start">
<span class="text-on-surface-variant font-semibold text-xs tracking-wider uppercase">Camiones Activos</span>
<div class="bg-secondary-container p-2 rounded-lg text-secondary">
<span class="material-symbols-outlined text-xl" data-icon="local_shipping">local_shipping</span>
</div>
</div>
<div class="mt-4">
<h2 class="text-3xl font-extrabold text-on-surface">6</h2>
<p class="text-on-surface-variant mt-1 text-sm font-medium">T1 al T6 operativos</p>
</div>
</div>
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10 shadow-sm flex flex-col justify-between">
<div class="flex justify-between items-start">
<span class="text-on-surface-variant font-semibold text-xs tracking-wider uppercase">Centros Distribución</span>
<div class="bg-tertiary-container p-2 rounded-lg text-tertiary">
<span class="material-symbols-outlined text-xl" data-icon="hub">hub</span>
</div>
</div>
<div class="mt-4">
<h2 class="text-3xl font-extrabold text-on-surface">3</h2>
<p class="text-on-surface-variant mt-1 text-sm font-medium">C1, C2 y C3 activos</p>
</div>
</div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
<div class="lg:col-span-2 bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10 shadow-sm">
<div class="flex justify-between items-center mb-8">
<div>
<h3 class="text-lg font-bold text-on-surface">Capacidad vs. Demanda</h3>
<p class="text-sm text-on-surface-variant">Análisis por zonas operativas (Límite Proyecto vs Base de Datos)</p>
</div>
<div class="flex gap-4">
<div class="flex items-center gap-2">
<div class="w-3 h-3 bg-primary rounded-sm"></div>
<span class="text-xs font-medium text-on-surface-variant">Demanda Real (BD)</span>
</div>
<div class="flex items-center gap-2">
<div class="w-3 h-3 bg-primary-container rounded-sm"></div>
<span class="text-xs font-medium text-on-surface-variant">Límite Proyecto</span>
</div>
</div>
</div>
<div class="h-64 flex items-end justify-between gap-4 px-4">
<div class="flex-1 flex flex-col items-center gap-2 group">
    <div class="w-full flex items-end gap-1 h-full">
        <div class="w-1/2 bg-primary rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-white font-bold" style="height: <?php echo $h_act_z1; ?>%;">
            <?php echo $act_z1 > 0 ? $act_z1 : ''; ?>
        </div>
        <div class="w-1/2 bg-primary-container rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-primary font-bold" style="height: <?php echo $h_lim_z1; ?>%;">
            <?php echo $limite_z1; ?>
        </div>
    </div>
    <span class="text-xs font-bold text-on-surface-variant">Z1</span>
</div>
<div class="flex-1 flex flex-col items-center gap-2 group">
    <div class="w-full flex items-end gap-1 h-full">
        <div class="w-1/2 bg-primary rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-white font-bold" style="height: <?php echo $h_act_z2; ?>%;">
            <?php echo $act_z2 > 0 ? $act_z2 : ''; ?>
        </div>
        <div class="w-1/2 bg-primary-container rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-primary font-bold" style="height: <?php echo $h_lim_z2; ?>%;">
            <?php echo $limite_z2; ?>
        </div>
    </div>
    <span class="text-xs font-bold text-on-surface-variant">Z2</span>
</div>
<div class="flex-1 flex flex-col items-center gap-2 group">
    <div class="w-full flex items-end gap-1 h-full">
        <div class="w-1/2 bg-primary rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-white font-bold" style="height: <?php echo $h_act_z3; ?>%;">
            <?php echo $act_z3 > 0 ? $act_z3 : ''; ?>
        </div>
        <div class="w-1/2 bg-primary-container rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-primary font-bold" style="height: <?php echo $h_lim_z3; ?>%;">
            <?php echo $limite_z3; ?>
        </div>
    </div>
    <span class="text-xs font-bold text-on-surface-variant">Z3</span>
</div>
<div class="flex-1 flex flex-col items-center gap-2 group">
    <div class="w-full flex items-end gap-1 h-full">
        <div class="w-1/2 bg-primary rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-white font-bold" style="height: <?php echo $h_act_z4; ?>%;">
            <?php echo $act_z4 > 0 ? $act_z4 : ''; ?>
        </div>
        <div class="w-1/2 bg-primary-container rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-primary font-bold" style="height: <?php echo $h_lim_z4; ?>%;">
            <?php echo $limite_z4; ?>
        </div>
    </div>
    <span class="text-xs font-bold text-on-surface-variant">Z4</span>
</div>
<div class="flex-1 flex flex-col items-center gap-2 group">
    <div class="w-full flex items-end gap-1 h-full">
        <div class="w-1/2 bg-primary rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-white font-bold" style="height: <?php echo $h_act_z5; ?>%;">
            <?php echo $act_z5 > 0 ? $act_z5 : ''; ?>
        </div>
        <div class="w-1/2 bg-primary-container rounded-t-md group-hover:opacity-80 transition-opacity flex items-start justify-center pt-2 text-[10px] text-primary font-bold" style="height: <?php echo $h_lim_z5; ?>%;">
            <?php echo $limite_z5; ?>
        </div>
    </div>
    <span class="text-xs font-bold text-on-surface-variant">Z5</span>
</div>
</div>
</div>

<div class="bg-surface-container p-4 rounded-xl border border-outline-variant/20 shadow-sm flex flex-col relative overflow-hidden group">
<div class="flex justify-between items-center mb-4 relative z-10">
<h3 class="text-md font-bold text-on-surface">MéridaYucatán</h3>
<span class="text-[10px] font-bold text-primary bg-primary-container px-2 py-0.5 rounded-full uppercase tracking-tighter">Tiempo Real</span>
</div>
<div class="flex-1 rounded-lg overflow-hidden relative">
<img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" data-alt="Abstract map" src="https://www.google.com/maps/vt/data=jss_VmhGvmkBYxRR2_yxPEit0UmkLFb7sGEYsg42AnBr5wFRy1sV8FHeSjIEQV9eohelPBm5JprW0CJk9NV606APJDF6Idh7c5If0HhErbVYBMEo6LY_g9EUVaVPKi_ktR-eXPrbDzrX2V1aSfdF-fMoF_GnX3Kqaf7g5CNVyAIhAHBYRehzXBuVjbNQmA8Euqn7aPCK9UV9afyUhcQcJgCAISL4RRz8PtFD-fefEy5JQRU3vs5X6wawxmcQLy5I-QRjCkxPw3fDMuUkECtCFq_GKtyYdraLQlCFWtDU74RtsWHeN6NgRQAKXsZQ-6VUg6fWsm5c9Y3LtHjyAdvVApx7jsVhSFG3CbBONw"/>
<div class="absolute inset-0 bg-gradient-to-t from-on-surface/40 to-transparent"></div>
</div>
</div>
</div>

<section class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/10 overflow-hidden">
<div class="px-6 py-5 flex justify-between items-center border-b border-surface-container-low">
<h3 class="text-lg font-bold text-on-surface">Envíos Recientes (Tiempo Real)</h3>
<a href="paquetes.php" class="text-sm font-bold text-primary hover:underline transition-all flex items-center gap-1">
    Ver todo el historial <span class="material-symbols-outlined text-sm" data-icon="arrow_forward">arrow_forward</span>
</a>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead class="bg-secondary text-on-secondary">
<tr>
<th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">ID Seguimiento</th>
<th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Destinatario</th>
<th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Prioridad</th>
<th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">Estado</th>
<th class="px-6 py-4 text-xs font-bold uppercase tracking-wider text-right">Peso</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container-low">

<?php 
// Bucle para mostrar los ÚLTIMOS 5 PAQUETES
if ($resultado_recientes->num_rows > 0) {
    while($row = $resultado_recientes->fetch_assoc()) {
        
        // Estilos dinámicos para la pastilla de Prioridad
        $servicio_bg = "bg-surface-container-highest text-on-primary-container"; // Estándar
        if ($row['servicio'] == 'PRIORITY') $servicio_bg = "bg-tertiary-container text-on-tertiary-container";
        if ($row['servicio'] == 'CRITICAL') $servicio_bg = "bg-error-container text-on-error-container";

        // Estilos dinámicos para el Estado (bolita de color)
        $estado_color = "bg-primary"; // En almacén
        if ($row['estado'] == 'En Ruta') $estado_color = "bg-tertiary";
        if ($row['estado'] == 'Incidencia') $estado_color = "bg-error";

        echo '<tr class="hover:bg-surface-container-low transition-colors">
                <td class="px-6 py-4">
                    <div class="flex flex-col">
                        <span class="text-sm font-bold text-primary">#'.htmlspecialchars($row['rastreo']).'</span>
                        <span class="text-[10px] text-on-surface-variant font-medium">'.htmlspecialchars($row['zona']).'</span>
                    </div>
                </td>
                <td class="px-6 py-4 text-sm font-medium text-on-surface">'.htmlspecialchars($row['destinatario']).'</td>
                <td class="px-6 py-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold '.$servicio_bg.'">
                        '.htmlspecialchars($row['servicio']).'
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-2">
                        <div class="w-2 h-2 rounded-full '.$estado_color.'"></div>
                        <span class="text-sm font-medium text-on-surface">'.htmlspecialchars($row['estado']).'</span>
                    </div>
                </td>
                <td class="px-6 py-4 text-right font-bold text-sm text-on-surface">'.htmlspecialchars($row['peso']).' kg</td>
              </tr>';
    }
} else {
    echo '<tr><td colspan="5" class="px-6 py-8 text-center text-sm text-on-surface-variant">Aún no hay paquetes registrados.</td></tr>';
}
?>

</tbody>
</table>
</div>
</section>
</div>
</main>

<div class="fixed bottom-8 right-8 z-50">
<a href="#" class="bg-gradient-to-br from-primary to-primary-dim text-on-primary h-14 px-6 rounded-full shadow-2xl flex items-center gap-3 scale-100 hover:scale-105 active:scale-95 transition-all">
<span class="material-symbols-outlined" data-icon="add_road">add_road</span>
<span class="font-bold text-sm tracking-wide">Optimizar Ruta</span>
</a>
</div>
</body></html>