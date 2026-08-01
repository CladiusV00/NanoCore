# NanoCore Standalone

**Versión**: 1.0 Prototipo
**Lenguaje**: PHP 8.0+
**Última actualización**: 1 Julio 2026
**Estado**: Documentación alineada con el funcionamiento actual del proyecto

---

## ¿Qué es NanoCore?

NanoCore es un micro-framework PHP standalone con un enfoque manual y educativo. El proyecto actual incluye:

- Enrutado simple con grupos, middlewares y parámetros dinámicos
- Controladores con renderizado de vistas
- Contenedor de dependencias básico
- Modelos con acceso a MySQL
- Sistema de migraciones con schema builder
- CLI propio llamado `corex`
- Motor de plantillas TagC para vistas `.tag.php`

## Estructura actual del proyecto

```text
App/            # Lógica de aplicación (controladores, modelos, provider)
Lib/            # Núcleo del framework (router, middlewares, TagC, database)
Public/         # Punto de entrada web
Resources/      # Vistas, componentes y layouts
Routes/         # Definición de rutas
Config/         # Configuración de la app y de la base de datos
corex/          # CLI propio del framework
Storage/        # Caché de vistas y artefactos del sistema
```

## Requisitos

- PHP 8.0 o superior
- Extensión `mysqli` habilitada
- MySQL/MariaDB accesible
- Servidor web o ejecución local con `php -S`

## Inicio rápido

1. Ajusta tus credenciales en [Config/database.php](Config/database.php).
2. Crea la base de datos si aún no existe.
3. Inicia la app con:

```bash
php -S localhost:8000 -t Public
```

4. Abre la URL:

```text
http://localhost:8000/
```

### Ruta principal actual

- `/` → [App/Http/Controllers/WellcomeController.php](App/Http/Controllers/WellcomeController.php)
- `/dashboard` → [App/Http/Controllers/DashboardController.php](App/Http/Controllers/DashboardController.php)
- `/test` → [App/Http/Controllers/HomeController.php](App/Http/Controllers/HomeController.php)

## Migraciones y base de datos

El sistema de migraciones está operativo y usa las clases de [Lib/Database](Lib/Database):

- [Lib/Database/Connection.php](Lib/Database/Connection.php)
- [Lib/Database/Migration.php](Lib/Database/Migration.php)
- [Lib/Database/MigrationRunner.php](Lib/Database/MigrationRunner.php)
- [Lib/Database/MigrationCreator.php](Lib/Database/MigrationCreator.php)
- [Lib/Database/Schema/Blueprint.php](Lib/Database/Schema/Blueprint.php)

### Ejemplo de migración

```php
final class CreateUsersTable extends Migration
{
    public function up(): void
    {
        $this->create('users', function ($table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $this->dropIfExists('users');
    }
}
```

## CLI `corex`

El CLI está disponible en [corex/bin/corex](corex/bin/corex) y permite generar y ejecutar tareas del framework.

### Comandos disponibles

```bash
php corex/bin/corex list
php corex/bin/corex make:migration crear_usuarios
php corex/bin/corex migrate
php corex/bin/corex migrate:rollback
php corex/bin/corex migrate:status
php corex/bin/corex migrate:fresh
php corex/bin/corex make:view home
php corex/bin/corex cache:clear
php corex/bin/corex cache:list
```

## TagC

El motor de plantillas TagC se usa para renderizar vistas `.tag.php` desde [Resources/Views](Resources/Views).

### Sintaxis básica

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

## Documentación disponible

- [NanoCore-Quick-Start.md](NanoCore-Quick-Start.md)
- [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md)
- [NanoCore-Index-Master.md](NanoCore-Index-Master.md)
