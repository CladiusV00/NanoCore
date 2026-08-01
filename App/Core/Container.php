<?php

namespace App\Core;

use Exception;
use ReflectionClass;

/**
 * Container
 *
 * Contenedor de Inversión de Control (IoC) / Inyección de Dependencias.
 *
 * Responsabilidades:
 * - Registrar servicios como "bind" (nueva instancia cada vez) o "singleton" (una sola instancia compartida).
 * - Resolver dependencias automáticamente usando reflexión (constructor injection).
 * - Permitir alias cortos para servicios (normalizando nombres y namespaces).
 */
class Container 
{
    /** Servicios registrados como "bind": cada resolución crea una instancia nueva. */
    protected $services = [];

    /** Servicios registrados como "singleton": se crea una sola instancia y se reutiliza. */
    protected $singletons = [];

    /** Instancias creadas de singletons, cacheadas por nombre de servicio. */
    protected $instances = [];


    /**
     * Registra un servicio como "bind".
     *
     * Cada vez que se llame a getRegister($name), se ejecutará el resolver,
     * devolviendo una nueva instancia.
     *
     * @param string $name Nombre/alias del servicio (puede ser corto: 'UserService', 'HomeService', etc.).
     * @param callable|string $resolver
     *        - callable: función que recibe el contenedor y retorna la instancia.
     *        - string: nombre de clase a instanciar automáticamente.
     */
    public function bind($name, $resolver)
    {
        $name = self::normalizeName($name);

        // Si el resolver es un string (nombre de clase), lo convierte en un callable
        // que usa getRegister() para resolver esa clase (resolución profunda).
        if (is_string($resolver)) {
            $className = $resolver;
            $resolver = function($container) use ($className) {
                return $container->getRegister($className);
            };
        }

        // Guarda el resolver en el registro de servicios "bind".
        $this->services[$name] = $resolver;
    }


    /**
     * Registra un servicio como "singleton".
     *
     * La primera vez que se resuelve, se crea la instancia y se guarda.
     * Las siguientes llamadas devuelven la misma instancia.
     *
     * @param string $name Nombre/alias del servicio.
     * @param callable $resolver Función que recibe el contenedor y devuelve la instancia.
     */
    public function singleton($name, callable $resolver)
    {
        $name = self::normalizeName($name);

        // Registra el resolver en el listado de singletons.
        $this->singletons[$name] = $resolver;
    }


    /**
     * Normaliza el nombre de un servicio:
     * - Primera letra en mayúscula.
     * - Si no tiene namespace y contiene 'Service', se le antepone 'App\Services\'.
     *
     * @param string $name
     * @return string
     */
    private static function normalizeName(string $name): string
    {
        // Normaliza la primera letra a mayúscula si viene en minúscula.
        $firstLetter = $name[0] ?? '';
        if ($firstLetter !== '' && $firstLetter === strtolower($firstLetter)) {
            $name = strtoupper($firstLetter) . substr($name, 1);
        }

        // Si no empieza por 'App\' y contiene 'Service', lo mapea al namespace App\Services\.
        // Ejemplo: 'UserService' → 'App\Services\UserService'.
        if (strpos($name, 'App\\') !== 0 && strpos($name, 'Service') !== false) {
            $name = 'App\\Services\\' . $name;
        }

        return $name;
    }


    /**
     * Registra una instancia ya creada como singleton.
     *
     * @param string $name
     * @param mixed $instance
     */
    public function instance(string $name, $instance): void
    {
        $name = self::normalizeName($name);
        $this->instances[$name] = $instance;
    }


    /**
     * Verifica si un servicio está registrado (bind, singleton o instance).
     *
     * @param string $name
     * @return bool
     */
    public function has(string $name): bool
    {
        $name = self::normalizeName($name);
        return isset($this->instances[$name])
            || isset($this->singletons[$name])
            || isset($this->services[$name]);
    }


    /**
     * Resuelve un servicio registrado o una clase arbitraria.
     *
     * Orden de resolución:
     * 1. Si existe una instancia cacheada (singleton), la devuelve.
     * 2. Si es un singleton registrado pero no instanciado, lo crea y cachea.
     * 3. Si es un servicio "bind", ejecuta su resolver y devuelve la instancia.
     * 4. Si no está registrado pero la clase existe, usa reflexión para instanciarla
     *    resolviendo automáticamente sus dependencias de constructor.
     *
     * @param string $name Nombre/alias o FQCN de la clase a resolver.
     * @return mixed Instancia resuelta.
     * @throws Exception Si el servicio/clase no existe o no es instanciable.
     */
    public function getRegister($name)
    {
        // 1. Si es un singleton ya instanciado, devolver la misma instancia.
        if (isset($this->instances[$name])) {   
            return $this->instances[$name];
        }

        // 2. Si es singleton registrado pero aún sin instancia, crearla, guardarla y devolverla.
        if (isset($this->singletons[$name])) {
            $this->instances[$name] = $this->singletons[$name]($this);
            return $this->instances[$name];
        }

        // 3. Si está registrado como "bind", ejecutar el resolver y retornar nueva instancia.
        if (isset($this->services[$name])) {
            return $this->services[$name]($this);
        }

        // 4. Resolución automática por reflexión si la clase existe.
        if (!class_exists($name)) {
            throw new Exception("Servicio no registrado: {$name}");
        }

        // Usa ReflectionClass para inspeccionar la clase y su constructor.
        $reflector = new ReflectionClass($name);
        if (!$reflector->isInstantiable()) {
            throw new Exception("La clase {$name} no es instanciable");
        }

        $constructor = $reflector->getConstructor();

        // Si la clase no tiene constructor, se instancia directamente sin dependencias.
        if (is_null($constructor)) {
            return new $name;
        }

        // Obtiene la lista de parámetros del constructor.
        $parameters = $constructor->getParameters();

        // Array donde se guardarán los parámetros listos para inyectar.
        $arrayParameters = [];

        foreach ($parameters as $param) {
            $tipo = $param->getType();
            
            // 1) Sin type-hint (no se indicó tipo en el parámetro).
            if ($tipo === null) {
                // Si no tiene valor por defecto, no se puede resolver automáticamente.
                if (!$param->isDefaultValueAvailable()) {
                    throw new \Exception("Parámetro '{$param->getName()}' en {$name} no tiene tipo ni valor por defecto.");
                }
                // Si tiene valor por defecto, se usa ese valor.
                $arrayParameters[] = $param->getDefaultValue();
                continue;
            }

            // 2) Tipo escalar/built-in (string, int, bool, array, etc.).
            if ($tipo->isBuiltin()) {
                // Para tipos escalares se exige un valor por defecto.
                if (!$param->isDefaultValueAvailable()) {
                    throw new \Exception("Parámetro '{$param->getName()}' en {$name} es un tipo escalar ('{$tipo->getName()}') y requiere un valor por defecto.");
                }
                $arrayParameters[] = $param->getDefaultValue();
                continue;
            }
            
            // 3) Tipo de clase o interfaz: se guarda el nombre para resolverlo luego vía contenedor.
            $arrayParameters[] = $tipo->getName(); 
        }

        // Mapea cada entrada del array de parámetros a su instancia definitiva.
        $dependencies = array_map(function($parameter) {
            
            // Si NO es string, es un valor ya resuelto (por defecto: int, bool, null, array, etc.).
            if (!is_string($parameter)) {
                return $parameter;
            }
            
            // Si es string, se asume que es el nombre de una clase/interfaz,
            // por lo que se resuelve recursivamente a través del propio contenedor.
            return $this->getRegister($parameter);
            
        }, $arrayParameters);

        // Finalmente, crea la instancia de la clase inyectando las dependencias resueltas.
        return $reflector->newInstanceArgs($dependencies);
    }
}
