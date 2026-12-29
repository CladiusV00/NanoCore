# Guía de migraciones

## Objetivo

Las migraciones de NanoCore versionan la estructura de la base de datos. Cada migración define dos operaciones:

- `up()`: crea o modifica tablas.
- `down()`: revierte el cambio realizado por `up()`.

El sistema utiliza `Lib\Database\Migration`, `MigrationRunner` y el schema builder de `Lib\Database\Schema`.

## Requisitos

- PHP 8.0 o superior.
- Extensión `mysqli` habilitada.
- MySQL o MariaDB accesible.
- Base de datos configurada en [Config/database.php](Config/database.php).

La tabla de control `migrations` se crea automáticamente cuando se ejecuta cualquier comando de migración.

## Comandos del CLI

Ejecuta los comandos desde la raíz del proyecto:

```bash
# Ver todos los comandos
php corex/bin/corex list

# Crear una migración
php corex/bin/corex make:migration create_products_table

# Ejecutar migraciones pendientes
php corex/bin/corex migrate

# Ver el estado de cada migración
php corex/bin/corex migrate:status

# Revertir la última migración
php corex/bin/corex migrate:rollback

# Revertir varias migraciones
php corex/bin/corex migrate:rollback 3

# Eliminar y recrear el esquema mediante las migraciones
php corex/bin/corex migrate:fresh
```

`migrate:fresh` elimina las migraciones aplicadas y vuelve a ejecutar todas las migraciones encontradas. No debe utilizarse sobre una base de datos con datos que se quieran conservar.

## Ubicación y nombres

Los archivos viven en [database/migrations](database/migrations). El runner los ordena alfabéticamente, por lo que el timestamp inicial determina el orden de ejecución.

El generador crea archivos con esta convención:

```text
YYYYMMDDHHMMSS_nombre_de_migracion.php
```

La clase contenida en el archivo debe extender `Lib\Database\Migration` e implementar `up()` y `down()`.

## Crear una migración

```bash
php corex/bin/corex make:migration create_products_table
```

Ejemplo compatible con el proyecto:

```php
<?php

declare(strict_types=1);

use Lib\Database\Migration;

final class Createproductstable extends Migration
{
    public function up(): void
    {
        $this->create('products', function ($table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        $this->drop('products');
    }
}
```

## Métodos principales del schema builder

Los métodos disponibles se implementan en [Lib/Database/Schema/Blueprint.php](Lib/Database/Schema/Blueprint.php) y [Lib/Database/Schema/Column.php](Lib/Database/Schema/Column.php).

```php
$table->id();
$table->uuid('uuid')->unique();
$table->string('name', 150);
$table->text('description')->nullable();
$table->boolean('enabled')->default(true);
$table->integer('sort_order')->unsigned();
$table->decimal('amount', 12, 2);
$table->enum('status', ['active', 'inactive'])->default('active');
$table->timestamp('published_at')->nullable();
$table->timestamps();
$table->softDeletes();
$table->index('status');
$table->unique(['tenant_id', 'slug']);
$table->foreignId('user_id')->constrained('users')->onDelete('cascade');
```

Para cambios sobre una tabla existente se utiliza `$this->table()`:

```php
public function up(): void
{
    $this->table('products', function ($table) {
        $table->string('sku', 50)->unique();
    });
}

public function down(): void
{
    $this->table('products', function ($table) {
        $table->dropColumn('sku');
    });
}
```

## Migraciones de la aplicación

El framework no incluye migraciones de dominio. Cada aplicación agrega sus archivos en [database/migrations](database/migrations). Respeta el orden de creación cuando una migración use claves foráneas hacia tablas creadas anteriormente.

## Flujo recomendado

1. Crea una migración pequeña y con una sola responsabilidad.
2. Implementa `up()` y su reversa en `down()`.
3. Revisa las claves foráneas, índices y restricciones únicas.
4. Ejecuta `php corex/bin/corex migrate:status`.
5. Ejecuta `php corex/bin/corex migrate`.
6. Prueba la reversión con `php corex/bin/corex migrate:rollback` en desarrollo.
7. No edites una migración que ya se haya aplicado en otros entornos; crea una nueva para modificar el esquema.

## Diagnóstico

Si una migración falla:

- Comprueba la conexión en [Config/database.php](Config/database.php).
- Ejecuta `php corex/bin/corex migrate:status`.
- Revisa el mensaje SQL mostrado por `Connection`.
- Comprueba que las tablas referenciadas por las claves foráneas ya existan.
- Verifica que `down()` elimine los objetos creados por `up()` y respete las dependencias.
