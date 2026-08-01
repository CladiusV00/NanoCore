<?php
/**
 * NanoCore - Database / Schema / Schema
 *
 * Orquesta la creación y modificación de tablas mediante Blueprint.
 * Ejecuta SQL contra la conexión principal del proyecto.
 */

declare(strict_types=1);

namespace Lib\Database\Schema;

use Lib\Database\Connection;

final class Schema
{
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    public function create(string $table, callable $callback): bool
    {
        $blueprint = new Blueprint($table, 'create');
        $callback($blueprint);
        return $this->execute($blueprint->toSql());
    }

    public function table(string $table, callable $callback): bool
    {
        $blueprint = new Blueprint($table, 'alter');
        $callback($blueprint);
        return $this->execute($blueprint->toSql());
    }

    public function drop(string $table): bool
    {
        return $this->execute("DROP TABLE IF EXISTS `{$table}`");
    }

    public function dropIfExists(string $table): bool
    {
        return $this->drop($table);
    }

    public function rename(string $from, string $to): bool
    {
        return $this->execute("RENAME TABLE `{$from}` TO `{$to}`");
    }

    private function execute(string $sql): bool
    {
        return $this->connection->execute($sql);
    }
}
