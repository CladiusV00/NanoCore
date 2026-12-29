<?php
/**
 * NanoCore - Helpers globales
 *
 * Funciones de utilidad disponibles en todo el framework.
 */

declare(strict_types=1);

if (!function_exists('config')) {
    /**
     * Obtiene un valor de configuración.
     *
     * @param string $key     Clave con notación de puntos (ej: 'app.name')
     * @param mixed  $default Valor por defecto si no existe
     */
    function config(string $key, mixed $default = null): mixed
    {
        static $cache = [];

        $parts = explode('.', $key, 2);
        $file  = $parts[0];
        $path  = $parts[1] ?? null;

        if (!isset($cache[$file])) {
            $filePath = __DIR__ . '/../Config/' . $file . '.php';
            $cache[$file] = is_file($filePath) ? require $filePath : [];
        }

        if ($path === null) {
            return $cache[$file];
        }

        $value = $cache[$file];
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('app_path')) {
    /**
     * Devuelve la ruta absoluta al directorio App/.
     */
    function app_path(string $sub = ''): string
    {
        $base = __DIR__ . '/';
        return $sub === '' ? rtrim($base, '/') : $base . ltrim($sub, '/');
    }
}

if (!function_exists('corex_path')) {
    /**
     * Devuelve la ruta absoluta al directorio corex/.
     */
    function corex_path(string $sub = ''): string
    {
        $base = dirname(__DIR__) . '/corex/';
        return $sub === '' ? rtrim($base, '/') : $base . ltrim($sub, '/');
    }
}

if (!function_exists('storage_path')) {
    /**
     * Devuelve la ruta absoluta al directorio Storage/.
     */
    function storage_path(string $sub = ''): string
    {
        $base = dirname(__DIR__) . '/Storage/';
        return $sub === '' ? rtrim($base, '/') : $base . ltrim($sub, '/');
    }
}

if (!function_exists('resources_path')) {
    /**
     * Devuelve la ruta absoluta al directorio Resources/.
     */
    function resources_path(string $sub = ''): string
    {
        $base = dirname(__DIR__) . '/Resources/';
        return $sub === '' ? rtrim($base, '/') : $base . ltrim($sub, '/');
    }
}

