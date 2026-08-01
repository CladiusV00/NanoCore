<?php

namespace App\Console\Commands;
use App\Console\Command;

class CacheClearCommand extends Command
{
    protected string $signature = 'cache:clear';
    protected string $description = 'Limpia toda la caché de TagC';

    protected function handle(): int
    {
        $cachePath = config('app.tagc_cache_path');
        
        if (file_exists($cachePath)) {
            $files = glob($cachePath . '/*');
            foreach ($files as $file) {
                unlink($file);
            }
            
            $this->success('Caché de TagC limpiada exitosamente.');
            return 0;
        }

        $this->warning('No se encontró caché de TagC para limpiar.');
        return 1;
    }
}
