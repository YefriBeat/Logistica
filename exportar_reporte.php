<?php
session_start();

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: login.html");
    exit(); 
}

// Incluir conexión a la base de datos
require_once 'includes/conexion.php';

// Forzar la descarga del archivo como CSV (Excel)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Reporte_Logistica_Sureste.csv');

// Crear un puntero de archivo conectado al flujo de salida
$salida = fopen('php://output', 'w');

// Imprimir los encabezados de las columnas en el Excel
fputcsv($salida, array('ID', 'Remitente', 'Destinatario', 'Peso (kg)', 'Zona', 'No. Rastreo', 'Servicio', 'Estado', 'Fecha Registro'));

// Consultar los paquetes de la base de datos
$sql = "SELECT id, remitente, destinatario, peso, zona, rastreo, servicio, estado, fecha_registro FROM paquetes ORDER BY id DESC";
$resultado = $conn->query($sql);

// Recorrer los resultados y escribirlos en el CSV
if ($resultado->num_rows > 0) {
    while ($fila = $resultado->fetch_assoc()) {
        fputcsv($salida, $fila);
    }
}

fclose($salida);
$conn->close();
exit();
?>