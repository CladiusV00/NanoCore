<?php

declare(strict_types=1);

namespace Database\Seeders;

use Lib\Database\Connection;

abstract class Seeder
{
    protected Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    abstract public function run(): void;

    public function runInTransaction(): void
    {
        $this->connection->beginTransaction();

        try {
            $this->run();
            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }
    }

    protected function call(string $seeder): void
    {
        if (!is_a($seeder, self::class, true)) {
            throw new \InvalidArgumentException("El seeder {$seeder} no es válido.");
        }

        $instance = new $seeder($this->connection);
        $instance->run();
    }

    protected function insertOrIgnore(string $table, array $values): void
    {
        if ($values === []) {
            throw new \InvalidArgumentException('No se puede insertar un registro vacío.');
        }

        $columns = array_keys($values);
        $quotedColumns = array_map(fn (string $column): string => $this->identifier($column), $columns);
        $parameters = array_map(fn (mixed $value): string => $this->value($value), array_values($values));

        $sql = sprintf(
            'INSERT IGNORE INTO %s (%s) VALUES (%s)',
            $this->identifier($table),
            implode(', ', $quotedColumns),
            implode(', ', $parameters)
        );

        $this->connection->execute($sql);
    }

    protected function upsert(string $table, array $values, array $uniqueColumns): void
    {
        if ($values === [] || $uniqueColumns === []) {
            throw new \InvalidArgumentException('Los datos y las columnas únicas son obligatorios.');
        }

        $columns = array_keys($values);
        $quotedColumns = array_map(fn (string $column): string => $this->identifier($column), $columns);
        $parameters = array_map(fn (mixed $value): string => $this->value($value), array_values($values));
        $unique = array_map(fn (string $column): string => $this->identifier($column), $uniqueColumns);
        $updates = [];

        foreach ($columns as $column) {
            if (in_array($column, $uniqueColumns, true)) {
                continue;
            }
            $identifier = $this->identifier($column);
            $updates[] = "{$identifier} = VALUES({$identifier})";
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s',
            $this->identifier($table),
            implode(', ', $quotedColumns),
            implode(', ', $parameters),
            implode(', ', $updates)
        );

        $this->connection->execute($sql);
    }

    protected function firstId(string $table, string $column, string $value): int
    {
        $sql = sprintf(
            'SELECT `id` FROM %s WHERE %s = \'%s\' LIMIT 1',
            $this->identifier($table),
            $this->identifier($column),
            $this->connection->escape($value)
        );
        $result = $this->connection->query($sql);

        if ($result === false || ($row = $result->fetch_assoc()) === null) {
            throw new \RuntimeException("No se encontró {$table}.{$column}={$value}.");
        }

        return (int) $row['id'];
    }

    protected function deleteWhere(string $table, string $column, string $value): void
    {
        $sql = sprintf(
            'DELETE FROM %s WHERE %s = \'%s\'',
            $this->identifier($table),
            $this->identifier($column),
            $this->connection->escape($value)
        );

        $this->connection->execute($sql);
    }

    protected function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function identifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException("Identificador SQL no válido: {$identifier}");
        }

        return "`{$identifier}`";
    }

    private function value(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return "'" . $this->connection->escape((string) $value) . "'";
    }
}