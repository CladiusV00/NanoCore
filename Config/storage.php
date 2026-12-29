<?php

declare(strict_types=1);

return [
    'driver' => getenv('STORAGE_DRIVER') ?: 'local',
    'local' => [
        'root' => getenv('STORAGE_LOCAL_ROOT') ?: dirname(__DIR__) . '/Storage/Uploads',
    ],
];