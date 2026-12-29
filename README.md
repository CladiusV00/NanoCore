# NanoCore

NanoCore es un micro-framework PHP independiente, orientado al aprendizaje y a la construcción manual de aplicaciones. Este repositorio contiene el framework y documentación general; no incluye una aplicación de negocio, rutas de ejemplo ni esquema de base de datos.

## Componentes principales

- Router con grupos, parámetros y middleware configurable.
- Contenedor de dependencias.
- Base genérica para controladores, modelos y solicitudes.
- Acceso MySQL y migraciones con schema builder.
- CLI `corex`.
- Motor de plantillas TagC y componentes anónimos.
- Utilidades de almacenamiento, sesiones, CSRF y manejo de excepciones.

## Requisitos

- PHP 8.0 o superior.
- Extensión `mysqli` para migraciones y acceso a MySQL/MariaDB.
- Servidor web o servidor de desarrollo de PHP.

## Inicio rápido

Configura la conexión mediante variables de entorno (no guardes credenciales en el repositorio):

```bash
export DB_HOST=127.0.0.1
export DB_USER=usuario_local
export DB_PASS='contraseña_local'
export DB_NAME=base_de_datos
```

La configuración está en [Config/database.php](Config/database.php). La plantilla no contiene rutas de aplicación; agrega una ruta a [Routes/web.php](Routes/web.php) antes de `Route::dispatch()`.

Inicia el servidor:

```bash
php -S localhost:8000 -t Public
```

## Estructura

```text
App/            # Primitivas y puntos de extensión para aplicaciones
Lib/            # Implementación del framework
Config/         # Configuración genérica
Public/         # Front controller y recursos base de NanoCore
Resources/      # Directorios vacíos para vistas y componentes propios
Routes/         # Bootstrap de rutas, sin rutas de negocio
corex/          # CLI y comandos del framework
database/       # Destinos vacíos para migraciones y seeders de cada aplicación
Storage/        # Directorios de runtime; los datos generados se ignoran en Git
```

## CLI

Consulta los comandos disponibles con:

```bash
php corex/bin/corex list
```

El CLI incluye generadores, migraciones, seeders y gestión de caché. Revisa [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md) y [MIGRATIONS_GUIDE.md](MIGRATIONS_GUIDE.md) antes de ejecutar comandos que modifiquen una base de datos.

## Documentación

- [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md)
- [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md)
- [NanoCore-Index-Master.md](NanoCore-Index-Master.md)
- [TAGC_COMPONENTS_GUIDE.md](TAGC_COMPONENTS_GUIDE.md)
- [MIGRATIONS_GUIDE.md](MIGRATIONS_GUIDE.md)
- [SEEDERS_GUIDE.md](SEEDERS_GUIDE.md)
- [STORAGE_GUIDE.md](STORAGE_GUIDE.md)
