<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// 1. Incluimos la conexión a la base de datos
include("conexiones/conexion.php");

// 2. Consultamos los clientes de la base de datos
$sql_clientes = "SELECT * FROM clientes ORDER BY id DESC";
$resultado_clientes = $conn->query($sql_clientes);

// 3. Consultamos el total de clientes para actualizar el KPI principal
$sql_count = "SELECT COUNT(*) as total FROM clientes";
$resultado_count = $conn->query($sql_count);
$fila_count = $resultado_count->fetch_assoc();
$total_clientes = $fila_count['total'];
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - CRM de Gestión de Clientes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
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
        h1, h2, h3, .headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
    </style>
</head>
<body class="bg-surface text-on-surface">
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
<a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="clientes.php">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">group</span>
                Clientes
            </a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="paquetes.php">
<span class="material-symbols-outlined">package_2</span>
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
<img class="h-10 w-10 rounded-full object-cover" data-alt="Portrait of a logistics coordinator with a friendly smile, wearing a professional blue vest in a bright modern office." src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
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
<div class="pt-24 px-8 pb-12">
<div class="flex justify-between items-end mb-8">
<div>
<h2 class="text-3xl font-extrabold font-headline tracking-tight text-on-surface">Gestión de Clientes</h2>
<p class="text-on-surface-variant mt-1">Inteligencia centralizada y segmentación por valor operativo.</p>
</div>
<div class="flex gap-3">
<a href="exportar_reporte.php" class="flex items-center gap-2 px-5 py-2.5 bg-surface-container-highest text-primary font-bold rounded-xl text-sm transition-all hover:bg-primary-container inline-block">
    <span class="material-symbols-outlined text-lg">file_download</span>
    Exportar Reporte
</a>
<a href="agregar_cliente.php" class="flex items-center gap-2 px-5 py-2.5 bg-gradient-to-br from-primary to-primary-dim text-on-primary font-bold rounded-xl text-sm shadow-lg shadow-primary/20 transition-all hover:scale-[1.02] inline-block">
<span class="material-symbols-outlined text-lg">person_add</span>
                        Nuevo Cliente
                    </a>
</div>
</div>

<div class="grid grid-cols-12 gap-6 mb-8">
<div class="col-span-12 lg:col-span-8 grid grid-cols-3 gap-6">
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10">
<p class="text-xs font-bold text-on-surface-variant uppercase tracking-widest mb-1">Total Clientes</p>
<h3 class="text-4xl font-black font-headline text-primary"><?php echo $total_clientes; ?></h3>
<div class="mt-4 flex items-center gap-2 text-tertiary">
<span class="material-symbols-outlined text-sm">trending_up</span>
<span class="text-xs font-bold">+12% este mes</span>
</div>
</div>
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10">
<p class="text-xs font-bold text-on-surface-variant uppercase tracking-widest mb-1">Fidelidad Media</p>
<h3 class="text-4xl font-black font-headline text-primary">86%</h3>
<div class="mt-4 w-full bg-surface-container h-1.5 rounded-full overflow-hidden">
<div class="bg-primary h-full w-[86%]"></div>
</div>
</div>
<div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/10">
<p class="text-xs font-bold text-on-surface-variant uppercase tracking-widest mb-1">Avg. LTV</p>
<h3 class="text-4xl font-black font-headline text-primary">$4.2k</h3>
<div class="mt-4 flex items-center gap-2 text-primary">
<span class="material-symbols-outlined text-sm">payments</span>
<span class="text-xs font-bold">Ticket: $340</span>
</div>
</div>
</div>
<div class="col-span-12 lg:col-span-4 bg-surface-container rounded-xl overflow-hidden relative group h-full">
<div class="absolute inset-0 z-0 grayscale opacity-40">
<img class="w-full h-full object-cover" data-alt="Abstract satellite map view of a city grid with glowing data points indicating customer concentration" data-location="Merida yucatan" src="https://www.google.com/maps/vt/data=jss_VmhGvmkBYxRR2_yxPEit0UmkLFb7sGEYsg42AnBr5wFRy1sV8FHeSjIEQV9eohelPBm5JprW0CJk9NV606APJDF6Idh7c5If0HhErbVYBMEo6LY_g9EUVaVPKi_ktR-eXPrbDzrX2V1aSfdF-fMoF_GnX3Kqaf7g5CNVyAIhAHBYRehzXBuVjbNQmA8Euqn7aPCK9UV9afyUhcQcJgCAISL4RRz8PtFD-fefEy5JQRU3vs5X6wawxmcQLy5I-QRjCkxPw3fDMuUkECtCFq_GKtyYdraLQlCFWtDU74RtsWHeN6NgRQAKXsZQ-6VUg6fWsm5c9Y3LtHjyAdvVApx7jsVhSFG3CbBONw"/>
</div>
<div class="absolute inset-0 bg-gradient-to-t from-surface-container via-transparent to-transparent z-10"></div>
<div class="relative z-20 p-6 flex flex-col h-full justify-between">
<div>
<span class="inline-block px-2 py-1 bg-tertiary/10 text-tertiary text-[10px] font-bold rounded-md mb-2">MERIDA, YUCATÁN</span>
<h4 class="font-headline font-bold text-on-surface">Concentración Urbana</h4>
</div>
<div class="glass-panel p-4 rounded-xl shadow-lg border border-white/40">
<div class="flex justify-between items-center mb-2">
<span class="text-xs font-bold text-on-surface-variant">Zona Norte (C1)</span>
<span class="text-xs font-bold text-tertiary">ALTA</span>
</div>
<div class="flex gap-1 h-3">
<div class="flex-1 bg-tertiary rounded-sm"></div>
<div class="flex-1 bg-tertiary rounded-sm"></div>
<div class="flex-1 bg-tertiary rounded-sm"></div>
<div class="flex-1 bg-tertiary/20 rounded-sm"></div>
<div class="flex-1 bg-tertiary/20 rounded-sm"></div>
</div>
</div>
</div>
</div>
</div>

<div class="bg-surface-container-lowest rounded-xl border border-outline-variant/10 overflow-hidden shadow-sm">
<div class="px-8 py-6 border-b border-surface-container-low flex items-center justify-between">
<div class="flex items-center gap-6">
<h4 class="text-lg font-bold font-headline">Base de Datos Centralizada</h4>

<button class="px-8 py-1.5 text-xs font-bold bg-white rounded-md shadow-sm text-primary">Todos</button>


</div>
<div class="flex items-center gap-4">
<button class="text-on-surface-variant hover:text-primary transition-colors">
<span class="material-symbols-outlined">filter_list</span>
</button>
<button class="text-on-surface-variant hover:text-primary transition-colors">
<span class="material-symbols-outlined">more_vert</span>
</button>
</div>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-secondary text-on-secondary uppercase text-[10px] tracking-widest font-black">
<th class="px-8 py-4">Cliente</th>
<th class="px-8 py-4">Contacto</th>
<th class="px-8 py-4">Zona / Dirección</th>
<th class="px-8 py-4">Email</th>
<th class="px-8 py-4">Teléfono</th>
<th class="px-8 py-4 text-right">Acciones</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container-low">

<?php 
// Bucle para mostrar los clientes de la base de datos
if ($resultado_clientes->num_rows > 0) {
    while($row = $resultado_clientes->fetch_assoc()) {
        
        // Generar las iniciales (Ej: Logística Sureste = LS)
        $palabras = explode(" ", $row['cliente']);
        $iniciales = strtoupper(substr($palabras[0], 0, 1));
        if(isset($palabras[1])) {
            $iniciales .= strtoupper(substr($palabras[1], 0, 1));
        } else {
             $iniciales .= strtoupper(substr($palabras[0], 1, 1));
        }

        echo '<tr class="hover:bg-surface-container-low transition-colors group">
                <td class="px-8 py-5">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center text-primary font-bold text-xs">'.$iniciales.'</div>
                        <div>
                            <p class="font-bold text-primary text-sm font-headline">'.htmlspecialchars($row['cliente']).'</p>
                            <p class="text-[10px] text-on-surface-variant">ID: #'.str_pad($row['id'], 5, "0", STR_PAD_LEFT).'</p>
                        </div>
                    </div>
                </td>
                <td class="px-8 py-5">
                    <span class="text-sm font-medium">'.htmlspecialchars($row['contacto']).'</span>
                </td>
                <td class="px-8 py-5">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm text-outline">location_on</span>
                        <div class="flex flex-col">
                            <span class="text-sm font-medium">'.htmlspecialchars($row['zona']).'</span>
                            <span class="text-[10px] text-on-surface-variant truncate w-32" title="'.htmlspecialchars($row['direccion']).'">'.htmlspecialchars($row['direccion']).'</span>
                        </div>
                    </div>
                </td>
                <td class="px-8 py-5">
                    <span class="text-sm font-bold">'.htmlspecialchars($row['email']).'</span>
                </td>
                <td class="px-8 py-5">
                    <div class="flex items-center gap-2">
                        <span class="text-sm">'.htmlspecialchars($row['telefono']).'</span>
                    </div>
                </td>
                <td class="px-8 py-5 text-right">
                    <a href="conexiones/editar_cliente.php?id='.$row['id'].'" class="p-2 text-on-surface-variant hover:bg-surface-container hover:text-primary hover:shadow-sm rounded-lg transition-all opacity-0 group-hover:opacity-100 inline-block">
                        <span class="material-symbols-outlined">edit</span>
                    </a>
                    
                    <a href="conexiones/eliminar_cliente.php?id='.$row['id'].'" onclick="return confirm(\'¿Estás seguro de que deseas eliminar al cliente '.htmlspecialchars($row['cliente']).'?\');" class="p-2 text-on-surface-variant hover:bg-error-container hover:text-error hover:shadow-sm rounded-lg transition-all opacity-0 group-hover:opacity-100 ml-2 inline-block">
                        <span class="material-symbols-outlined">delete</span>
                    </a>
                </td>
            </tr>';
    }
} else {
    echo '<tr><td colspan="6" class="px-8 py-8 text-center text-sm text-on-surface-variant">No hay clientes registrados aún. Usa el botón "Nuevo Cliente" para empezar.</td></tr>';
}
?>

</tbody>
</table>
</div>
<div class="px-8 py-4 bg-surface-container-low/50 flex items-center justify-between border-t border-surface-container-low">
<p class="text-xs font-medium text-on-surface-variant">Mostrando listado completo de clientes</p>
</div>
</div>


</main>
</body></html>