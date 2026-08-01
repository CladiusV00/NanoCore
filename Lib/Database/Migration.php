<?php
/**
 * NanoCore - Database / Migration
 *
 * Clase base para migraciones. Cada migración debe implementar up() y down().
 */

declare(strict_types=1);

namespace Lib\Database;

use Lib\Database\Schema\Schema;
use Lib\Database\Connection;

abstract class Migration
{
    protected Connection $connection;
    protected Schema $schema;

    public function __construct()
    {
        $this->connection = new Connection();
        $this->schema     = new Schema($this->connection);
    }

    abstract public function up(): void;
    abstract public function down(): void;

    protected function create(string $table, callable $callback): bool
    {
        return $this->schema->create($table, $callback);
    }

    protected function table(string $table, callable $callback): bool
    {
        return $this->schema->table($table, $callback);
    }

    protected function drop(string $table): bool
    {
        return $this->schema->drop($table);
    }

    protected function dropIfExists(string $table): bool
    {
        return $this->schema->dropIfExists($table);
    }

    protected function rename(string $from, string $to): bool
    {
        return $this->schema->rename($from, $to);
    }
}
