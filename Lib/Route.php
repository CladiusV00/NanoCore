<?php

namespace Lib;

use Lib\ExceptionManager\ExceptionManager;

use Closure;

/**
 * Router Facade - Gestión centralizada de rutas HTTP con soporte para grupos,
 * middlewares, inyección de dependencias y despacho automático.
 */
class Route
{
    // =========================================================================
    // PROPIEDADES ESTÁTICAS
    // =========================================================================

    /** Almacena todas las rutas registradas organizadas por método HTTP (GET, POST, etc). */
    private static $routes = [];

    /** Instancia del gestor de middlewares que ejecuta los filtros de la aplicación. */
    static private $middlewares = [];

    /**
     * Atributos del grupo de rutas activo (prefijo y middlewares).
     * Se usa para aplicar configuración común a múltiples rutas.
     * Soporta anidamiento: los grupos hijos heredan los atributos del grupo padre.
     */
    protected static $currentGroupAttributes = [];

    /** Contenedor de inyección de dependencias para resolver controladores y servicios. */
    protected static $container;


    // =========================================================================
    // MÉTODOS DE CONFIGURACIÓN
    // =========================================================================

    /**
     * Asigna el contenedor de dependencias para resolver automáticamente
     * instancias de controladores y servicios.
     * 
     * @param object $container Contenedor DI (ej: Pimple, PHP-DI).
     */
    public static function setContainer($container): void
    {
        self::$container = $container;
    }

    /**
     * Asigna la instancia del gestor de middlewares que procesará
     * los filtros antes de ejecutar cada handler de ruta.
     * 
     * @param object $middlewares Instancia de MiddlewareManager.
     */
    public static function setMiddlewares($middlewares): void
    {
        self::$middlewares = $middlewares;
    }

    /**
     * Genera una URL pública respetando la carpeta base de la aplicación.
     * Puede sobreescribirse con APP_BASE_PATH en el entorno.
     */
    public static function url(string $path = ''): string
    {
        $basePath = getenv('APP_BASE_PATH');
        if ($basePath === false || $basePath === '') {
            $scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
            $basePath = basename($scriptDirectory) === 'Public'
                ? dirname($scriptDirectory)
                : $scriptDirectory;
        }

        $basePath = $basePath === '/' || $basePath === '.' ? '' : rtrim($basePath, '/');
        return $basePath . '/' . ltrim($path, '/');
    }

    public static function redirect(string $path, int $status = 302): void
    {
        header('Location: ' . self::url($path), true, $status);
        exit;
    }


    // =========================================================================
    // MÉTODOS DE ENRUTAMIENTO
    // =========================================================================

    /**
     * Define un grupo de rutas que comparten atributos (prefijo y middlewares).
     * Permite organizar rutas relacionadas y aplicarles configuración común.
     * 
     * Los grupos pueden anidarse: un grupo hijo hereda y extiende
     * los atributos del grupo padre.
     * 
     * Ejemplo:
     *   Route::group(['prefix' => 'admin', 'middleware' => 'auth'], function() {
     *       Route::get('dashboard', ...);
     *       Route::get('users', ...);
     *   });
     * 
     * @param array $attributes Configuración del grupo ['prefix' => '...', 'middleware' => '...'].
     * @param Closure $callback Función que define las rutas del grupo.
     */
    public static function group(array $attributes, Closure $callback): void
    {
        // Guardar atributos previos para manejar grupos anidados (PUSH).
        $parentAttributes = self::$currentGroupAttributes;

        $newAttributes = $parentAttributes;

        // Fusiona el nuevo prefijo con el prefijo del grupo padre si existe.
        // Ej: Grupo padre 'api' + nuevo 'v1' = 'api/v1'
        if (isset($attributes['prefix']) && !empty($attributes['prefix'])) {
            $parentPrefix = $parentAttributes['prefix'] ?? ''; 
            $newAttributes['prefix'] = trim($parentPrefix, '/') . '/' . trim($attributes['prefix'], '/');
        }

        // Fusiona nuevos middlewares con los del grupo padre.
        // Los middlewares padres se ejecutan primero (orden importante).
        if (isset($attributes['middleware'])) {
            $parentMiddlewares = $parentAttributes['middleware'] ?? [];
            $newMiddlewares = is_array($attributes['middleware']) ? $attributes['middleware'] : [$attributes['middleware']];
            $newAttributes['middleware'] = array_merge($parentMiddlewares, $newMiddlewares);
        }

        // Activar el nuevo estado del grupo para las siguientes rutas.
        self::$currentGroupAttributes = $newAttributes;

        // Ejecutar el closure: todas las rutas llamadas aquí heredarán los atributos.
        $callback();

        // Restaurar el estado anterior (POP) para soportar anidamiento.
        self::$currentGroupAttributes = $parentAttributes;
    }

    /**
     * Registra una ruta GET.
     * 
     * @param string $uri Ruta (ej: 'users', 'posts/:id', 'posts/:id/comments').
     * @param callable|array $callback Closure o array [ControllerClass, 'method'].
     * @param array|null $middlewares Middlewares específicos para esta ruta.
     */
    public static function get($uri, $callback, array $middlewares = null): void
    {
        self::registerRoute('GET', $uri, $callback, $middlewares);
    }

    /**
     * Registra una ruta POST.
     * 
     * @param string $uri Ruta de la solicitud.
     * @param callable|array $callback Closure o array [ControllerClass, 'method'].
     * @param array|null $middlewares Middlewares específicos para esta ruta.
     */
    public static function post($uri, $callback, array $middlewares = null): void
    {
        self::registerRoute('POST', $uri, $callback, $middlewares);
    }

    /**
     * Función interna que registra una ruta aplicando atributos del grupo actual.
     * 
     * Encadena:
     * 1. Aplica prefijo y middlewares del grupo.
     * 2. Almacena la ruta en el registro principal.
     * 3. Registra los middlewares en el gestor de middlewares.
     * 
     * @param string $method Método HTTP (GET, POST, PUT, DELETE, etc).
     * @param string $uri Ruta de la solicitud.
     * @param callable|array $callback Handler de la ruta.
     * @param array|null $middlewares Middlewares locales de la ruta.
     */
    private static function registerRoute(string $method, string $uri, $callback, ?array $middlewares): void
    {
        // Calcula la URI final (con prefijo aplicado) y los middlewares combinados.
        $result = self::applyGroupAttributes($uri, $middlewares);
        $finalUri = $result['uri'];
        $finalMiddlewares = $result['middlewares'];

        // Almacena la ruta en el registro principal.
        self::$routes[$method][$finalUri] = $callback;
        
        // Registra los middlewares en el gestor para ejecutarlos en dispatch().
        if (!empty($finalMiddlewares)) {
            if (!isset(self::$middlewares->middlewarePipeline[$finalUri])) {
                self::$middlewares->middlewarePipeline[$finalUri] = [];
            }
            self::$middlewares->middlewarePipeline[$finalUri] = array_merge(
                self::$middlewares->middlewarePipeline[$finalUri],
                $finalMiddlewares
            );
        }
    }

    /**
     * Calcula la URI final y los middlewares combinados aplicando
     * los atributos del grupo actual.
     * 
     * Ejemplo:
     *   Grupo: ['prefix' => 'admin', 'middleware' => ['auth']]
     *   URI: 'users'
     *   Resultado: ['uri' => 'admin/users', 'middlewares' => ['auth']]
     * 
     * @param string $uri Ruta original de la solicitud.
     * @param array|null $middlewares Middlewares locales de la ruta.
     * @return array Array con 'uri' y 'middlewares' calculados.
     */
    private static function applyGroupAttributes(string $uri, ?array $middlewares): array
    {
        $prefix = self::$currentGroupAttributes['prefix'] ?? ''; 
        
        // Concatena prefijo + URI limpiando barras redundantes.
        $finalUri = trim($prefix . '/' . trim($uri, '/'), '/');

        // Combina middlewares del grupo + middlewares locales de la ruta.
        $groupMiddlewares = self::$currentGroupAttributes['middleware'] ?? [];
        $finalMiddlewares = array_merge($groupMiddlewares, $middlewares ?? []);
        
        return [
            'uri' => $finalUri,
            'middlewares' => $finalMiddlewares
        ];
    }
    

    // =========================================================================
    // MÉTODO DE DESPACHO (Encaminamiento y Ejecución)
    // =========================================================================

    /**
         * Procesa la solicitud HTTP actual:
         * 1. Extrae URI y método HTTP.
         * 2. Busca la ruta registrada que coincida.
         * 3. Extrae parámetros dinámicos (ej: :id).
         * 4. Ejecuta middlewares de la ruta.
         * 5. Llama al handler (Closure o Controller).
         * 6. Envía la respuesta.
         */
        public static function dispatch(): void
        {
            // Obtiene la URI del parámetro GET 'url' (ej: ?url=users/123).
            $uri = isset($_GET['url']) ? trim($_GET['url'], "/") : '';
            // Obtiene el método HTTP (GET, POST, PUT, DELETE, etc).
            $method = $_SERVER['REQUEST_METHOD'];

            // Limpia parámetros query string de la URI.
            if (strpos($uri, "?")) {
                $uri = substr($uri, 0, strpos($uri, '?'));
            }

            // Verifica si existen rutas registradas para el método HTTP.
            if (!isset(self::$routes[$method])) {
                header("HTTP/1.0 405 Method Not Allowed");
                echo "Method Not Allowed";
                return;
            }

            // Itera sobre las rutas registradas para el método HTTP actual.
            foreach (self::$routes[$method] as $route => $callback) {
            
                // Convierte parámetros dinámicos (:id, :slug) en expresiones regulares.
                // Ej: 'posts/:id' → 'posts/([a-zA-Z0-9_-]+)'
                if (strpos($route, ":") !== false) {
                    $routePattern = preg_replace("#:[a-zA-Z]+#", "([a-zA-Z0-9_-]+)", $route);
                } else {
                    $routePattern = $route;
                }

                // Compara la URI actual con el patrón de ruta usando regex.
                if (preg_match("#^$routePattern$#", $uri, $matches)) {
                
                    // Extrae solo los valores capturados (ignora el match completo en $matches[0]).
                    array_shift($matches);

                    // Sanitiza los parámetros para prevenir inyección XSS.
                    $params = array_map(function ($param) {
                        return htmlspecialchars(filter_var($param, FILTER_SANITIZE_SPECIAL_CHARS), ENT_QUOTES, 'UTF-8');
                    }, $matches);

                    // Ejecuta los middlewares registrados para esta URI si existen.
                    if (array_key_exists($uri, self::$middlewares->middlewarePipeline)) {
                        $middlewareResult = self::$middlewares->handle($uri, [
                            'uri' => $uri,
                            'method' => $method,
                        ]);
                        if ($middlewareResult === false) {
                            return;
                        }
                    }

                    // Ejecuta el handler (puede ser Closure o método de Controlador).
                    if (is_callable($callback)) {
                        // Si es Closure, ejecutarlo directamente pasando los parámetros.
                        $response = $callback(...$params);
                    } elseif (is_array($callback)) {
                    
                        // Si es array [ControllerClass, 'method'], instanciar controlador.
                        // Usa inyección de dependencias si hay contenedor, sino instancia directamente.
                        $controller = isset(self::$container) 
                            ? self::$container->getRegister($callback[0]) 
                            : new $callback[0];
                    
                        $methodName = $callback[1];
                        $response = $controller->{$methodName}(...$params);
                    } else {
                        $response = null;
                    }

                    // Convierte la respuesta a JSON si es array u objeto.
                    // Si es string, envía como HTML/texto.
                    if (is_array($response) || is_object($response)) {
                        header("Content-Type: application/json");
                        echo json_encode($response);
                    } else {
                        echo $response;
                    }

                    // Termina la ejecución: ruta encontrada y procesada.
                    return;
                }
            }

            // Ninguna ruta coincidió: envía error 404 usando el manager global.
            $em = \Lib\ExceptionManager\Bootstrap::getManager();
            $em->setError("404");
            echo $em->render();
        }
    }
