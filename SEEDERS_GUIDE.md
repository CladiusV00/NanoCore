# Guía de seeders

Los seeders permiten poblar una base de datos con datos iniciales o de prueba. La clase base y el comando son genéricos; cada aplicación define sus propios seeders en `database/seeders`.

## Requisitos

- Configurar la conexión en [Config/database.php](Config/database.php).
- Ejecutar las migraciones necesarias antes de insertar datos.
- Los seeders deben estar en el namespace `Database\Seeders` y extender `Seeder`.

## Crear un seeder

Crea, por ejemplo, `database/seeders/ProductsSeeder.php`:

```php
<?php

declare(strict_types=1);

namespace Database\Seeders;

final class ProductsSeeder extends Seeder
{
    public function run(): void
    {
        $this->insertOrIgnore('products', [
            'name' => 'Producto de ejemplo',
            'slug' => 'producto-de-ejemplo',
        ]);
    }
}
```

La tabla y sus columnas deben existir previamente. No incluyas credenciales ni datos personales reales en un seeder.

## Ejecutar seeders

```bash
# Ejecuta DatabaseSeeder, si la aplicación lo define
php corex/bin/corex db:seed

# Ejecuta un seeder concreto por nombre corto
php corex/bin/corex db:seed --class=ProductsSeeder
```

Una instalación limpia no trae `DatabaseSeeder`; créalo para coordinar los seeders propios de tu aplicación.

## Coordinar seeders

`DatabaseSeeder` puede llamar a otros seeders:

```php
<?php

namespace Database\Seeders;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProductsSeeder::class);
    }
}
```

El orden de las llamadas importa cuando un seeder depende de datos creados por otro.

## Métodos disponibles

- `call()`: ejecuta otro seeder con la misma conexión.
- `insertOrIgnore()`: inserta e ignora conflictos con claves únicas.
- `upsert()`: inserta o actualiza con base en las columnas únicas indicadas.
- `firstId()`: obtiene el ID de un registro existente.
- `uuid()`: genera un UUID versión 4.

`db:seed` ejecuta el seeder seleccionado dentro de una transacción. Si ocurre una excepción, la transacción se revierte; usa tablas InnoDB para que el rollback sea efectivo.

## Buenas prácticas

- Mantén cada seeder enfocado en un conjunto de datos relacionado.
- Usa valores deterministas para claves únicas.
- Revisa los datos antes de ejecutar seeders en producción.
- No ejecutes seeders sobre una base de datos real sin verificar sus operaciones.
