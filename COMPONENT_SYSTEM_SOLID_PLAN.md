# Plan: Sistema de Componentes TagC SOLID (`<x-* />`)

## 🎯 Objetivo
Implementar un sistema de componentes escalable tipo Laravel Blade para TagC que cumpla estrictamente con los principios SOLID, permitiendo:
- Componentes anónimos (archivos `.tag.php` en `Resources/Components/`)
- Componentes basados en clase (PHP classes)
- Props/atributos tipados
- Slots nombrados y default
- Attribute merging (class, style, etc.)
- Caché de componentes compilados
- Extensibilidad sin modificar código existente
- Testabilidad completa

---

## 🏗 Arquitectura Propuesta (SOLID)

```
Lib/TagC/
├── Component/
│   ├── Contracts/                    # Interfaces (Dependencias)
│   │   ├── ComponentInterface.php
│   │   ├── ComponentFactoryInterface.php
│   │   ├── ComponentResolverInterface.php
│   │   ├── ComponentDiscoveryInterface.php
│   │   ├── ComponentCompilerInterface.php
│   │   ├── AttributeBagInterface.php
│   │   └── AttributeMergerInterface.php
│   │
│   ├── Models/                       # Objetos de datos (inmutables)
│   │   ├── ComponentAttributes.php
│   │   ├── ComponentDefinition.php
│   │   └── CompiledComponent.php
│   │
│   ├── Factories/                    # Creación de objetos
│   │   ├── ComponentFactory.php
│   │   └── AnonymousComponentFactory.php
│   │
│   ├── Discoverers/                  # Descubrimiento de componentes
│   │   ├── FilesystemDiscovery.php
│   │   └── ConventionDiscovery.php
│   │
│   ├── Resolvers/                    # Resolución de componentes
│   │   ├── RegistryResolver.php
│   │   └── FallbackResolver.php
│   │
│   ├── Compilers/                    # Estrategias de compilación
│   │   ├── AnonymousComponentCompiler.php
│   │   ├── ClassComponentCompiler.php
│   │   └── CompilerChain.php
│   │
│   ├── Services/                     # Servicios de aplicación
│   │   ├── AttributeMerger.php
│   │   ├── AttributeRenderer.php
│   │   └── ComponentCacheService.php
│   │
│   └── Components/                   # Implementaciones concretas
│       ├── AnonymousComponent.php
│       └── ClassComponent.php
├── Parser.php                        # + detección <x-* /> (inyectado)
├── Compiler.php                      # + compilación de componentes (inyectado)
└── TagC.php                          # + integración en render() (inyectado)
```

---

## 🔑 Principios SOLID Aplicados

### 1. **Single Responsibility Principle (SRP)**
Cada clase tiene una única razón para cambiar:
- `FilesystemDiscovery`: Solo descubre componentes en el sistema de archivos
- `AnonymousComponentCompiler`: Solo compila componentes anónimos
- `AttributeMerger`: Solo mergea atributos según reglas
- `ComponentAttributes`: Solo representa datos de atributos (inmutable)
- `ComponentFactory`: Solo crea instancias de componentes

### 2. **Open/Closed Principle (OCP)**
El sistema está abierto para extensión pero cerrado para modificación:
- Nuevos tipos de componente: Implementar `ComponentCompilerInterface`
- Nuevos descubridores: Implementar `ComponentDiscoveryInterface`
- Nuevas estrategias de merge: Implementar `AttributeMergerInterface`
- Sin modificar `TagC.php`, `ComponentResolver` o clases existentes

### 3. **Liskov Substitution Principle (LSP)**
Las implementaciones pueden sustituirse sin afectar la corrección:
- Cualquier `ComponentCompilerInterface` puede usarse en `CompilerChain`
- Cualquier `AttributeMergerInterface` produce el mismo contrato
- Los componentes anónimos y de clase son sustituibles vía `ComponentInterface`

### 4. **Interface Segregation Principle (ISP)**
Interfaces específicas y cohesivas:
- `ComponentDiscoveryInterface`: Solo métodos de descubrimiento
- `ComponentCompilerInterface`: Solo métodos de compilación
- `AttributeMergerInterface`: Solo métodos de merge
- No hay interfaces "gordas" que fuercen dependencias innecesarias

### 5. **Dependency Inversion Principle (DIP)**
Dependemos de abstracciones, no de concretos:
- `TagC` depende de interfaces, no de implementaciones
- Los concretos se inyectan vía constructor (DI Container o manual)
- `ComponentResolver` depende de `ComponentDiscoveryInterface` y `ComponentFactoryInterface`

---

## 📋 Detalle de Componentes Clave

### 1. Contratos (Interfaces) - `Lib/TagC/Component/Contracts/`

```php
// ComponentInterface.php
interface ComponentInterface
{
    public function getName(): string;
    public function getProps(): array;           // ['prop' => 'default', ...]
    public function getSlots(): array;           // ['slotName' => 'default content']
    public function render(array $props, array $slots, AttributeBagInterface $attributes): string;
    public function getDefinition(): ComponentDefinition;
}

// ComponentFactoryInterface.php
interface ComponentFactoryInterface
{
    public function create(ComponentDefinition $definition): ComponentInterface;
}

// ComponentDiscoveryInterface.php
interface ComponentDiscoveryInterface
{
    public function discover(): iterable; // Devuelve ComponentDefinition[]
}

// ComponentCompilerInterface.php
interface ComponentCompilerInterface
{
    public function supports(ComponentDefinition $definition): bool;
    public function compile(ComponentDefinition $definition): CompiledComponent;
}

// AttributeBagInterface.php
interface AttributeBagInterface extends \ArrayAccess, \IteratorAggregate, \Countable
{
    public function merge(string $key, string $value): self;
    public function render(): string;
    public function class(string $extra = ''): string;
}

// AttributeMergerInterface.php
interface AttributeMergerInterface
{
    public function merge(array $base, array $overrides): array;
}
```

### 2. Modelos de Datos - `Lib/TagC/Component/Models/`

```php
// ComponentAttributes.php (inmutable)
final class ComponentAttributes implements AttributeBagInterface
{
    private array $attributes;
    private AttributeMergerInterface $merger;
    
    public function __construct(array $attributes = [], AttributeMergerInterface $merger)
    {
        $this->attributes = $attributes;
        $this->merger = $merger;
    }
    
    public function merge(string $key, string $value): self
    {
        $newAttributes = $this->merger->merge($this->attributes, [$key => $value]);
        return new self($newAttributes, $this->merger);
    }
    
    // ... implementar ArrayAccess, IteratorAggregate, Countable, render(), class()
}

// ComponentDefinition.php
final class ComponentDefinition
{
    public function __construct(
        private string $name,
        private string $filePath, // para anónimos
        private string $className, // para clases
        private array $props,
        private array $slots,
        private bool $isAnonymous
    ) {}
    
    // getters...
}

// CompiledComponent.php
final class CompiledComponent
{
    public function __construct(
        private string $compiledCode,
        private string $cacheKey
    ) {}
    
    public function getCode(): string { return $this->compiledCode; }
    public function getCacheKey(): string { return $this->cacheKey; }
}
```

### 3. Descubrimiento - `Lib/TagC/Component/Discoverers/`

```php
// FilesystemDiscovery.php
class FilesystemDiscovery implements ComponentDiscoveryInterface
{
    private string $componentsPath;
    
    public function __construct(string $componentsPath)
    {
        $this->componentsPath = $componentsPath;
    }
    
    public function discover(): iterable
    {
        foreach (glob($this->componentsPath . '/*', GLOB_ONLYDIR) as $dir) {
            $name = basename($dir);
            $mainFile = $dir . '/' . $name . '.tag.php';
            $altFile = $dir . '/' . $name . 'Component.tag.php';
            
            $file = file_exists($mainFile) ? $mainFile : 
                   (file_exists($altFile) ? $altFile : null);
            
            if ($file) {
                yield new ComponentDefinition(
                    name: $name,
                    filePath: $file,
                    className: '',
                    props: $this->extractProps($file),
                    slots: $this->extractSlots($file),
                    isAnonymous: true
                );
            }
        }
    }
    
    private function extractProps(string $file): array { /* parsing seguro sin eval */ }
    private function extractSlots(string $file): array { /* regex seguro */ }
}
```

### 4. Factories - `Lib/TagC/Component/Factories/`

```php
// AnonymousComponentFactory.php
class AnonymousComponentFactory implements ComponentFactoryInterface
{
    private Parser $parser;
    private Compiler $compiler;
    
    public function __construct(Parser $parser, Compiler $compiler)
    {
        $this->parser = $parser;
        $this->compiler = $compiler;
    }
    
    public function create(ComponentDefinition $definition): ComponentInterface
    {
        return new AnonymousComponent(
            $definition->getFilePath(),
            $this->parser,
            $this->compiler,
            $definition->getProps(),
            $definition->getSlots()
        );
    }
}

// ComponentFactory.php (agrega múltiples factories)
class ComponentFactory implements ComponentFactoryInterface
{
    private array $factories;
    
    public function __construct(array $factories)
    {
        $this->factories = $factories;
    }
    
    public function create(ComponentDefinition $definition): ComponentInterface
    {
        foreach ($this->factories as $factory) {
            if ($factory->supports($definition)) {
                return $factory->create($definition);
            }
        }
        throw new \RuntimeException("No factory for component {$definition->getName()}");
    }
}
```

### 5. Compiladores - `Lib/TagC/Component/Compilers/`

```php
// AnonymousComponentCompiler.php
class AnonymousComponentCompiler implements ComponentCompilerInterface
{
    public function supports(ComponentDefinition $definition): bool
    {
        return $definition->isAnonymous();
    }
    
    public function compile(ComponentDefinition $definition): CompiledComponent
    {
        // Parsing seguro de @props y @slot (sin eval)
        // Compilación del contenido con TagC::getParser()->compile()
        // Generación de función de renderizado
        // Devolver CompiledComponent con código y cache key
    }
}

// ClassComponentCompiler.php
class ClassComponentCompiler implements ComponentCompilerInterface
{
    public function supports(ComponentDefinition $definition): bool
    {
        return !$definition->isAnonymous() && !empty($definition->getClassName());
    }
    
    public function compile(ComponentDefinition $definition): CompiledComponent
    {
        // Generar código que instancia la clase y llama a su método render
        // Devolver CompiledComponent
    }
}

// CompilerChain.php (estrategia de cadena de responsabilidad)
class CompilerChain implements ComponentCompilerInterface
{
    private array $compilers;
    
    public function __construct(array $compilers)
    {
        $this->compilers = $compilers;
    }
    
    public function supports(ComponentDefinition $definition): bool
    {
        foreach ($this->compilers as $compiler) {
            if ($compiler->supports($definition)) {
                return true;
            }
        }
        return false;
    }
    
    public function compile(ComponentDefinition $definition): CompiledComponent
    {
        foreach ($this->compilers as $compiler) {
            if ($compiler->supports($definition)) {
                return $compiler->compile($definition);
            }
        }
        throw new \RuntimeException("No compiler supports component {$definition->getName()}");
    }
}
```

### 6. Servicios - `Lib/TagC/Component/Services/`

```php
// AttributeMerger.php
class AttributeMerger implements AttributeMergerInterface
{
    private array $mergeableKeys = ['class', 'style'];
    
    public function merge(array $base, array $overrides): array
    {
        $result = $base;
        foreach ($overrides as $key => $value) {
            if (in_array($key, $this->mergeableKeys, true) && isset($result[$key])) {
                $result[$key] = $result[$key] . ' ' . $value;
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }
}

// AttributeRenderer.php
class AttributeRenderer
{
    public function render(array $attributes): string
    {
        $html = [];
        foreach ($attributes as $key => $value) {
            if (is_bool($value)) {
                if ($value) $html[] = $key;
            } elseif (!is_null($value)) {
                $html[] = $key . '="' . htmlspecialchars($value, ENT_QUOTES) . '"';
            }
        }
        return implode(' ', $html);
    }
}

// ComponentCacheService.php
class ComponentCacheService
{
    private string $cachePath;
    private Filesystem $filesystem; // abstraction for testing
    
    public function __construct(string $cachePath, Filesystem $filesystem)
    {
        $this->cachePath = $cachePath;
        $this->filesystem = $filesystem;
    }
    
    public function get(ComponentDefinition $definition): ?CompiledComponent
    {
        $cacheFile = $this->getCacheFile($definition);
        if ($this->filesystem->exists($cacheFile) && 
            $this->filesystem->mtime($cacheFile) > $this->filesystem->mtime($definition->getFilePath())) {
            return unserialize($this->filesystem->get($cacheFile));
        }
        return null;
    }
    
    public function save(ComponentDefinition $definition, CompiledComponent $compiled): void
    {
        $cacheFile = $this->getCacheFile($definition);
        $this->filesystem->put($cacheFile, serialize($compiled));
    }
    
    private function getCacheFile(ComponentDefinition $definition): string
    {
        return $this->cachePath . '/components/' . md5($definition->getName()) . '.php';
    }
}
```

### 7. Componentes Concretos - `Lib/TagC/Component/Components/`

```php
// AnonymousComponent.php
class AnonymousComponent implements ComponentInterface
{
    private string $filePath;
    private string $name;
    private array $props;
    private array $slots;
    private Parser $parser;
    private Compiler $compiler;
    
    public function __construct(
        string $filePath,
        Parser $parser,
        Compiler $compiler,
        array $props = [],
        array $slots = []
    ) {
        $this->filePath = $filePath;
        $this->name = basename(dirname($filePath));
        $this->parser = $parser;
        $this->compiler = $compiler;
        $this->props = $props;
        $this->slots = $slots;
    }
    
    public function getName(): string { return $this->name; }
    public function getProps(): array { return $this->props; }
    public function getSlots(): array { return $this->slots; }
    
    public function render(array $props, array $slots, AttributeBagInterface $attributes): string
    {
        // Merge props y slots con defaults
        $mergedProps = array_merge($this->props, $props);
        $mergedSlots = array_merge($this->slots, $slots);
        
        // Compilar si es necesario (usando cache service inyectado)
        // Ejecutar el código compilado y devolver resultado
    }
    
    public function getDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            $this->name,
            $this->filePath,
            '',
            $this->props,
            $this->slots,
            true
        );
    }
}

// ClassComponent.php (similar, delega a la clase PHP)
```

### 8. Integración en TagC - `Lib/TagC/TagC.php`

```php
class TagC
{
    private ComponentResolverInterface $componentResolver;
    private Parser $parser;
    private Compiler $compiler;
    private ComponentCacheService $cacheService;
    
    public function __construct(
        ComponentResolverInterface $resolver,
        Parser $parser,
        Compiler $compiler,
        ComponentCacheService $cacheService
    ) {
        $this->componentResolver = $resolver;
        $this->parser = $parser;
        $this->compiler = $compiler;
        $this->cacheService = $cacheService;
    }
    
    public static function init(
        string $viewsPath, 
        string $cachePath,
        Container $container // DI Container
    ): void {
        // Registrar servicios en el container
        $container->bind(ComponentDiscoveryInterface::class, FilesystemDiscovery::class)
                  ->addArgument(dirname($viewsPath) . '/Components');
                  
        $container->bind(ComponentFactoryInterface::class, ComponentFactory::class)
                  ->addArgument([
                      $container->make(AnonymousComponentFactory::class),
                      $container->make(ClassComponentFactory::class)
                  ]);
                  
        $container->bind(ComponentCompilerInterface::class, CompilerChain::class)
                  ->addArgument([
                      $container->make(AnonymousComponentCompiler::class),
                      $container->make(ClassComponentCompiler::class)
                  ]);
                  
        $container->bind(AttributeMergerInterface::class, AttributeMerger::class);
        $container->bind(ComponentCacheService::class, ComponentCacheService::class)
                  ->addArgument($cachePath)
                  ->addArgument($container->make(Filesystem::class));
                  
        $container->bind(ComponentResolverInterface::class, RegistryResolver::class)
                  ->addArgument($container->make(ComponentDiscoveryInterface::class))
                  ->addArgument($container->make(ComponentFactoryInterface::class));
                  
        // Instanciar TagC con dependencias del container
        self::$instance = new self(
            $container->make(ComponentResolverInterface::class),
            $container->make(Parser::class),
            $container->make(Compiler::class),
            $container->make(ComponentCacheService::class)
        );
    }
    
    public function render(string $template): string
    {
        // El Parser ya tiene inyectado el CompilerChain
        // Que a su vez tiene los compiladores de componentes
        $tokens = $this->parser->parse($template);
        return $this->compiler->compile($tokens);
    }
    
    public function resolveComponent(string $name): ?ComponentInterface
    {
        return $this->componentResolver->resolve($name);
    }
}
```

---

## 🛣️ Roadmap de Implementación (Fases SOLID)

| Fase | Enfoque SOLID | Tareas | Entregable |
|------|---------------|--------|------------|
| **1. Fundaciones** | SRP + ISP | Crear todas las interfaces en `Interfaces/`<br>Crear modelos de datos inmutables<br>Definir contratos claros | Interfaces y modelos sin implementaciones |
| **2. Descubrimiento y Factories** | SRP + OCP | Implementar `FilesystemDiscovery`<br>Implementar `AnonymousComponentFactory` y `ClassComponentFactory`<br>Implementar `ComponentFactory` que delega | Sistema de descubrimiento y creación extensible |
| **3. Compilación** | OCP + LSP | Implementar `AnonymousComponentCompiler`<br>Implementar `ClassComponentCompiler`<br>Implementar `CompilerChain` | Estrategias de compilación intercambiables |
| **4. Servicios de Soporte** | SRP + DIP | Implementar `AttributeMerger`<br>Implementar `AttributeRenderer`<br>Implementar `ComponentCacheService`<br>Crear abstracción `Filesystem` | Servicios independientes y testeables |
| **5. Resolución y Integración** | DIP + ISP | Implementar `RegistryResolver`<br>Refactorizar `TagC` para usar inyección de dependencias<br>Actualizar `Parser` y `Compiler` para recibir dependencias | Core totalmente desacoplado |
| **6. Seguridad y Robustez** | LSP + ISP | Reemplazar `eval()` con parser seguro<br>Agregar validación de entradas<br>Implementar manejo de errores granular | Sistema seguro y predecible |
| **7. Testing** | Todos | Escribir unit tests para cada interfaz<br>Escribir tests de integración<br>Crear ejemplos de uso | 90%+ de cobertura de código |
| **8. Documentación y Ejemplos** | ISP | Documentar cada interfaz con ejemplos<br>Crear tutorial de migración desde plan anterior<br>Documentar cómo extender el sistema | Guía completa para desarrolladores |

---

## ✅ Beneficios de Este Enfoque SOLID

1. **Testabilidad Total**: Cada interfaz puede ser mockeada independientemente
2. **Extensibilidad Sin Dolor**: Nuevos tipos de componente no requieren tocar código existente
3. **Mantenibilidad**: Cambios en una responsabilidad no afectan otras
4. **Seguridad**: Eliminación de `eval()` y uso de parsers seguros
5. **Flexibilidad**: Posibilidad de cambiar el sistema de archivos por base de datos, remoto, etc.
6. **Claridad de Código**: Cada clase tiene un propósito evidente y bien definido
7. **Compatibilidad con Frameworks**: Funciona con cualquier DI Container (Laravel, Symfony, PHP-DI)

---

## 📝 Próximos Pasos Inmediatos

1. **Crear estructura de directorios**:
   ```
   mkdir -p Lib/TagC/Component/{Contracts,Models,Factories,Discoverers,Resolvers,Compilers,Services,Components}
   ```

2. **Crear modelos de datos** en `Models/` (ComponentAttributes, ComponentDefinition, CompiledComponent)

3. **Implementar FilesystemDiscovery** como primer descubridor concreto

4. **Crear AnonymousComponentFactory** y ClassComponentFactory

5. **Desarrollar los compiladores** para componentes anónimos y de clase

6. **Implementar servicios de soporte** (AttributeMerger, AttributeRenderer, ComponentCacheService)

7. **Refactorizar TagC.php** para usar inyección de dependencias

8. **Actualizar Parser.php y Compiler.php** para recibir dependencias vía constructor

9. **Escribir pruebas unitarias** para cada componente a medida que se implementa

Este plan proporciona una base sólida (con intención de doble sentido) para un sistema de componentes que no solo cumple con los requisitos funcionales, sino que también es mantenible, testeable y extensible a largo plazo siguiendo rigurosamente los principios SOLID.