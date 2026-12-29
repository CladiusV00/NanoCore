<?php

declare(strict_types=1);

namespace Lib\Storage;

interface StorageDriver
{
    public function put(string $key, string $sourcePath): void;

    public function path(string $key): ?string;

    public function delete(string $key): void;
}