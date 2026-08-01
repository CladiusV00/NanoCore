<?php
/**
 * corex - Output/ConsoleOutput
 *
 * Salida con colores ANSI y helpers de formato.
 * Detecta soporte de color (TTY / getenv NO_COLOR).
 */

declare(strict_types=1);

namespace App\Console\Output;

final class ConsoleOutput
{
    private bool $color;
    private $stdout;
    private $stderr;

    // Códigos ANSI
    private const COLORS = [
        'reset'     => "\033[0m",
        'bold'      => "\033[1m",
        'dim'       => "\033[2m",
        'red'       => "\033[31m",
        'green'     => "\033[32m",
        'yellow'    => "\033[33m",
        'blue'      => "\033[34m",
        'magenta'   => "\033[35m",
        'cyan'      => "\033[36m",
        'white'     => "\033[37m",
        'bgred'     => "\033[41m",
        'bggreen'   => "\033[42m",
        'bgblue'    => "\033[44m",
    ];

    public function __construct(?bool $forceColor = null)
    {
        if ($forceColor !== null) {
            $this->color = $forceColor;
        } elseif (getenv('NO_COLOR') !== false && getenv('NO_COLOR') !== '') {
            $this->color = false;
        } else {
            $this->color = (bool) (function_exists('stream_isatty') && stream_isatty(STDOUT));
        }

        $this->stdout = fopen('php://stdout', 'w');
        $this->stderr = fopen('php://stderr', 'w');
    }

    public function colorSupported(): bool
    {
        return $this->color;
    }

    // ---------- Escritura básica ----------

    public function write(string $text, bool $newline = true): void
    {
        fwrite($this->stdout, $text . ($newline ? PHP_EOL : ''));
    }

    public function writeln(string $text): void
    {
        $this->write($text, true);
    }

    public function error(string $text): void
    {
        fwrite($this->stderr, $this->style($text, 'red') . PHP_EOL);
    }

    public function success(string $text): void
    {
        $this->writeln($this->style($text, 'green'));
    }

    public function warn(string $text): void
    {
        $this->writeln($this->style($text, 'yellow'));
    }

    public function info(string $text): void
    {
        $this->writeln($this->style($text, 'cyan'));
    }

    // ---------- Helpers de estilo ----------

    public function style(string $text, string $color): string
    {
        if (!$this->color || !isset(self::COLORS[$color])) {
            return $text;
        }
        return self::COLORS[$color] . $text . self::COLORS['reset'];
    }

    public function bold(string $text): string
    {
        return $this->style($text, 'bold');
    }

    // ---------- Componentes visuales ----------

    public function title(string $title): void
    {
        $line = str_repeat('=', max(40, strlen($title) + 4));
        $this->writeln($this->style($line, 'cyan'));
        $this->writeln($this->style('  ' . $title, 'bold'));
        $this->writeln($this->style($line, 'cyan'));
    }

    public function section(string $label): void
    {
        $this->writeln('');
        $this->writeln($this->style('▶ ' . $label, 'magenta'));
    }

    /**
     * Tabla simple en ASCII.
     *
     * @param array<int,array<int|string,string>> $rows  Primera fila = encabezados
     */
    public function table(array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $normalized = [];
        $columns = [];

        foreach ($rows as $row) {
            if ($row === null) {
                continue;
            }

            if (array_values($row) !== $row) {
                if (empty($columns)) {
                    $columns = array_keys($row);
                }
                $normalized[] = array_map('strval', array_merge(array_fill_keys($columns, ''), $row));
            } else {
                $normalized[] = array_map('strval', $row);
            }
        }

        if (empty($normalized)) {
            return;
        }

        $cols = max(array_map('count', $normalized));
        $widths = array_fill(0, $cols, 0);

        foreach ($normalized as $row) {
            foreach ($row as $i => $cell) {
                $len = strlen(preg_replace('/\x1b\[[0-9;]*m/', '', (string)$cell));
                $widths[$i] = max($widths[$i], $len);
            }
        }

        $border = '+' . implode('+', array_map(fn($w) => str_repeat('-', $w + 2), $widths)) . '+';
        $this->writeln($border);

        $first = true;
        foreach ($normalized as $row) {
            $line = '|';
            for ($i = 0; $i < $cols; $i++) {
                $cellStr = (string) ($row[$i] ?? '');
                $visible = strlen(preg_replace('/\x1b\[[0-9;]*m/', '', $cellStr));
                $pad = $widths[$i] - $visible;
                $line .= ' ' . $cellStr . str_repeat(' ', $pad) . ' |';
            }
            $this->writeln($line);

            if ($first) {
                $this->writeln($border);
                $first = false;
            }
        }

        $this->writeln($border);
    }

    public function newLine(int $n = 1): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->write('');
        }
    }
}
