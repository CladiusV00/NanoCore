<?php

declare(strict_types=1);

namespace Lib\Storage;

use RuntimeException;

final class LocalStorageDriver implements StorageDriver
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, DIRECTORY_SEPARATOR);
    }

    public function put(string $key, string $sourcePath): void
    {
        if (!is_file($sourcePath)) {
            throw new RuntimeException('El archivo temporal no está disponible.');
        }

        $destination = $this->resolve($key);
        $directory = dirname($destination);
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo crear el directorio de almacenamiento.');
        }

        if (!@copy($sourcePath, $destination)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        if (!@chmod($destination, 0640)) {
            @unlink($destination);
            throw new RuntimeException('No se pudieron proteger los permisos del archivo.');
        }
    }

    public function path(string $key): ?string
    {
        $path = $this->resolve($key);
        if (!is_file($path)) {
            return null;
        }

        $realRoot = realpath($this->root);
        $realPath = realpath($path);
        if ($realRoot === false || $realPath === false || !str_starts_with($realPath, $realRoot . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $realPath;
    }

    public function delete(string $key): void
    {
        $path = $this->path($key);
        if ($path !== null && !unlink($path)) {
            throw new RuntimeException('No se pudo eliminar el archivo almacenado.');
        }
    }

    private function resolve(string $key): string
    {
        $key = str_replace('\\', '/', $key);
        if ($key === '' || str_starts_with($key, '/') || str_contains($key, "\0")
            || preg_match('#(?:^|/)\.\.(?:/|$)#', $key)) {
            throw new RuntimeException('La ruta de almacenamiento no es válida.');
        }

        return $this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }
}