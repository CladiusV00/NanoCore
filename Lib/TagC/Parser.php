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
    /** @var array<string, string> Mapa de placeholders a contenido original protegido */
    protected array $protectedRegions = [];

    /** @var int Contador para generar placeholders únicos */
    protected int $placeholderCounter = 0;

    /**
     * Parsea el contenido de una vista y devuelve un array de tokens.
     *
     * @param string $content Contenido HTML/TagC de la vista.
     * @return array Lista de tokens identificados.
     */
    public function parse(string $content): array
    {
        // Resetear estado para cada parseo
        $this->protectedRegions = [];
        $this->placeholderCounter = 0;

        // Proteger regiones que no deben ser parseadas (PHP blocks, HTML comments, code/pre/script/style tags)
        $protectedContent = $this->protectRegions($content);

        $tokens = [];

        // Dividir el contenido en líneas para procesar directivas
        $lines = explode("\n", $protectedContent);

        $componentBuffer = '';
        $componentName = null;

        foreach ($lines as $line) {
            // Los componentes pueden ocupar varias líneas. Acumularlos permite
            // que sus slots lleguen juntos al compilador.
            if ($componentName !== null) {
                $componentBuffer .= "\n" . $line;

                if (preg_match('/<\/x-' . preg_quote($componentName, '/') . '\s*>/i', $line)) {
                    $tokens = array_merge($tokens, $this->parseInlineDirectives($componentBuffer));
                    $componentBuffer = '';
                    $componentName = null;
                }

                continue;
            }

            if (preg_match('/<x-(?!slot\b)([a-zA-Z][a-zA-Z0-9_-]*)\b/i', $line, $componentMatch)
                && !preg_match('/<x-' . preg_quote($componentMatch[1], '/') . '\b[^>]*\/\s*>/i', $line)
                && !preg_match('/<\/x-' . preg_quote($componentMatch[1], '/') . '\s*>/i', $line)
            ) {
                $componentBuffer = $line;
                $componentName = $componentMatch[1];
                continue;
            }

            $trimmed = ltrim($line);

            // Detectar directivas de cierre @end... al inicio de línea (DEBE IR PRIMERO)
            if (preg_match('/^@end(\w+)\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'end_directive',
                    'name' => $matches[1],
                ];
            }
            // Detectar directivas @directive(...) al inicio de línea
            elseif (preg_match('/^@(\w+)(?:\((.*?)\))?\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'directive',
                    'name' => $matches[1],
                    'expression' => $matches[2] ?? null,
                ];
            }
            // Detectar @yield('name') o @yield("name") al inicio de línea
            elseif (preg_match('/^@yield\((.+?)\)\s*$/', $trimmed, $matches)) {
                $tokens[] = [
                    'type' => 'directive',
                    'name' => 'yield',
                    'expression' => trim($matches[1], '"\''),
                ];
            }
            // Detectar directivas inline (@yield, @section, @if, etc.) en cualquier parte de la línea
            else {
                $tokens = array_merge($tokens, $this->parseInlineDirectives($line));
            }
        }

        if ($componentName !== null) {
            $tokens = array_merge($tokens, $this->parseInlineDirectives($componentBuffer));
        }

        // Restaurar regiones protegidas en tokens de texto
        $this->restoreProtectedRegionsInTokens($tokens);

        return $tokens;
    }

    /**
     * Protege regiones que no deben ser parseadas reemplazándolas con placeholders.
     * 
     * Regiones protegidas:
     * - Bloques PHP: <?php ... ?> y <?= ... ?>
     * - Comentarios HTML: <!-- ... -->
     * - Etiquetas HTML que no deben parsearse: <code>...</code>, <pre>...</pre>, <script>...</script>, <style>...</style>
     *
     * @param string $content Contenido original
     * @return string Contenido con placeholders
     */
    protected function protectRegions(string $content): string
    {
        // Usar una aproximación más robusta: escanear el contenido caracter por caracter
        // para manejar correctamente anidamiento y superposición
        return $this->protectRegionsAdvanced($content);
    }

    /**
     * Versión avanzada de protección de regiones que maneja correctamente
     * el anidamiento y superposición de regiones.
     */
    protected function protectRegionsAdvanced(string $content): string
    {
        $length = strlen($content);
        $result = '';
        $i = 0;
        
        // Stack para rastrear etiquetas abiertas
        $tagStack = [];
        
        while ($i < $length) {
            // Verificar inicio de bloque PHP: <?php o <?
            if ($i + 5 <= $length && substr($content, $i, 5) === '<?php') {
                $endPos = strpos($content, '?>', $i + 5);
                if ($endPos !== false) {
                    $phpContent = substr($content, $i, $endPos + 2 - $i);
                    $placeholder = $this->createPlaceholder($phpContent, 'php');
                    $result .= $placeholder;
                    $i = $endPos + 2;
                    continue;
                }
            }
            
            // Verificar short echo tag: <?=
            if ($i + 2 <= $length && substr($content, $i, 2) === '<?=') {
                $endPos = strpos($content, '?>', $i + 2);
                if ($endPos !== false) {
                    $phpContent = substr($content, $i, $endPos + 2 - $i);
                    $placeholder = $this->createPlaceholder($phpContent, 'php');
                    $result .= $placeholder;
                    $i = $endPos + 2;
                    continue;
                }
            }
            
            // Verificar comentario HTML: <!--
            if ($i + 4 <= $length && substr($content, $i, 4) === '<!--') {
                $endPos = strpos($content, '-->', $i + 4);
                if ($endPos !== false) {
                    $commentContent = substr($content, $i, $endPos + 3 - $i);
                    $placeholder = $this->createPlaceholder($commentContent, 'comment');
                    $result .= $placeholder;
                    $i = $endPos + 3;
                    continue;
                }
            }
            
            // Verificar etiquetas de apertura protegidas: <code>, <pre>, <script>, <style>
            if ($content[$i] === '<') {
                $tagMatch = null;
                if (preg_match('/^<(code|pre|script|style)\b([^>]*)>/i', substr($content, $i), $tagMatch)) {
                    $tagName = strtolower($tagMatch[1]);
                    $tagEnd = $i + strlen($tagMatch[0]);
                    
                    // Buscar la etiqueta de cierre correspondiente
                    $closePattern = '</' . $tagName . '>';
                    $closePos = stripos($content, $closePattern, $tagEnd);
                    
                    if ($closePos !== false) {
                        $fullTagContent = substr($content, $i, $closePos + strlen($closePattern) - $i);
                        $placeholder = $this->createPlaceholder($fullTagContent, 'tag:' . $tagName);
                        $result .= $placeholder;
                        $i = $closePos + strlen($closePattern);
                        continue;
                    }
                }
            }
            
            // Carácter normal
            $result .= $content[$i];
            $i++;
        }
        
        return $result;
    }

    /**
     * Crea un placeholder único para una región protegida.
     */
    protected function createPlaceholder(string $originalContent, string $type): string
    {
        $placeholder = '{{__TAGC_PROTECTED_' . $this->placeholderCounter++ . '__}}';
        $this->protectedRegions[$placeholder] = $originalContent;
        return $placeholder;
    }

    /**
     * Restaura las regiones protegidas en los tokens de texto.
     */
    protected function restoreProtectedRegionsInTokens(array &$tokens): void
    {
        foreach ($tokens as &$token) {
            if ($token['type'] === 'text') {
                $token['value'] = $this->restoreProtectedRegions($token['value']);
            }
        }
    }

    /**
     * Restaura placeholders en un string con su contenido original.
     */
    protected function restoreProtectedRegions(string $text): string
    {
        $result = $text;
        foreach ($this->protectedRegions as $placeholder => $original) {
            $result = str_replace($placeholder, $original, $result);
        }
        return $result;
    }

    /**
     * Parsea directivas inline en una línea de texto.
     *
     * @param string $line Línea de texto a parsear.
     * @return array Tokens encontrados.
     */
    protected function parseInlineDirectives(string $line): array
    {
        $tokens = [];
        $offset = 0;
        $length = strlen($line);

        // PRIMERO: Detectar componentes <x-name /> o <x-name>...</x-name>
        // Este patrón debe ir antes que las directivas inline para evitar conflictos
        $componentPattern = '/<x-(?!slot\b)([a-zA-Z][a-zA-Z0-9_-]*)\b([^>]*)>(?:(.*?)<\/x-\1\s*>)?/is';
        
        while (preg_match($componentPattern, $line, $matches, PREG_OFFSET_CAPTURE, $offset)) {
            $fullMatch = $matches[0][0];
            $matchOffset = $matches[0][1];
            $componentName = $matches[1][0];
            $attributes = $matches[2][0] ?? '';
            $content = $matches[3][0] ?? null; // Puede ser null para autoclose o contenido para componentes con cierre
            
            // Texto antes del componente
            if ($matchOffset > $offset) {
                $textBefore = substr($line, $offset, $matchOffset - $offset);
                $tokens[] = [
                    'type' => 'text',
                    'value' => $textBefore,
                ];
            }

            // Token de componente
            $tokens[] = [
                'type' => 'component',
                'name' => $componentName,
                'attributes' => $attributes,
                'content' => $content,
                'selfClosing' => ($content === null), // true si es autoclose <x-name />
            ];

            $offset = $matchOffset + strlen($fullMatch);
        }

        // Si encontramos componentes, procesamos solo lo que queda después del último componente
        // y luego continuamos con las directivas inline en el resto
        if ($offset > 0) {
            // Procesar el resto de la línea después del último componente encontrado
            $remainingLine = substr($line, $offset);
            
            // Resetear para procesar directivas en el resto
            $tokensRemaining = [];
            $offsetRemaining = 0;
            $lengthRemaining = strlen($remainingLine);
            
            // Regex para detectar directivas inline: @directive(...) o @enddirective
            $pattern = '/@(end\w+|\w+\([^)]*\))/';

            while (preg_match($pattern, $remainingLine, $matches, PREG_OFFSET_CAPTURE, $offsetRemaining)) {
                $fullMatch = $matches[0][0];
                $matchOffset = $matches[0][1];
                $directiveMatch = $matches[1][0];

                // Texto antes de la directiva
                if ($matchOffset > $offsetRemaining) {
                    $textBefore = substr($remainingLine, $offsetRemaining, $matchOffset - $offsetRemaining);
                    $tokensRemaining[] = [
                        'type' => 'text',
                        'value' => $textBefore,
                    ];
                }

                // Determinar tipo de token
                if (str_starts_with($directiveMatch, 'end')) {
                    // @enddirective
                    $tokensRemaining[] = [
                        'type' => 'end_directive',
                        'name' => substr($directiveMatch, 3),
                    ];
                } else {
                    // @directive(...) - extraer nombre y expresión
                    if (preg_match('/^(\w+)\((.*)\)$/', $directiveMatch, $dirMatches)) {
                        $directiveName = $dirMatches[1];
                        $expression = $dirMatches[2];
                        
                        if ($directiveName === 'yield') {
                            $tokensRemaining[] = [
                                'type' => 'directive',
                                'name' => 'yield',
                                'expression' => trim($expression, '"\''),
                            ];
                        } else {
                            $tokensRemaining[] = [
                                'type' => 'directive',
                                'name' => $directiveName,
                                'expression' => $expression,
                            ];
                        }
                    }
                }

                $offsetRemaining = $matchOffset + strlen($fullMatch);
            }

            // Texto restante después de la última directiva
            if ($offsetRemaining < $lengthRemaining) {
                $textAfter = substr($remainingLine, $offsetRemaining);
                $tokensRemaining[] = [
                    'type' => 'text',
                    'value' => $textAfter,
                ];
            }

            // Si no se encontraron directivas inline en el resto, devolver como texto
            if (empty($tokensRemaining)) {
                $tokensRemaining[] = [
                    'type' => 'text',
                    'value' => $remainingLine,
                ];
            }

            $tokens = array_merge($tokens, $tokensRemaining);
            return $tokens;
        }

        // Si no se encontraron componentes, continuar con la lógica original de directivas inline
        // Regex para detectar directivas inline: @directive(...) o @enddirective
        $pattern = '/@(end\w+|\w+\([^)]*\))/';

        while (preg_match($pattern, $line, $matches, PREG_OFFSET_CAPTURE, $offset)) {
            $fullMatch = $matches[0][0];
            $matchOffset = $matches[0][1];
            $directiveMatch = $matches[1][0];

            // Texto antes de la directiva
            if ($matchOffset > $offset) {
                $textBefore = substr($line, $offset, $matchOffset - $offset);
                $tokens[] = [
                    'type' => 'text',
                    'value' => $textBefore,
                ];
            }

            // Determinar tipo de token
            if (str_starts_with($directiveMatch, 'end')) {
                // @enddirective
                $tokens[] = [
                    'type' => 'end_directive',
                    'name' => substr($directiveMatch, 3),
                ];
            } else {
                // @directive(...) - extraer nombre y expresión
                if (preg_match('/^(\w+)\((.*)\)$/', $directiveMatch, $dirMatches)) {
                    $directiveName = $dirMatches[1];
                    $expression = $dirMatches[2];
                    
                    if ($directiveName === 'yield') {
                        $tokens[] = [
                            'type' => 'directive',
                            'name' => 'yield',
                            'expression' => trim($expression, '"\''),
                        ];
                    } else {
                        $tokens[] = [
                            'type' => 'directive',
                            'name' => $directiveName,
                            'expression' => $expression,
                        ];
                    }
                }
            }

            $offset = $matchOffset + strlen($fullMatch);
        }

        // Texto restante después de la última directiva
        if ($offset < $length) {
            $textAfter = substr($line, $offset);
            $tokens[] = [
                'type' => 'text',
                'value' => $textAfter,
            ];
        }

        // Si no se encontraron directivas inline, devolver la línea completa como texto
        if (empty($tokens)) {
            $tokens[] = [
                'type' => 'text',
                'value' => $line,
            ];
        }

        return $tokens;
    }
}
