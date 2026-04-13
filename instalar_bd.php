<?php
/**
 * instalar_bd.php — Script de instalación / reinicio de base de datos.
 * Acceder UNA SOLA VEZ después del primer despliegue.
 * Crea todas las tablas y carga los datos estáticos del proyecto.
 */
require_once 'includes/conexion.php';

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

// 2. centros (tabla maestra de centros de distribución)
$tablas['centros'] = "CREATE TABLE IF NOT EXISTS centros (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    codigo              VARCHAR(10) NOT NULL UNIQUE COMMENT 'Ej: C1, C2, C3',
    nombre              VARCHAR(80)  NOT NULL COMMENT 'Ej: Norte, Centro, Sur',
    capacidad_semanal   INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 3. zonas (tabla maestra de zonas de entrega)
$tablas['zonas'] = "CREATE TABLE IF NOT EXISTS zonas (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(10)  NOT NULL UNIQUE COMMENT 'Ej: Z1…Z5',
    demanda_semanal  INT          NOT NULL DEFAULT 0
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
    id_ruta       INT         DEFAULT NULL,
    centro_base   VARCHAR(10) COMMENT 'Código legible: C1, C2, C3',
    estado        ENUM('En Espera','En Ruta','Mantenimiento') NOT NULL DEFAULT 'En Espera',
    ruta_asignada VARCHAR(100) DEFAULT 'Sin Asignar',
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
    peso             DECIMAL(8,2) NOT NULL DEFAULT 0,
    cantidad         INT          NOT NULL DEFAULT 1 COMMENT 'Número de paquetes en el envío',
    zona             VARCHAR(10)  NOT NULL DEFAULT 'Z1',
    rastreo          VARCHAR(30)  NOT NULL UNIQUE,
    servicio         ENUM('ESTÁNDAR','PRIORITY','CRITICAL') NOT NULL DEFAULT 'ESTÁNDAR',
    estado           ENUM('En Almacén','En Ruta','Entregado','Incidencia') NOT NULL DEFAULT 'En Almacén',
    fecha_limite     DATE         NULL COMMENT 'Fecha máxima de entrega',
    fecha_registro   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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
    fecha_calculo      TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_centro) REFERENCES centros(id),
    FOREIGN KEY (id_zona)   REFERENCES zonas(id),
    INDEX idx_fecha (fecha_calculo)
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

// ── camiones: FK a rutas ──────────────────────────────────────────────────────
add_col($conn, 'camiones', 'id_ruta', "INT DEFAULT NULL");
try {
    $conn->query(
        "ALTER TABLE camiones ADD CONSTRAINT fk_camion_ruta
         FOREIGN KEY (id_ruta) REFERENCES rutas(id) ON DELETE SET NULL"
    );
} catch (mysqli_sql_exception $e) { /* FK ya existe → ignorar */ }

// ── usuarios: columna rol ────────────────────────────────────────────────────
add_col($conn, 'usuarios', 'rol', "ENUM('admin','operador') NOT NULL DEFAULT 'admin'");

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
$conn->query("INSERT IGNORE INTO centros (codigo, nombre, capacidad_semanal) VALUES
    ('C1', 'Norte',  180),
    ('C2', 'Centro', 170),
    ('C3', 'Sur',    150)");
echo "  ✓  Centros C1-Norte (180), C2-Centro (170), C3-Sur (150).\n";

// ─── Seed: zonas de entrega ──────────────────────────────────────────────────
$conn->query("INSERT IGNORE INTO zonas (nombre, demanda_semanal) VALUES
    ('Z1', 120), ('Z2', 90), ('Z3', 110), ('Z4', 80), ('Z5', 100)");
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

echo "\n";
echo "╔══════════════════════════════════════════════════════╗\n";
echo "║   ✓  Instalación completada exitosamente.             ║\n";
echo "║   →  <a href='/index.html' style='color:#7ee8a2;'>Ir al Login</a>                                   ║\n";
echo "╚══════════════════════════════════════════════════════╝\n";
echo "</pre>";
