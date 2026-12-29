<?php

declare(strict_types=1);

namespace Lib\Storage;

use RuntimeException;

final class StorageManager
{
    public function __construct(private StorageDriver $driver)
    {
    }

    public static function fromConfig(): self
    {
        $config = require dirname(__DIR__, 2) . '/Config/storage.php';
        $driver = $config['driver'] ?? 'local';

        if ($driver !== 'local') {
            throw new RuntimeException('El driver de almacenamiento configurado no está instalado.');
        }

        return new self(new LocalStorageDriver($config['local']['root']));
    }

    public function put(string $key, string $sourcePath): void
    {
        $this->driver->put($key, $sourcePath);
    }

    public function path(string $key): ?string
    {
        return $this->driver->path($key);
    }

    public function delete(string $key): void
    {
        $this->driver->delete($key);
    }
}