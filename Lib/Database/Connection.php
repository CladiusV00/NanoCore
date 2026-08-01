<?php
/**
 * NanoCore - Database / Connection
 *
 * Wrapper ligero para la conexión MySQL de NanoCore.
 * Facilita ejecución de consultas y transacciones desde la librería de migraciones.
 */

declare(strict_types=1);

namespace Lib\Database;

use App\Core\MySQLConnection;
use mysqli;

final class Connection
{
    private mysqli $connection;

    public function __construct()
    {
        $this->connection = MySQLConnection::getInstance();
    }

    public function get(): mysqli
    {
        return $this->connection;
    }

    /**
     * Ejecuta una consulta y devuelve el resultado o false.
     *
     * @return bool|\mysqli_result
     */
    public function query(string $sql)
    {
        return $this->connection->query($sql);
    }

    public function execute(string $sql): bool
    {
        $result = $this->connection->query($sql);
        if ($result === false) {
            throw new \RuntimeException('SQL Error: ' . $this->connection->error . '; SQL: ' . $sql);
        }
        return true;
    }

    public function beginTransaction(): bool
    {
        return $this->connection->begin_transaction();
    }

    public function commit(): bool
    {
        return $this->connection->commit();
    }

    public function rollBack(): bool
    {
        return $this->connection->rollback();
    }

    public function escape(string $value): string
    {
        return $this->connection->real_escape_string($value);
    }
}
