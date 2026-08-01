<?php
/**
 * NanoCore - Database / MigrationCreator
 *
 * Genera archivos de migración en la carpeta de migraciones.
 */

declare(strict_types=1);

namespace Lib\Database;

final class MigrationCreator
{
    private string $path;

    public function __construct(string $path)
    {
        $this->path = rtrim($path, '/');
    }

    public function create(string $name): string
    {
        $className = $this->makeClassName($name);
        $filename  = $this->makeFileName($name);
        $directory = $this->path;

        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new \RuntimeException("No se pudo crear el directorio de migraciones: {$directory}");
        }

        $filePath = $directory . '/' . $filename;
        if (is_file($filePath)) {
            throw new \RuntimeException("El archivo de migración ya existe: {$filePath}");
        }

        file_put_contents($filePath, $this->stub($className));

        return $filePath;
    }

    private function makeClassName(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]+/', ' ', trim($name));
        $parts = array_filter(explode(' ', ucwords(strtolower($clean))));
        $class = implode('', $parts);
        if ($class === '' || is_numeric($class[0])) {
            $class = 'Migration' . $class;
        }
        return $class;
    }

    private function makeFileName(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]+/', '_', trim($name));
        $clean = trim(preg_replace('/_+/', '_', strtolower($clean)), '_');
        $timestamp = date('YmdHis');
        return $timestamp . '_' . ($clean ?: 'migration') . '.php';
    }

    private function stub(string $className): string
    {
        return <<<PHP
<?php

use Lib\Database\Migration;

final class {$className} extends Migration
{
    public function up(): void
    {
        // TODO: implementar la migración
    }

    public function down(): void
    {
        // TODO: revertir la migración
    }
}
PHP;
    }
}
