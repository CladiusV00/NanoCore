<?php
/**
 * corex - Kernel
 *
 * Despachador central. Recibe argv, encuentra el comando solicitado
 * y lo ejecuta. Si no se pasa ningún comando, muestra ayuda.
 *
 * Configuración esperada (config/console.php):
 *   [
 *     'name'      => 'corex',
 *     'version'   => '1.0.0',
 *     'signature' => 'NanoCore CLI',
 *     'commands'  => [
 *        // rutas explícitas (opcional)
 *        'list' => App\Console\Commands\ListCommand::class,
 *        ...
 *     ],
 *     'paths'     => [
 *        'commands' => __DIR__ . '/../commands', // carpeta con comandos
 *     ],
 *   ]
 */

declare(strict_types=1);

namespace App\Console;

use App\Console\Input\ArgvParser;
use App\Console\Output\ConsoleOutput;
use Throwable;

final class Kernel
{
    /** @var array<string,mixed> */
    private array $config;

    private string $corexDir;

    private ConsoleOutput $output;

    /** @var array<string,Command> nombre => instancia */
    private array $commands = [];

    /** @var array<string,string> nombre => clase (registro) */
    private array $registry = [];

    /** @var object|null Contenedor de la aplicación */
    private ?object $app = null;

    public function __construct(array $config, string $corexDir, ?object $app = null)
    {
        $this->config   = $config;
        $this->corexDir = $corexDir;
        $this->output   = new ConsoleOutput();
        $this->app      = $app;

        $this->registerCommands();
    }

    /**
     * Punto de entrada principal.
     *
     * @param array<int,string> $argv
     */
    public function handle(array $argv): int
    {
        $parsed = ArgvParser::parse($argv);
        $name   = $parsed['command'];

        // Sin argumentos => ayuda general
        if ($name === null) {
            $this->showBanner();
            $this->showHelp();
            return 0;
        }

        // Aliases
        $name = $this->resolveAlias($name);

        // Comando especial: help
        if ($name === 'help') {
            $target = $parsed['args'][0] ?? null;
            if ($target === null) {
                $this->showHelp();
                return 0;
            }
            return $this->showCommandHelp($target);
        }

        // Comando especial: list
        if ($name === 'list') {
            return $this->listCommands();
        }

        // Versión
        if ($name === '--version' || $name === '-V' || $name === 'version') {
            $this->showBanner();
            return 0;
        }

        if (!isset($this->commands[$name])) {
            $this->output->error("Comando no encontrado: {$name}");
            $this->output->writeln('Ejecuta: corex list   para ver los comandos disponibles.');
            return 1;
        }

        $command = $this->commands[$name];

        try {
            return $command->run($argv);
        } catch (Throwable $e) {
            $this->output->error('Excepción: ' . $e->getMessage());
            if (getenv('COREX_DEBUG')) {
                $this->output->writeln($e->getTraceAsString());
            }
            return 1;
        }
    }

    // ---------- Registro de comandos ----------

    private function registerCommands(): void
    {
        // 1) Comandos declarados explícitamente en config
        $explicit = $this->config['commands'] ?? [];
        if (is_array($explicit)) {
            foreach ($explicit as $alias => $class) {
                if (is_int($alias)) {
                    $this->registerCommand(null, (string)$class);
                } else {
                    $this->registerCommand((string)$alias, (string)$class);
                }
            }
        }

        // 2) Auto-descubrimiento en la carpeta commands/
        $paths = $this->config['paths'] ?? [];
        $commandsDir = $paths['commands'] ?? ($this->corexDir . '/commands');

        if (is_dir($commandsDir)) {
            foreach (glob($commandsDir . '/*.php') ?: [] as $file) {
                $class = $this->classFromFile($file);
                if ($class !== null) {
                    $this->registerCommand(null, $class);
                }
            }
        }
    }

    private function registerCommand(?string $alias, string $class): void
    {
        if (!class_exists($class)) {
            return;
        }
        $reflection = new \ReflectionClass($class);
        if ($reflection->isAbstract()) {
            return;
        }
        if (!$reflection->isSubclassOf(Command::class)) {
            return;
        }

        /** @var Command $instance */
        $instance = new $class($this->output, $this->app);
        $name = $instance->getName();

        if ($name === '') {
            return;
        }

        $this->commands[$name] = $instance;
        $this->registry[$name] = $class;

        if ($alias !== null && $alias !== $name) {
            $this->commands[$alias] = $instance;
            $this->registry[$alias] = $class;
        }
    }

    /**
     * Convierte ruta de archivo en nombre de clase PSR-4 esperado.
     * Convención: corex/commands/FooBar.php => App\Console\Commands\FooBar
     */
    private function classFromFile(string $file): ?string
    {
        $basename = pathinfo($file, PATHINFO_FILENAME);
        if ($basename === '' || str_starts_with($basename, '.')) {
            return null;
        }
        return 'App\\Console\\Commands\\' . $basename;
    }

    // ---------- Aliases ----------

    private function resolveAlias(string $name): string
    {
        $aliases = $this->config['aliases'] ?? [];
        return $aliases[$name] ?? $name;
    }

    // ---------- Pantallas ----------

    private function showBanner(): void
    {
        $name      = $this->config['name']      ?? 'corex';
        $version   = $this->config['version']   ?? '0.0.0';
        $signature = $this->config['signature'] ?? '';

        $this->output->title($name . ' v' . $version);
        if ($signature !== '') {
            $this->output->writeln('  ' . $signature);
        }
        $this->output->newLine();
    }

    private function showHelp(): void
    {
        $this->output->section('Comandos disponibles');
        $rows = [];
        foreach ($this->commands as $name => $cmd) {
            $rows[] = [$name, $cmd->getDescription()];
        }
        // Ordenar alfabéticamente
        usort($rows, fn($a, $b) => strcmp((string)$a[0], (string)$b[0]));
        $this->output->table(array_merge([['Comando', 'Descripción']], $rows));

        $this->output->newLine();
        $this->output->writeln('Uso:  corex <comando> [argumentos] [opciones]');
        $this->output->writeln('      corex help <comando>   para ayuda detallada');
    }

    private function listCommands(): int
    {
        $this->showBanner();
        $this->showHelp();
        return 0;
    }

    private function showCommandHelp(string $name): int
    {
        $name = $this->resolveAlias($name);
        if (!isset($this->commands[$name])) {
            $this->output->error("Comando no encontrado: {$name}");
            return 1;
        }
        $this->output->title('Ayuda: ' . $name);
        $this->output->writeln($this->commands[$name]->getHelp());
        return 0;
    }
}
