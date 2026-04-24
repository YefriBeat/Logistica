<?php
/**
 * instalar_bd.php — Script de instalación / reinicio de base de datos.
 * Acceder UNA SOLA VEZ después del primer despliegue.
 * Crea todas las tablas y carga los datos estáticos del proyecto.
 */
require_once __DIR__ . '/includes/conexion.php';

echo "<pre style='font-family:monospace; background:#0a1628; color:#a8d8ff; padding:24px; border-radius:8px; line-height:1.8;'>";
echo "╔══════════════════════════════════════════════════════╗\n";
echo "║   LOGISTICA SURESTE — Instalación de Base de Datos   ║\n";
echo "╚══════════════════════════════════════════════════════╝\n\n";

// ─── DDL: Definición de tablas ───────────────────────────────────────────────

$tablas = [];

// 1. usuarios
$tablas['usuarios'] = "CREATE TABLE IF NOT EXISTS usuarios (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    email            VARCHAR(100) UNIQUE NOT NULL,
    password         VARCHAR(255) NOT NULL,
    nombre           VARCHAR(100),
    rol              ENUM('admin','operador') NOT NULL DEFAULT 'admin',
    fecha_registro   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 10. choferes (Catálogo de conductores)
$tablas['choferes'] = "CREATE TABLE IF NOT EXISTS choferes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(100) NOT NULL,
    licencia         VARCHAR(50)  UNIQUE,
    telefono         VARCHAR(20),
    estado           ENUM('Activo','Inactivo','En Ruta') NOT NULL DEFAULT 'Activo',
    fecha_registro   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 11. envios (Historial transaccional de cada viaje)
$tablas['envios'] = "CREATE TABLE IF NOT EXISTS envios (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    codigo_tracking     VARCHAR(20) NOT NULL UNIQUE COMMENT 'Ej: ENV-20260415-001',
    id_camion           VARCHAR(10) NOT NULL,
    id_chofer           INT         NOT NULL,
    id_ruta             INT         NOT NULL COMMENT 'Ruta maestra (Centro a Zona)',
    id_lote             INT         NOT NULL COMMENT 'FK a rutas_optimas (paquetes asignados)',
    estado              ENUM('En Preparación','En Tránsito','Entregado','Con Incidencia','Cancelado') NOT NULL DEFAULT 'En Preparación',
    fecha_asignacion    TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    fecha_salida        DATETIME    DEFAULT NULL,
    fecha_llegada_est   DATETIME    DEFAULT NULL,
    fecha_llegada_real  DATETIME    DEFAULT NULL,
    kilometraje_inicial INT         DEFAULT NULL,
    kilometraje_final   INT         DEFAULT NULL,
    observaciones       TEXT,
    FOREIGN KEY (id_camion) REFERENCES camiones(id_camion),
    FOREIGN KEY (id_chofer) REFERENCES choferes(id),
    FOREIGN KEY (id_ruta)   REFERENCES rutas(id),
    FOREIGN KEY (id_lote)   REFERENCES rutas_optimas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 2. centros (tabla maestra de centros de distribución)
$tablas['centros'] = "CREATE TABLE IF NOT EXISTS centros (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    codigo              VARCHAR(10) NOT NULL UNIQUE COMMENT 'Ej: C1, C2, C3',
    nombre              VARCHAR(80)  NOT NULL COMMENT 'Ej: Norte, Centro, Sur',
    capacidad_semanal   INT          NOT NULL DEFAULT 0,
    lat                 DECIMAL(10,8) DEFAULT NULL,
    lng                 DECIMAL(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 3. zonas (tabla maestra de zonas de entrega)
$tablas['zonas'] = "CREATE TABLE IF NOT EXISTS zonas (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(10)  NOT NULL UNIQUE COMMENT 'Ej: Z1…Z5',
    demanda_semanal  INT          NOT NULL DEFAULT 0,
    lat              DECIMAL(10,8) DEFAULT NULL,
    lng              DECIMAL(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 4. distancias (matriz de costos c_ij)
$tablas['distancias'] = "CREATE TABLE IF NOT EXISTS distancias (
    id_centro    INT            NOT NULL,
    id_zona      INT            NOT NULL,
    distancia_km DECIMAL(6,2)   NOT NULL DEFAULT 0,
    PRIMARY KEY  (id_centro, id_zona),
    FOREIGN KEY  (id_centro) REFERENCES centros(id) ON DELETE CASCADE,
    FOREIGN KEY  (id_zona)   REFERENCES zonas(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 5. camiones (flota, con FK a centros y a rutas)
$tablas['camiones'] = "CREATE TABLE IF NOT EXISTS camiones (
    id_camion     VARCHAR(10) PRIMARY KEY,
    capacidad     INT         NOT NULL DEFAULT 0,
    id_centro     INT         DEFAULT NULL,
    centro_base   VARCHAR(10) COMMENT 'Código legible: C1, C2, C3',
    estado        ENUM('En Espera','En Ruta','Mantenimiento') NOT NULL DEFAULT 'En Espera',
    
    FOREIGN KEY (id_centro) REFERENCES centros(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 6. rutas (catálogo de rutas normalizadas: un centro → una zona)
$tablas['rutas'] = "CREATE TABLE IF NOT EXISTS rutas (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    id_centro        INT NOT NULL,
    id_zona          INT NOT NULL,
    nombre           VARCHAR(100) NOT NULL,
    descripcion      TEXT,
    distancia_km     DECIMAL(6,2) NOT NULL DEFAULT 0,
    estado           ENUM('Activa','Inactiva') NOT NULL DEFAULT 'Activa',
    fecha_creacion   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_centro) REFERENCES centros(id) ON DELETE CASCADE,
    FOREIGN KEY (id_zona)   REFERENCES zonas(id)   ON DELETE CASCADE,
    INDEX idx_centro (id_centro),
    INDEX idx_zona   (id_zona)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 7. clientes (conserva nombres de columna que usa el resto del sistema)
$tablas['clientes'] = "CREATE TABLE IF NOT EXISTS clientes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    cliente          VARCHAR(100) NOT NULL COMMENT 'Nombre del cliente / empresa',
    contacto         VARCHAR(100),
    email            VARCHAR(100),
    telefono         VARCHAR(20),
    zona             VARCHAR(10)  NOT NULL DEFAULT 'Z1' COMMENT 'Referencia a zonas.nombre',
    direccion        TEXT,
    fecha_registro   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_zona (zona)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 8. paquetes (con FK a clientes, centros y fecha_limite)
$tablas['paquetes'] = "CREATE TABLE IF NOT EXISTS paquetes (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente       INT          DEFAULT NULL COMMENT 'FK a clientes',
    id_centro        INT          DEFAULT NULL COMMENT 'Centro de distribución origen',
    remitente        VARCHAR(100) NOT NULL,
    destinatario     VARCHAR(100) NOT NULL,
    cantidad_paquetes INT         NOT NULL DEFAULT 1,
    zona             VARCHAR(10)  NOT NULL DEFAULT 'Z1',
    rastreo          VARCHAR(30)  NOT NULL UNIQUE,
    servicio         ENUM('ESTÁNDAR','PRIORITY','CRITICAL') NOT NULL DEFAULT 'ESTÁNDAR',
    estado           ENUM('En Almacén','En Ruta','Entregado','Incidencia','Cancelado') NOT NULL DEFAULT 'En Almacén',
    fecha_limite     DATE         NULL COMMENT 'Fecha máxima de entrega',
    fecha_registro   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    despacho_id      INT          DEFAULT NULL,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id) ON DELETE SET NULL,
    FOREIGN KEY (id_centro)  REFERENCES centros(id)  ON DELETE SET NULL,
    INDEX idx_zona    (zona),
    INDEX idx_estado  (estado),
    INDEX idx_rastreo (rastreo),
    INDEX idx_centro  (id_centro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 8. rutas_optimas (resultado del algoritmo de transporte)
$tablas['rutas_optimas'] = "CREATE TABLE IF NOT EXISTS rutas_optimas (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    id_centro          INT            NOT NULL,
    id_zona            INT            NOT NULL,
    cantidad_paquetes  INT            NOT NULL DEFAULT 0,
    distancia_km       DECIMAL(6,2)   NOT NULL DEFAULT 0,
    metodo             VARCHAR(50)    DEFAULT 'Vogel+MODI',
    estado_lote        ENUM('Pendiente','Parcial','Completo','Cancelado') DEFAULT 'Pendiente' COMMENT 'Estado asignación a camión',
    id_camion_asignado VARCHAR(10)    DEFAULT NULL COMMENT 'Camión asignado a este lote',
    fecha_calculo      TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_centro) REFERENCES centros(id),
    FOREIGN KEY (id_zona)   REFERENCES zonas(id),
    FOREIGN KEY (id_camion_asignado) REFERENCES camiones(id_camion) ON DELETE SET NULL,
    INDEX idx_fecha (fecha_calculo),
    INDEX idx_estado_lote (estado_lote)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 9. lotes_detalles (NEW - relación M:M entre rutas_optimas y paquetes)
$tablas['lotes_detalles'] = "CREATE TABLE IF NOT EXISTS lotes_detalles (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    id_lote             INT            NOT NULL COMMENT 'FK a rutas_optimas',
    id_paquete          INT            NOT NULL COMMENT 'FK a paquetes',
    secuencia           INT            DEFAULT 0 COMMENT 'Order in lote',
    fecha_asignacion    TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_lote) REFERENCES rutas_optimas(id) ON DELETE CASCADE,
    FOREIGN KEY (id_paquete) REFERENCES paquetes(id) ON DELETE CASCADE,
    UNIQUE KEY uk_lote_paq (id_lote, id_paquete),
    INDEX idx_lote (id_lote),
    INDEX idx_paq (id_paquete)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 12. arbol_decisiones (Historial de análisis VME genéricos)
$tablas['arbol_decisiones'] = "CREATE TABLE IF NOT EXISTS arbol_decisiones (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    pregunta            VARCHAR(255) NOT NULL,
    alt_a_nombre        VARCHAR(100) NOT NULL,
    alt_b_nombre        VARCHAR(100) NOT NULL,
    prob_alta           DECIMAL(4,2) NOT NULL,
    costo_a             DECIMAL(12,2) NOT NULL,
    costo_b             DECIMAL(12,2) NOT NULL,
    ingreso_a_alto      DECIMAL(12,2) NOT NULL,
    ingreso_a_bajo      DECIMAL(12,2) NOT NULL,
    ingreso_b_alto      DECIMAL(12,2) NOT NULL,
    ingreso_b_bajo      DECIMAL(12,2) NOT NULL,
    fecha_analisis      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// ─── Crear tablas ────────────────────────────────────────────────────────────
$errores = 0;
foreach ($tablas as $nombre => $sql) {
    if ($conn->query($sql)) {
        echo "  ✓  Tabla <b style='color:#7ee8a2;'>{$nombre}</b> creada o verificada.\n";
    } else {
        echo "  ✗  Error en <b style='color:#ff7b7b;'>{$nombre}</b>: " . $conn->error . "\n";
        $errores++;
    }
}

if ($errores > 0) {
    die("\n<b style='color:#ff4444;'>❌  Proceso abortado. Corrige los errores anteriores.</b></pre>");
}

echo "\n";

// ─── Migraciones: compatibilizar tablas pre-existentes ───────────────────────
echo "── Verificando columnas (migraciones) ──\n";

/** Devuelve true si la columna existe en la tabla. */
function col_existe(mysqli $db, string $tabla, string $col): bool {
    $r = $db->query(
        "SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$tabla}' AND COLUMN_NAME='{$col}'"
    );
    return (int)$r->fetch_assoc()['c'] > 0;
}

/** Añade columna solo si no existe (sin cláusula AFTER para máxima compatibilidad). */
function add_col(mysqli $db, string $tabla, string $col, string $def): void {
    if (!col_existe($db, $tabla, $col)) {
        try {
            $db->query("ALTER TABLE `{$tabla}` ADD COLUMN `{$col}` {$def}");
            echo "  ✓  {$tabla}.{$col} añadida.\n";
        } catch (mysqli_sql_exception $e) {
            echo "  ✗  {$tabla}.{$col}: {$e->getMessage()}\n";
        }
    } else {
        echo "  –  {$tabla}.{$col} ya existe.\n";
    }
}

/** Renombra columna si el nombre viejo existe y el nuevo no. */
function rename_col(mysqli $db, string $tabla, string $viejo, string $nuevo, string $def): void {
    if (col_existe($db, $tabla, $viejo) && !col_existe($db, $tabla, $nuevo)) {
        try {
            $db->query("ALTER TABLE `{$tabla}` CHANGE COLUMN `{$viejo}` `{$nuevo}` {$def}");
            echo "  ✓  {$tabla}.{$viejo} → {$nuevo} (renombrada).\n";
        } catch (mysqli_sql_exception $e) {
            echo "  ✗  Rename {$tabla}.{$viejo}: {$e->getMessage()}\n";
        }
    } elseif (!col_existe($db, $tabla, $viejo) && !col_existe($db, $tabla, $nuevo)) {
        // Ninguna existe → agregar la nueva directamente
        add_col($db, $tabla, $nuevo, $def);
    } else {
        echo "  –  {$tabla}.{$nuevo} ya existe (sin cambios).\n";
    }
}

/** Elimina una columna si existe. */
function drop_col(mysqli $db, string $tabla, string $col): void {
    if (col_existe($db, $tabla, $col)) {
        try {
            $db->query("ALTER TABLE `{$tabla}` DROP COLUMN `{$col}`");
            echo "  ✓  {$tabla}.{$col} eliminada.\n";
        } catch (mysqli_sql_exception $e) {
            echo "  ✗  Error al eliminar {$tabla}.{$col}: {$e->getMessage()}\n";
        }
    } else {
        echo "  –  {$tabla}.{$col} no existe (omitido).\n";
    }
}

/**
 * Busca y elimina claves foráneas e índices que referencien una columna
 * para permitir posteriormente hacer DROP COLUMN sin errores.
 */
function drop_foreign_keys_for_column(mysqli $db, string $tabla, string $col): void {
    // Encontrar constraints FK que referencian la columna
    $q = $db->query(
        "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$tabla}' AND COLUMN_NAME='{$col}' AND REFERENCED_TABLE_NAME IS NOT NULL"
    );
    if ($q) {
        while ($r = $q->fetch_assoc()) {
            $fk = $r['CONSTRAINT_NAME'];
            try {
                $db->query("ALTER TABLE `{$tabla}` DROP FOREIGN KEY `{$fk}`");
                echo "  ✓  Foreign key {$fk} on {$tabla}.{$col} dropped.\n";
            } catch (mysqli_sql_exception $e) {
                echo "  ✗  Could not drop FK {$fk}: {$e->getMessage()}\n";
            }
        }
    }

    // Eliminar índices asociados a la columna (excepto PRIMARY)
    $ix = $db->query("SHOW INDEX FROM `{$tabla}` WHERE Column_name='{$col}'");
    if ($ix) {
        while ($row = $ix->fetch_assoc()) {
            $key = $row['Key_name'];
            if ($key !== 'PRIMARY') {
                try {
                    $db->query("ALTER TABLE `{$tabla}` DROP INDEX `{$key}`");
                    echo "  ✓  Index {$key} on {$tabla}.{$col} dropped.\n";
                } catch (mysqli_sql_exception $e) {
                    echo "  ✗  Could not drop index {$key}: {$e->getMessage()}\n";
                }
            }
        }
    }
}

// ── clientes: esquema viejo tenía 'nombre' y 'correo' ────────────────────────
rename_col($conn, 'clientes', 'nombre',  'cliente', "VARCHAR(100) NOT NULL DEFAULT ''");
rename_col($conn, 'clientes', 'correo',  'email',   "VARCHAR(100) DEFAULT NULL");
add_col($conn, 'clientes', 'contacto',       "VARCHAR(100) DEFAULT NULL");
add_col($conn, 'clientes', 'telefono',       "VARCHAR(20)  DEFAULT NULL");
add_col($conn, 'clientes', 'zona',           "VARCHAR(10)  NOT NULL DEFAULT 'Z1'");
add_col($conn, 'clientes', 'fecha_registro', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// ── camiones: añadir id_centro y su FK ───────────────────────────────────────
add_col($conn, 'camiones', 'id_centro',   "INT DEFAULT NULL");
add_col($conn, 'camiones', 'centro_base', "VARCHAR(10) DEFAULT NULL");
try {
    $conn->query(
        "ALTER TABLE camiones ADD CONSTRAINT fk_camion_centro
         FOREIGN KEY (id_centro) REFERENCES centros(id) ON DELETE SET NULL"
    );
} catch (mysqli_sql_exception $e) { /* FK ya existe → ignorar */ }

// ── camiones: datos mecánicos para monitoreo en almacén ─────────────────────
add_col($conn, 'camiones', 'placa', "VARCHAR(20) DEFAULT NULL");
add_col($conn, 'camiones', 'modelo', "VARCHAR(50) DEFAULT NULL");
add_col($conn, 'camiones', 'mantenimiento_fecha', "DATE DEFAULT NULL");

// Sembrar datos aleatorios si están vacíos
$conn->query("UPDATE camiones SET placa = CONCAT('YUC-', FLOOR(RAND()*9000)+1000) WHERE placa IS NULL");
$conn->query("UPDATE camiones SET modelo = ELT(FLOOR(RAND()*3)+1, 'Kenworth T370', 'Freightliner M2', 'Isuzu FTR') WHERE modelo IS NULL");
$conn->query("UPDATE camiones SET mantenimiento_fecha = DATE_ADD(CURDATE(), INTERVAL FLOOR(RAND()*60)+5 DAY) WHERE mantenimiento_fecha IS NULL");

// ── paquetes: columnas nuevas ─────────────────────────────────────────────────
add_col($conn, 'paquetes', 'id_cliente',   "INT DEFAULT NULL");
add_col($conn, 'paquetes', 'fecha_limite', "DATE NULL");
add_col($conn, 'paquetes', 'cantidad',     "INT NOT NULL DEFAULT 1 COMMENT 'Número de paquetes en el envío'");
add_col($conn, 'paquetes', 'id_centro',    "INT DEFAULT NULL COMMENT 'Centro de distribución origen'");
try {
    $conn->query(
        "ALTER TABLE paquetes ADD CONSTRAINT fk_paquete_centro
         FOREIGN KEY (id_centro) REFERENCES centros(id) ON DELETE SET NULL"
    );
} catch (mysqli_sql_exception $e) { /* FK ya existe → ignorar */ }

// ── camiones: FK a rutas (eliminado, ahora se usa tabla `envios`) ──────────────

// ── usuarios: columna rol ────────────────────────────────────────────────────
add_col($conn, 'usuarios', 'rol', "ENUM('admin','operador') NOT NULL DEFAULT 'admin'");

// ── paquetes: limpieza y migración a esquema limpio ────────────────────────
// Añadir columnas principales si faltan
add_col($conn, 'paquetes', 'id_cliente',       "INT DEFAULT NULL");
add_col($conn, 'paquetes', 'id_centro',        "INT DEFAULT NULL");
add_col($conn, 'paquetes', 'remitente',        "VARCHAR(100) NOT NULL DEFAULT ''");
add_col($conn, 'paquetes', 'destinatario',     "VARCHAR(100) NOT NULL DEFAULT ''");
add_col($conn, 'paquetes', 'cantidad_paquetes',"INT NOT NULL DEFAULT 1");
add_col($conn, 'paquetes', 'zona',              "VARCHAR(10) NOT NULL DEFAULT 'Z1'");
add_col($conn, 'paquetes', 'rastreo',           "VARCHAR(30) NOT NULL DEFAULT ''");
add_col($conn, 'paquetes', 'servicio',          "ENUM('ESTÁNDAR','PRIORITY','CRITICAL') NOT NULL DEFAULT 'ESTÁNDAR'");
add_col($conn, 'paquetes', 'estado',            "ENUM('En Almacén','En Ruta','Entregado','Incidencia') NOT NULL DEFAULT 'En Almacén'");
add_col($conn, 'paquetes', 'fecha_limite',      "DATE NULL");
add_col($conn, 'paquetes', 'fecha_registro',    "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
add_col($conn, 'paquetes', 'despacho_id',       "INT DEFAULT NULL");

// ── rutas_optimas: columnas para control de estado de asignación ────────────
add_col($conn, 'rutas_optimas', 'estado_lote', "ENUM('Pendiente','Parcial','Completo','Cancelado') NOT NULL DEFAULT 'Pendiente'");
add_col($conn, 'rutas_optimas', 'id_camion_asignado', "VARCHAR(10) DEFAULT NULL");

// Eliminar columnas obsoletas / redundantes
drop_col($conn, 'paquetes', 'peso');
drop_col($conn, 'paquetes', 'peso_deprecated');
drop_col($conn, 'paquetes', 'cantidad');
drop_col($conn, 'paquetes', 'estado_detalle');
drop_col($conn, 'paquetes', 'posicion_ruta');
// Antes de eliminar columnas que pudieron tener FKs, intentar borrar FKs e índices
drop_foreign_keys_for_column($conn, 'paquetes', 'id_lote');
drop_col($conn, 'paquetes', 'id_lote');
drop_foreign_keys_for_column($conn, 'paquetes', 'id_camion');
drop_col($conn, 'paquetes', 'id_camion');
// Eliminar columnas de fecha que se migrarán a tabla independiente
drop_col($conn, 'paquetes', 'fecha_carga');
drop_col($conn, 'paquetes', 'fecha_entrega');
// Limpiar tabla camiones de datos transaccionales (ahora viven en `envios`)
drop_col($conn, 'camiones', 'chofer');
drop_col($conn, 'camiones', 'paquetes_a_bordo');
drop_col($conn, 'camiones', 'ruta_mapa');
// Eliminar columnas de ruta redundantes (se migraron a tabla envios)
drop_foreign_keys_for_column($conn, 'camiones', 'id_ruta');
drop_col($conn, 'camiones', 'id_ruta');
drop_col($conn, 'camiones', 'ruta_asignada');

// Asegurar FKs mínimas (id_cliente, id_centro)
try {
    $conn->query(
        "ALTER TABLE paquetes ADD CONSTRAINT fk_paquete_centro
         FOREIGN KEY (id_centro) REFERENCES centros(id) ON DELETE SET NULL"
    );
} catch (mysqli_sql_exception $e) { /* ignorar si ya existe */ }
try {
    $conn->query(
        "ALTER TABLE paquetes ADD CONSTRAINT fk_paquete_cliente
         FOREIGN KEY (id_cliente) REFERENCES clientes(id) ON DELETE SET NULL"
    );
} catch (mysqli_sql_exception $e) { /* ignorar si ya existe */ }

// Asegurar que la columna `estado` admite el nuevo valor 'Cancelado'
try {
    $col = $conn->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='paquetes' AND COLUMN_NAME='estado'");
    $row = $col ? $col->fetch_assoc() : null;
    $needs = true;
    if ($row && isset($row['COLUMN_TYPE'])) {
        $ctype = $row['COLUMN_TYPE'];
        if (strpos($ctype, "'Cancelado'") !== false) {
            $needs = false;
        }
    }
    if ($needs) {
        $conn->query("ALTER TABLE paquetes MODIFY COLUMN estado ENUM('En Almacén','En Ruta','Entregado','Incidencia','Cancelado') NOT NULL DEFAULT 'En Almacén'");
        echo "  ✓  paquete.estado modificado para aceptar 'Cancelado'.\n";
    } else {
        echo "  –  paquete.estado ya contiene 'Cancelado', omitido.\n";
    }
} catch (mysqli_sql_exception $e) {
    echo "  –  Error comprobando/modificando paquete.estado: " . $e->getMessage() . "\n";
}

// ── Limpieza de tabla camiones (Migración a tabla envios) ───────────────────
drop_col($conn, 'camiones', 'paquetes_a_bordo');
drop_col($conn, 'camiones', 'ruta_mapa');
drop_col($conn, 'camiones', 'chofer');
drop_col($conn, 'camiones', 'ultimo_update');
// Índices para camiones (se mantienen)
try {
    $conn->query("CREATE INDEX idx_camiones_estado_centro ON camiones(estado, id_centro)");
} catch (mysqli_sql_exception $e) { }

// Coordenadas geográficas para mapas (centros y zonas)
add_col($conn, 'centros', 'lat', 'DECIMAL(10,8) DEFAULT NULL');
add_col($conn, 'centros', 'lng', 'DECIMAL(11,8) DEFAULT NULL');
add_col($conn, 'zonas', 'lat', 'DECIMAL(10,8) DEFAULT NULL');
add_col($conn, 'zonas', 'lng', 'DECIMAL(11,8) DEFAULT NULL');

echo "\n";

// ─── Seed: usuario administrador ─────────────────────────────────────────────
$email_admin = "admin@logistica.com";
$stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $email_admin);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    $pass = password_hash("admin123", PASSWORD_DEFAULT);
    $ins  = $conn->prepare("INSERT INTO usuarios (email, password, nombre, rol) VALUES (?, ?, 'Administrador', 'admin')");
    $ins->bind_param("ss", $email_admin, $pass);
    $ins->execute();
    $ins->close();
    echo "  ✓  Usuario admin creado: <b>admin@logistica.com</b> / <b>admin123</b>\n";
} else {
    echo "  –  Usuario admin ya existe, omitido.\n";
}
$stmt->close();

// ─── Seed: centros de distribución ──────────────────────────────────────────
$conn->query("INSERT IGNORE INTO centros (codigo, nombre, capacidad_semanal, lat, lng) VALUES
    ('C1', 'Norte',  180, 21.040, -89.630),
    ('C2', 'Centro', 170, 20.970, -89.620),
    ('C3', 'Sur',    150, 20.930, -89.590)");
$conn->query("UPDATE centros SET lat=21.040, lng=-89.630 WHERE codigo='C1'");
$conn->query("UPDATE centros SET lat=20.970, lng=-89.620 WHERE codigo='C2'");
$conn->query("UPDATE centros SET lat=20.930, lng=-89.590 WHERE codigo='C3'");
echo "  ✓  Centros C1-Norte (180), C2-Centro (170), C3-Sur (150).\n";

// ─── Seed: zonas de entrega ──────────────────────────────────────────────────
$conn->query("INSERT IGNORE INTO zonas (nombre, demanda_semanal, lat, lng) VALUES
    ('Z1', 120, 21.052, -89.638),
    ('Z2', 90, 21.005, -89.720),
    ('Z3', 110, 20.915, -89.492),
    ('Z4', 80, 20.878, -89.528),
    ('Z5', 100, 20.856, -89.643)");
$conn->query("UPDATE zonas SET lat=21.052, lng=-89.638 WHERE nombre='Z1'");
$conn->query("UPDATE zonas SET lat=21.005, lng=-89.720 WHERE nombre='Z2'");
$conn->query("UPDATE zonas SET lat=20.915, lng=-89.492 WHERE nombre='Z3'");
$conn->query("UPDATE zonas SET lat=20.878, lng=-89.528 WHERE nombre='Z4'");
$conn->query("UPDATE zonas SET lat=20.856, lng=-89.643 WHERE nombre='Z5'");
echo "  ✓  Zonas Z1(120), Z2(90), Z3(110), Z4(80), Z5(100).\n";

// ─── Seed: matriz de distancias 3×5 (datos del PDF) ─────────────────────────
//  C1: Z1=10, Z2=15, Z3=20, Z4=18, Z5=25
//  C2: Z1=12, Z2=8,  Z3=14, Z4=16, Z5=10
//  C3: Z1=20, Z2=18, Z3=12, Z4=10, Z5=8
$conn->query("INSERT IGNORE INTO distancias (id_centro, id_zona, distancia_km)
    SELECT c.id, z.id, d.km
    FROM (
        SELECT 'C1' cc,'Z1' zz,10 km UNION ALL SELECT 'C1','Z2',15 UNION ALL
        SELECT 'C1','Z3',20        UNION ALL SELECT 'C1','Z4',18 UNION ALL SELECT 'C1','Z5',25 UNION ALL
        SELECT 'C2','Z1',12        UNION ALL SELECT 'C2','Z2', 8 UNION ALL
        SELECT 'C2','Z3',14        UNION ALL SELECT 'C2','Z4',16 UNION ALL SELECT 'C2','Z5',10 UNION ALL
        SELECT 'C3','Z1',20        UNION ALL SELECT 'C3','Z2',18 UNION ALL
        SELECT 'C3','Z3',12        UNION ALL SELECT 'C3','Z4',10 UNION ALL SELECT 'C3','Z5', 8
    ) d
    JOIN centros c ON c.codigo = d.cc
    JOIN zonas   z ON z.nombre = d.zz");
echo "  ✓  Matriz de distancias 3×5 cargada (15 registros).\n";

// ─── Seed: Árbol de decisiones inicial ──────────────────────────────────────
$conn->query("INSERT IGNORE INTO arbol_decisiones (id, pregunta, alt_a_nombre, alt_b_nombre, prob_alta, costo_a, costo_b, ingreso_a_alto, ingreso_a_bajo, ingreso_b_alto, ingreso_b_bajo) VALUES 
(1, '¿Cómo ampliar la capacidad de distribución ante un aumento de demanda?', 'Horas Extra (T1/T2)', 'Comprar Camión T7', 0.70, 12000, 45000, 42000, 16000, 68000, -12500)");
echo "  ✓  Árbol de decisiones inicial cargado.\n";

// ─── Seed: camiones T1-T6 ───────────────────────────────────────────────────
// Primero intentamos INSERT IGNORE (nuevas instalaciones)
$conn->query("INSERT IGNORE INTO camiones (id_camion, capacidad, id_centro, centro_base)
    SELECT t.id, t.cap, c.id, c.codigo
    FROM (
        SELECT 'T1' id,40 cap,'C1' cc UNION ALL SELECT 'T2',40,'C1' UNION ALL
        SELECT 'T3',50,'C2'           UNION ALL SELECT 'T4',50,'C2' UNION ALL
        SELECT 'T5',60,'C3'           UNION ALL SELECT 'T6',60,'C3'
    ) t
    JOIN centros c ON c.codigo = t.cc");

// Luego actualizamos id_centro en registros que ya existían (migraciones)
$conn->query("UPDATE camiones ca
    JOIN (
        SELECT 'T1' tc,'C1' cc UNION ALL SELECT 'T2','C1' UNION ALL
        SELECT 'T3','C2'       UNION ALL SELECT 'T4','C2' UNION ALL
        SELECT 'T5','C3'       UNION ALL SELECT 'T6','C3'
    ) t ON ca.id_camion = t.tc
    JOIN centros c ON c.codigo = t.cc
    SET ca.id_centro   = c.id,
        ca.centro_base = c.codigo
    WHERE ca.id_centro IS NULL");

echo "  ✓  Flota T1(40), T2(40), T3(50), T4(50), T5(60), T6(60).\n";

// ─── Seed: rutas (todas las combinaciones centro×zona — 15 rutas) ─────────────
// Se crean todas las posibles rutas para que el sistema pueda sugerir
// la óptima dinámicamente usando el Método de Vogel.
$conn->query("INSERT IGNORE INTO rutas (id_centro, id_zona, nombre, descripcion, distancia_km)
    SELECT c.id, z.id,
           CONCAT(c.codigo, ' → ', z.nombre, ' (', c.nombre, ' a Zona ', SUBSTRING(z.nombre,2), ')'),
           CONCAT('Ruta directa desde Centro ', c.codigo, ' (', c.nombre, ') hacia ', z.nombre),
           d.distancia_km
    FROM centros c
    JOIN zonas z ON 1=1
    JOIN distancias d ON d.id_centro = c.id AND d.id_zona = z.id");
echo "  ✓  Rutas de distribución creadas — 15 combinaciones centro×zona.\n";

// ─── Seed: Choferes ─────────────────────────────────────────────────────────
$conn->query("INSERT IGNORE INTO choferes (id, nombre, licencia, telefono) VALUES
    (1, 'Carlos Mendoza', 'LIC-YUC-1001', '9991234567'),
    (2, 'Roberto Balam',  'LIC-YUC-1002', '9997654321'),
    (3, 'Luis Aguilar',   'LIC-YUC-1003', '9991112233')");
echo "  ✓  Catálogo de Choferes creado (3 registros).\n";

// ─── Seed: Envío de prueba (Simulando que T1 está en ruta) ──────────────────
// Asumiendo que existe el camión T1, el chofer 1, la ruta 1 y el lote 1
$tracking = 'ENV-' . date('Ymd') . '-001';
$conn->query("INSERT IGNORE INTO envios 
    (codigo_tracking, id_camion, id_chofer, id_ruta, id_lote, estado, fecha_salida) 
    VALUES 
    ('{$tracking}', 'T1', 1, 1, 1, 'En Tránsito', NOW())");
echo "  ✓  Tabla de envíos inicializada con viaje de prueba.\n";

echo "\n";
echo "╔══════════════════════════════════════════════════════╗\n";
echo "║   ✓  Instalación completada exitosamente.             ║\n";
echo "║   →  <a href='/index.html' style='color:#7ee8a2;'>Ir al Login</a>                                   ║\n";
echo "╚══════════════════════════════════════════════════════╝\n";
echo "</pre>";
