<?php

namespace App\Console\Commands;

use App\Console\Command;
use Lib\Database\MigrationCreator;

class MakeMigrationCommand extends Command
{
    protected string $signature = 'make:migration {name}';
    protected string $description = 'Crea un nuevo archivo de migración';

    protected function handle(): int
    {
        $name = $this->argument(0);
        if ($name === null) {
            $this->error('Debes especificar el nombre de la migración.');
            return 1;
        }

        $directory = dirname(__DIR__, 2) . '/database/migrations';
        $creator = new MigrationCreator($directory);

        try {
            $path = $creator->create($name);
            $this->info('Migración creada: ' . $path);
            return 0;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }
}
