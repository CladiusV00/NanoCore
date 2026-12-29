<?php

namespace Lib\TagC;

/**
 * Motor de plantillas TagC (Tag Compiler).
 * 
 * Inspirado en la sintaxis de Laravel Blade, TagC permite escribir
 * vistas limpias con directivas que se compilan a PHP plano.
 * 
 * Uso básico:
 *   TagC::render('vista', ['nombre' => 'Juan']);
 */
class TagC
{
    /** Ruta base donde se encuentran las vistas (.tag.php). */
    protected static $viewsPath;

    /** Ruta donde se almacenan las vistas compiladas (caché). */
    protected static $cachePath;

    /** Instancia del parser de directivas. */
    protected static $parser;

    /** Instancia del compilador a PHP. */
    protected static $compiler;

    /**
     * Inicializa el motor de plantillas con las rutas de vistas y caché.
     *
     * @param string $viewsPath Ruta a la carpeta de vistas.
     * @param string $cachePath Ruta a la carpeta de caché.
     */
    public static function init(string $viewsPath, string $cachePath): void
    {
        if (!defined('TAGC_CACHE_LIMIT')) {
            require_once __DIR__ . '/../../Config/app.php';
        }

        self::$viewsPath = rtrim($viewsPath, '/');
        self::$cachePath = rtrim($cachePath, '/');
        self::$parser    = new Parser();
        self::$compiler  = new Compiler();

        // Asegurar que la carpeta de caché exista
        if (!is_dir(self::$cachePath)) {
            mkdir(self::$cachePath, 0755, true);
        }
    }

    /**
     * Renderiza una vista con los datos proporcionados.
     *
     * @param string $view  Nombre de la vista (notación punto: 'home.index').
     * @param array  $data  Datos a inyectar en la vista.
     * @return string HTML renderizado.
     * @throws \Exception Si la vista no existe.
     */
    public static function render(string $view, array $data = []): string
    {
        if (!self::$parser) {
            throw new \RuntimeException('TagC no ha sido inicializado. Llama a TagC::init() primero.');
        }

        $viewFile = self::resolveViewPath($view);
        $cacheEnabled = self::isCacheEnabled();
        $cacheFile = self::$cachePath . '/' . self::cacheFileName($view);
        $source = file_get_contents($viewFile);

        // Obtener el directorio de la vista para reemplazar __DIR__ con la ruta absoluta
        $viewDir = dirname($viewFile);

        // Pre-procesar el source: reemplazar __DIR__ con la ruta absoluta del directorio de la vista
        // Esto asegura que los includes relativos funcionen correctamente cuando el archivo compilado
        // se ejecute desde el directorio de caché
        $source = str_replace('__DIR__', var_export($viewDir, true), $source);

        // Recompilar si la vista original cambió o no existe en caché
        if ($cacheEnabled && (!file_exists($cacheFile) || filemtime($viewFile) > filemtime($cacheFile))) {
            $tokens  = self::$parser->parse($source);
            $phpCode = self::$compiler->compile($tokens);

            file_put_contents($cacheFile, $phpCode);
        }

        if ($cacheEnabled) {
            self::pruneCache();
        }

        $layoutName = null;
        if (preg_match('/@extends\((.+?)\)/', $source, $matches)) {
            $layoutName = trim($matches[1], '"\'');
        }

        extract($data);

        // Si la caché está deshabilitada, compilar al vuelo e incluir el código directamente
        if (!$cacheEnabled) {
            $tokens  = self::$parser->parse($source);
            $phpCode = self::$compiler->compile($tokens);
            
            if (!isset($_tagc_sections)) {
                $_tagc_sections = [];
            }
            if (!isset($_tagc_section_stack)) {
                $_tagc_section_stack = [];
            }
            
            if ($layoutName) {
                ob_start();
                eval('?>' . $phpCode);
                ob_end_clean();
                return self::renderLayout($layoutName, $data, $_tagc_sections);
            }
            
            ob_start();
            eval('?>' . $phpCode);
            return ob_get_clean();
        }

        // Caché habilitada: incluir el archivo de caché
        if (!isset($_tagc_sections)) {
            $_tagc_sections = [];
        }
        if (!isset($_tagc_section_stack)) {
            $_tagc_section_stack = [];
        }

        if ($layoutName) {
            ob_start();
            include $cacheFile;
            ob_end_clean();

            return self::renderLayout($layoutName, $data, $_tagc_sections);
        }

        ob_start();
        include $cacheFile;
        return ob_get_clean();
    }

    /**
     * Indica si el sistema de caché está habilitado.
     *
     * @return bool true si la caché está activa, false en caso contrario.
     */
    protected static function isCacheEnabled(): bool
    {
        if (!defined('TAGC_CACHE_ENABLED')) {
            require_once __DIR__ . '/../../Config/app.php';
        }

        return defined('TAGC_CACHE_ENABLED') ? (bool) TAGC_CACHE_ENABLED : true;
    }

    /**
     * Renderiza un layout padre inyectando las secciones de la vista hija.
     *
     * @param string $layout Nombre del layout (notación punto).
     * @param array  $data   Datos a inyectar.
     * @param array  $_tagc_sections Secciones capturadas de la vista hija.
     * @return string HTML renderizado.
     */
    protected static function renderLayout(string $layout, array $data, array $_tagc_sections): string
    {
        $data['_tagc_sections'] = $_tagc_sections;

        return self::render($layout, $data);
    }

    /**
     * Mantiene solo las últimas N vistas compiladas en caché según la configuración.
     * Si la caché está deshabilitada, elimina todos los archivos compilados existentes.
     */
    protected static function pruneCache(): void
    {
        if (!defined('TAGC_CACHE_ENABLED')) {
            require_once __DIR__ . '/../../Config/app.php';
        }

        $cacheEnabled = defined('TAGC_CACHE_ENABLED') ? (bool) TAGC_CACHE_ENABLED : true;

        $files = glob(self::$cachePath . '/*.php');
        if ($files === false) {
            return;
        }

        // Si la caché está deshabilitada, eliminar todos los archivos y salir.
        if (!$cacheEnabled) {
            foreach ($files as $file) {
                @unlink($file);
            }
            return;
        }

        if (!defined('TAGC_CACHE_LIMIT') || !defined('TAGC_CACHE_MAX_SIZE_MB')) {
            require_once __DIR__ . '/../../Config/app.php';
        }

        $limit = (int) (defined('TAGC_CACHE_LIMIT') ? TAGC_CACHE_LIMIT : 100);
        $maxSizeBytes = (int) (defined('TAGC_CACHE_MAX_SIZE_MB') ? TAGC_CACHE_MAX_SIZE_MB : 50) * 1024 * 1024;

        // Si ambos límites están en 0, no se aplica ninguna restricción.
        if ($limit <= 0 && $maxSizeBytes <= 0) {
            return;
        }

        usort($files, function ($a, $b) {
            return filemtime($a) <=> filemtime($b);
        });

        $totalSize = 0;
        foreach ($files as $file) {
            $totalSize += filesize($file);
        }

        while (count($files) > $limit || $totalSize > $maxSizeBytes) {
            if (empty($files)) {
                break;
            }

            $oldest = array_shift($files);
            if (file_exists($oldest)) {
                $totalSize -= filesize($oldest);
                @unlink($oldest);
            }
        }
    }

    /**
     * Resuelve la ruta física de una vista a partir de su nombre.
     *
     * @param string $view Nombre con notación punto (ej: 'home.index').
     * @return string Ruta absoluta al archivo .tag.php.
     */
    protected static function resolveViewPath(string $view): string
    {
        $path = str_replace('.', '/', $view);
        $fullPath = self::$viewsPath . '/' . $path . '.tag.php';

        if (!file_exists($fullPath)) {
            throw new \Exception("La vista [{$view}] no existe en: {$fullPath}");
        }

        return $fullPath;
    }

    /**
     * Genera un nombre de archivo de caché único para una vista.
     *
     * @param string $view Nombre de la vista.
     * @return string Nombre del archivo de caché.
     */
    protected static function cacheFileName(string $view): string
    {
        return md5($view) . '.php';
    }

    /**
     * Renderiza un componente anónimo por nombre.
     * 
     * Este es un método mínimo viable para el sistema de componentes.
     * Busca el componente en Resources/Components/{name}/{name}.tag.php
     * y lo renderiza con las props y slots proporcionados.
     * 
     * @param string $name Nombre del componente (ej: 'hello-world')
     * @param array<string, mixed> $props Props a pasar al componente
     * @param array<string, string> $slots Slots a pasar al componente (nombre => contenido)
     * @return string HTML renderizado del componente
     */
    public static function renderComponent(string $name, array $props = [], array $slots = []): string
    {
        // Construir la ruta al componente: Resources/Components/{name}/{name}.tag.php
        $componentPath = __DIR__ . '/../../Resources/Components/' . $name . '/' . $name . '.tag.php';
        
        if (!file_exists($componentPath)) {
            return "<!-- Component {$name} not found at: {$componentPath} -->";
        }
        
        try {
            $component = new \Lib\TagC\Component\AnonymousComponent($componentPath);
            return $component->render($props, $slots);
        } catch (\Throwable $e) {
            return "<!-- Error rendering component {$name}: " . htmlspecialchars($e->getMessage()) . " -->";
        }
    }
}
