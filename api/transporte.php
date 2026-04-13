<?php
/**
 * api/transporte.php
 * Endpoint REST para el módulo de Optimización de Transporte.
 *
 * GET  → devuelve centros, zonas y matriz de distancias en JSON.
 * POST → recibe la solución óptima y la persiste en rutas_optimas.
 *
 * Requiere sesión activa (misma autenticación que el resto del sistema).
 */

session_start();

// ── Seguridad: solo usuarios autenticados ────────────────────────────────────
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

// ── Headers ──────────────────────────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once '../includes/conexion.php';

// ════════════════════════════════════════════════════════════════════════════
// POST: guardar resultado del algoritmo en rutas_optimas
// ════════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (!isset($data['asignacion']) || !is_array($data['asignacion'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Payload inválido. Se esperaba {"asignacion": [...]}']);
        exit();
    }

    // Eliminar resultados anteriores
    $conn->query("DELETE FROM rutas_optimas");

    $stmt = $conn->prepare(
        "INSERT INTO rutas_optimas (id_centro, id_zona, cantidad_paquetes, distancia_km, metodo)
         VALUES (?, ?, ?, ?, ?)"
    );

    $guardados = 0;
    foreach ($data['asignacion'] as $fila) {
        $id_c    = (int)   ($fila['id_centro']  ?? 0);
        $id_z    = (int)   ($fila['id_zona']    ?? 0);
        $cant    = (int)   ($fila['cantidad']   ?? 0);
        $dist    = (float) ($fila['distancia']  ?? 0);
        $metodo  = 'Vogel+MODI';

        if ($id_c <= 0 || $id_z <= 0 || $cant < 0) continue;

        $stmt->bind_param('iiids', $id_c, $id_z, $cant, $dist, $metodo);
        $stmt->execute();
        $guardados++;
    }
    $stmt->close();

    echo json_encode([
        'success'   => true,
        'guardados' => $guardados,
        'mensaje'   => "Solución guardada ({$guardados} rutas)"
    ]);
    exit();
}

// ════════════════════════════════════════════════════════════════════════════
// GET: devolver centros, zonas, matriz de costos y última solución guardada
// ════════════════════════════════════════════════════════════════════════════

// ── Centros ──────────────────────────────────────────────────────────────────
$centros = [];
$r = $conn->query("SELECT id, codigo, nombre, capacidad_semanal FROM centros ORDER BY id");
while ($row = $r->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['capacidad_semanal'] = (int)$row['capacidad_semanal'];
    $centros[] = $row;
}

// ── Zonas ────────────────────────────────────────────────────────────────────
$zonas = [];
$r = $conn->query("SELECT id, nombre, demanda_semanal FROM zonas ORDER BY id");
while ($row = $r->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['demanda_semanal'] = (int)$row['demanda_semanal'];
    $zonas[] = $row;
}

// ── Matriz de costos costs[ci][zi] (índices 0-based de centros y zonas) ─────
$dist_raw = [];
$r = $conn->query("SELECT id_centro, id_zona, distancia_km FROM distancias ORDER BY id_centro, id_zona");
while ($row = $r->fetch_assoc()) {
    $dist_raw[(int)$row['id_centro']][(int)$row['id_zona']] = (float)$row['distancia_km'];
}

$costs = [];
foreach ($centros as $ci => $c) {
    $costs[$ci] = [];
    foreach ($zonas as $zi => $z) {
        $costs[$ci][$zi] = $dist_raw[$c['id']][$z['id']] ?? 0;
    }
}

// ── Última solución guardada ─────────────────────────────────────────────────
$ultima = [];
$r = $conn->query(
    "SELECT ro.id_centro, ro.id_zona, ro.cantidad_paquetes, ro.distancia_km,
            ro.metodo, ro.fecha_calculo,
            c.codigo AS centro_codigo, z.nombre AS zona_nombre
     FROM   rutas_optimas ro
     JOIN   centros c ON c.id = ro.id_centro
     JOIN   zonas   z ON z.id = ro.id_zona
     ORDER  BY ro.fecha_calculo DESC, ro.id_centro, ro.id_zona"
);
while ($row = $r->fetch_assoc()) {
    $row['id_centro']         = (int)$row['id_centro'];
    $row['id_zona']           = (int)$row['id_zona'];
    $row['cantidad_paquetes'] = (int)$row['cantidad_paquetes'];
    $row['distancia_km']      = (float)$row['distancia_km'];
    $ultima[] = $row;
}

echo json_encode([
    'centros'        => $centros,
    'zonas'          => $zonas,
    'costs'          => $costs,
    'ultima_solucion'=> $ultima
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
