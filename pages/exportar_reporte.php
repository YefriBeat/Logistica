<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login.html");
    exit(); 
}

require_once __DIR__ . '/../includes/conexion.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Reporte_Logistica_Sureste.csv');
$salida = fopen('php://output', 'w');
fputcsv($salida, array('ID', 'Remitente', 'Destinatario', 'Cant. Paquetes', 'Zona', 'No. Rastreo', 'Servicio', 'Estado', 'Fecha Registro'));
$resultado = $conn->query("SELECT id, remitente, destinatario, cantidad_paquetes as cantidad, zona, rastreo, servicio, estado, fecha_registro FROM paquetes ORDER BY id DESC");
if ($resultado->num_rows > 0) {
    while ($fila = $resultado->fetch_assoc()) fputcsv($salida, $fila);
}
fclose($salida);
$conn->close();
exit();
