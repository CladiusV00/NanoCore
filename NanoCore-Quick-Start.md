# NanoCore Quick Start

Esta guía inicia una instalación limpia de NanoCore. El repositorio no incluye rutas, controladores, modelos de dominio ni migraciones de una aplicación concreta.

## Requisitos

- PHP 8.0 o superior.
- `mysqli` y MySQL/MariaDB si vas a usar la base de datos.

## Configurar la conexión

Define las variables necesarias en el entorno local:

```bash
export DB_HOST=127.0.0.1
export DB_USER=usuario_local
export DB_PASS='contraseña_local'
export DB_NAME=base_de_datos
```

NanoCore las lee desde [Config/database.php](Config/database.php). No guardes credenciales reales en ese archivo ni las subas al repositorio.

## Añadir una ruta

[Routes/web.php](Routes/web.php) inicializa el router y despacha la solicitud. Registra tus rutas antes de `Route::dispatch()`:

```php
Route::get('/', function () {
    return 'NanoCore está listo';
});
```

## Ejecutar el servidor

Desde la raíz del proyecto:

```bash
php -S localhost:8000 -t Public
```

Abre `http://localhost:8000/`. Una instalación limpia devuelve 404 hasta que registres una ruta.

## Usar `corex`

```bash
php corex/bin/corex list
php corex/bin/corex make:migration create_products_table
php corex/bin/corex migrate:status
php corex/bin/corex make:view products.index
```

Los comandos de migración requieren una base de datos configurada y pueden cambiar su esquema. Lee primero la [guía de migraciones](MIGRATIONS_GUIDE.md).

## TagC

Las vistas TagC usan la extensión `.tag.php` dentro de `Resources/Views`. Crea tus vistas y componentes para cada aplicación; consulta la [guía de TagC](TAGC_COMPONENTS_GUIDE.md).

Para los primeros pasos conceptuales y una visión general de la arquitectura, continúa con [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md).
