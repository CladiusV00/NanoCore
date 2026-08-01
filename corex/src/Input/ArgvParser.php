<?php
/**
 * corex - Input/ArgvParser
 *
 * Parsea el array argv en una estructura:
 *   [
 *     'command' => 'list',
 *     'args'    => ['arg1', 'arg2'],
 *     'options' => ['verbose' => true, 'name' => 'Foo']
 *   ]
 *
 * Reglas:
 *   - El primer token es el comando (puede ser "namespace:action" como "make:controller")
 *   - Tokens que empiezan con "--" o "-" son opciones
 *     - "--name=Foo"  => ['name' => 'Foo']
 *     - "--name Foo"  => ['name' => 'Foo']
 *     - "--verbose"   => ['verbose' => true]
 *     - "-v"          => ['v' => true]
 *   - Todo lo demás son argumentos posicionales
 */

declare(strict_types=1);

namespace App\Console\Input;

final class ArgvParser
{
    /**
     * @param array<int,string> $argv
     * @return array{command:?string,args:array<int,string>,options:array<string,mixed>}
     */
    public static function parse(array $argv): array
    {
        $command = null;
        $args    = [];
        $options = [];

        $count = count($argv);
        $i = 0;

        // Primer token = comando (si existe y no empieza con -)
        if ($count > 0 && !str_starts_with((string)$argv[0], '-')) {
            $command = (string) array_shift($argv);
            $count = count($argv);
        }

        while ($i < $count) {
            $token = (string) $argv[$i];

            // --key=value
            if (preg_match('/^--([a-zA-Z0-9_\-]+)=(.*)$/', $token, $m)) {
                $options[$m[1]] = $m[2];
                $i++;
                continue;
            }

            // --key value  o  --key
            if (str_starts_with($token, '--')) {
                $key = substr($token, 2);
                $next = $argv[$i + 1] ?? null;

                // Si el siguiente token NO es una opción, lo tomamos como valor
                if ($next !== null && !str_starts_with((string)$next, '-')) {
                    $options[$key] = (string) $next;
                    $i += 2;
                } else {
                    $options[$key] = true;
                    $i++;
                }
                continue;
            }

            // -v  o  -abc
            if (str_starts_with($token, '-') && $token !== '-') {
                $short = ltrim($token, '-');
                // Combinación corta tipo -abc => cada letra es flag
                if (strlen($short) > 1) {
                    foreach (str_split($short) as $ch) {
                        $options[$ch] = true;
                    }
                } else {
                    $options[$short] = true;
                }
                $i++;
                continue;
            }

            // Argumento posicional
            $args[] = $token;
            $i++;
        }

        return [
            'command' => $command,
            'args'    => $args,
            'options' => $options,
        ];
    }
}
