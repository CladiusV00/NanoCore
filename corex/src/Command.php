<?php
/**
 * corex - Command (clase base)
 *
 * Todas las clases de comandos deben extender esta.
 *
 * Convenciones:
 *   - $signature define cómo se invoca el comando (ej: "make:controller {name}")
 *   - $description aparece en "corex list"
 *   - handle() contiene la lógica
 *
 * Argumentos y opciones se declaran en $signature con sintaxis simple:
 *   {nombre}        => argumento requerido
 *   {nombre?}       => argumento opcional
 *   {--nombre}      => opción flag (true/false)
 *   {--nombre=valor} => opción con valor
 *
 * Ejemplo:
 *   protected string $signature = 'make:controller {name} {--resource}';
 */

declare(strict_types=1);

namespace App\Console;

use App\Console\Input\ArgvParser;
use App\Console\Output\ConsoleOutput;

abstract class Command
{
    protected string $signature   = '';
    protected string $description = '';

    /** @var array<string,mixed> */
    protected array $options = [];

    /** @var array<int,string> */
    protected array $args = [];

    protected ?ConsoleOutput $output = null;

    /**
     * Acceso al contenedor de la aplicación (opcional).
     * Se asigna desde el Kernel antes de ejecutar el comando.
     */
    protected ?object $app = null;

    /**
     * Firma parseada una sola vez (cache estático por clase).
     * @var array<string,mixed>|null
     */
    protected static array $parsedSignatures = [];

    public function __construct(?ConsoleOutput $output = null, ?object $app = null)
    {
        $this->output = $output ?? new ConsoleOutput();
        $this->app    = $app;
    }

    /**
     * Permite al Kernel inyectar el contenedor después de instanciar.
     */
    public function setApp(?object $app): void
    {
        $this->app = $app;
    }

    public function getSignature(): string
    {
        return $this->signature;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Nombre del comando extraído de la signature.
     * Ej: "make:controller {name}" => "make:controller"
     */
    public function getName(): string
    {
        return trim(explode(' ', $this->signature)[0] ?? '');
    }

    /**
     * Texto de ayuda legible para "corex help <comando>".
     */
    public function getHelp(): string
    {
        $help = $this->description ?: 'Sin descripción.';
        $help .= "\n\nUso:\n  corex " . $this->getName();
        // añadir placeholders
        if (preg_match_all('/\{([^}]+)\}/', $this->signature, $m)) {
            foreach ($m[1] as $tok) {
                $help .= ' [' . $tok . ']';
            }
        }
        return $help;
    }

    /**
     * Punto de entrada invocado por el Kernel.
     *
     * @param array<int,string> $argv
     */
    final public function run(array $argv): int
    {
        $parsed = ArgvParser::parse($argv);
        $this->args    = $parsed['args'];
        $this->options = $this->mergeWithSignature($parsed['options']);

        return $this->handle();
    }

    /**
     * Lógica del comando. Debe devolver un exit code (0 = éxito).
     */
    abstract protected function handle(): int;

    // ---------- Helpers para los comandos hijos ----------

    protected function argument(int|string $index, ?string $default = null): ?string
    {
        if (is_int($index)) {
            return $this->args[$index] ?? $default;
        }

        $arguments = $this->parseSignatureArguments();
        $position = array_search($index, $arguments, true);
        if ($position === false) {
            return $default;
        }

        return $this->args[$position] ?? $default;
    }

    protected function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }

    protected function line(string $text = ''): void
    {
        $this->output->writeln($text);
    }

    protected function info(string $text): void
    {
        $this->output->info($text);
    }

    protected function success(string $text): void
    {
        $this->output->success($text);
    }

    protected function warn(string $text): void
    {
        $this->output->warn($text);
    }

    protected function warning(string $text): void
    {
        $this->warn($text);
    }

    protected function error(string $text): void
    {
        $this->output->error($text);
    }

    protected function title(string $text): void
    {
        $this->output->title($text);
    }

    protected function section(string $text): void
    {
        $this->output->section($text);
    }

    protected function table(array $rows): void
    {
        $this->output->table($rows);
    }

    protected function ask(string $question, string $default = ''): string
    {
        if (function_exists('readline')) {
            $answer = readline($question . ' ');
            if ($answer === false) {
                return $default;
            }
        } else {
            $this->line($question);
            $answer = trim((string)fgets(STDIN));
        }
        return $answer === '' ? $default : $answer;
    }

    /**
     * Pregunta con entrada oculta (para contraseñas).
     * Usa stty en Unix para desactivar el eco; en Windows usa fallback visible con advertencia.
     * Garantiza restauración del eco incluso con Ctrl+C (try/finally).
     */
    protected function askHidden(string $question): string
    {
        $isUnix = strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN';
        $sttyAvailable = $isUnix && function_exists('shell_exec') && shell_exec('which stty 2>/dev/null') !== '';

        if (!$isUnix || !$sttyAvailable) {
            $this->warn('Advertencia: entrada oculta no disponible en este entorno; la contraseña será visible.');
            return $this->ask($question);
        }

        // Desactivar eco
        shell_exec('stty -echo');
        try {
            $this->line($question);
            $answer = trim((string)fgets(STDIN));
            $this->line(''); // nueva línea después de la entrada oculta
        } finally {
            // Restaurar eco SIEMPRE (incluso si hay excepción o Ctrl+C)
            shell_exec('stty echo');
        }

        return $answer;
    }

    protected function getOutput(): ConsoleOutput
    {
        return $this->output;
    }

    protected function getApp(): ?object
    {
        return $this->app;
    }

    // ---------- Internos ----------

    /**
     * Mezcla las opciones del CLI con las declaradas en la signature.
     * Garantiza que existan las claves declaradas (aunque sean null).
     */
    private function mergeWithSignature(array $cliOptions): array
    {
        $declared = $this->parseSignatureOptions();
        foreach ($declared as $name => $hasValue) {
            if (!array_key_exists($name, $cliOptions)) {
                $cliOptions[$name] = $hasValue ? null : false;
            }
        }
        return $cliOptions;
    }

    private function parseSignatureArguments(): array
    {
        if (preg_match_all('/\{([a-zA-Z0-9_]+)\??\}/', $this->signature, $m)) {
            return $m[1];
        }
        return [];
    }

    /**
     * Parsea los placeholders {--opt} y {--opt=val} de la signature.
     *
     * @return array<string,bool>  nombre => requiereValor
     */
    private function parseSignatureOptions(): array
    {
        $cacheKey = static::class . '::' . $this->signature;
        if (isset(self::$parsedSignatures[$cacheKey])) {
            return self::$parsedSignatures[$cacheKey];
        }

        $opts = [];
        if (preg_match_all('/\{--([a-zA-Z0-9_\-]+)(?:=([^}]+))?\}/', $this->signature, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $opts[$hit[1]] = isset($hit[2]);
            }
        }
        return self::$parsedSignatures[$cacheKey] = $opts;
    }
}
