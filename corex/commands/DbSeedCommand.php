<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Command;
use Database\Seeders\Seeder;

final class DbSeedCommand extends Command
{
    protected string $signature = 'db:seed {--class=Seeder}';
    protected string $description = 'Ejecuta el seeder principal o uno específico';

    protected function handle(): int
    {
        $class = (string) ($this->option('class') ?: 'Database\\Seeders\\DatabaseSeeder');
        if (!str_contains($class, '\\')) {
            $class = 'Database\\Seeders\\' . $class;
        }

        try {
            if (!class_exists($class) || !is_subclass_of($class, Seeder::class)) {
                throw new \InvalidArgumentException("Seeder no encontrado o inválido: {$class}");
            }

            $seeder = new $class();
            $seeder->runInTransaction();
            $this->success("Seeder ejecutado: {$class}");
            return 0;
        } catch (\Throwable $e) {
            $this->error('Error al ejecutar el seeder: ' . $e->getMessage());
            return 1;
        }
    }
}