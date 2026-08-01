<?php

namespace Lib;

use Exception;
use App\Http\Interfaces\IMiddleware;
use App\Http\Middlewares\AuthMiddleware;
use App\Http\Middlewares\AdminMiddleware;

/**
 * MiddlewareManager - Gestor centralizado de middlewares.
 * 
 * Responsabilidades:
 * - Registrar middlewares (mapeo alias => clase).
 * - Construir cadena de middlewares (Chain of Responsibility pattern).
 * - Ejecutar la cadena de middlewares en orden para una URI específica.
 */
class MiddlewareManager {
    
    /**
     * Array que mapea alias de middleware a su clase.
     * Ejemplo: ['auth' => AuthMiddleware::class, 'admin' => AdminMiddleware::class]
     */
    public array $registeredMiddlewares = [];

    /**
     * Array que mapea URIs a sus middlewares asignados.
     * Estructura: ['uri' => ['auth', 'admin'], 'otro-uri' => ['csrf']]
     * Se llena desde Route::registerRoute() cuando las rutas se definen.
     */
    public array $middlewarePipeline = [];


    /**
     * Constructor: inicializa el gestor registrando todos los middlewares disponibles.
     */
    public function __construct() {
        $this->registerMiddlewares();
    }


    /**
     * Registra todos los middlewares disponibles en la aplicación.
     * 
     * Crea un mapeo entre alias (nombres cortos) y clases de middleware.
     * Esto permite referir a los middlewares por alias en las rutas
     * (ej: 'auth', 'admin') en lugar de usar nombres de clase completos.
     */
    private function registerMiddlewares(): void {

        $this->registeredMiddlewares = [
            'auth' => AuthMiddleware::class,
            'admin' => AdminMiddleware::class,
            'csrf' => CsrfMiddleware::class,
            // Agregar más middlewares aquí siguiendo el patrón: 'alias' => Clase::class
        ];
    }


    /**
     * Construye una cadena de middlewares para una URI específica (Chain of Responsibility).
     * 
     * Encadena:
     * 1. Verifica que la URI tenga middlewares asignados en $middlewarePipeline.
     * 2. Por cada middleware asignado, obtiene su clase del registro.
     * 3. Instancia cada middleware.
     * 4. Vincula los middlewares en cadena (cada uno apunta al siguiente).
     * 5. Retorna el primer middleware de la cadena.
     * 
     * Cuando se ejecute, el primer middleware llamará a process(),
     * que luego llamará al siguiente, y así sucesivamente.
     * 
     * @param string $uri La URI para la que construir la cadena.
     * @return IMiddleware|null El primer middleware de la cadena, o null si no hay.
     * @throws Exception Si la URI no tiene middlewares asignados o un middleware no está registrado.
     */
    private function buildChain($uri): ?IMiddleware {
        
        $instances = [];
        
        // Verifica que la URI tenga middlewares asignados.
        if (!array_key_exists($uri, $this->middlewarePipeline)) {
            throw new Exception("Clase no encontrada o no registrada: $uri");
        } else {

            // Itera sobre cada middleware asignado a esta URI.
            foreach ($this->middlewarePipeline[$uri] as $middleware) {

                // Verifica que el middleware esté registrado en $registeredMiddlewares.
                if (!in_array($middleware, $this->middlewarePipeline[$uri])) {
                    throw new Exception("Middleware no registrado: $middleware");
                }
                
                // Obtiene el nombre de la clase desde el registro.
                $className = $this->registeredMiddlewares[$middleware];
                
                // Instancia el middleware y lo agrega a la lista.
                $instances[] = new $className();
            }
        }

        // Si no hay instancias, retorna null (sin middlewares para esta URI).
        $count = count($instances);
        if ($count === 0) return null;
        
        // Encadena los middlewares: cada uno apunta al siguiente.
        // Ej: $instances[0] -> $instances[1] -> $instances[2]
        for ($i = 0; $i < $count - 1; $i++) {
            $instances[$i]->setNext($instances[$i + 1]);
        }
        
        // Retorna el primer middleware (cabeza de la cadena).
        return $instances[0];
    }


    /**
     * Ejecuta la cadena de middlewares para una URI.
     * 
     * Encadena:
     * 1. Construye la cadena de middlewares para la URI.
     * 2. Si hay cadena, inicia su ejecución llamando a process().
     * 3. Cada middleware en la cadena llamará internamente a setNext()
     *    para ejecutar el siguiente middleware.
     * 
     * @param string $uri La URI para la que ejecutar middlewares.
     * @param mixed $request Objeto de solicitud (opcional) para pasar a los middlewares.
     * @return mixed El resultado de procesar la cadena de middlewares.
     */
    public function handle($uri, $request = null) {
        
        // Construye la cadena de middlewares para esta URI.
        $chainStart = $this->buildChain($uri);
        
        // Si no hay middlewares, retorna null (sin filtrado).
        if ($chainStart === null) {
            return null;
        }
        
        // Ejecuta el primer middleware de la cadena.
        // Internamente, ese middleware llamará a los siguientes en orden.
        return $chainStart->process($request);
    }
}
