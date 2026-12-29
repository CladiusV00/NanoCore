<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\Connection;

/**
 * Elimina una migración del proyecto:
 *   1. Borra su registro de la tabla `migrations` (si existe).
 *   2. Elimina el archivo físico de database/migrations/.
 *
 * Acepta como nombre la clase de la migración (p. ej. Migrateexistingaddresses)
 * o un fragmento del nombre de archivo (p. ej. existing_addresses).
 *
 * Uso:
 *   php corex/bin/corex migrate:remove existing_addresses
 *   php corex/bin/corex migrate:remove Migrateexistingaddresses
 */
final class RemoveMigrationCommand extends Command
{
    protected string $signature = 'migrate:remove {name}';
    protected string $description = 'Elimina una migración: borra el archivo y su registro en la tabla migrations';

    protected function handle(): int
    {
        $name = $this->argument(0);
        if ($name === null || trim($name) === '') {
            $this->error('Debes especificar el nombre de la migración (clase o fragmento del archivo).');
            return 1;
        }
        $name = trim($name);

        $migrationsPath = dirname(__DIR__, 2) . '/database/migrations';
        $files = glob($migrationsPath . '/*.php') ?: [];

        // Localizar el archivo cuyo nombre de clase o de archivo coincida.
        $matchedFile = null;
        $matchedClass = null;
        foreach ($files as $file) {
            $basename = pathinfo($file, PATHINFO_FILENAME);
            $className = $this->classNameFromFile($file);

            if ($className === $name
                || $basename === $name
                || stripos($basename, $name) !== false
                || strcasecmp($className, $name) === 0
            ) {
                $matchedFile = $file;
                $matchedClass = $className;
                break;
            }
        }

        if ($matchedFile === null) {
            $this->error("No se encontró ninguna migración que coincida con: {$name}");
            return 1;
        }

        // 1) Eliminar el registro de la tabla migrations (si existe).
        try {
            $connection = new Connection();
            $deleted = $connection->execute(
                "DELETE FROM `migrations` WHERE migration = '" . $connection->escape($matchedClass) . "'"
            );
            if ($deleted) {
                $this->info('Registro eliminado de la tabla migrations: ' . $matchedClass);
            }
        } catch (\Throwable $e) {
            // La tabla puede no existir todavía; no es bloqueante.
            $this->info('Aviso: no se pudo limpiar la tabla migrations (' . $e->getMessage() . ').');
        }

        // 2) Eliminar el archivo físico.
        if (!unlink($matchedFile)) {
            $this->error('No se pudo eliminar el archivo: ' . $matchedFile);
            return 1;
        }
        $this->info('Archivo eliminado: ' . basename($matchedFile));

        $this->success('Migración eliminada correctamente: ' . $matchedClass);
        return 0;
    }

    /**
     * Obtiene el nombre de la clase de migración desde el contenido del archivo,
     * con la misma convención que MigrationRunner.
     */
    private function classNameFromFile(string $file): string
    {
        $content = file_get_contents($file);
        if ($content !== false
            && preg_match('/class\s+([A-Za-z0-9_]+)\s+extends\s+Migration/', $content, $matches)
        ) {
            return $matches[1];
        }

        return pathinfo($file, PATHINFO_FILENAME);
    }
}
