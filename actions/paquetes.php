<?php
/**
 * actions/paquetes.php — CRUD de Paquetes.
 *
 * POST accion=guardar     → Registrar nuevo envío
 * GET  ?accion=estado&id=X&estado=X → Cambiar estado de paquete
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/csrf.php';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

// ── GUARDAR nuevo paquete ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar') {
    csrf_verify();

    $id_cliente  = (int)($_POST['id_cliente']  ?? 0);
    $remitente   = trim($_POST['remitente']    ?? '');
    $peso        = (float)($_POST['peso']      ?? 0);
    $cantidad    = (int)($_POST['cantidad']    ?? 1);
    $servicio    = trim($_POST['servicio']     ?? 'ESTÁNDAR');
    $fecha_limite= trim($_POST['fecha_limite'] ?? '');
    $rastreo     = trim($_POST['rastreo']      ?? '');

    // Validaciones básicas
    $errores = [];
    if ($id_cliente <= 0)      $errores[] = 'Debe seleccionar un cliente destinatario.';
    if (empty($remitente))     $errores[] = 'El remitente es obligatorio.';
    if ($peso <= 0)            $errores[] = 'El peso debe ser mayor a 0.';
    if ($cantidad < 1)         $errores[] = 'La cantidad mínima es 1 paquete.';
    if ($cantidad > 500)       $errores[] = 'La cantidad máxima por envío es 500 paquetes.';
    if (empty($fecha_limite))  $errores[] = 'La fecha límite de entrega es obligatoria.';
    elseif (strtotime($fecha_limite) < strtotime('today')) $errores[] = 'La fecha límite no puede ser en el pasado.';

    if (!empty($errores)) {
        $msg = addslashes(implode('\n', $errores));
        echo "<script>alert('{$msg}'); history.back();</script>"; exit();
    }

    // Obtener datos del cliente (zona y nombre)
    $stmt = $conn->prepare("SELECT cliente, zona FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $cli = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cli) {
        echo "<script>alert('Cliente no encontrado.'); history.back();</script>"; exit();
    }

    $destinatario = $cli['cliente'];
    $zona         = $cli['zona'];

    // Validar demanda semanal: cantidad actual + nueva cantidad <= demanda_semanal
    $stmt = $conn->prepare(
        "SELECT z.demanda_semanal,
                COALESCE(SUM(p.cantidad), 0) as ocupado
         FROM zonas z
         LEFT JOIN paquetes p ON p.zona = z.nombre AND p.estado != 'Entregado'
         WHERE z.nombre = ?
         GROUP BY z.id, z.demanda_semanal"
    );
    $stmt->bind_param("s", $zona);
    $stmt->execute();
    $demanda_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($demanda_row) {
        $disponible = (int)$demanda_row['demanda_semanal'] - (int)$demanda_row['ocupado'];
        if ($cantidad > $disponible) {
            $msg = addslashes("Capacidad insuficiente en {$zona}. Disponible: {$disponible} paquetes (demanda {$demanda_row['demanda_semanal']} — ocupado {$demanda_row['ocupado']}).");
            echo "<script>alert('{$msg}'); history.back();</script>"; exit();
        }
    }

    // Determinar el mejor centro para esta zona (menor distancia km)
    $stmt = $conn->prepare(
        "SELECT c.id, c.codigo, d.distancia_km
         FROM distancias d
         JOIN centros c ON c.id = d.id_centro
         JOIN zonas z   ON z.id = d.id_zona
         WHERE z.nombre = ?
         ORDER BY d.distancia_km ASC
         LIMIT 1"
    );
    $stmt->bind_param("s", $zona);
    $stmt->execute();
    $centro_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $id_centro = $centro_row ? (int)$centro_row['id'] : null;
    $estado    = 'En Almacén';

    $stmt = $conn->prepare(
        "INSERT INTO paquetes (id_cliente, id_centro, remitente, destinatario, peso, cantidad, zona, rastreo, servicio, estado, fecha_limite)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iissdiissss", $id_cliente, $id_centro, $remitente, $destinatario, $peso, $cantidad, $zona, $rastreo, $servicio, $estado, $fecha_limite);

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: /views/paquetes/index.php?ok=" . urlencode($rastreo));
        exit();
    } else {
        $err = addslashes($stmt->error);
        echo "<script>alert('Error al registrar: {$err}'); history.back();</script>";
        $stmt->close();
    }
    exit();
}

// ── CAMBIAR ESTADO de paquete (GET) ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'estado') {
    $id     = (int)($_GET['id']     ?? 0);
    $estado = trim($_GET['estado']  ?? '');
    $permitidos = ['En Almacén','En Ruta','Entregado','Incidencia'];

    if ($id > 0 && in_array($estado, $permitidos)) {
        $stmt = $conn->prepare("UPDATE paquetes SET estado = ? WHERE id = ?");
        $stmt->bind_param("si", $estado, $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: /views/paquetes/index.php?ok=estado");
    exit();
}

header("Location: /views/paquetes/index.php");
exit();
