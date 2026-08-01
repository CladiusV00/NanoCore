<?php

namespace App\Console\Commands;
use App\Console\Command;

class MakeControllerCommand extends Command
{
    protected string $signature = 'make:controller {name}';
    protected string $description = 'Genera un nuevo controlador';

    protected function handle(): int
    {
        $controllerName = ucfirst($this->argument('name')) . 'Controller';
        $controllerPath = app_path() . '/Http/Controllers/' . $controllerName . '.php';
        
        if (file_exists($controllerPath)) {
            $this->error('El controlador ' . $controllerName . ' ya existe.');
            return 1;
        }
        
        $stub = $this->getStub('controller');
        
        $stub = str_replace(
            [
                '{{classname}}',
                '{{namespace}}',
            ],
            [
                $controllerName,
                'App\Http\Controllers',
            ],
            $stub
        );
        
        file_put_contents($controllerPath, $stub);
        
        $this->info('Controlador ' . $controllerName . ' creado exitosamente.');
        return 0;
    }

    protected function getStub($type)
    {
        return file_get_contents(
            __DIR__ . '/../../stubs/' . $type . '.stub'
        );
    }
}
