<?php

namespace App\Console\Commands;
use App\Console\Command;

class CacheListCommand extends Command
{
    protected string $signature = 'cache:list';
    protected string $description = 'Lista los archivos de caché de TagC con sus tamaños';

    protected function handle(): int
    {
        $cachePath = config('app.tagc_cache_path');
        
        if (!file_exists($cachePath)) {
            $this->error('No se encontró directorio de caché de TagC.');
            return 1;
        }
        
        $files = glob($cachePath . '/*');
        
        if (empty($files)) {
            $this->warning('No hay archivos en la caché de TagC.');
            return 0;
        }
        
        $tableData = [];
        
        foreach ($files as $file) {
            $fileName = basename($file);
            $size = filesize($file);
            $humanSize = $this->humanSize($size);
            
            $tableData[] = [
                'Archivo' => $fileName,
                'Tamaño' => $humanSize
            ];
        }
        
        $this->table(['Archivo', 'Tamaño'], $tableData);
        return 0;
    }

    protected function humanSize($size)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $index = 0;
        
        while ($size >= 1024 && $index < count($units) - 1) {
            $size /= 1024;
            $index++;
        }
        
        return round($size, 2) . ' ' . $units[$index];
    }
}
