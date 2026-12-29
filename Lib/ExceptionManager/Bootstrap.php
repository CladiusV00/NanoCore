<?php

declare(strict_types=1);

namespace Lib\ExceptionManager;

/**
 * Bootstrap del ExceptionManager
 *
 * Registra los handlers globales de PHP para capturar:
 * - Excepciones no capturadas (set_exception_handler)
 * - Errores PHP convertidos a excepciones (set_error_handler)
 * - Errores fatales en shutdown (register_shutdown_function)
 *
 * Uso en Public/index.php (PRIMERA LÍNEA EJECUTABLE):
 *
 *   require_once __DIR__ . '/../Lib/ExceptionManager/Bootstrap.php';
 *   \Lib\ExceptionManager\Bootstrap::register();
 *
 *   // Luego el resto: autoload, config, routes...
 */
final class Bootstrap
{
    /** @var bool Evita registro doble */
    private static bool $registered = false;

    /** @var ExceptionManager|null Instancia compartida para renderizado */
    private static ?ExceptionManager $sharedManager = null;

    /**
     * Registra los handlers globales.
     * Debe llamarse ANTES de cualquier otro require/include.
     */
    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        // Cargar configuración APP_DEBUG / APP_ENV si existe
        $configFile = dirname(__DIR__, 2) . '/Config/app.php';
        if (is_file($configFile)) {
            require_once $configFile;
        }

        $debug = defined('APP_DEBUG') ? (bool) APP_DEBUG : false;
        $env   = defined('APP_ENV')   ? (string) APP_ENV : 'production';

        // Crear instancia compartida del manager
        self::$sharedManager = new ExceptionManager();
        self::$sharedManager->setDebug($debug);
        self::$sharedManager->setEnvironment($env);

        // 1. Excepciones no capturadas (throw sin catch)
        set_exception_handler(function (\Throwable $e): void {
            self::handleThrowable($e);
        });

        // 2. Errores PHP (warnings, notices, etc.) → Exception
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            // Respetar operador @ y error_reporting()
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        // 3. Errores fatales (E_ERROR, E_PARSE, etc.) en shutdown
        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error !== null && self::isFatal($error['type'])) {
                $e = new \ErrorException(
                    $error['message'],
                    0,
                    $error['type'],
                    $error['file'],
                    $error['line']
                );
                self::handleThrowable($e);
            }
        });

        self::$registered = true;
    }

    /**
     * Verifica si un tipo de error es fatal.
     */
    private static function isFatal(int $type): bool
    {
        return in_array($type, [
            E_ERROR,
            E_PARSE,
            E_CORE_ERROR,
            E_COMPILE_ERROR,
            E_USER_ERROR,
            E_RECOVERABLE_ERROR,
        ], true);
    }

    /**
     * Maneja un Throwable usando el manager compartido.
     */
    private static function handleThrowable(\Throwable $e): void
    {
        if (self::$sharedManager === null) {
            // Fallback extremo si algo falló antes del registro
            self::fallbackRender($e);
            return;
        }

        self::$sharedManager->setError($e);
        echo self::$sharedManager->render();
        exit(1);
    }

    /**
     * Renderizado de emergencia si el manager no está disponible.
     */
    private static function fallbackRender(Throwable $e): void
    {
        if (!headers_sent()) {
            header('HTTP/1.0 500 Error interno del servidor');
        }
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $file = htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8');
        $line = (int) $e->getLine();
        $trace = htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><title>500 - Error interno</title>
<style>body{font-family:sans-serif;margin:40px;color:#333}.box{max-width:800px;margin:auto;padding:20px;border:1px solid #ccc;border-radius:8px}pre{background:#f5f5f5;padding:10px;overflow:auto}</style></head>
<body><div class="box"><h1>500 - Error interno del servidor</h1><p>Excepción no capturada: <strong>$msg</strong></p><p>Archivo: <code>$file</code> (línea $line)</p><pre>$trace</pre></div></body></html>
HTML;
        exit(1);
    }

    /**
     * Obtiene la instancia compartida del manager (para uso en router, etc.).
     */
    public static function getManager(): ExceptionManager
    {
        if (self::$sharedManager === null) {
            self::register();
        }
        return self::$sharedManager;
    }

    /**
     * Permite inyectar un manager personalizado (testing, etc.).
     */
    public static function setManager(ExceptionManager $manager): void
    {
        self::$sharedManager = $manager;
    }
}