<?php
/**
 * NanoCore - Autoloader PSR-4
 *
 * Implementa el estándar PSR-4 para carga automática de clases.
 * Mapea namespaces a directorios base del proyecto.
 *
 * Estructura de namespaces:
 *   App\                  → App/
 *   App\Core\             → App/Core/
 *   App\Http\             → App/Http/
 *   App\Http\Controllers\ → App/Http/Controllers/
 *   App\Http\FormRequests\→ App/Http/FormRequests/
 *   App\Http\Interfaces\  → App/Http/Interfaces/
 *   App\Http\Middlewares\ → App/Http/Middlewares/
 *   App\Http\Models\      → App/Http/Models/
 *   App\Provider\         → App/Provider/
 *   App\Services\         → App/Services/
 *   App\Console\          → corex/src/
 *   App\Console\Commands\ → corex/commands/
 *   Lib\                  → Lib/
 */

declare(strict_types=1);

// ─── Mapa de prefijos PSR-4 ────────────────────────────────────────
$prefixes = [
    'App\\'                        => __DIR__ . '/App/',
    'App\\Core\\'                  => __DIR__ . '/App/Core/',
    'App\\Http\\'                  => __DIR__ . '/App/Http/',
    'App\\Http\\Controllers\\'     => __DIR__ . '/App/Http/Controllers/',
    'App\\Http\\FormRequests\\'    => __DIR__ . '/App/Http/FormRequests/',
    'App\\Http\\Interfaces\\'      => __DIR__ . '/App/Http/Interfaces/',
    'App\\Http\\Middlewares\\'     => __DIR__ . '/App/Http/Middlewares/',
    'App\\Http\\Models\\'          => __DIR__ . '/App/Http/Models/',
    'App\\Provider\\'              => __DIR__ . '/App/Provider/',
    'App\\Services\\'              => __DIR__ . '/App/Services/',
    'App\\Console\\'               => __DIR__ . '/corex/src/',
    'App\\Console\\Commands\\'     => __DIR__ . '/corex/commands/',
    'Database\\Seeders\\'          => __DIR__ . '/database/seeders/',
    'Lib\\'                        => __DIR__ . '/Lib/',
];

// ─── Registrar autoloader PSR-4 ────────────────────────────────────
spl_autoload_register(function (string $class) use ($prefixes): void {
    foreach ($prefixes as $prefix => $baseDir) {
        $prefixLen = strlen($prefix);
        if (strncmp($prefix, $class, $prefixLen) !== 0) {
            continue;
        }

        // Parte relativa después del prefijo
        $relativeClass = substr($class, $prefixLen);

        // Convertir namespace a ruta: Foo\Bar → Foo/Bar
        $relativePath = str_replace('\\', '/', $relativeClass);

        // Archivo final
        $file = $baseDir . $relativePath . '.php';

        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// ─── Cargar helpers globales si existen ────────────────────────────
$helpersFile = __DIR__ . '/App/Helpers.php';
if (is_file($helpersFile)) {
    require_once $helpersFile;
}
