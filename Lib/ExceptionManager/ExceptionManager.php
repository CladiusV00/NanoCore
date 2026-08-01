<?php

namespace Lib\ExceptionManager;

use Throwable;

/**
 * ExceptionManager
 *
 * Renderizador visual de errores y excepciones para NanoCore.
 *
 * Trabaja en dos modos controlados por la constante APP_DEBUG (Config/app.php):
 *
 *   • MODO DEBUG (APP_DEBUG = true)
 *       Muestra toda la información técnica útil para el desarrollador:
 *       mensaje, archivo, línea, tipo de excepción, stack trace completo,
 *       variables del entorno, request, headers, etc.
 *
 *   • MODO PRODUCCIÓN (APP_DEBUG = false)
 *       Muestra una vista amigable y minimalista, sin detalles técnicos,
 *       apta para el usuario final. Los detalles se guardan en un log.
 *
 * Uso típico:
 *
 *   try {
 *       // código riesgoso
 *   } catch (Throwable $e) {
 *       $em = new ExceptionManager();
 *       $em->setError($e);
 *       echo $em->render();
 *       exit;
 *   }
 *
 *   // Para errores HTTP sin excepción:
 *   $em = new ExceptionManager();
 *   echo $em->showView('404');
 */
class ExceptionManager
{
    /** @var Throwable|string|null Excepción capturada o código de error HTTP ("404", "500"). */
    private mixed $error = null;

    /** @var string Directorio base donde están las vistas de error. */
    private string $viewsPath;

    /** @var string Directorio base donde se guardan los logs. */
    private string $logsPath;

    /** @var bool Modo debug activo (true) o producción (false). */
    private bool $debug;

    /** @var string Entorno actual ('local' | 'production' | ...). */
    private string $env;

    /**
     * Constructor.
     *
     * Lee la configuración desde las constantes globales definidas en
     * Config/app.php. Si no existen, usa valores seguros por defecto.
     */
    public function __construct()
    {
        // Rutas absolutas basadas en este archivo (no dependen del cwd).
        $base = dirname(__DIR__, 2); // sube dos niveles: ExceptionManager → Lib → raíz
        $this->viewsPath = $base . '/Lib/ExceptionManager/ExceptionViews';
        $this->logsPath  = $base . '/Storage/Logs';

        // Asegura que el directorio de logs exista.
        if (!is_dir($this->logsPath)) {
            @mkdir($this->logsPath, 0775, true);
        }

        // Carga la configuración general si está disponible.
        $configFile = $base . '/Config/app.php';
        if (is_file($configFile)) {
            require_once $configFile;
        }

        // Lee configuración global. Si no está definida, fallback seguro.
        $this->debug = defined('APP_DEBUG') ? (bool) APP_DEBUG : false;
        $this->env   = defined('APP_ENV')   ? (string) APP_ENV : 'production';
    }

    // =========================================================================
    // CONFIGURACIÓN DE ERROR
    // =========================================================================

    /**
     * Asigna el error a renderizar.
     *
     * @param Throwable|string $error Una excepción o un código HTTP ("404", "500").
     */
    public function setError(mixed $error): void
    {
        $this->error = $error;
    }

    /**
     * Devuelve el error almacenado.
     */
    public function getError(): mixed
    {
        return $this->error;
    }

    /**
     * Indica si el modo debug está activo.
     */
    public function isDebug(): bool
    {
        return $this->debug;
    }

    /**
     * Fuerza el modo debug para todas las vistas de error.
     */
    public function setDebug(bool $debug): void
    {
        $this->debug = $debug;
    }

    /**
     * Establece el entorno actual para la vista de error.
     */
    public function setEnvironment(string $env): void
    {
        $this->env = $env;
    }

    // =========================================================================
    // RENDERIZADO PRINCIPAL
    // =========================================================================

    /**
     * Renderiza el error almacenado en setError().
     *
     * Si el error es una excepción (Throwable), usa la vista genérica
     * ExceptionError.php. Si es un código HTTP ("404", "500"), usa
     * la vista específica correspondiente.
     *
     * @param bool $sendHeader Si true (por defecto), envía el header HTTP apropiado.
     * @return string HTML listo para imprimir.
     */
    public function render(bool $sendHeader = true): string
    {
        // Si no hay error, devolvemos una vista genérica 500.
        if ($this->error === null) {
            return $this->showView('500', $sendHeader);
        }

        // Si es una excepción real, renderizamos la vista genérica.
        if ($this->error instanceof Throwable) {
            $this->logException($this->error);
            return $this->renderThrowable($this->error, $sendHeader);
        }

        // Si es un código HTTP en string ("404", "500"), usamos showView.
        if (is_string($this->error)) {
            return $this->showView($this->error, $sendHeader);
        }

        // Cualquier otro caso: vista genérica 500.
        return $this->showView('500', $sendHeader);
    }

    /**
     * Renderiza una vista de error HTTP específica (404, 500, etc).
     *
     * @param string $view        Código de la vista: "404", "500", "403", "generic".
     * @param bool   $sendHeader  Si true, envía el header HTTP apropiado.
     * @return string HTML renderizado.
     */
    public function showView(string $view, bool $sendHeader = true): string
    {
        $view = strtolower(trim($view));

        // Una sola vista maneja todos los errores y adapta su contenido
        // según el código HTTP recibido.
        $map = [
            '404'     => ['file' => 'ExceptionError.php', 'code' => 404, 'title' => 'Página no encontrada'],
            '500'     => ['file' => 'ExceptionError.php', 'code' => 500, 'title' => 'Error interno del servidor'],
            '403'     => ['file' => 'ExceptionError.php', 'code' => 403, 'title' => 'Acceso denegado'],
            'generic' => ['file' => 'ExceptionError.php', 'code' => 500, 'title' => 'Se produjo un error'],
        ];

        if (!isset($map[$view])) {
            $view = 'generic';
        }

        $info = $map[$view];
        $file = $this->viewsPath . '/' . $info['file'];

        if (!is_file($file)) {
            return $this->fallbackHtml($info['code'], $info['title']);
        }

        return $this->renderTemplate(
            $file,
            $info['code'],
            $info['title'],
            $this->extractMessage(),
            $this->extractFile(),
            $this->extractLine(),
            $this->extractType(),
            $this->extractTrace(),
            $sendHeader
        );
    }

    /**
     * Renderiza una excepción (Throwable) usando la vista genérica.
     */
    private function renderThrowable(Throwable $e, bool $sendHeader = true): string
    {
        $file = $this->viewsPath . '/ExceptionError.php';

        if (!is_file($file)) {
            return $this->fallbackHtml(500, 'Error interno del servidor', $e->getMessage());
        }

        return $this->renderTemplate(
            $file,
            500,
            'Error interno del servidor',
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            get_class($e),
            $e->getTraceAsString(),
            $sendHeader
        );
    }

    /**
     * Renderiza una plantilla de error usando el mismo flujo tanto para HTTP como para excepciones.
     */
    private function renderTemplate(
        string $file,
        int $errorCode,
        string $errorTitle,
        string $errorMessage,
        string $errorFile,
        int $errorLine,
        string $errorType,
        string $stackTrace,
        bool $sendHeader = true
    ): string {
        if ($sendHeader && !headers_sent()) {
            header('HTTP/1.0 ' . $errorCode . ' ' . $errorTitle);
        }

        $requestUri    = $_SERVER['REQUEST_URI'] ?? 'Desconocida';
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $debug         = $this->debug;
        $env           = $this->env;

        ob_start();
        try {
            (function () use (
                $file, $errorCode, $errorTitle, $errorMessage, $errorFile,
                $errorLine, $errorType, $stackTrace, $requestUri,
                $requestMethod, $debug, $env
            ) {
                extract([
                    'errorCode'     => $errorCode,
                    'errorTitle'    => $errorTitle,
                    'errorMessage'  => $errorMessage,
                    'errorFile'     => $errorFile,
                    'errorLine'     => $errorLine,
                    'errorType'     => $errorType,
                    'stackTrace'    => $stackTrace,
                    'requestUri'    => $requestUri,
                    'requestMethod' => $requestMethod,
                    'debug'         => $debug,
                    'env'           => $env,
                ], EXTR_SKIP);
                include $file;
            })();
        } catch (Throwable $renderError) {
            ob_end_clean();
            return $this->fallbackHtml($errorCode, $errorTitle, $renderError->getMessage());
        }

        return (string) ob_get_clean();
    }

    // =========================================================================
    // LOGGING
    // =========================================================================

    /**
     * Registra la excepción en un archivo de log.
     *
     * En producción, este log es la única fuente de información sobre
     * el error (la vista no muestra nada técnico al usuario).
     */
    private function logException(Throwable $e): void
    {
        $logFile = $this->logsPath . '/exceptions-' . date('Y-m-d') . '.log';

        $entry = sprintf(
            "[%s] %s: %s\n  Archivo: %s\n  Linea:   %s\n  URI:     %s %s\n  Trace:\n%s\n%s",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $_SERVER['REQUEST_METHOD'] ?? 'CLI',
            $_SERVER['REQUEST_URI'] ?? '',
            $e->getTraceAsString(),
            str_repeat('-', 80) . "\n"
        );

        // @ para no romper el flujo si el log falla por permisos.
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    // =========================================================================
    // HELPERS PRIVADOS
    // =========================================================================

    private function extractMessage(): string
    {
        if ($this->error instanceof Throwable) {
            return $this->error->getMessage();
        }
        if (is_string($this->error)) {
            return $this->error;
        }
        return 'Error desconocido';
    }

    private function extractFile(): string
    {
        if ($this->error instanceof Throwable) {
            return $this->error->getFile();
        }
        return 'Desconocido';
    }

    private function extractLine(): int
    {
        if ($this->error instanceof Throwable) {
            return (int) $this->error->getLine();
        }
        return 0;
    }

    private function extractType(): string
    {
        if ($this->error instanceof Throwable) {
            return get_class($this->error);
        }
        return 'N/A';
    }

    private function extractTrace(): string
    {
        if ($this->error instanceof Throwable) {
            return $this->error->getTraceAsString();
        }
        return '';
    }

    /**
     * HTML minimo de fallback cuando no se encuentra la vista.
     * Nunca debe fallar, ni siquiera si el sistema de archivos esta roto.
     */
    private function fallbackHtml(int $code, string $title, ?string $detail = null): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeCode  = (int) $code;

        $detailHtml = '';
        if ($this->debug && $detail !== null && $detail !== '') {
            $detailHtml = '<pre style="background:#f5f5f5;padding:12px;border-radius:6px;'
                        . 'overflow:auto;text-align:left;font-size:12px;color:#333;">'
                        . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8')
                        . '</pre>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{$safeCode} - {$safeTitle}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
               background: #f5f5f5; margin: 0; padding: 40px; color: #333; }
        .box { max-width: 600px; margin: 60px auto; background: white;
               padding: 40px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);
               text-align: center; }
        h1 { font-size: 4rem; margin: 0 0 16px; color: #e74c3c; }
        h2 { font-size: 1.4rem; margin: 0 0 12px; color: #222; }
        p  { color: #666; margin: 0 0 24px; }
        a  { display: inline-block; padding: 10px 20px; background: #3498db;
               color: white; text-decoration: none; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>{$safeCode}</h1>
        <h2>{$safeTitle}</h2>
        <p>Lo sentimos, algo no salio como esperabamos.</p>
        {$detailHtml}
        <a href="/">Volver al inicio</a>
    </div>
</body>
</html>
HTML;
    }
}
