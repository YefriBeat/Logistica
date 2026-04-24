<?php
require_once __DIR__ . '/../includes/conexion.php';
header('Content-Type: application/json');

$cliente_id = isset($_GET['cliente_id']) ? (int) $_GET['cliente_id'] : 0;
$zona = isset($_GET['zona']) ? trim($_GET['zona']) : '';

if ($cliente_id && !$zona) {
    $stmt = $conn->prepare('SELECT zona FROM clientes WHERE id = ?');
    $stmt->bind_param('i', $cliente_id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $zona = $r['zona'] ?? '';
}

if (!$zona) {
    echo json_encode(['error' => 'Zona no especificada']);
    exit();
}

// Zona: demanda y ocupado
$stmt = $conn->prepare(
    "SELECT z.demanda_semanal, COALESCE(SUM(p.cantidad_paquetes),0) as ocupado
     FROM zonas z
    LEFT JOIN paquetes p ON p.zona = z.nombre AND p.estado = 'En Almacén'
     WHERE z.nombre = ?
     GROUP BY z.id, z.demanda_semanal"
);
$stmt->bind_param('s', $zona);
$stmt->execute();
$zona_row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$zona_demanda = isset($zona_row['demanda_semanal']) ? (int)$zona_row['demanda_semanal'] : 0;
$zona_ocupado = isset($zona_row['ocupado']) ? (int)$zona_row['ocupado'] : 0;
$zona_disponible = max(0, $zona_demanda - $zona_ocupado);

// Centro más cercano para la zona
$stmt = $conn->prepare(
    "SELECT c.id, c.codigo, c.capacidad_semanal
     FROM distancias d
     JOIN centros c ON c.id = d.id_centro
     JOIN zonas z ON z.id = d.id_zona
     WHERE z.nombre = ?
     ORDER BY d.distancia_km ASC
     LIMIT 1"
);
$stmt->bind_param('s', $zona);
$stmt->execute();
$centro_row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$centro_id = $centro_row['id'] ?? null;
$centro_codigo = $centro_row['codigo'] ?? null;
$centro_capacidad = isset($centro_row['capacidad_semanal']) ? (int)$centro_row['capacidad_semanal'] : 0;
$centro_ocupado = 0;
$centro_disponible = $centro_capacidad;

if ($centro_id) {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(cantidad_paquetes),0) as ocupado_centro FROM paquetes WHERE id_centro = ? AND estado = 'En Almacén'");
    $stmt->bind_param('i', $centro_id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $centro_ocupado = isset($r['ocupado_centro']) ? (int)$r['ocupado_centro'] : 0;
    $centro_disponible = max(0, $centro_capacidad - $centro_ocupado);
}

echo json_encode([
    'zona' => $zona,
    'zona_demanda' => $zona_demanda,
    'zona_ocupado' => $zona_ocupado,
    'zona_disponible' => $zona_disponible,
    'centro_id' => $centro_id,
    'centro_codigo' => $centro_codigo,
    'centro_capacidad' => $centro_capacidad,
    'centro_ocupado' => $centro_ocupado,
    'centro_disponible' => $centro_disponible
]);

exit();
