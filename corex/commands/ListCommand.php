<?php

namespace App\Console\Commands;
use App\Console\Command;

class ListCommand extends Command
{
    protected string $signature = 'list';
    protected string $description = 'Lista todos los comandos disponibles';

    protected function handle(): int
    {
        $commands = $this->app->make('command.registry')->all();
        
        $this->info('========================================');
        $this->info('Comandos disponibles');
        $this->info('========================================');
        
        $table = [];
        foreach ($commands as $command) {
            $table[] = [
                $command->getSignature(),
                $command->getDescription(),
            ];
        }
        
        $this->table(array_merge([['Comando', 'Descripción']], $table));
        return 0;
    }
}
