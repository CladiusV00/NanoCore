# NanoCore Advanced Guide

**Versión**: 1.0 Prototipo
**Enfoque**: explicar la arquitectura real que existe hoy en este repositorio

---

## 1. Flujo de una petición HTTP

Cuando accedes a la app, el flujo actual es este:

1. [Public/index.php](Public/index.php) carga [autoload.php](autoload.php), [Config/app.php](Config/app.php) y [Routes/web.php](Routes/web.php).
2. El router [Lib/Route.php](Lib/Route.php) inspecciona la URL y el método HTTP.
3. Si la ruta tiene middlewares, [Lib/MiddlewareManager.php](Lib/MiddlewareManager.php) los procesa.
4. El controlador indicado se instancia y ejecuta su método.
5. El controlador puede devolver una vista con `view()` o un valor que el router pueda responder.

```text
Navegador → Public/index.php → Routes/web.php → Route::dispatch() → Controller/Closure → Vista o respuesta
```

## 2. Router y grupos de rutas

El router actual soporta:

- `Route::get()`
- `Route::post()`
- Grupos con middlewares heredados
- Parámetros dinámicos con `:id`

Ejemplo real del proyecto:

```php
Route::group(['middleware' => 'auth'], function () {
    Route::get('users', [DashboardController::class, 'index']);
});
```

## 3. Controladores y contenedor de dependencias

Los controladores heredan de [App/Http/Controllers/Controller.php](App/Http/Controllers/Controller.php). El contenedor [App/Core/Container.php](App/Core/Container.php) y [App/Provider/AppServiceProvider.php](App/Provider/AppServiceProvider.php) permiten resolver servicios y dependencias sin crear instancias manuales.

### Ejemplo

```php
$this->bind(IHome::class, HomeService::class);
```

Esto permite inyectar dependencias en controladores o servicios cuando la app las necesita.

## 4. Modelos y acceso a base de datos

El modelo base [App/Http/Models/Model.php](App/Http/Models/Model.php) ofrece métodos como:

- `all()`
- `find($id)`
- `where(...)`
- `create([...])`
- `update($id, [...])`
- `delete($id)`
- `paginate($cant)`

La conexión real se gestiona con [App/Core/MySQLConnection.php](App/Core/MySQLConnection.php) mediante `mysqli`.

### Nota importante

El modelo [App/Http/Models/User.php](App/Http/Models/User.php) usa `usuarios` como tabla por defecto; si tu base usa otro nombre, debes ajustarlo ahí.

## 5. Middlewares

El gestor [Lib/MiddlewareManager.php](Lib/MiddlewareManager.php) registra aliases como `auth`, `admin` y `csrf` y los enlaza a clases concretas en [App/Http/Middlewares](App/Http/Middlewares).

Ejemplo en rutas:

```php
Route::get('dashboard', [DashboardController::class, 'index'], ['auth', 'admin']);
```

## 6. Vistas y TagC

Los controladores pueden renderizar vistas desde [Resources/Views](Resources/Views) usando `view()`.

El motor TagC se usa para vistas `.tag.php` y se inicializa desde [App/Http/Controllers/Controller.php](App/Http/Controllers/Controller.php).

### Sintaxis actual de TagC

```php
@extends('layouts.app')

@section('title')
Inicio
@endsection

@section('content')
<h1>{{ $name }}</h1>
@if ($items)
    <ul>
        @foreach ($items as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
@endif
@endsection
```

### Configuración actual

En [Config/app.php](Config/app.php) se configuran:

- `TAGC_ENABLED`
- `TAGC_VIEWS_PATH`
- `TAGC_CACHE_PATH`
- `TAGC_CACHE_ENABLED`
- `TAGC_CACHE_LIMIT`
- `TAGC_CACHE_MAX_SIZE_MB`

## 7. CLI `corex`

El CLI real está en [corex/bin/corex](corex/bin/corex) y está registrado en [corex/config/console.php](corex/config/console.php).

### Comandos operativos

- `make:controller`
- `make:model`
- `make:middleware`
- `make:view`
- `make:migration`
- `migrate`
- `migrate:rollback`
- `migrate:status`
- `migrate:fresh`
- `cache:clear`
- `cache:list`

### Ejemplo

```bash
php corex/bin/corex list
php corex/bin/corex migrate
```

## 8. Migraciones

El sistema de migraciones está implementado en [Lib/Database](Lib/Database) y soporta:

- crear tablas
- agregar columnas básicas
- tipos `uuid` y `ulid`
- índices y claves foráneas
- rollback con `down()`

### Ejemplo real

```php
$this->create('users', function ($table) {
    $table->id();
    $table->uuid('public_id')->unique();
    $table->string('name');
    $table->timestamps();
});
```

## 9. Limitaciones del prototipo

Este repositorio sigue siendo un prototipo educativo. Algunas limitaciones actuales son:

- no usa Composer ni un framework completo
- el enrutamiento depende del front controller actual
- la capa de modelos es simple y manual
- TagC es funcional, pero aún bastante minimalista

La documentación de este proyecto intenta reflejar el estado real del código y no una versión idealizada.