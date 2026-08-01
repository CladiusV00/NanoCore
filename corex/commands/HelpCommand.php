<?php

namespace App\Console\Commands;
use App\Console\Command;

class HelpCommand extends Command
{
    protected string $signature = 'help {command}';
    protected string $description = 'Muestra ayuda detallada de un comando';

    protected function handle(): int
    {
        $commandName = $this->argument('command');
        
        if (! $this->commandExists($commandName)) {
            $this->error('El comando ' . $commandName . ' no existe.');
            return 1;
        }
        
        $this->title('Ayuda para el comando ' . $commandName);
        
        $this->section('Firma', $this->getCommandSignature($commandName));
        $this->section('Descripción', $this->getCommandDescription($commandName));
        return 0;
    }

    protected function commandExists($name)
    {
        return $this->app->make('command.registry')->has($name);
    }

    protected function getCommandSignature($name)
    {
        return $this->app->make('command.registry')->get($name)->getSignature();
    }

    protected function getCommandDescription($name)
    {
        return $this->app->make('command.registry')->get($name)->getDescription();
    }
}
