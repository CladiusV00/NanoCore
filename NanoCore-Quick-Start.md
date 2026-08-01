# NanoCore Quick Start

**Versión**: 1.0 Prototipo
**Objetivo**: poner en marcha el proyecto con el flujo actual de NanoCore

---

## 1. Requisitos previos

Asegúrate de tener instalado:

- PHP 8.0+
- MySQL/MariaDB
- Extensión `mysqli`
- XAMPP/LAMPP o un servidor local compatible

> En Linux con XAMPP, el binario de PHP suele estar en `/opt/lampp/bin/php`.

## 2. Configuración mínima

Edita [Config/database.php](Config/database.php) con tus credenciales locales:

```php
<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'DBusuarios');
```

Y crea la base de datos correspondiente antes de ejecutar las migraciones.

## 3. Ejecutar la app

Desde la raíz del proyecto:

```bash
php -S localhost:8000 -t Public
```

Abre:

```text
http://localhost:8000/
```

## 4. Ver las rutas disponibles

El archivo [Routes/web.php](Routes/web.php) define las rutas actuales:

```php
Route::get('/', [WellcomeController::class, 'index']);
Route::get('dashboard', [DashboardController::class, 'index'], ['auth', 'admin']);
Route::get('test', [HomeController::class, 'index']);
```

## 5. Usar el CLI `corex`

El punto de entrada del CLI es [corex/bin/corex](corex/bin/corex).

### Comandos básicos

```bash
php corex/bin/corex list
php corex/bin/corex make:migration crear_usuarios
php corex/bin/corex migrate
php corex/bin/corex migrate:status
php corex/bin/corex migrate:rollback
php corex/bin/corex make:view home
```

## 6. Crear una migración

```bash
php corex/bin/corex make:migration create_users_table
```

Luego edita el archivo generado en [database/migrations](database/migrations) y ejecuta:

```bash
php corex/bin/corex migrate
```

## 7. Crear una vista TagC

```bash
php corex/bin/corex make:view home
```

Esto crea un archivo `.tag.php` en [Resources/Views](Resources/Views). Para renderizarlo, devuelve la vista desde un controlador:

```php
public function index()
{
    return $this->view('Home.index');
}
```

## 8. Ejemplo simple con modelo

```php
use App\Http\Models\User;

$model = new User();
$users = $model->all();
```

Si necesitas más detalle, consulta [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md).
<form method="post" action="<?= htmlspecialchars($action) ?>">
    <input type="text" name="nombre" value="<?= htmlspecialchars($old['nombre'] ?? $usuario['nombre'] ?? '') ?>" placeholder="Nombre">
    <input type="text" name="email" value="<?= htmlspecialchars($old['email'] ?? $usuario['email'] ?? '') ?>" placeholder="Email">
    <button type="submit">Guardar</button>
</form>
```

### 6. Probarlo

- Listado: `http://localhost:8000/?url=usuarios`
- Crear: `http://localhost:8000/?url=usuarios/crear`
- Enviar formulario de creación: `curl -X POST http://localhost:8000/?url=usuarios -d "nombre=Ana&email=ana@example.com"`

## 8. Siguientes pasos

- Revisa la arquitectura general en [NanoCore-Advanced-Guide.md](NanoCore-Advanced-Guide.md).
- Explora el flujo del router y del contenedor en [Lib/Route.php](Lib/Route.php) y [App/Core/Container.php](App/Core/Container.php).
- Consulta el índice general en [NanoCore-Index-Master.md](NanoCore-Index-Master.md).
