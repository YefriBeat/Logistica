<?php
/**
 * includes/auth.php — Guard de sesión.
 * Incluir al inicio de cada página protegida.
 * Usa rutas absolutas para funcionar desde cualquier profundidad de carpeta.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: /index.html");
    exit();
}
