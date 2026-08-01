<?php

namespace App\Http\Controllers;

use Lib\TagC\TagC;

class Controller
{
    /** Indica si TagC ha sido inicializado. */
    protected static $tagCInitialized = false;

    /**
     * Inicializa TagC con las rutas de vistas y caché por defecto.
     */
    protected function initTagC(): void
    {
        if (!self::$tagCInitialized) {
            if (!defined('TAGC_VIEWS_PATH') || !defined('TAGC_CACHE_PATH')) {
                require_once __DIR__ . '/../../../Config/app.php';
            }

            $viewsPath = defined('TAGC_VIEWS_PATH') ? TAGC_VIEWS_PATH : __DIR__ . '/../../../Resources/Views';
            $cachePath = defined('TAGC_CACHE_PATH') ? TAGC_CACHE_PATH : __DIR__ . '/../../../Storage/Cache/Views';

            TagC::init($viewsPath, $cachePath);
            self::$tagCInitialized = true;
        }
    }

    /**
     * Renderiza una vista y elige el motor adecuado según el archivo disponible.
     *
     * Si existe la vista .tag.php y TagC está habilitado, usa TagC.
     * En caso contrario, renderiza la vista tradicional .php.
     *
     * @param string $view Nombre de la vista (notación punto: 'home.index').
     * @param array  $data Datos a inyectar en la vista.
     * @return string HTML renderizado.
     */
    public function view(string $view, array $data = []): string
    {
        if (!defined('TAGC_ENABLED')) {
            require_once __DIR__ . '/../../../Config/app.php';
        }

        $route = str_replace('.', '/', $view);
        $tagFile = __DIR__ . '/../../../Resources/Views/' . $route . '.tag.php';
        $phpFile = __DIR__ . '/../../../Resources/Views/' . $route . '.php';

        if (defined('TAGC_ENABLED') && TAGC_ENABLED && file_exists($tagFile)) {
            $this->initTagC();
            return TagC::render($view, $data);
        }

        if (file_exists($phpFile)) {
            return $this->viewLegacy($view, $data);
        }

        throw new \Exception("La vista [{$view}] no existe en: {$tagFile} o {$phpFile}");
    }

    /**
     * Renderiza una vista tradicional de PHP (sin TagC).
     * Mantiene compatibilidad con vistas antiguas.
     *
     * @param string $route Ruta de la vista (notación punto o ruta relativa).
     * @param array  $data  Datos a inyectar.
     * @return string HTML renderizado.
     */
    public function viewLegacy($route, $data = [])
    {
        extract($data);

        $route = str_replace('.', '/', $route);
        $filePath = __DIR__ . '/../../../Resources/Views/' . $route . '.php';

        if (file_exists($filePath)) {
            ob_start();
            include $filePath;
            return ob_get_clean();
        }

        return "El archivo no existe: {$filePath}";
    }

    /**
     * Redirige a una ruta específica.
     *
     * @param string $route URL de destino.
     */
    public function redirect(string $route): void
    {
        header("location: {$route}");
        exit;
    }
}