# ECORUTAS - Panel Administrativo Web (`ecorutas-grs`)

Sistema web administrativo para la gestión operativa de residuos sólidos urbanos (Laravel, PostgreSQL + PostGIS y Docker).

## Requisitos previos

- **Git** instalado.
- **Docker Desktop** (Windows o macOS) o **Docker Engine + Docker Compose Plugin** (Linux), en ejecución antes de iniciar.

## Instalación y despliegue con Docker

### Paso 1: Clonar el Repositorio

Abre tu terminal y clona el proyecto:

```bash
git clone https://github.com/FernandoJoseGuerreroVeliz/ecorutas-grs.git
cd ecorutas-grs
```

### Paso 2: Ejecución Automatizada (Un solo comando)

Si estás en **macOS o Linux**, ejecuta el script automático incluido:

```bash
./iniciar-docker.sh
```

> Si el archivo no cuenta con permisos de ejecución, ejecuta primero `chmod +x iniciar-docker.sh`.

Si estás en **Windows** o prefieres ejecutar los comandos manualmente, ejecuta en orden:

```bash
# 1. Construir y levantar los contenedores en segundo plano
docker compose up -d --build

# 2. Ejecutar las migraciones de la base de datos (crea tablas y activa PostGIS)
docker compose exec app php artisan migrate --force

# 3. Cargar datos maestros y usuario administrador inicial
docker compose exec app php artisan db:seed --force

# 4. Cargar catálogo de Ubigeo de todo el Perú (distritos y provincias)
docker compose exec app php artisan db:seed --class=UbigeoSeeder --force
```

### Paso 3: Acceder al Sistema

Abre tu navegador en:

```text
http://localhost:8000
```

- **Usuario:** `test@example.com`
- **Contraseña:** `password`

## Comandos útiles para el día a día

| Acción | Comando |
| :--- | :--- |
| Iniciar contenedores | `docker compose up -d` |
| Detener contenedores (conservando datos) | `docker compose down` |
| Ver estado de los contenedores | `docker compose ps` |
| Ver logs en tiempo real | `docker compose logs -f` |
| Ejecutar un comando Artisan | `docker compose exec app php artisan <comando>` |
| Entrar a la consola de PostgreSQL | `docker compose exec db psql -U postgres -d ecorutas_db` |

> Evita usar `docker compose down -v` si deseas conservar la base de datos y los archivos almacenados.

## Conexión a la base de datos desde clientes externos (DBeaver / pgAdmin)

- **Host:** `127.0.0.1`
- **Puerto:** `5432`
- **Base de datos:** `ecorutas_db`
- **Usuario:** `postgres`
- **Contraseña:** `postgres`

## Notas técnicas

- En el primer arranque, el contenedor crea `.env` desde `.env.example` si no existe, pero las variables principales (`DB_*`, `APP_URL`, `GOOGLE_MAPS_API_KEY`, `GOOGLE_MAPS_MAP_ID`) se inyectan directamente desde `docker-compose.yml`.
- Las variables principales incluidas (`DB_*`, `APP_URL`, `GOOGLE_MAPS_API_KEY`, `GOOGLE_MAPS_MAP_ID`, entre otras) son únicamente de referencia; en caso de presentar problemas con la visualización de los mapas o la conexión a la base de datos, se deben revisar y reemplazar por las credenciales y claves activas correspondientes.
- **Advertencia de seguridad:** Las credenciales, claves de aplicación y llaves de API deben mantenerse en secreto y no exponerse directamente en `docker-compose.yml` ni en repositorios públicos. La configuración actual con variables embebidas en Docker Compose se preparó únicamente con fines de instalación rápida y demostración para el curso de Tópicos; para un entorno real o de producción, el flujo debe adaptarse para gestionar los secretos mediante un archivo `.env` privado (ignorado en Git) o un gestor de secretos.
- `FIREBASE_SERVER_KEY` es opcional; si no se configura, las notificaciones push se registran en los logs sin interrumpir el sistema.
- Si ejecutaste `npm run dev` de forma local antes de construir la imagen Docker, elimina el archivo `public/hot` antes de correr `docker compose up -d --build` para que los estilos compilados carguen correctamente.
