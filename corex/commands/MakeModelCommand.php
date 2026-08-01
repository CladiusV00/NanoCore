<?php

namespace App\Console\Commands;
use App\Console\Command;

class MakeModelCommand extends Command
{
    protected string $signature = 'make:model {name}';
    protected string $description = 'Genera un nuevo modelo';

    protected function handle(): int
    {
        $modelName = ucfirst($this->argument('name')) . 'Model';
        $modelPath = app_path() . '/Models/' . $modelName . '.php';
        
        if (file_exists($modelPath)) {
            $this->error('El modelo ' . $modelName . ' ya existe.');
            return 1;
        }
        
        $stub = $this->getStub('model');
        
        $stub = str_replace(
            [
                '{{classname}}',
                '{{namespace}}',
            ],
            [
                $modelName,
                'App\Models',
            ],
            $stub
        );
        
        file_put_contents($modelPath, $stub);
        
        $this->info('Modelo ' . $modelName . ' creado exitosamente.');
        return 0;
    }

    protected function getStub($type)
    {
        return file_get_contents(
            __DIR__ . '/../../stubs/' . $type . '.stub'
        );
    }
}
