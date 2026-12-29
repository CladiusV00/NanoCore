<?php

declare(strict_types=1);

use App\Core\Container;
use Lib\MiddlewareManager;
use Lib\Route;

$container = new Container();
Route::setContainer($container);
Route::setMiddlewares(new MiddlewareManager($container));

Route::get('/', static function (): void {
    echo '<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NanoCore</title>
</head>
<body style="max-width: 42rem; margin: 12vh auto; padding: 0 1.5rem; font: 1rem/1.6 system-ui, sans-serif; color: #1f2937;">
    <main>
        <p style="color: #2563eb; font-weight: 700;">NanoCore</p>
        <h1>El framework está listo</h1>
        <p>Esta instalación limpia contiene el núcleo de NanoCore. Agrega tus rutas y funcionalidades para comenzar una aplicación.</p>
    </main>
</body>
</html>';
});

// Register application routes above this dispatch call.
Route::dispatch();
