<?php

namespace App\Console\Commands;
use App\Console\Command;

class MakeViewCommand extends Command
{
    protected string $signature = 'make:view {name}';
    protected string $description = 'Genera una nueva vista con TagC';

    protected function handle(): int
    {
        $viewName = $this->argument('name');
        $viewsPath = config('app.tagc_views_path');
        
        // Create directory if it doesn't exist
        $viewDir = $viewsPath . '/' . dirname($viewName);
        if (!file_exists($viewDir)) {
            mkdir($viewDir, 0777, true);
        }
        
        $viewPath = $viewDir . '/' . basename($viewName) . '.tag.php';
        
        if (file_exists($viewPath)) {
            $this->error('La vista ' . $viewName . ' ya existe.');
            return 1;
        }
        
        $layout = $this->ask('¿Qué layout debe extender? (default: layouts.app)');
        $layout = $layout ?: 'layouts.app';
        
        $stub = <<<'EOT'

</div>

@endsection

EOT;
        
        $stub = str_replace(
            [
                '{{layout}}',
            ],
            [
                $layout,
            ],
            $stub
        );
        
        file_put_contents($viewPath, $stub);
        
        $this->info('Vista ' . $viewName . ' creada exitosamente.');
        return 0;
    }
}
