<?php

namespace Lib\TagC;

/**
 * Parser de TagC.
 * 
 * Analiza el contenido de una vista y extrae las directivas (@if, @foreach, etc.)
 * y las expresiones de escape ({{ }}) para su posterior compilación.
 */
class Parser
{
    /**
     * Parsea el contenido de una vista y devuelve un array de tokens.
     *
     * @param string $content Contenido HTML/TagC de la vista.
     * @return array Lista de tokens identificados.
     */
    public function parse(string $content): array
    {
        $tokens = [];

        // Dividir el contenido en líneas para procesar directivas
        $lines = explode("\n", $content);

        foreach ($lines as $line) {
            $trimmed = ltrim($line);

            // Detectar directivas @directive(...)
            if (preg_match('/^@(\w+)(?:\((.*?)\))?\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'directive',
                    'name' => $matches[1],
                    'expression' => $matches[2] ?? null,
                ];
            }
            // Detectar directivas de cierre @end...
            elseif (preg_match('/^@end(\w+)\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'end_directive',
                    'name' => $matches[1],
                ];
            }
            // Detectar @yield('name') o @yield("name")
            elseif (preg_match('/^@yield\((.+?)\)\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'directive',
                    'name' => 'yield',
                    'expression' => trim($matches[1], '"\''),
                ];
            }
            // Detectar expresiones de escape {{ ... }}
            elseif (preg_match_all('/\{\{\s*(.+?)\s*\}\}/', $line, $matches, PREG_OFFSET_CAPTURE)) {
                $tokens[] = [
                    'type' => 'text',
                    'value' => $line,
                    'expressions' => $matches[1],
                ];
            }
            else {
                $tokens[] = [
                    'type' => 'text',
                    'value' => $line,
                ];
            }
        }

        return $tokens;
    }
}
