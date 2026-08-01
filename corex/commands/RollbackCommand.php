<?php

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\MigrationRunner;

class RollbackCommand extends Command
{
    protected string $signature = 'migrate:rollback {steps?}';
    protected string $description = 'Revierte las migraciones aplicadas';

    protected function handle(): int
    {
        $steps = (int) ($this->argument(0) ?? 1);
        if ($steps < 1) {
            $steps = 1;
        }

        $migrationsPath = dirname(__DIR__, 2) . '/database/migrations';
        $runner = new MigrationRunner($migrationsPath);

        try {
            $rolledBack = $runner->rollback($steps);
            if (empty($rolledBack)) {
                $this->info('No hay migraciones para revertir.');
                return 0;
            }

            foreach ($rolledBack as $migration) {
                $this->info('Revertida: ' . $migration);
            }
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error al revertir: ' . $e->getMessage());
            return 1;
        }
    }
}
