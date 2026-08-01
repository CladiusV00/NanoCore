<?php

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\MigrationRunner;

class FreshCommand extends Command
{
    protected string $signature = 'migrate:fresh';
    protected string $description = 'Recrea la base de datos ejecutando todas las migraciones desde cero';

    protected function handle(): int
    {
        $migrationsPath = dirname(__DIR__, 2) . '/database/migrations';
        $runner = new MigrationRunner($migrationsPath);

        try {
            $executed = $runner->fresh();
            foreach ($executed as $migration) {
                $this->info('Migrada: ' . $migration);
            }
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error en migrate:fresh: ' . $e->getMessage());
            return 1;
        }
    }
}
