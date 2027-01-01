<?php

namespace Lib;

use Exception;
use App\Http\Interfaces\IMiddleware;
use App\Core\Container;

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
     * Ejemplo: ['alias' => MiddlewareClass::class]
     */
    public array $registeredMiddlewares = [];

    /**
     * Array que mapea URIs a sus middlewares asignados.
     * Estructura: ['uri' => ['auth', 'admin'], 'otro-uri' => ['csrf']]
     * Se llena desde Route::registerRoute() cuando las rutas se definen.
     */
    public array $middlewarePipeline = [];

    /** @var array<int,string> Middlewares ejecutados antes de cada ruta. */
    public array $globalMiddlewares = [];

    /** @var Container|null Contenedor de inyección de dependencias para resolver servicios. */
    private ?Container $container = null;


    /**
     * Constructor: prepara el gestor para recibir los middlewares de la aplicación.
     * 
     * @param Container|null $container Contenedor de DI para resolver servicios con dependencias.
     */
    public function __construct(?Container $container = null) {
        $this->container = $container;
    }

    public function register(string $alias, string $className): void
    {
        $this->registeredMiddlewares[$alias] = $className;
    }

    public function addGlobal(string $middleware): void
    {
        $this->globalMiddlewares[] = $middleware;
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
        
        // Resuelve los middlewares asignados a esta URI. Soporta rutas con
        // parámetros dinámicos: si la URI pedida es 'users/5/edit' y el
        // pipeline tiene 'users/:id/edit', también aplica sus middlewares.
        $assigned = $this->resolveMiddlewaresForUri((string) $uri);

        if ($assigned === null) {
            throw new Exception("Clase no encontrada o no registrada: $uri");
        }

        // Itera sobre cada middleware asignado a esta URI.
        foreach ($assigned as $middleware) {

            // Verifica que el middleware esté registrado en $registeredMiddlewares.
            if (!isset($this->registeredMiddlewares[$middleware])) {
                throw new Exception("Middleware no registrado: $middleware");
            }
            
            // Obtiene el nombre de la clase desde el registro.
            $className = $this->registeredMiddlewares[$middleware];
            
            // Instancia el middleware y lo agrega a la lista.
            $instances[] = $this->make($className);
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
     * Resuelve los middlewares asignados a una URI concreta.
     *
     * Primero intenta coincidencia exacta; si no existe, recorre los
     * patrones registrados convirtiendo los parámetros dinámicos
     * (ej: 'users/:id/edit') en regex, igual que hace Route al despachar.
     * Así 'users/5/edit' hereda los middlewares de 'users/:id/edit'.
     *
     * @return array<int,string>|null Aliases de middleware, o null si no hay.
     */
    private function resolveMiddlewaresForUri(string $uri): ?array
    {
        if (array_key_exists($uri, $this->middlewarePipeline)) {
            return $this->middlewarePipeline[$uri];
        }

        foreach ($this->middlewarePipeline as $pattern => $middlewares) {
            if (!str_contains((string) $pattern, ':')) {
                continue;
            }

            $regex = preg_replace('#:[a-zA-Z]+#', '([a-zA-Z0-9_-]+)', (string) $pattern);
            if (preg_match('#^' . $regex . '$#', $uri)) {
                return $middlewares;
            }
        }

        return null;
    }

    public function hasMiddlewareForUri(string $uri): bool
    {
        return $this->resolveMiddlewaresForUri($uri) !== null;
    }

    private function make(string $className): IMiddleware
    {
        $middleware = $this->container === null
            ? new $className()
            : $this->container->getRegister($className);

        if (!$middleware instanceof IMiddleware) {
            throw new Exception("El middleware {$className} debe implementar " . IMiddleware::class);
        }

        return $middleware;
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

    public function handleGlobal(array $request): mixed
    {
        if ($this->globalMiddlewares === []) {
            return null;
        }

        $previous = $this->middlewarePipeline[$request['uri'] ?? ''] ?? null;
        $this->middlewarePipeline[$request['uri'] ?? ''] = $this->globalMiddlewares;
        try {
            return $this->handle((string) ($request['uri'] ?? ''), $request);
        } finally {
            if ($previous === null) {
                unset($this->middlewarePipeline[$request['uri'] ?? '']);
            } else {
                $this->middlewarePipeline[$request['uri'] ?? ''] = $previous;
            }
        }
    }
}
