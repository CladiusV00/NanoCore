# NanoCore Index Master

**Versión**: 1.0 Prototipo
**Estado**: Documentación alineada con el estado actual del sistema

---

## Estructura de la documentación

```text
NanoCore/
├── README.md
├── NanoCore-Quick-Start.md
├── NanoCore-Advanced-Guide.md
└── NanoCore-Index-Master.md
```

## ¿Por dónde empezar?

### Si eres nuevo en el proyecto
1. Lee [README.md](README.md) para entender el alcance real del framework.
2. Sigue [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md) para levantar la app.
3. Profundiza con [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md) para ver router, controladores, modelos, TagC y CLI.

### Si ya conoces el código
- Revisa [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md) para ver el flujo completo de una petición.
- Usa [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md) como referencia rápida.
- Mantén [README.md](README.md) como resumen general del proyecto.

## Guía rápida por tema

| Tema | Documento | Qué encontrarás |
|---|---|---|
| Resumen general | [README.md](README.md) | Propósito del proyecto, estructura y características principales |
| Inicio rápido | [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md) | Instalación, ejecución y primeros pasos |
| Arquitectura y extensiones | [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md) | Router, controladores, middlewares, modelos, migraciones, corex y TagC |

## Puntos clave del repositorio

- Punto de entrada web: [Public/index.php](Public/index.php)
- Router: [Lib/Route.php](Lib/Route.php)
- Middlewares: [Lib/MiddlewareManager.php](Lib/MiddlewareManager.php)
- Contenedor: [App/Core/Container.php](App/Core/Container.php)
- Modelos: [App/Http/Models/Model.php](App/Http/Models/Model.php)
- Vistas y TagC: [Resources/Views](Resources/Views)
- CLI: [corex/bin/corex](corex/bin/corex)
- Migraciones: [Lib/Database](Lib/Database)

## Recomendaciones de lectura

- Crear una ruta nueva en [Routes/web.php](Routes/web.php)
- Renderizar una vista desde un controlador en [App/Http/Controllers](App/Http/Controllers)
- Ejecutar migraciones desde [corex/bin/corex](corex/bin/corex)
- Probar un ejemplo con TagC en [Resources/Views](Resources/Views)

Esta documentación está pensada para reflejar el estado real del proyecto y no una versión idealizada.