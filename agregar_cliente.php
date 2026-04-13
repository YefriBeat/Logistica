<?php

session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit();
}

require_once 'includes/csrf.php';
?>
<!DOCTYPE html>
<html class="light" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Logistica Sureste - Nuevo Cliente</title>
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
<a href="acciones/auth.php?accion=logout" class="block text-center w-full py-2 bg-white rounded-lg text-xs font-bold text-primary shadow-sm hover:bg-primary-container transition-colors">Cerrar Sesión</a>
</div>
</aside>

<main class="flex-1 ml-64 flex flex-col min-h-screen">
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

<div class="p-8 flex-1 bg-surface">
<div class="max-w-4xl mx-auto">
<nav class="flex items-center gap-2 text-xs font-medium text-on-surface-variant mb-6">
<a class="hover:text-primary" href="dashboard.php">Dashboard</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-primary" href="clientes.php">Clientes</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-primary font-bold">Agregar Nuevo</span>
</nav>
<div class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/10 overflow-hidden">
<div class="p-8 border-b border-surface-container">
<h3 class="text-2xl font-bold text-on-surface headline-sm">Información del Cliente</h3>
<p class="text-on-surface-variant body-md mt-1">Complete los detalles para registrar un nuevo aliado comercial en el ecosistema Logistica Sureste.</p>
</div>
<form class="p-8 space-y-8" action="acciones/clientes.php" method="POST">
<?php echo csrf_field(); ?>
<input type="hidden" name="accion" value="guardar">
<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
<div class="space-y-2">
<label class="text-sm font-semibold text-on-surface flex items-center gap-2">
            Nombre del contacto principal
                  <span class="text-error text-xs">*</span>
</label>
<input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface placeholder:text-on-surface-variant/40 outline-variant outline-offset-0" name="cliente" placeholder="Ej: alejandro el monozilla" required type="text"/>
</div>
<div class="space-y-2">
<label class="text-sm font-semibold text-on-surface flex items-center gap-2">
         Nombre del Contacto Secundario
            <span class="text-error text-xs">*</span>
</label>
<input class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface placeholder:text-on-surface-variant/40" name="contacto" placeholder="Ej: Chester Cheetos" required type="text"/>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
<div class="space-y-2">
<label class="text-sm font-semibold text-on-surface flex items-center gap-2">
     Correo Electrónico
        <span class="text-error text-xs">*</span>
</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant/50 text-xl">mail</span>
<input class="w-full bg-surface-container-low border-none rounded-xl pl-11 pr-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface placeholder:text-on-surface-variant/40" name="email" placeholder="contacto@gmail.com" required type="email"/>
</div>
</div>
<div class="space-y-2">
<label class="text-sm font-semibold text-on-surface flex items-center gap-2">
     Teléfono
             </label>
<div class="relative">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant/50 text-xl">call</span>
<input class="w-full bg-surface-container-low border-none rounded-xl pl-11 pr-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface placeholder:text-on-surface-variant/40" name="telefono" placeholder="+52 99999999" type="tel"/>
</div>
</div>
</div>


<div class="space-y-2">
    <label class="text-sm font-semibold text-on-surface flex items-center gap-2">
        Zona de Entrega
        <span class="text-error text-xs">*</span>
    </label>
    <div class="relative">
        <select class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface appearance-none" name="zona" required>
            <option disabled="" selected="" value="">Seleccione una zona</option>
            <option value="Z1">Zona 1 </option>
            <option value="Z2">Zona 2 </option>
            <option value="Z3">Zona 3 </option>
            <option value="Z4">Zona 4 </option>
            <option value="Z5">Zona 5 </option>
        </select>
        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant">keyboard_arrow_down</span>
    </div>
</div>
</div>
<div class="hidden md:flex items-end pb-1">
<div class="flex items-center gap-3 p-3 bg-secondary-container/30 rounded-xl w-full border border-secondary-container/50">
<span class="material-symbols-outlined text-secondary">info</span>
<p class="text-[11px] leading-tight text-on-secondary-container">La zona determina la ruta de entrega automática y tiempos estimados de arribo.</p>
</div>
</div>
</div>
<div class="space-y-2">
<label class="text-sm font-semibold text-on-surface">Dirección Fiscal</label>
<textarea class="w-full bg-surface-container-low border-none rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary transition-all text-on-surface placeholder:text-on-surface-variant/40 resize-none" name="direccion" placeholder="Ingrese la dirección completa incluyendo referencias..." rows="3"></textarea>
</div>
<div class="pt-8 border-t border-surface-container flex flex-col-reverse sm:flex-row justify-end gap-4">
<a href="clientes.php" class="px-8 py-3 rounded-xl font-bold text-on-surface-variant hover:bg-surface-container transition-all flex items-center justify-center gap-2">
                                Cancelar
                            </a>
<button class="px-10 py-3 rounded-xl font-bold text-white bg-gradient-to-br from-primary to-primary-dim shadow-lg shadow-primary/20 hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center justify-center gap-2" style="background-color: #1B3A57;" type="submit">
<span class="material-symbols-outlined text-sm">save</span>
                                Guardar Cliente
                            </button>
</div>
</form>
</div>
<div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
<div class="bg-surface-container-low p-6 rounded-xl border border-outline-variant/5">
<div class="w-10 h-10 rounded-full bg-tertiary/10 text-tertiary flex items-center justify-center mb-4">
<span class="material-symbols-outlined">verified_user</span>
</div>
<h4 class="font-bold text-on-surface mb-2">Validación Segura</h4>
<p class="text-xs text-on-surface-variant leading-relaxed">Todos los datos son encriptados y validados contra los registros nacionales de tributación.</p>
</div>
<div class="bg-surface-container-low p-6 rounded-xl border border-outline-variant/5">
<div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center mb-4">
<span class="material-symbols-outlined">hub</span>
</div>
<h4 class="font-bold text-on-surface mb-2">Integración ERP</h4>
<p class="text-xs text-on-surface-variant leading-relaxed">Al guardar, el cliente será sincronizado automáticamente con el módulo de contabilidad.</p>
</div>
<div class="bg-surface-container-low p-6 rounded-xl border border-outline-variant/5">
<div class="w-10 h-10 rounded-full bg-secondary/10 text-secondary flex items-center justify-center mb-4">
<span class="material-symbols-outlined">auto_awesome</span>
</div>
<h4 class="font-bold text-on-surface mb-2">Geo-Localización</h4>
<p class="text-xs text-on-surface-variant leading-relaxed">El sistema sugerirá las coordenadas GPS basadas en la dirección fiscal proporcionada.</p>
</div>
</div>
</div>
</div>
<footer class="p-6 text-center text-xs text-on-surface-variant opacity-60">
            © 2026 Logistica Sureste - Operational Research & Logistics Management System. v2.4.1
        </footer>
</main>
</body></html>