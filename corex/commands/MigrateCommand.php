<?php

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\MigrationRunner;

class MigrateCommand extends Command
{
    protected string $signature = 'migrate';
    protected string $description = 'Ejecuta las migraciones pendientes';

    protected function handle(): int
    {
        $migrationsPath = dirname(__DIR__, 2) . '/database/migrations';
        $runner = new MigrationRunner($migrationsPath);

        try {
            $applied = $runner->migrate();
            if (empty($applied)) {
                $this->info('No hay migraciones pendientes.');
                return 0;
            }

            foreach ($applied as $migration) {
                $this->info('Migrada: ' . $migration);
            }
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error al migrar: ' . $e->getMessage());
            return 1;
        }
    }
}
