<?php
require_once __DIR__ . '/../includes/conexion.php';

// 1. Cambiar estado de paquete (Entregar)
if (isset($_GET['cambiar_estado']) && isset($_GET['id_paquete'])) {
    $id = (int)$_GET['id_paquete'];
    $estado = $conn->real_escape_string($_GET['estado']);

    // 1. Actualizar el paquete
    $conn->query("UPDATE paquetes SET estado='$estado' WHERE id=$id");

    // 2. Obtener el envío asociado
    $qEnvio = $conn->query("SELECT despacho_id FROM paquetes WHERE id=$id");
    $id_envio = (int)$qEnvio->fetch_assoc()['despacho_id'];

    // 3. Verificar si quedan paquetes 'En Ruta' o 'Incidencia' para ese camión
    $qRestantes = $conn->query("SELECT COUNT(*) as pendientes FROM paquetes WHERE despacho_id=$id_envio AND estado IN ('En Ruta', 'Incidencia')");
    $pendientes = (int)$qRestantes->fetch_assoc()['pendientes'];

    if ($pendientes === 0) {
        // El camión ya entregó todo: liberarlo y cerrar el envío
        $conn->query("UPDATE envios SET estado='Entregado', fecha_llegada_real=NOW() WHERE id=$id_envio");
        $conn->query("UPDATE camiones c JOIN envios e ON c.id_camion = e.id_camion SET c.estado='En Espera' WHERE e.id=$id_envio");
    }

    header("Location: " . $_GET['redirect'] . "?ok=1");
    exit;
}

// 2. Registrar Incidencias
if (isset($_GET['registrar_incidencia'])) {
    $id_paquete = (int)$_GET['id_paquete'];
    $accion = $_GET['accion'];
    $obs = $conn->real_escape_string($_GET['obs']);

    // Obtener el ID del envio (despacho) a partir del paquete
    $q = $conn->query("SELECT despacho_id FROM paquetes WHERE id = $id_paquete");
    $paq = $q->fetch_assoc();
    $id_envio = (int)$paq['despacho_id'];

    // Renombrar la columna si no se ha hecho
    try { $conn->query("ALTER TABLE envios CHANGE observaciones incidencias TEXT"); } catch(Exception $e) {}

    if ($accion === 'cancelar_envio') {
        // Se cancela todo el envío, se libera el camión
        $conn->query("UPDATE envios SET estado='Cancelado', incidencias='$obs' WHERE id=$id_envio");
        $conn->query("UPDATE paquetes SET estado='Cancelado' WHERE despacho_id=$id_envio");
        $conn->query("UPDATE camiones c JOIN envios e ON c.id_camion = e.id_camion SET c.estado='disponible' WHERE e.id=$id_envio");

        header("Location: /views/monitoreo/index.php?error=" . urlencode("Se canceló la entrega y se generó la incidencia."));
        exit;
    }
    elseif ($accion === 'solo_generar') {
        // Se anota la incidencia pero sigue en ruta
        $conn->query("UPDATE envios SET incidencias='$obs' WHERE id=$id_envio");
        $conn->query("UPDATE paquetes SET estado='Incidencia' WHERE id=$id_paquete");
        header("Location: /views/monitoreo/index.php?error=" . urlencode("Se generó la incidencia del paquete correctamente."));
        exit;
    }
    elseif ($accion === 'posponer') {
        // Redirigir al Tab de posponer en la vista de Paquetes
        header("Location: /views/paquetes/index_consolidated.php?tab=posponer&id_envio=$id_envio&obs=" . urlencode($obs));
        exit;
    }
}
