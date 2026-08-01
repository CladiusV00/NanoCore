<?php

namespace Lib\TagC;

/**
 * Compilador de TagC.
 * 
 * Transforma los tokens generados por el Parser en código PHP plano,
 * listo para ser ejecutado por el motor.
 */
class Compiler
{
    /**
     * Compila un array de tokens en código PHP.
     *
     * @param array $tokens Tokens generados por Parser::parse().
     * @return string Código PHP compilado.
     */
    public function compile(array $tokens): string
    {
        $output = [];

        foreach ($tokens as $token) {
            switch ($token['type']) {
                case 'directive':
                    $output[] = $this->compileDirective($token['name'], $token['expression']);
                    break;

                case 'end_directive':
                    $output[] = $this->compileEndDirective($token['name']);
                    break;

                case 'text':
                    $output[] = $this->compileText($token);
                    break;
            }
        }

        return implode("\n", $output);
    }

    /**
     * Compila una directiva a su equivalente en PHP.
     *
     * @param string $name       Nombre de la directiva (ej: 'if', 'foreach').
     * @param string|null $expression Expresión entre paréntesis.
     * @return string Código PHP generado.
     */
    protected function compileDirective(string $name, ?string $expression): string
    {
        switch ($name) {
            case 'if':
                return "<?php if ({$expression}): ?>";

            case 'elseif':
                return "<?php elseif ({$expression}): ?>";

            case 'else':
                return "<?php else: ?>";

            case 'foreach':
                return "<?php foreach ({$expression}): ?>";

            case 'for':
                return "<?php for ({$expression}): ?>";

            case 'while':
                return "<?php while ({$expression}): ?>";

            case 'switch':
                return "<?php switch ({$expression}): ?>";

            case 'case':
                return "<?php case {$expression}: ?>";

            case 'default':
                return "<?php default: ?>";

            case 'break':
                return "<?php break; ?>";

            case 'continue':
                return "<?php continue; ?>";

            case 'php':
                return "<?php";

            case 'extends':
                // Se maneja en TagC::render() para herencia de layouts
                return "<?php // @extends {$expression} ?>";

            case 'section':
                $sectionName = trim($expression, '"\'');
                return "<?php \$_tagc_sections['{$sectionName}'] = function() { ?>";

            case 'yield':
                $yieldName = trim($expression, '"\'');
                return "<?php if (isset(\$_tagc_sections['{$yieldName}'])) { \$_tagc_sections['{$yieldName}'](); } ?>";

            default:
                return "<?php // Directiva desconocida: @{$name} ?>";
        }
    }

    /**
     * Compila una directiva de cierre.
     *
     * @param string $name Nombre de la directiva a cerrar.
     * @return string Código PHP de cierre.
     */
    protected function compileEndDirective(string $name): string
    {
        switch ($name) {
            case 'if':
            case 'foreach':
            case 'for':
            case 'while':
                return "<?php end{$name}; ?>";

            case 'switch':
                return "<?php endswitch; ?>";

            case 'section':
                return "<?php }; ?>";

            default:
                return "<?php // Cierre desconocido: @end{$name} ?>";
        }
    }

    /**
     * Compila un token de texto, reemplazando las expresiones {{ }} y {!! !!}.
     *
     * @param array $token Token de tipo 'text'.
     * @return string Texto con código PHP inyectado.
     */
    protected function compileText(array $token): string
    {
        $line = $token['value'];

        // Reemplazar {!! $var !!} (sin escapar)
        $line = preg_replace_callback(
            '/\{!!\s*(.+?)\s*!!\}/',
            function ($matches) {
                return "<?php echo {$matches[1]}; ?>";
            },
            $line
        );

        // Reemplazar {{ $var }} (con escape HTML)
        $line = preg_replace_callback(
            '/\{\{\s*(.+?)\s*\}\}/',
            function ($matches) {
                return "<?php echo htmlspecialchars({$matches[1]}, ENT_QUOTES, 'UTF-8'); ?>";
            },
            $line
        );

        return $line;
    }
}
