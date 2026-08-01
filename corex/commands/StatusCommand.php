<?php

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\MigrationRunner;

class StatusCommand extends Command
{
    protected string $signature = 'migrate:status';
    protected string $description = 'Muestra el estado de las migraciones';

    protected function handle(): int
    {
        $migrationsPath = dirname(__DIR__, 2) . '/database/migrations';
        $runner = new MigrationRunner($migrationsPath);

        try {
            $status = $runner->status();
            if (empty($status)) {
                $this->info('No se encontraron migraciones.');
                return 0;
            }

            $rows = [['Migración', 'Estado']];
            foreach ($status as $item) {
                $rows[] = [$item['migration'], $item['status']];
            }
            $this->getOutput()->table($rows);
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error al obtener el estado: ' . $e->getMessage());
            return 1;
        }
    }
}
