# NanoCore Advanced Guide

Esta guía describe las piezas del framework sin depender de una aplicación de negocio.

## Flujo HTTP

1. [Public/index.php](Public/index.php) carga el autoloader, el manejo de excepciones y la configuración.
2. [Routes/web.php](Routes/web.php) conecta el contenedor y el gestor de middleware con el router.
3. El router [Lib/Route.php](Lib/Route.php) despacha la ruta registrada por la aplicación.
4. Los handlers pueden ser closures o métodos de controladores; las respuestas se envían mediante el router.

## Rutas y middleware

El router soporta `GET`, `POST`, grupos y parámetros dinámicos. Registra rutas en `Routes/web.php` antes de la llamada a `Route::dispatch()`.

Los aliases de middleware se registran explícitamente en [Lib/MiddlewareManager.php](Lib/MiddlewareManager.php). Cada clase debe implementar `App\Http\Interfaces\IMiddleware`; si se proporciona el contenedor, este resuelve sus dependencias.

## Contenedor y clases base

[App/Core/Container.php](App/Core/Container.php) ofrece bindings, singletons y resolución de dependencias por constructor. Las clases base de controlador, solicitud y modelo son puntos de extensión; una aplicación define sus propias clases concretas.

## Persistencia y migraciones

[Lib/Database](Lib/Database) contiene la conexión, el runner de migraciones y el schema builder. El repositorio no trae un esquema de negocio: cada aplicación agrega sus migraciones en `database/migrations`.

Antes de conectar una base de datos, configura las variables `DB_HOST`, `DB_USER`, `DB_PASS` y `DB_NAME`. Los comandos `migrate:fresh` y rollback pueden eliminar o modificar tablas; úsalos solo en un entorno controlado.

## Vistas y TagC

Los controladores pueden renderizar vistas desde `Resources/Views` mediante la clase base `App\Http\Controllers\Controller`. TagC compila archivos `.tag.php`, permite directivas y componentes anónimos, y guarda su caché en `Storage/Cache/Views`.

Consulta [TAGC_COMPONENTS_GUIDE.md](TAGC_COMPONENTS_GUIDE.md) para la sintaxis y [STORAGE_GUIDE.md](STORAGE_GUIDE.md) para la gestión de archivos.

## CLI `corex`

El punto de entrada está en [corex/bin/corex](corex/bin/corex); la configuración de comandos está en [corex/config/console.php](corex/config/console.php). Ejecuta `php corex/bin/corex list` para ver los comandos disponibles.

## Alcance

NanoCore proporciona primitivas reutilizables, no autenticación, autorización ni modelos de dominio predefinidos. Esas decisiones pertenecen a cada aplicación construida con el framework.
