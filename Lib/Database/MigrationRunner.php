<?php
/**
 * NanoCore - Database / MigrationRunner
 *
 * Ejecuta migraciones y controla la tabla de migraciones.
 */

declare(strict_types=1);

namespace Lib\Database;

final class MigrationRunner
{
    private Connection $connection;
    private string $migrationsTable;
    private string $migrationsPath;

    public function __construct(string $migrationsPath, string $migrationsTable = 'migrations')
    {
        $this->connection = new Connection();
        $this->migrationsPath = rtrim($migrationsPath, '/');
        $this->migrationsTable = $migrationsTable;
        $this->ensureMigrationsTable();
    }

    public function migrate(): array
    {
        $this->ensureMigrationsTable();
        $applied = [];

        foreach ($this->getMigrationFiles() as $file) {
            $className = $this->classNameFromFile($file);
            if ($this->isMigrationApplied($className)) {
                continue;
            }

            require_once $file;
            if (!class_exists($className)) {
                throw new \RuntimeException("Clase de migración no encontrada: {$className}");
            }

            /** @var Migration $migration */
            $migration = new $className();
            $migration->up();
            $this->recordMigration($className);
            $applied[] = $className;
        }

        return $applied;
    }

    public function rollback(int $steps = 1): array
    {
        $this->ensureMigrationsTable();
        $rolledBack = [];

        $migrations = $this->getAppliedMigrations();
        $migrations = array_reverse($migrations);

        foreach (array_slice($migrations, 0, $steps) as $migration) {
            require_once $this->fileForMigration($migration);
            if (!class_exists($migration)) {
                throw new \RuntimeException("Clase de migración no encontrada: {$migration}");
            }

            /** @var Migration $instance */
            $instance = new $migration();
            $instance->down();
            $this->removeMigrationRecord($migration);
            $rolledBack[] = $migration;
        }

        return $rolledBack;
    }

    public function status(): array
    {
        $this->ensureMigrationsTable();
        $applied = $this->getAppliedMigrations();
        $files = $this->getMigrationFiles();

        return array_map(function (string $file) use ($applied) {
            $className = $this->classNameFromFile($file);
            return [
                'migration' => $className,
                'status'    => in_array($className, $applied, true) ? 'applied' : 'pending',
            ];
        }, $files);
    }

    public function fresh(): array
    {
        $this->ensureMigrationsTable();
        $files = $this->getMigrationFiles();
        $rolledBack = [];

        foreach (array_reverse($files) as $file) {
            $className = $this->classNameFromFile($file);
            if ($this->isMigrationApplied($className)) {
                require_once $file;
                if (!class_exists($className)) {
                    throw new \RuntimeException("Clase de migración no encontrada: {$className}");
                }
                $instance = new $className();
                $instance->down();
                $this->removeMigrationRecord($className);
                $rolledBack[] = $className;
            }
        }

        return $this->migrate();
    }

    private function ensureMigrationsTable(): void
    {
        $sql = sprintf(
            "CREATE TABLE IF NOT EXISTS `%s` (\n" .
            "  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,\n" .
            "  `migration` VARCHAR(255) NOT NULL UNIQUE,\n" .
            "  `batch` INT NOT NULL,\n" .
            "  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP\n" .
            ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            $this->migrationsTable
        );

        $this->connection->execute($sql);
    }

    private function getMigrationFiles(): array
    {
        $files = glob($this->migrationsPath . '/*.php');
        if ($files === false) {
            return [];
        }
        sort($files, SORT_STRING);
        return $files;
    }

    private function classNameFromFile(string $file): string
    {
        $content = file_get_contents($file);
        if ($content === false) {
            throw new \RuntimeException("No se pudo leer el archivo de migración: {$file}");
        }

        if (preg_match('/class\s+([A-Za-z0-9_]+)\s+extends\s+Migration/', $content, $matches)) {
            return $matches[1];
        }

        $filename = pathinfo($file, PATHINFO_FILENAME);
        if ($filename !== '') {
            return $filename;
        }

        throw new \RuntimeException("No se pudo determinar el nombre de la clase de migración en {$file}");
    }

    private function fileForMigration(string $className): string
    {
        $files = $this->getMigrationFiles();
        foreach ($files as $file) {
            if ($this->classNameFromFile($file) === $className) {
                return $file;
            }
        }

        throw new \RuntimeException("Archivo de migración no encontrado para la clase: {$className}");
    }

    private function isMigrationApplied(string $className): bool
    {
        $sql = sprintf("SELECT COUNT(*) AS total FROM `%s` WHERE migration = '%s'", $this->migrationsTable, $this->escape($className));
        $result = $this->connection->query($sql);
        if ($result === false) {
            throw new \RuntimeException('Error consultando migraciones: ' . $this->connection->get()->error);
        }

        $row = $result->fetch_assoc();
        return isset($row['total']) && (int) $row['total'] > 0;
    }

    private function getAppliedMigrations(): array
    {
        $sql = sprintf("SELECT migration FROM `%s` ORDER BY id ASC", $this->migrationsTable);
        $result = $this->connection->query($sql);
        if ($result === false) {
            throw new \RuntimeException('Error consultando migraciones: ' . $this->connection->get()->error);
        }

        $migrations = [];
        while ($row = $result->fetch_assoc()) {
            $migrations[] = $row['migration'];
        }
        return $migrations;
    }

    private function recordMigration(string $className): void
    {
        $batch = $this->nextBatchNumber();
        $sql = sprintf(
            "INSERT INTO `%s` (`migration`, `batch`) VALUES ('%s', %d)",
            $this->migrationsTable,
            $this->escape($className),
            $batch
        );

        $this->connection->execute($sql);
    }

    private function removeMigrationRecord(string $className): void
    {
        $sql = sprintf(
            "DELETE FROM `%s` WHERE migration = '%s'",
            $this->migrationsTable,
            $this->escape($className)
        );
        $this->connection->execute($sql);
    }

    private function nextBatchNumber(): int
    {
        $sql = sprintf("SELECT MAX(batch) AS max_batch FROM `%s`", $this->migrationsTable);
        $result = $this->connection->query($sql);
        if ($result === false) {
            throw new \RuntimeException('Error consultando batch: ' . $this->connection->get()->error);
        }

        $row = $result->fetch_assoc();
        return isset($row['max_batch']) ? ((int) $row['max_batch'] + 1) : 1;
    }

    private function escape(string $value): string
    {
        return $this->connection->escape($value);
    }
}
