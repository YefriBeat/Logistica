<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit();
}
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/csrf.php';

// Keep server-side behavior as in original file; this page was moved to pages/

// Load necessary data (simplified read-only for view integrity)
$camiones = $conn->query("SELECT * FROM camiones")->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Asignación de Flota</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-surface text-on-surface">
<aside>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="ruta_critica.php">Asignación de Flota</a>
  </nav>
  <a href="../actions/auth.php?accion=logout">Cerrar Sesión</a>
</aside>
<main class="ml-64 p-8">
  <h2>Asignación de Flota</h2>
  <p>Sugerencias y herramientas para asignar camiones.</p>
</main>
</body>
</html>
