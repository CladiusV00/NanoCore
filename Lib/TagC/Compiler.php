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

                case 'component':
                    $output[] = $this->compileComponent($token);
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

            case 'csrf':
                return "<?php echo \\Lib\\Security\\Csrf::field(); ?>";

            case 'extends':
                // Se maneja en TagC::render() para herencia de layouts
                return "<?php // @extends {$expression} ?>";

            case 'section':
                $sectionName = trim($expression, '"\'');
                return "<?php \$_tagc_section_stack[] = '{$sectionName}'; ob_start(); ?>";

            case 'yield':
                // Manejar @yield('name', 'default') - dividir por coma y tomar primer argumento como nombre
                $parts = array_map('trim', explode(',', $expression, 2));
                $yieldName = trim($parts[0], '"\'');
                $defaultValue = isset($parts[1]) ? trim($parts[1], '"\'') : null;
                
                if ($defaultValue !== null) {
                    return "<?php if (isset(\$_tagc_sections['{$yieldName}'])) { echo \$_tagc_sections['{$yieldName}']; } else { echo " . var_export($defaultValue, true) . "; } ?>";
                }
                return "<?php if (isset(\$_tagc_sections['{$yieldName}'])) { echo \$_tagc_sections['{$yieldName}']; } ?>";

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
                return "<?php \$_tagc_sections[array_pop(\$_tagc_section_stack)] = ob_get_clean(); ?>";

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

    /**
     * Compila un token de componente <x-name /> a su equivalente en PHP.
     *
     * @param array $token Token de tipo 'component'.
     * @return string Código PHP generado.
     */
    protected function compileComponent(array $token): string
    {
        $name = $token['name'];
        $attributes = $token['attributes'];
        $content = $token['content'];
        $selfClosing = $token['selfClosing'];
        
        // Parsear atributos del formato key="value" o :key="$variable"
        // Genera código PHP que evalúa las props dinámicas en runtime
        $propsCode = $this->buildPropsCode($attributes);
        
        // Parsear slots de uso (como <x-slot name="header">contenido</x-slot>)
        $slots = $this->parseComponentSlots($content ?? '');
        
        // Generar código que llama a nuestro método renderComponent
        return sprintf(
            '<?php echo \Lib\TagC\TagC::renderComponent(%s, %s, %s); ?>',
            var_export($name, true),
            $propsCode,
            var_export($slots, true)
        );
    }
    
    /**
     * Genera el código PHP del array de props de un componente.
     * Soporta:
     *   key="value"    -> string literal (número/boolean autodetectado)
     *   :key="$var"    -> variable de la vista, evaluada en runtime
     *   :key="$var['k']" -> acceso a array, evaluado en runtime
     *
     * Las expresiones dinámicas solo se aceptan si son referencias simples a
     * variables (con accesos a array opcionales); cualquier otra cosa se
     * trata como string literal para evitar ejecución de código arbitrario.
     *
     * @param string $attributes String de atributos HTML
     * @return string Código PHP del array (ej: array('columns' => ($cols ?? null)))
     */
    protected function buildPropsCode(string $attributes): string
    {
        $pattern = '/(:?([a-zA-Z][a-zA-Z0-9_-]*)\s*=\s*)(?:"([^"]*)"|\'([^\']*)\')/';
        
        preg_match_all($pattern, $attributes, $matches, PREG_SET_ORDER);
        
        $parts = [];
        foreach ($matches as $match) {
            $isDynamic = !empty($match[1]); // Si empieza con :, es dinámico (v-bind)
            $attrName = var_export($match[2], true);
            $attrValue = $match[3] ?? $match[4]; // Puede estar en comillas dobles o simples
            
            if ($isDynamic && preg_match('/^\$[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*(\[[^\]]*\])*$/', $attrValue)) {
                // Atributo dinámico: :key="$variable" -> se evalúa en runtime
                $parts[] = "{$attrName} => ({$attrValue} ?? null)";
            } else {
                // Atributo estático (o dinámico no reconocido): número, boolean o string
                if (is_numeric($attrValue)) {
                    $parts[] = "{$attrName} => " . ($attrValue + 0);
                } elseif ($attrValue === 'true' || $attrValue === 'false') {
                    $parts[] = "{$attrName} => " . var_export($attrValue === 'true', true);
                } else {
                    $parts[] = "{$attrName} => " . var_export($attrValue, true);
                }
            }
        }
        
        return 'array(' . implode(', ', $parts) . ')';
    }
    
    /**
     * Parsea los atributos de un componente en un array de props.
     * Soporta:
     *   key="value" -> string literal
     *   key='$variable' -> variable de la vista
     *   :key="$variable" -> variable dinámica (v-bind)
     *
     * @param string $attributes String de atributos HTML
     * @return array<string, mixed> Array de props
     */
    protected function parseComponentAttributes(string $attributes): array
    {
        $props = [];
        
        // Expresión regular para capturar atributos: name="value" o name='$variable' o :name="$variable"
        $pattern = '/(:?([a-zA-Z][a-zA-Z0-9_-]*)\s*=\s*)(?:"([^"]*)"|\'([^\']*)\')/';
        
        preg_match_all($pattern, $attributes, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $isDynamic = !empty($match[1]); // Si empieza con :, es dinámico (v-bind)
            $attrName = $match[2];
            $attrValue = $match[3] ?? $match[4]; // Puede estar en comillas dobles o simples
            
            if ($isDynamic) {
                // Atributo dinámico: :key="$variable" -> pasa la variable tal cual
                $props[$attrName] = $attrValue;
            } else {
                // Atributo estático: key="value" 
                // Intentamos determinar si es un número, boolean, o string
                if (is_numeric($attrValue)) {
                    $props[$attrName] = $attrValue + 0; // Convertir a número
                } elseif ($attrValue === 'true' || $attrValue === 'false') {
                    $props[$attrName] = ($attrValue === 'true');
                } else {
                    $props[$attrName] = $attrValue;
                }
            }
        }
        
        return $props;
    }

    /**
     * Parsea los slots de uso de un componente.
     * Busca tags como: <x-slot name="nombre">contenido</x-slot>
     * y devuelve un array nombre => contenido.
     * 
     * @param string $content Contenido entre las etiquetas de apertura y cierre del componente
     * @return array<string, string> Array de slots (nombre => contenido)
     */
    protected function parseComponentSlots(string $content): array
    {
        $slots = [];
        
        // Patrón para encontrar <x-slot name="nombre">contenido</x-slot>
        // También soporta <x-slot name='nombre'>contenido</x-slot>
        $pattern = '/<x-slot\s+name\s*=\s*[\'"]([^\'"]+)[\'"]\s*>(.*?)<\/x-slot>/s';
        
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $slotName = $match[1];
                $slotContent = $match[2];
                $slots[$slotName] = $slotContent;
            }
        }
        
        return $slots;
    }
}
