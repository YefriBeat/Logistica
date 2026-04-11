<?php
// 1. Candado de seguridad de sesión..
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// 2. Conexión a la base de datos..
include("conexiones/conexion.php"); 

// 3. Procesar el formulario de Registro Rápido si se envió.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_paquete'])) {
    $remitente = $_POST['remitente'];
    $destinatario = $_POST['destinatario'];
    $peso = $_POST['peso'];
    $zona = $_POST['zona'];
    $rastreo = $_POST['rastreo'];
    $servicio = $_POST['servicio'];
    $estado = 'En Almacén'; // Estado por defecto al crear un paquete...

    $sql_insert = "INSERT INTO paquetes (remitente, destinatario, peso, zona, rastreo, servicio, estado) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("ssdssss", $remitente, $destinatario, $peso, $zona, $rastreo, $servicio, $estado);

    if ($stmt->execute()) {
        echo "<script>
                alert('Paquete registrado exitosamente. Rastreo: " . $rastreo . "');
                window.location.href = 'paquetes.php'; 
              </script>";
        exit();
    } else {
        echo "<script>alert('Error al registrar el paquete: " . $stmt->error . "');</script>";
    }
    $stmt->close();
}

// 4. Generar un número de rastreo aleatorio para el nuevo formulario...
$nuevo_rastreo = "4829" . rand(10000000000, 99999999999);

// 5. Consultar los paquetes existentes para mostrarlos en la tabla..
$sql_select = "SELECT * FROM paquetes ORDER BY id DESC";
$resultado_paquetes = $conn->query($sql_select);

// 6. Consultar total de paquetes para el KPI......
$sql_count = "SELECT COUNT(*) as total FROM paquetes";
$resultado_count = $conn->query($sql_count);
$fila_count = $resultado_count->fetch_assoc();
$total_paquetes = $fila_count['total'];
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Gestión de Paquetes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "secondary-fixed-dim": "#c1d8e4",
                        "tertiary-dim": "#005e53",
                        "on-secondary-fixed": "#2d424c",
                        "on-primary": "#f5f8ff",
                        "on-primary-container": "#375472",
                        "outline": "#5a8092",
                        "on-surface": "#0a3747",
                        "surface": "#f4faff",
                        "on-primary-fixed-variant": "#415e7d",
                        "error-container": "#fe8983",
                        "surface-container-highest": "#c1e8fd",
                        "on-primary-fixed": "#23415f",
                        "on-background": "#0a3747",
                        "secondary-dim": "#415660",
                        "primary-fixed-dim": "#b9d7fb",
                        "error-dim": "#4e0309",
                        "surface-tint": "#446180",
                        "surface-container-lowest": "#ffffff",
                        "surface-dim": "#b2e1f8",
                        "inverse-on-surface": "#929fa6",
                        "tertiary-fixed": "#a2ffed",
                        "on-tertiary": "#e3fff7",
                        "on-surface-variant": "#3e6475",
                        "on-tertiary-fixed-variant": "#006f62",
                        "on-secondary-fixed-variant": "#495f69",
                        "primary-container": "#d0e4ff",
                        "primary": "#446180",
                        "secondary-container": "#cfe6f2",
                        "background": "#f4faff",
                        "on-tertiary-fixed": "#005046",
                        "inverse-primary": "#b1cff3",
                        "primary-dim": "#375573",
                        "primary-fixed": "#d0e4ff",
                        "on-tertiary-container": "#006458",
                        "surface-container-high": "#cdedfe",
                        "on-error-container": "#752121",
                        "on-error": "#fff7f6",
                        "tertiary-container": "#a2ffed",
                        "surface-bright": "#f4faff",
                        "surface-container": "#d9f2ff",
                        "tertiary-fixed-dim": "#94f0df",
                        "surface-variant": "#c1e8fd",
                        "surface-container-low": "#e7f6ff",
                        "inverse-surface": "#041015",
                        "error": "#9f403d",
                        "secondary-fixed": "#cfe6f2",
                        "outline-variant": "#91b8cb",
                        "secondary": "#4d626c",
                        "on-secondary-container": "#40555f",
                        "on-secondary": "#f2faff",
                        "tertiary": "#006b5f"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                    "fontFamily": {
                        "headline": ["Manrope"],
                        "body": ["Inter"],
                        "label": ["Inter"]
                    }
                },
            },
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, .headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .glass-panel {
            background: rgba(244, 250, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
    </style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 dark:bg-slate-900 flex flex-col p-4 z-50">
<div class="mb-10 px-4">
<h1 class="text-xl font-bold text-[#1B3A57] dark:text-white">Logistica Sureste</h1>
<p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
</div>
<nav class="flex-1 space-y-1">
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
                Dashboard
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="clientes.php">
<span class="material-symbols-outlined">group</span>
                Clientes
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="paquetes.php">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">package_2</span>
                Paquetes
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="optimizacion.php">
<span class="material-symbols-outlined">leaderboard</span>
                Optimización
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="ruta_critica.php">
<span class="material-symbols-outlined">alt_route</span>
                Ruta Crítica
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="arbol_decision.php">
<span class="material-symbols-outlined">account_tree</span>
                Árboles de Decisión
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="simulacion.php">
<span class="material-symbols-outlined">precision_manufacturing</span>
                Simulación
            </a>
</nav>
<div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
<div class="flex items-center gap-3 mb-3">
<img class="h-10 w-10 rounded-full object-cover" data-alt="Portrait of a logistics coordinator" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
<div class="overflow-hidden">
<p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
<p class="text-xs text-on-surface-variant truncate">Administrador</p>
</div>
</div>
<a href="./conexiones/logout.php" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
</div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 dark:bg-slate-950/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 dark:border-slate-800 shadow-sm dark:shadow-none">
<div class="flex items-center gap-4 flex-1">
<div class="relative w-96 max-w-full">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg" data-icon="search">search</span>
<input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar paquetes, guías o remitentes..." type="text"/>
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

<div class="p-8 flex-1 bg-surface space-y-8">
<div class="flex justify-between items-end">
<div>
<h2 class="text-3xl font-extrabold text-on-surface tracking-tight">Gestión de Paquetes</h2>
<p class="text-on-surface-variant mt-1 font-medium">Monitoreo y despacho en tiempo real de la red logística.</p>
</div>
<div class="flex gap-3">
<div class="flex items-center gap-2 px-4 py-2 bg-surface-container rounded-xl">
<span class="w-2 h-2 bg-tertiary rounded-full animate-pulse"></span>
<span class="text-sm font-bold text-on-tertiary-container">Sistemas Online</span>
</div>
</div>
</div>

<div class="grid grid-cols-12 gap-6">
<div class="col-span-12 md:col-span-3 bg-surface-container-lowest p-6 rounded-[2rem] shadow-sm flex flex-col justify-between border border-outline-variant/10">
<div class="flex justify-between items-start">
<div class="p-2 bg-primary-container rounded-lg">
<span class="material-symbols-outlined text-on-primary-container">schedule</span>
</div>
<span class="text-[10px] font-bold text-tertiary uppercase tracking-wider">+12.5% vs ayer</span>
</div>
<div class="mt-4">
<p class="text-on-surface-variant text-xs font-semibold uppercase tracking-widest">Tiempo Promedio</p>
<h3 class="text-2xl font-black text-on-surface">4.2 <span class="text-sm font-normal text-on-surface-variant">hrs</span></h3>
</div>
</div>

<div class="col-span-12 md:col-span-3 bg-surface-container-lowest p-6 rounded-[2rem] shadow-sm flex flex-col justify-between border border-outline-variant/10">
<div class="flex justify-between items-start">
<div class="p-2 bg-tertiary-container rounded-lg">
<span class="material-symbols-outlined text-on-tertiary-container">verified</span>
</div>
<span class="text-[10px] font-bold text-tertiary uppercase tracking-wider">Objetivo: 99%</span>
</div>
<div class="mt-4">
<p class="text-on-surface-variant text-xs font-semibold uppercase tracking-widest">Tasa de Éxito</p>
<h3 class="text-2xl font-black text-on-surface">98.4%</h3>
</div>
</div>

<div class="col-span-12 md:col-span-6 row-span-2 bg-gradient-to-br from-primary to-primary-dim p-8 rounded-[2.5rem] shadow-lg text-on-primary relative overflow-hidden">
<div class="relative z-10">
<div class="flex items-center gap-3 mb-6">
<span class="material-symbols-outlined text-3xl">add_box</span>
<h3 class="text-xl font-bold">Registro Rápido</h3>
</div>
<form method="POST" action="paquetes.php" class="grid grid-cols-2 gap-4">
<input type="hidden" name="form_paquete" value="1">
<div class="space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Remitente</label>
<input name="remitente" required class="w-full bg-white/10 border-none rounded-lg py-2 px-3 text-sm placeholder:text-white/40 focus:ring-white/20" placeholder="Nombre o ID" type="text"/>
</div>
<div class="space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Destinatario</label>
<input name="destinatario" required class="w-full bg-white/10 border-none rounded-lg py-2 px-3 text-sm placeholder:text-white/40 focus:ring-white/20" placeholder="Dirección o Punto" type="text"/>
</div>
<div class="space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Peso (kg)</label>
<input name="peso" required step="0.01" class="w-full bg-white/10 border-none rounded-lg py-2 px-3 text-sm placeholder:text-white/40 focus:ring-white/20" placeholder="0.00" type="number"/>
</div>
<div class="space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Zona</label>
<select name="zona" required class="w-full bg-white/10 border-none rounded-lg py-2 px-3 text-sm focus:ring-white/20 appearance-none text-white">
<option value="Z1" class="text-on-surface">Z1</option>
<option value="Z2" class="text-on-surface">Z2</option>
<option value="Z3" class="text-on-surface">Z3</option>
<option value="Z4" class="text-on-surface">Z4</option>
<option value="Z5" class="text-on-surface">Z5</option>
</select>
</div>
<div class="col-span-2 space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Número de Rastreo</label>
<input name="rastreo" class="w-full bg-white/10 border-none rounded-lg py-2 px-3 text-sm text-white focus:ring-white/20 font-mono" readonly type="text" value="<?php echo $nuevo_rastreo; ?>"/>
</div>
<div class="col-span-2 space-y-1">
<label class="text-[10px] font-bold uppercase tracking-widest opacity-80">Nivel de Servicio</label>
<div class="flex gap-2">
<label class="flex-1 cursor-pointer">
<input class="hidden peer" name="servicio" value="ESTÁNDAR" type="radio" required/>
<div class="text-center p-2 rounded-lg bg-white/5 border border-white/10 peer-checked:bg-white peer-checked:text-primary transition-all text-xs font-bold">ESTÁNDAR</div>
</label>
<label class="flex-1 cursor-pointer">
<input checked class="hidden peer" name="servicio" value="PRIORITY" type="radio"/>
<div class="text-center p-2 rounded-lg bg-white/5 border border-white/10 peer-checked:bg-white peer-checked:text-primary transition-all text-xs font-bold">PRIORITY</div>
</label>
<label class="flex-1 cursor-pointer">
<input class="hidden peer" name="servicio" value="CRITICAL" type="radio"/>
<div class="text-center p-2 rounded-lg bg-white/5 border border-white/10 peer-checked:bg-white peer-checked:text-primary transition-all text-xs font-bold">CRITICAL</div>
</label>
</div>
</div>
<button type="submit" class="col-span-2 mt-2 bg-tertiary-fixed text-on-tertiary-fixed py-3 rounded-xl font-bold text-sm hover:brightness-110 transition-all flex items-center justify-center gap-2 shadow-lg">

         DESPACHAR PAQUETE
        </button>
</form>
</div>
<div class="absolute -bottom-10 -right-10 opacity-10 pointer-events-none">
<span class="material-symbols-outlined text-[200px]" style="font-variation-settings: 'FILL' 1;">package_2</span>
</div>
</div>

<div class="col-span-12 md:col-span-3 bg-surface-container-low p-6 rounded-[2rem] border border-outline-variant/5">
<p class="text-[10px] font-black text-on-surface-variant uppercase tracking-widest mb-1">Total Registrados</p>
<h4 class="text-3xl font-black text-on-surface"><?php echo $total_paquetes; ?></h4>
<div class="mt-4 flex items-center gap-2">
<div class="h-1 flex-1 bg-surface-container-highest rounded-full overflow-hidden">
<div class="h-full bg-primary w-1/4"></div>
</div>
<span class="text-[10px] font-bold">Operando</span>
</div>
</div>

<div class="col-span-12 md:col-span-3 bg-surface-container-low p-6 rounded-[2rem] border border-outline-variant/5">
<p class="text-[10px] font-black text-on-surface-variant uppercase tracking-widest mb-1">Devoluciones</p>
<h4 class="text-3xl font-black text-error">0.4%</h4>
<p class="text-[10px] text-on-surface-variant mt-2">Mínimo histórico alcanzado</p>
</div>
</div>

<section class="bg-surface-container-lowest rounded-3xl shadow-sm border border-outline-variant/10 overflow-hidden">
<div class="p-6 border-b border-surface-container flex flex-col md:flex-row justify-between items-center gap-4">
<div>
<h3 class="text-lg font-extrabold text-on-surface">Cola de Envíos Activos</h3>
<p class="text-xs text-on-surface-variant">Listado dinámico de unidades en proceso de asignación y ruta.</p>
</div>
<div class="flex items-center gap-3">
<button class="p-2 hover:bg-surface-container rounded-lg text-on-surface-variant">
<span class="material-symbols-outlined">filter_list</span>
</button>
</div>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left">
<thead class="bg-secondary text-on-secondary uppercase text-[10px] font-bold tracking-widest">
<tr>
<th class="px-6 py-4">ID Rastreo</th>
<th class="px-6 py-4">Destino / Zona</th>
<th class="px-6 py-4">Peso</th>
<th class="px-6 py-4">Servicio</th>
<th class="px-6 py-4">Estado</th>
<th class="px-6 py-4 text-right">Acciones</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container">

<?php 
// Bucle para mostrar los datos de la base de datos...
if ($resultado_paquetes->num_rows > 0) {
    while($row = $resultado_paquetes->fetch_assoc()) {
        
        // Estilos dinámicos para la pastilla de Servicio....
        $servicio_bg = "bg-surface-container text-on-secondary-container"; // Estándar......
        if ($row['servicio'] == 'PRIORITY') $servicio_bg = "bg-primary-container text-on-primary-container";
        if ($row['servicio'] == 'CRITICAL') $servicio_bg = "bg-error-container text-on-error-container";

        // Estilos dinámicos para el Estado...
        $estado_color = "bg-primary"; // En almacén........
        if ($row['estado'] == 'En Ruta') $estado_color = "bg-tertiary";
        if ($row['estado'] == 'Incidencia') $estado_color = "bg-error";

        echo '<tr class="hover:bg-surface-container-low transition-colors group">
                <td class="px-6 py-4">
                    <span class="text-sm font-bold text-primary">#'.htmlspecialchars($row['rastreo']).'</span>
                </td>
                <td class="px-6 py-4">
                    <div>
                        <p class="text-sm font-semibold text-on-surface">'.htmlspecialchars($row['destinatario']).'</p>
                        <p class="text-[10px] text-on-surface-variant">'.htmlspecialchars($row['zona']).'</p>
                    </div>
                </td>
                <td class="px-6 py-4 text-sm">'.htmlspecialchars($row['peso']).' kg</td>
                <td class="px-6 py-4">
                    <span class="px-2 py-1 '.$servicio_bg.' text-[10px] font-black rounded-full">'.htmlspecialchars($row['servicio']).'</span>
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full '.$estado_color.'"></span>
                        <span class="text-xs font-medium">'.htmlspecialchars($row['estado']).'</span>
                    </div>
                </td>
                <td class="px-6 py-4 text-right">
                    <button class="p-2 hover:bg-primary-container rounded-lg text-primary opacity-0 group-hover:opacity-100 transition-opacity">
                        <span class="material-symbols-outlined">open_in_new</span>
                    </button>
                </td>
            </tr>';
    }
} else {
    echo '<tr><td colspan="6" class="px-6 py-8 text-center text-sm text-on-surface-variant">No hay paquetes registrados aún. ¡Registra el primero arriba!</td></tr>';
}
?>

</tbody>
</table>
</div>
<div class="p-4 bg-surface-container-low/50 border-t border-surface-container flex justify-between items-center">
<p class="text-xs text-on-surface-variant font-medium">Mostrando todos los envíos activos</p>
</div>
</section>

</div>

<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">
    © 2026 Logistica Sureste - Operational Research & Logistics Management System. v2.4.1
</footer>

</main>

</body></html>