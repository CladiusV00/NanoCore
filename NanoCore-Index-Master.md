# NanoCore Index

## Por dónde empezar

1. [README.md](README.md): alcance, estructura y requisitos.
2. [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md): configuración y primera ruta.
3. [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md): arquitectura del framework.

## Guías por tema

| Tema | Documento |
|---|---|
| Plantillas y componentes | [TAGC_COMPONENTS_GUIDE.md](TAGC_COMPONENTS_GUIDE.md) |
| Migraciones | [MIGRATIONS_GUIDE.md](MIGRATIONS_GUIDE.md) |
| Seeders | [SEEDERS_GUIDE.md](SEEDERS_GUIDE.md) |
| Almacenamiento | [STORAGE_GUIDE.md](STORAGE_GUIDE.md) |

## Código principal

- Entrada web: [Public/index.php](Public/index.php)
- Router: [Lib/Route.php](Lib/Route.php)
- Middleware: [Lib/MiddlewareManager.php](Lib/MiddlewareManager.php)
- Contenedor: [App/Core/Container.php](App/Core/Container.php)
- CLI: [corex/bin/corex](corex/bin/corex)
- Persistencia: [Lib/Database](Lib/Database)

El repositorio está preparado como framework limpio: las rutas, controladores concretos, modelos de dominio, vistas y migraciones se agregan desde cada aplicación.
