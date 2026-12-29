<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\Connection;

final class DropTablesCommand extends Command
{
    protected string $signature = 'db:drop';
    protected string $description = 'Elimina todas las tablas de la base de datos (incluida la tabla de migraciones)';

    protected function handle(): int
    {
        try {
            $connection = new Connection();
            $result = $connection->query('SHOW TABLES');
            if ($result === false) {
                $this->error('No se pudieron listar las tablas de la base de datos.');
                return 1;
            }

            $tables = [];
            while ($row = $result->fetch_row()) {
                $tables[] = $row[0];
            }
            $result->free();

            if ($tables === []) {
                $this->info('La base de datos no tiene tablas.');
                return 0;
            }

            // Se desactivan las claves foráneas para poder eliminar las tablas
            // en cualquier orden sin que las restricciones lo impidan.
            $connection->execute('SET FOREIGN_KEY_CHECKS = 0');

            foreach ($tables as $table) {
                $connection->execute('DROP TABLE IF EXISTS `' . $table . '`');
                $this->info('Eliminada: ' . $table);
            }

            $connection->execute('SET FOREIGN_KEY_CHECKS = 1');

            $this->success('Todas las tablas fueron eliminadas (' . count($tables) . ').');
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error al eliminar las tablas: ' . $e->getMessage());
            return 1;
        }
    }
}