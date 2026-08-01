<?php

namespace App\Console\Commands;
use App\Console\Command;

class MakeMiddlewareCommand extends Command
{
    protected string $signature = 'make:middleware {name}';
    protected string $description = 'Genera un nuevo middleware';

    protected function handle(): int
    {
        $middlewareName = ucfirst($this->argument('name')) . 'Middleware';
        $middlewarePath = app_path() . '/Http/Middlewares/' . $middlewareName . '.php';
        
        if (file_exists($middlewarePath)) {
            $this->error('El middleware ' . $middlewareName . ' ya existe.');
            return 1;
        }
        
        $stub = $this->getStub('middleware');
        
        $stub = str_replace(
            [
                '{{classname}}',
                '{{namespace}}',
            ],
            [
                $middlewareName,
                'App\Http\Middlewares',
            ],
            $stub
        );
        
        file_put_contents($middlewarePath, $stub);
        
        $this->info('Middleware ' . $middlewareName . ' creado exitosamente.');
        return 0;
    }

    protected function getStub($type)
    {
        return file_get_contents(
            __DIR__ . '/../../stubs/' . $type . '.stub'
        );
    }
}
