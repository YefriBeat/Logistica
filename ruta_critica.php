<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// Conexión a BD
include("conexiones/conexion.php");

// Procesar el formulario de Asignación de Camiones
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['asignar_camion'])) {
    $id_camion = $_POST['camion'];
    $destino = $_POST['destino'];
    $estado = "En Ruta";

    $sql_update = "UPDATE camiones SET ruta_asignada = ?, estado = ? WHERE id_camion = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("sss", $destino, $estado, $id_camion);
    
    if ($stmt->execute()) {
        echo "<script>alert('¡Ruta asignada con éxito al camión ".$id_camion."!');</script>";
    }
    $stmt->close();
}

// Consultar los camiones actualizados
$sql_camiones = "SELECT * FROM camiones";
$resultado_camiones = $conn->query($sql_camiones);

// Consultar métricas rápidas
$sql_activos = "SELECT COUNT(*) as activos FROM camiones WHERE estado = 'En Ruta'";
$res_activos = $conn->query($sql_activos);
$camiones_activos = $res_activos->fetch_assoc()['activos'];
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Análisis de Ruta Crítica</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#1B3A57", "primary-light": "#23415f", "emerald-accent": "#10B981",
                        "secondary-fixed-dim": "#c1d8e4", "tertiary-dim": "#005e53", "on-secondary-fixed": "#2d424c",
                        "on-primary": "#f5f8ff", "on-primary-container": "#375472", "outline": "#5a8092",
                        "on-surface": "#0a3747", "surface": "#f4faff", "on-primary-fixed-variant": "#415e7d",
                        "error-container": "#fe8983", "surface-container-highest": "#c1e8fd", "on-primary-fixed": "#23415f",
                        "on-background": "#0a3747", "secondary-dim": "#415660", "primary-fixed-dim": "#b9d7fb",
                        "error-dim": "#4e0309", "surface-tint": "#1B3A57", "surface-container-lowest": "#ffffff",
                        "surface-dim": "#b2e1f8", "inverse-on-surface": "#929fa6", "tertiary-fixed": "#a2ffed",
                        "on-tertiary": "#e3fff7", "on-surface-variant": "#3e6475", "on-tertiary-fixed-variant": "#006f62",
                        "on-secondary-fixed-variant": "#495f69", "primary-container": "#d0e4ff", "secondary-container": "#cfe6f2",
                        "background": "#f4faff", "on-tertiary-fixed": "#005046", "inverse-primary": "#b1cff3",
                        "primary-dim": "#375573", "primary-fixed": "#d0e4ff", "on-tertiary-container": "#006458",
                        "surface-container-high": "#cdedfe", "on-error-container": "#752121", "on-error": "#fff7f6",
                        "tertiary-container": "#a2ffed", "surface-bright": "#f4faff", "surface-container": "#d9f2ff",
                        "tertiary-fixed-dim": "#94f0df", "surface-variant": "#c1e8fd", "surface-container-low": "#e7f6ff",
                        "inverse-surface": "#041015", "error": "#9f403d", "secondary-fixed": "#cfe6f2",
                        "outline-variant": "#91b8cb", "secondary": "#4d626c", "on-secondary-container": "#40555f",
                        "on-secondary": "#f2faff", "tertiary": "#10B981"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem", "lg": "0.25rem", "xl": "0.5rem", "full": "0.75rem"
                    },
                    "fontFamily": {
                        "headline": ["Manrope"], "body": ["Inter"], "label": ["Inter"]
                    }
                },
            },
        }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-headline { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .critical-path-pulse { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); animation: pulse 2s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); } 70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); } 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); } }
        .truck-path { stroke-dasharray: 1000; stroke-dashoffset: 1000; animation: draw 2s forwards ease-in-out; }
        @keyframes draw { to { stroke-dashoffset: 0; } }
        
        /* Clases dinámicas para JS */
        .ruta-inactiva { opacity: 0.1; stroke: #1B3A57; stroke-dasharray: 4; stroke-width: 2; transition: all 0.5s; }
        .ruta-activa { opacity: 1; stroke: #10B981; stroke-width: 4; stroke-dasharray: none; }
        .ruta-bloqueada { stroke: #9f403d !important; opacity: 0.8 !important; stroke-dasharray: 6 !important; }
    </style>
</head>
<body class="bg-surface text-on-surface flex min-h-screen">

<aside class="fixed left-0 top-0 h-screen w-64 bg-slate-50 dark:bg-slate-900 flex flex-col p-4 z-50 border-r border-slate-200">
    <div class="mb-10 px-4">
        <h1 class="text-xl font-bold text-[#1B3A57] dark:text-white">Logistica Sureste</h1>
        <p class="text-xs font-medium text-slate-500 tracking-wider">Operando de manera eficiente</p>
    </div>
    <nav class="flex-1 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="dashboard.php"><span class="material-symbols-outlined">dashboard</span> Dashboard</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="clientes.php"><span class="material-symbols-outlined">group</span> Clientes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="paquetes.php"><span class="material-symbols-outlined">package_2</span> Paquetes</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="optimizacion.php"><span class="material-symbols-outlined">leaderboard</span> Optimización</a>
        <a class="flex items-center gap-3 px-4 py-3 text-[#1B3A57] font-bold bg-[#d9f2ff] rounded-lg font-['Manrope'] text-sm" href="ruta_critica.php"><span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">alt_route</span> Ruta Crítica</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="arbol_decision.php"><span class="material-symbols-outlined">account_tree</span> Árboles de Decisión</a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-500 hover:bg-[#e7f6ff] transition-colors rounded-lg font-['Manrope'] text-sm font-medium" href="simulacion.php"><span class="material-symbols-outlined">precision_manufacturing</span> Simulación</a>
    </nav>
    <div class="mt-auto p-4 bg-surface-container rounded-xl border border-outline-variant/10">
        <div class="flex items-center gap-3 mb-3">
            <img class="h-10 w-10 rounded-full object-cover" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZKzu2nIr-jzjFnGtA_31tVOuLZZa3x0bJZg&s"/>
            <div class="overflow-hidden">
                <p class="text-sm font-bold text-on-surface truncate"><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Admin'); ?></p>
            </div>
        </div>
        <a href="./conexiones/logout.php" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
    </div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
<header class="h-16 flex items-center justify-between px-8 bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-100 shadow-sm">
    <div class="flex items-center gap-4 flex-1">
        <div class="relative w-96 max-w-full">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">search</span>
            <input class="w-full bg-surface-container-lowest border-none outline-none focus:ring-2 focus:ring-primary/20 pl-10 pr-4 py-2 rounded-xl text-sm transition-all" placeholder="Buscar camiones, rutas o zonas..."/>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <button class="p-2 text-on-surface-variant hover:text-primary transition-colors relative"><span class="material-symbols-outlined">notifications</span><span class="absolute top-2 right-2 w-2 h-2 bg-error rounded-full"></span></button>
        <div class="h-6 w-px bg-slate-200 mx-2"></div>
        <span class="text-sm font-bold text-primary">Operaciones Eficientes</span>
    </div>
</header>

<div class="p-8 flex-1 bg-surface space-y-8">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-3xl font-extrabold font-headline tracking-tight text-on-surface">Análisis de Ruta Crítica y Flota</h2>
            <p class="text-on-surface-variant mt-1">Asignación dinámica de camiones y evaluación de tiempos mediante PERT/Dijkstra</p>
        </div>
    </div>

    <div class="bg-primary text-white p-6 rounded-[2rem] shadow-lg flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-white/10 rounded-xl flex items-center justify-center"><span class="material-symbols-outlined text-3xl text-emerald-accent">assignment_add</span></div>
            <div>
                <h3 class="text-lg font-bold font-headline">Módulo de Asignación</h3>
                <p class="text-xs text-white/70">Despacha camiones (T1-T6) a zonas específicas de la red.</p>
            </div>
        </div>
        
        <form method="POST" action="ruta_critica.php" class="flex gap-4 flex-1 justify-end items-end">
            <div class="space-y-1">
                <label class="text-[10px] font-bold uppercase tracking-wider opacity-80">Seleccionar Camión</label>
                <select name="camion" class="w-48 bg-white/10 border-white/20 rounded-lg text-sm text-white focus:ring-emerald-accent" required>
                    <option value="" disabled selected class="text-slate-800">Elige un camión...</option>
                    <option value="T1" class="text-slate-800">T1 (Cap: 40 - C1)</option>
                    <option value="T2" class="text-slate-800">T2 (Cap: 40 - C1)</option>
                    <option value="T3" class="text-slate-800">T3 (Cap: 50 - C2)</option>
                    <option value="T4" class="text-slate-800">T4 (Cap: 50 - C2)</option>
                    <option value="T5" class="text-slate-800">T5 (Cap: 60 - C3)</option>
                    <option value="T6" class="text-slate-800">T6 (Cap: 60 - C3)</option>
                </select>
            </div>
            <div class="space-y-1">
                <label class="text-[10px] font-bold uppercase tracking-wider opacity-80">Destino (Ruta Óptima)</label>
                <select name="destino" class="w-48 bg-white/10 border-white/20 rounded-lg text-sm text-white focus:ring-emerald-accent" required>
                    <option value="" disabled selected class="text-slate-800">Elige zona...</option>
                    <option value="Z1 - Zona Norte" class="text-slate-800">Z1 - Zona Norte</option>
                    <option value="Z2 - Zona Centro" class="text-slate-800">Z2 - Zona Centro</option>
                    <option value="Z3 - Zona Sur" class="text-slate-800">Z3 - Zona Sur</option>
                    <option value="Z4 - Zona Este" class="text-slate-800">Z4 - Zona Este</option>
                    <option value="Z5 - Zona Oeste" class="text-slate-800">Z5 - Zona Oeste</option>
                </select>
            </div>
            <button type="submit" name="asignar_camion" class="px-6 py-2 h-10 bg-emerald-accent text-primary font-bold rounded-lg hover:bg-emerald-400 transition-colors shadow-md">
                Despachar Vehículo
            </button>
        </form>
    </div>

    <section class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Capacidad Total Flota</p>
            <h3 class="text-3xl font-bold text-primary font-headline">310 <span class="text-sm font-normal">paquetes</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Rutas Optimizadas</p>
            <h3 class="text-3xl font-bold text-emerald-accent font-headline">06 <span class="text-sm font-normal">vías</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Tiempo Promedio</p>
            <h3 class="text-3xl font-bold text-on-surface font-headline">4.2 <span class="text-sm font-normal">hrs</span></h3>
        </div>
        <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Camiones Activos</p>
            <h3 class="text-3xl font-bold text-primary font-headline"><?php echo $camiones_activos; ?>/6 <span class="text-sm font-normal">En Ruta</span></h3>
        </div>
    </section>

    <div class="grid grid-cols-12 gap-8">
        <div class="col-span-12 lg:col-span-8 space-y-8">
            
            <div class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold text-on-surface font-headline">Flota Activa y Asignaciones</h2>
                    <span class="text-xs text-on-surface-variant bg-surface-container px-3 py-1 rounded-full">Actualizado en tiempo real</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="bg-primary/5 text-[10px] font-bold text-primary uppercase tracking-widest border-b border-primary/10">
                                <th class="p-3 rounded-l-lg">ID Camión</th>
                                <th class="p-3 text-center">Capacidad</th>
                                <th class="p-3">Centro Base</th>
                                <th class="p-3">Ruta Asignada</th>
                                <th class="p-3 rounded-r-lg">Estado Actual</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php 
                            if ($resultado_camiones->num_rows > 0) {
                                while($row = $resultado_camiones->fetch_assoc()) {
                                    
                                    // Estilos dinámicos del estado
                                    if ($row['estado'] == 'En Ruta') {
                                        $estado_ui = '<span class="flex items-center gap-1.5 text-emerald-accent text-xs font-bold"><span class="w-2 h-2 bg-emerald-accent rounded-full animate-pulse"></span> '.$row['estado'].'</span>';
                                    } else {
                                        $estado_ui = '<span class="flex items-center gap-1.5 text-slate-400 text-xs font-bold"><span class="w-2 h-2 bg-slate-300 rounded-full"></span> '.$row['estado'].'</span>';
                                    }

                                    // Mostrar fila
                                    echo '<tr class="border-b border-surface-container-low hover:bg-surface-container-low transition-colors">
                                            <td class="p-3 font-bold text-primary">'.$row['id_camion'].'</td>
                                            <td class="p-3 text-center font-semibold">'.$row['capacidad'].' pqt</td>
                                            <td class="p-3"><span class="px-2 py-0.5 bg-slate-100 rounded text-[10px] font-bold">'.$row['centro_base'].'</span></td>
                                            <td class="p-3 font-medium text-on-surface-variant">'.$row['ruta_asignada'].'</td>
                                            <td class="p-3">'.$estado_ui.'</td>
                                          </tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-[2rem] overflow-hidden relative min-h-[500px] border border-slate-100 shadow-sm">
                <div class="absolute inset-0 bg-slate-50 opacity-30" style="background-image: radial-gradient(#91b8cb 1px, transparent 1px); background-size: 30px 30px;"></div>
                <div class="p-6 relative z-10 border-b border-surface-container flex justify-between items-center bg-white/80 backdrop-blur">
                    <div>
                        <h2 class="text-lg font-bold text-on-surface font-headline">Visor Topológico de Redes</h2>
                        <p class="text-xs text-on-surface-variant">Simulación visual de algoritmos de ruteo.</p>
                    </div>
                    <div class="flex gap-2">
                        <select id="camionSelect" onchange="actualizarRuta()" class="text-xs font-bold px-4 py-2 bg-primary text-white rounded-full border-none focus:ring-0 cursor-pointer shadow-sm">
                            <option value="T3">Ruta T3 (C3 -> Z1 -> Z2)</option>
                            <option value="T1">Ruta T1 (C1 -> Z4 -> Z5)</option>
                            <option value="T4">Ruta T4 (C2 -> Z3 -> Z4)</option>
                        </select>
                    </div>
                </div>
                
                <div class="p-12 relative h-[400px] flex items-center justify-center">
                    <svg class="absolute inset-0 w-full h-full p-12 overflow-visible z-0">
                        <path id="ruta-fondo-1" d="M 50,100 L 300,100" class="ruta-inactiva"></path>
                        <path id="ruta-fondo-2" d="M 50,100 L 300,300" class="ruta-inactiva"></path>
                        <path id="ruta-fondo-3" d="M 50,300 L 300,100" class="ruta-inactiva"></path>
                        <path id="ruta-fondo-4" d="M 50,300 L 300,300" class="ruta-inactiva"></path>
                        <path id="ruta-fondo-5" d="M 300,100 L 550,200" class="ruta-inactiva"></path>
                        <path id="ruta-fondo-6" d="M 300,300 L 550,200" class="ruta-inactiva"></path>

                        <path id="ruta-principal" class="truck-path ruta-activa" d="M 50,300 L 300,100 L 550,200" fill="none" stroke-linecap="round"></path>
                        <path id="ruta-desvio" class="truck-path ruta-activa" d="M 50,300 L 300,300 L 550,200" fill="none" stroke-linecap="round" style="display:none;"></path>
                    </svg>

                    <div id="nodo-origen-1" class="absolute left-[50px] top-[100px] -translate-x-1/2 -translate-y-1/2 flex flex-col items-center opacity-40 transition-opacity">
                        <div class="w-12 h-12 rounded-full bg-primary flex items-center justify-center text-white font-bold text-xs shadow-lg border-2 border-white">C1</div>
                    </div>
                    <div id="nodo-origen-3" class="absolute left-[50px] top-[300px] -translate-x-1/2 -translate-y-1/2 flex flex-col items-center transition-opacity">
                        <div class="w-12 h-12 rounded-full bg-primary flex items-center justify-center text-white font-bold text-xs shadow-lg border-2 border-white">C3</div>
                    </div>

                    <div id="nodo-zona-1" class="absolute left-[300px] top-[100px] -translate-x-1/2 -translate-y-1/2 flex flex-col items-center transition-opacity">
                        <div class="w-10 h-10 rounded-full bg-emerald-accent flex items-center justify-center text-white font-bold text-xs shadow-xl critical-path-pulse border-2 border-white">Z-1</div>
                    </div>
                    <div id="nodo-zona-2" class="absolute left-[300px] top-[300px] -translate-x-1/2 -translate-y-1/2 flex flex-col items-center opacity-40 transition-opacity">
                        <div class="w-10 h-10 rounded-full bg-slate-400 flex items-center justify-center text-white font-bold text-xs shadow-xl border-2 border-white">Z-2</div>
                    </div>
                    
                    <div id="nodo-final" class="absolute left-[550px] top-[200px] -translate-x-1/2 -translate-y-1/2 flex flex-col items-center transition-opacity">
                        <div class="w-10 h-10 rounded-full bg-primary-light flex items-center justify-center text-white font-bold text-xs shadow-lg border-2 border-white">Z-5</div>
                    </div>
                </div>

                <div class="p-6 bg-slate-50/50 border-t border-slate-100 grid grid-cols-3 text-center">
                    <div>
                        <p class="text-[10px] text-on-surface-variant font-bold uppercase">Distancia Total</p>
                        <p id="stat-dist" class="text-xl font-black text-primary transition-all">42.5 km</p>
                    </div>
                    <div class="border-x border-slate-200">
                        <p class="text-[10px] text-on-surface-variant font-bold uppercase">Tiempo Estimado</p>
                        <p id="stat-time" class="text-xl font-black text-emerald-accent transition-all">1h 15m</p>
                    </div>
                    <div>
                        <p class="text-[10px] text-on-surface-variant font-bold uppercase">Ahorro vs Ruta Normal</p>
                        <p id="stat-ahorro" class="text-xl font-black text-primary transition-all">12.8%</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-6">
            
            <div class="bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
                <h3 class="font-bold text-primary font-headline mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-error">warning</span> Simulación de Desvío (Dijkstra)
                </h3>
                <div class="space-y-4">
                    <div class="p-4 bg-error/5 rounded-xl border border-error/10">
                        <p class="text-xs font-bold text-error mb-2">Evento: Congestión Crítica detectada en nodo Z1.</p>
                        <p class="text-[10px] text-on-surface-variant font-medium">El algoritmo penalizará el nodo Z1 y buscará el camino más corto alternativo hacia el destino final.</p>
                        
                        <button onclick="simularDijkstra()" id="btn-recalcular" type="button" class="mt-4 w-full py-2 bg-error text-white text-xs font-bold rounded-lg hover:bg-red-700 transition-colors shadow-sm flex justify-center items-center gap-2">
                            Calcular Re-ruteo Automático
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-primary text-white p-6 rounded-[2rem] shadow-xl relative overflow-hidden transition-all duration-300" id="panel-secuencia">
                <div class="absolute -right-4 -top-4 w-32 h-32 bg-white/5 rounded-full blur-2xl"></div>
                <div class="flex items-center gap-3 mb-6 relative z-10">
                    <span class="material-symbols-outlined text-emerald-accent">route</span>
                    <h3 class="font-bold font-headline">Secuencia de Ruta Visualizada</h3>
                </div>
                
                <div class="space-y-4 relative z-10" id="pasos-secuencia">
                    <div class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs border border-white/20">0</div>
                        <div><p class="text-xs font-bold">C3 (Sur)</p><p class="text-[10px] text-white/60">Salida: 08:00 AM</p></div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full bg-emerald-accent text-primary flex items-center justify-center font-bold text-xs shadow-lg">1</div>
                        <div><p class="text-xs font-bold">Z1 (Norte)</p><p class="text-[10px] text-white/60">Llegada: 08:45 AM</p></div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs border border-white/20">2</div>
                        <div><p class="text-xs font-bold">Z5 (Occidente)</p><p class="text-[10px] text-white/60">Llegada: 09:30 AM</p></div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>
</main>

<script>
    const dataRutas = {
        'T3': { origenId: 'nodo-origen-3', escalaId: 'nodo-zona-1', pathStr: 'M 50,300 L 300,100 L 550,200', dist: '42.5 km', time: '1h 15m', ahorro: '12.8%', origenTexto: 'C3 (Sur)', escalaTexto: 'Z1 (Norte)', destinoTexto: 'Z5 (Occidente)' },
        'T1': { origenId: 'nodo-origen-1', escalaId: 'nodo-zona-2', pathStr: 'M 50,100 L 300,300 L 550,200', dist: '36.8 km', time: '0h 55m', ahorro: '15.4%', origenTexto: 'C1 (Norte)', escalaTexto: 'Z4 (Puerto)', destinoTexto: 'Z2 (Centro)' },
        'T4': { origenId: 'nodo-origen-1', escalaId: 'nodo-zona-1', pathStr: 'M 50,100 L 300,100 L 550,200', dist: '28.4 km', time: '0h 40m', ahorro: '8.2%', origenTexto: 'C2 (Centro)', escalaTexto: 'Z3 (Industrial)', destinoTexto: 'Z4 (Este)' }
    };

    function actualizarRuta() {
        const sel = document.getElementById('camionSelect').value;
        const info = dataRutas[sel];
        
        document.getElementById('ruta-principal').classList.remove('ruta-bloqueada');
        document.getElementById('ruta-desvio').style.display = 'none';
        
        const svgPath = document.getElementById('ruta-principal');
        svgPath.setAttribute('d', info.pathStr);
        svgPath.style.animation = 'none'; svgPath.offsetHeight; svgPath.style.animation = null;

        document.getElementById('nodo-origen-1').classList.add('opacity-40');
        document.getElementById('nodo-origen-3').classList.add('opacity-40');
        document.getElementById('nodo-zona-1').classList.add('opacity-40');
        document.getElementById('nodo-zona-2').classList.add('opacity-40');
        
        document.getElementById(info.origenId).classList.remove('opacity-40');
        document.getElementById(info.escalaId).classList.remove('opacity-40');

        document.getElementById('stat-dist').innerText = info.dist;
        document.getElementById('stat-time').innerText = info.time;
        document.getElementById('stat-ahorro').innerText = info.ahorro;

        document.getElementById('pasos-secuencia').innerHTML = `
            <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs border border-white/20">0</div><div><p class="text-xs font-bold">${info.origenTexto}</p><p class="text-[10px] text-white/60">Salida asignada</p></div></div>
            <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-emerald-accent text-primary flex items-center justify-center font-bold text-xs shadow-lg">1</div><div><p class="text-xs font-bold">${info.escalaTexto}</p><p class="text-[10px] text-white/60">Llegada estimada</p></div></div>
            <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs border border-white/20">2</div><div><p class="text-xs font-bold">${info.destinoTexto}</p><p class="text-[10px] text-white/60">Punto final</p></div></div>
        `;
    }

    function simularDijkstra() {
        const btn = document.getElementById('btn-recalcular');
        btn.innerHTML = '<span class="material-symbols-outlined text-sm animate-spin">refresh</span> Calculando Grafos...';
        
        setTimeout(() => {
            document.getElementById('ruta-principal').classList.add('ruta-bloqueada');
            document.getElementById('ruta-desvio').style.display = 'block';
            
            document.getElementById('nodo-zona-1').classList.add('opacity-40');
            document.getElementById('nodo-zona-2').classList.remove('opacity-40');
            document.getElementById('nodo-zona-2').querySelector('.bg-slate-400').classList.replace('bg-slate-400', 'bg-emerald-accent');

            document.getElementById('stat-dist').innerText = '48.2 km'; 
            document.getElementById('stat-time').innerText = '1h 35m'; 
            document.getElementById('stat-ahorro').innerText = '4.1%'; 
            
            document.getElementById('pasos-secuencia').innerHTML = `
                <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-white/10 flex flex-col items-center justify-center font-bold text-xs border border-white/20">0</div><div><p class="text-xs font-bold">C3 (Sur)</p><p class="text-[10px] text-white/60">Desvío Autorizado</p></div></div>
                <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-error flex flex-col items-center justify-center font-bold text-xs text-white shadow-lg">X</div><div><p class="text-xs font-bold line-through text-white/50">Z1 (Norte) - Bloqueada</p></div></div>
                <div class="flex items-center gap-4"><div class="w-8 h-8 rounded-full bg-emerald-accent flex flex-col items-center justify-center font-bold text-xs text-primary shadow-lg">1</div><div><p class="text-xs font-bold">Z2 (Industrial) - RUTA ALTERNA</p></div></div>
            `;
            
            btn.innerHTML = '<span class="material-symbols-outlined text-sm">check_circle</span> Nuevo Camino Encontrado';
            btn.classList.replace('bg-error', 'bg-emerald-600');
            btn.classList.replace('hover:bg-red-700', 'hover:bg-emerald-700');
        }, 800); 
    }
</script>
</body></html>