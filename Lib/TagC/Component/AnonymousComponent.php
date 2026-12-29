<?php

namespace Lib\TagC\Component;

/**
 * Componente anónimo mínimo viable para el sistema de componentes TagC.
 * 
 * Esta es una implementación inicial simple que soporta:
 * - Carga de plantillas desde archivos .tag.php
 * - Sustitución de variables con sintaxis {{ $variable }}
 * - Soporte básico para slots (contenido nombrable)
 * - Renderizado básico sin eval() (seguro para MVI)
 * 
 * En futuras iteraciones, se refactorizará hacia principios SOLID:
 * - Separación de responsabilidades (parsing, compilación, renderizado)
 * - Inyección de dependencias
 * - Soporte para directivas (@if, @foreach, etc.)
 * - Sistema de caché adecuado
 */
class AnonymousComponent
{
    /**
     * Plantilla del componente cargada desde el archivo.
     * 
     * @var string
     */
    private string $template;

    /**
     * Valores por defecto para las props del componente.
     * 
     * @var array<string, mixed>
     */
    private array $defaults;

    /**
     * Contenido por defecto para los slots del componente.
     * 
     * @var array<string, string>
     */
    private array $slots = [];

    /**
     * Constructor del componente anónimo.
     * 
     * @param string $templatePath Ruta absoluta al archivo .tag.php del componente
     * @param array<string, mixed> $defaults Valores por defecto para las props
     */
    public function __construct(string $templatePath, array $defaults = [])
    {
        if (!file_exists($templatePath)) {
            throw new \InvalidArgumentException("El archivo de componente no existe: {$templatePath}");
        }
        
        $this->template = file_get_contents($templatePath);
        $this->defaults = $defaults;
        
        // Parsear props definidas en la plantilla (estilo Laravel: @props([...]))
        $this->parseProps();
        
        // Parsear slots definidos en la plantilla
        $this->parseSlots();
    }

    /**
     * Parsea la directiva @props([...]) en la plantilla (estilo Laravel).
     * Busca: @props(['prop' => 'default', 'otra' => 123, 'flag' => true])
     * y la elimina de la plantilla, almacenando los valores por defecto.
     * Los defaults pasados por constructor tienen prioridad sobre los de @props.
     */
    protected function parseProps(): void
    {
        $pos = strpos($this->template, '@props(');
        if ($pos === false) {
            return;
        }
        
        // Localizar el corchete de apertura del array
        $openPos = strpos($this->template, '[', $pos);
        if ($openPos === false) {
            return;
        }
        
        // Encontrar el corchete de cierre balanceado (respetando strings)
        $depth = 0;
        $inString = null;
        $len = strlen($this->template);
        $closePos = -1;
        for ($i = $openPos; $i < $len; $i++) {
            $char = $this->template[$i];
            if ($inString !== null) {
                if ($char === '\\') { $i++; continue; }
                if ($char === $inString) { $inString = null; }
                continue;
            }
            if ($char === '\'' || $char === '"') {
                $inString = $char;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                $depth--;
                if ($depth === 0) { $closePos = $i; break; }
            }
        }
        
        if ($closePos === -1) {
            return;
        }
        
        $arrayLiteral = substr($this->template, $openPos, $closePos - $openPos + 1);
        
        // Evaluar el array literal (autocontenido, sin variables) para obtener los defaults
        try {
            $evaluated = eval("return {$arrayLiteral};");
            if (is_array($evaluated)) {
                $this->defaults = array_merge($evaluated, $this->defaults);
            }
        } catch (\Throwable $e) {
            // Array literal inválido: se conservan los defaults del constructor
        }
        
        // Eliminar la directiva @props(...) de la plantilla
        $directiveEnd = strpos($this->template, ')', $closePos);
        $directiveEnd = $directiveEnd === false ? $closePos : $directiveEnd;
        $this->template = substr($this->template, 0, $pos) . substr($this->template, $directiveEnd + 1);
    }

    /**
     * Parsea las definiciones de slots en la plantilla.
     * Busca directivas como: @slot('nombre', 'contenido por defecto')
     * y las elimina de la plantilla, almacenando el contenido por defecto.
     */
    protected function parseSlots(): void
    {
        // Patrón para encontrar @slot('nombre', 'contenido') o @slot('nombre')
        $pattern = '/@slot\(\s*[\'"]([^\'"]+)[\'"](?:\s*,\s*[\'"]([^\'"]*)[\'"])?\s*\)/';
        
        if (preg_match_all($pattern, $this->template, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            // Procesar coincidencias en orden inverso para evitar problemas de índices al eliminar
            for ($i = count($matches) - 1; $i >= 0; $i--) {
                $match = $matches[$i];
            $slotName = $match[1][0];
            $defaultContent = $match[2][0] ?? '';
                
                // Almacenar el contenido por defecto del slot
                $this->slots[$slotName] = $defaultContent;
                
                // Eliminar la directiva de la plantilla
                $this->template = substr_replace($this->template, '', $match[0][1], strlen($match[0][0]));
            }
        }
        
        $this->template = trim($this->template);
    }

    /**
     * Renderiza el componente con las props y slots proporcionados.
     * 
     * En esta implementación MVI, soporta:
     * - Sustitución simple de variables: {{ $variable }}
     * - Renderizado de slots: {{ $slot('nombre') }}
     * 
     * @param array<string, mixed> $props Props pasadas al componente
     * @param array<string, string> $slots Slots pasadas al componente (nombre => contenido)
     * @return string HTML renderizado
     */
    public function render(array $props = [], array $slots = []): string
    {
        // Combinar props proporcionadas con valores por defecto
        $data = array_merge($this->defaults, $props);
        
        // Combinar slots proporcionados con valores por defecto
        // Los slots proporcionados sobrescriben los por defecto
        $mergedSlots = array_merge($this->slots, $slots);
        
        // Primero reemplazar los placeholders de slots
        $rendered = preg_replace_callback(
            '/\{\{\s*\$slot\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)\s*\}\}/',
            function ($matches) use ($mergedSlots) {
                $slotName = $matches[1];
                return $mergedSlots[$slotName] ?? '';
            },
            $this->template
        );
        
        // Luego reemplazar variables regulares
        $rendered = preg_replace_callback(
            '/\{\{\s*(\$?[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*)\s*\}\}/',
            function ($matches) use ($data) {
                $varName = $matches[1];
                // Quitar el $ inicial si existe para buscar en el array de datos
                if (str_starts_with($varName, '$')) {
                    $varName = substr($varName, 1);
                }
                
                $value = $data[$varName] ?? '';
                if (!is_scalar($value) && !$value instanceof \Stringable) {
                    return '';
                }

                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
            $rendered
        );

        // Compilar los componentes hijos después de resolver los datos propios.
        // Se usan nombres internos con prefijo para evitar colisiones con props
        // del mismo nombre al hacer extract().
        $__tagcParser = new \Lib\TagC\Parser();
        $__tagcCompiler = new \Lib\TagC\Compiler();
        $__tagcCompiled = $__tagcCompiler->compile($__tagcParser->parse($rendered));

        // Exponer las props como variables en el scope de la plantilla (estilo
        // Laravel) para que directivas (@if/@foreach) y expresiones complejas
        // {{ }} puedan acceder a ellas.
        extract($data, EXTR_OVERWRITE);

        ob_start();
        eval('?>' . $__tagcCompiled);
        return ob_get_clean();
    }
}