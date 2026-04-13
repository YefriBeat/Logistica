<?php
/**
 * includes/conexion.php — Conexión a la base de datos MySQL.
 * Usar siempre con require_once para evitar doble conexión.
 */
$servername = "db";             // Nombre del servicio en Docker
$username   = "logistica_user";
$password   = "logistica_pass";
$dbname     = "logistica";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // En producción no exponer detalles; loguear el error internamente
    error_log("DB connect error: " . $conn->connect_error);
    die("Error de conexión a la base de datos. Contacta al administrador.");
}

$conn->set_charset("utf8mb4");
