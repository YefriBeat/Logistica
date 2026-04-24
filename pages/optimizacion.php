<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit();
}
require_once __DIR__ . '/../includes/conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Optimización - Logistica Sureste</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-surface text-on-surface">
<aside>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="optimizacion.php">Optimización</a>
  </nav>
  <a href="../actions/auth.php?accion=logout">Cerrar Sesión</a>
</aside>
<main class="ml-64 p-8">
  <h2>Optimización de Rutas</h2>
  <p>Vista de optimización (algoritmos en JS).</p>
  <script>
    // JS algorithms copied from original file remain unchanged when needed
  </script>
</main>
</body>
</html>
