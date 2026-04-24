<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}
require_once __DIR__ . '/../includes/conexion.php';

// Monte Carlo simulation code remains on this page in original project.

// Minimal view for the moved page
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Simulación - Logistica Sureste</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-surface text-on-surface">
<aside>
  <nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="simulacion.php">Simulación</a>
  </nav>
  <a href="../actions/auth.php?accion=logout">Cerrar Sesión</a>
</aside>
<main class="ml-64 p-8">
  <h2>Simulación Monte Carlo</h2>
  <p>Resultados generados por el script en pages/simulacion.php</p>
</main>
</body>
</html>
