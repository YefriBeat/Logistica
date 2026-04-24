# LOGÍSTICA SURESTE — Instrucciones para ejecutar el proyecto

Este repositorio contiene una aplicación PHP procedural (MySQLi) para gestionar operaciones logísticas: planificación de rutas, asignación de flota, monitoreo y reportes.

Este README cubre los pasos necesarios para levantar la aplicación en desarrollo y producción ligera, con comandos y notas específicas para entornos Windows (PowerShell), Linux/macOS y Docker.

---

## Resumen rápido (recomendado: Docker)

1. Construir y levantar los contenedores:

   ```powershell
   docker-compose up -d --build
   ```

2. Ejecutar el instalador de base de datos (una sola vez):

   - Desde el navegador: abrir `http://localhost/instalar_bd.php`
   - O desde la CLI en el contenedor web:

   ```bash
   docker-compose exec web php /var/www/html/instalar_bd.php
   ```

3. Acceder a la aplicación en: `http://localhost/` (o `http://localhost/index.html`) y a phpMyAdmin en `http://localhost:8080`.

---

## Requisitos previos

- Docker & Docker Compose (recomendado)
- Alternativa local: PHP 8.x (CLI/Apache), MySQL 8.x
- Navegador moderno

Si usas Windows y no tienes Docker, instala Docker Desktop o usa WSL2.

---

## Detalles de Docker (servicios importantes)

El `docker-compose.yml` incluido define:

- `web`: imagen construida desde `Dockerfile` (PHP 8.2 + Apache). Expone el puerto `80`.
- `db`: contenedor MySQL 8.0. Variables por defecto definidas en `docker-compose.yml`:
  - `MYSQL_ROOT_PASSWORD=root_password_super_segura`
  - `MYSQL_DATABASE=logistica`
  - `MYSQL_USER=logistica_user`
  - `MYSQL_PASSWORD=logistica_pass`
- `phpmyadmin`: interfaz en el puerto `8080`.

Notas rápidas:
- El servicio `web` monta el directorio actual (`./`) en `/var/www/html/` dentro del contenedor, por lo que los cambios en el host se reflejan inmediatamente.
- Si cambias las credenciales, actualiza `includes/conexion.php` para que coincidan.

---

## Pasos detallados

### 1) Levantar con Docker (recomendado)

Desde la raíz del proyecto:

```powershell
# Windows PowerShell
docker-compose up -d --build
```

Esperar a que MySQL esté listo (puede tardar algunos segundos). Ver logs si es necesario:

```bash
docker-compose logs -f db
```

### 2) Ejecutar el instalador de base de datos

El script `instalar_bd.php` crea tablas, aplica migraciones y siembra datos mínimos.

- Opción (navegador): abrir `http://localhost/instalar_bd.php` y revisar la salida.
- Opción (CLI dentro del contenedor):

```bash
docker-compose exec web php /var/www/html/instalar_bd.php
```

Después de ejecutar, revisa que no aparezcan errores. El script es idempotente y realiza comprobaciones antes de añadir/renombrar columnas.

**Importante:** Por seguridad, considera eliminar o proteger `instalar_bd.php` después de su uso en entornos públicos.

### 3) Acceder a la aplicación

- App: `http://localhost/` (o `http://localhost/index.html`)
- Login (si aplica): `http://localhost/login.html`
- phpMyAdmin: `http://localhost:8080` (usa `root` o `logistica_user` según prefieras)

### 4) Parar / Reiniciar / Resetear DB

- Parar servicios:

```bash
docker-compose down
```

- Parar y eliminar volumen de datos (reset completo de la base):

```bash
docker-compose down -v
```

- Volver a levantar (reconstruir si hiciste cambios en Dockerfile):

```bash
docker-compose up -d --build
```

---

## Ejecutar SIN Docker (local)

Si prefieres ejecutar localmente sin Docker:

1. Instala PHP 8.x y MySQL 8.x (o usa XAMPP/WAMP).
2. Crea la base de datos y usuario (ajusta host/credenciales si cambias):

```sql
CREATE DATABASE logistica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'logistica_user'@'%' IDENTIFIED BY 'logistica_pass';
GRANT ALL PRIVILEGES ON logistica.* TO 'logistica_user'@'%';
FLUSH PRIVILEGES;
```

3. Edita `includes/conexion.php` y ajusta `$servername`, `$username`, `$password` si es necesario (por ejemplo `127.0.0.1` en lugar de `db`).

4. Inicia un servidor PHP rápido (útil para desarrollo):

```bash
php -S 0.0.0.0:8000 -t .
```

Luego visita `http://localhost:8000/`.

Nota: algunas páginas asumen un servidor Apache+PHP con `DocumentRoot` en la raíz; el servidor embebido funciona para desarrollo, pero si encuentras problemas con rutas relativas, prueba con un entorno Apache (XAMPP/WAMP).

---

## Configuración de base de datos (archivo)

- Archivo principal de conexión: `includes/conexion.php`.
- Valores por defecto (coinciden con docker-compose):
  - Host: `db`
  - Usuario: `logistica_user`
  - Contraseña: `logistica_pass`
  - Base: `logistica`

Cambia estos valores si ejecutas la BD fuera de Docker.

---

## Estructura principal del proyecto

- `pages/` — Páginas principales (ej. `ruta_critica.php`, `dashboard.php`).
- `views/` — Vistas/fragmentos reutilizables.
- `includes/` — Cabeceras, sidebar, conexión (usar con `require_once`).
- `actions/` — Endpoints que realizan acciones server-side.
- `api/` — Endpoints que devuelven JSON (integraciones y consultas).
- `assets/` — JS, CSS, imágenes.
- `instalar_bd.php` — Script de creación/migración de BD.
- `Dockerfile`, `docker-compose.yml` — Contenedores y stack de la app.

---

## Comandos útiles

```bash
# Levantar servicios
docker-compose up -d --build

# Ver logs (seguir)
docker-compose logs -f web

docker-compose logs -f db

# Ejecutar instalador desde el contenedor
docker-compose exec web php /var/www/html/instalar_bd.php

# Parar y eliminar contenedores
docker-compose down

docker-compose down -v  # eliminar volumen de datos

# Ejecutar servidor PHP local (sin Docker)
php -S 0.0.0.0:8000 -t .

# Git: agregar y commitear cambios
git add README.md
git commit -m "Add README with run instructions"
git push origin <tu-rama>
```

---

## Consejos de seguridad / producción

- Cambia `MYSQL_ROOT_PASSWORD` y credenciales por defecto antes de exponer en producción.
- No dejes `instalar_bd.php` accesible públicamente después de la instalación.
- Revisa permisos y acceso a `includes/conexion.php`.

---

## Problemas comunes y soluciones rápidas

- Error de conexión a BD: comprobar `includes/conexion.php`, y que el servicio `db` en Docker esté levantado (`docker-compose ps`).
- Tablas faltantes: ejecutar `instalar_bd.php` y verificar la salida.
- Permisos de archivos dentro del contenedor: el `Dockerfile` ya ajusta propietario, pero si ves errores revisa la configuración del volumen en Docker Desktop.

---

Si quieres, puedo:

- Añadir un script `Makefile` o `scripts/` con atajos (`up`, `down`, `install-db`).
- Commits automáticos del `README.md` y push a la rama actual.

Indica si quieres que haga el commit por ti.
