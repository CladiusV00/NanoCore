<?php
namespace Lib;

class Route
{
    private static $routes = [];

    protected static $container;

    public static function setContainer($container)
    {
        self::$container = $container;
    }

    public static function get($uri, $callback)
    {
        $uri = trim($uri, "/");
        self::$routes['GET'][$uri] = $callback;
    }

    public static function post($uri, $callback)
    {
        $uri = trim($uri, "/");
        self::$routes['POST'][$uri] = $callback;
    }

    public static function dispatch()
    {
        $uri = isset($_GET['url']) ? trim($_GET['url'], "/") : '';
        $method = $_SERVER['REQUEST_METHOD'];

        if(strpos($uri, "?"))
        {
            $uri=substr($uri, 0, strpos($uri, '?'));
        }

        if (!isset(self::$routes[$method])) {
            header("HTTP/1.0 405 Method Not Allowed");
            echo "Method Not Allowed";
            return;
        }

        foreach (self::$routes[$method] as $route => $callback) {
            if (strpos($route, ":") !== false) {
                // Reemplaza parámetros como :id con regex que captura grupo de caracteres válidos (letras, números, guión bajo, guiones)
                $routePattern = preg_replace("#:[a-zA-Z]+#", "([a-zA-Z0-9_-]+)", $route);
            } else {
                $routePattern = $route;
            }
        
            if (preg_match("#^$routePattern$#", $uri, $matches)) {
                array_shift($matches);
        
                // Sanitizar cada parámetro para evitar caracteres peligrosos
                $params = array_map(function($param) {
                    return htmlspecialchars(filter_var($param, FILTER_SANITIZE_SPECIAL_CHARS), ENT_QUOTES, 'UTF-8');
                }, $matches);
        
                if (is_callable($callback)) {
                    $response = $callback(...$params);
                } elseif (is_array($callback)) {
                    /*
                    $controller = new $callback[0];
                    $methodName = $callback[1];
                    $response = $controller->{$methodName}(...$params);
                    */

                    /*foreach($callback as $clave => $valor)
                    {
                        echo $clave." : ".$valor." ";
                    }
                    */
                    if(isset(self::$container))
                    {
                        $controller = self::$container->getRegister($callback[0]);

                    }else{

                        $controller = new $callback[0];

                    }
                    $methodName = $callback[1];
                    $response = $controller->{$methodName}(...$params);
                } else {
                    $response = null;
                }
        
                if (is_array($response) || is_object($response)) {
                    header("Content-Type: application/json");
                    echo json_encode($response);
                } else {
                    echo $response;
                }
                return;
            }
        }
        

        // Si no se encuentra ruta
        header("HTTP/1.0 404 Not Found");
        echo "404 - Ruta no encontrada: /$uri";
    }
}
?>
