# Sistema de componentes TagC

Guía de uso del motor de plantillas TagC y de sus componentes anónimos en NanoCore.

> Esta guía describe la implementación que existe actualmente en el repositorio. El sistema de componentes es una MVI: la sintaxis `<x-...>` ya está integrada en el parser, pero todavía no tiene todas las capacidades de Blade o de un sistema de componentes basado en clases.

## Índice

1. [Qué es TagC](#qué-es-tagc)
2. [Flujo de renderizado](#flujo-de-renderizado)
3. [Estructura de archivos](#estructura-de-archivos)
4. [Crear y renderizar una vista](#crear-y-renderizar-una-vista)
5. [Sintaxis de vistas TagC](#sintaxis-de-vistas-tagc)
6. [Componentes anónimos](#componentes-anónimos)
7. [Props](#props)
8. [Slots](#slots)
9. [Componentes anidados](#componentes-anidados)
10. [Layouts y componentes juntos](#layouts-y-componentes-juntos)
11. [Renderizado directo desde PHP](#renderizado-directo-desde-php)
12. [Caché](#caché)
13. [Seguridad](#seguridad)
14. [Limitaciones actuales](#limitaciones-actuales)
15. [Depuración](#depuración)
16. [Referencia rápida](#referencia-rápida)

## Qué es TagC

TagC (`Tag Compiler`) permite escribir HTML con directivas y expresiones que se convierten en PHP antes de renderizarse. Las vistas TagC usan la extensión `.tag.php` y se almacenan normalmente en `Resources/Views`.

Desde un controlador se usa la misma API que para una vista tradicional:

```php
return $this->view('Welcome.index', [
    'title' => 'Bienvenido',
    'items' => $items,
]);
```

El controlador comprueba si existe `Resources/Views/Welcome/index.tag.php`. Cuando `TAGC_ENABLED` está activo, esa vista se procesa con TagC.

## Flujo de renderizado

El proceso normal es:

1. El controlador recibe el nombre de la vista con notación de puntos.
2. `Controller::view()` convierte los puntos en directorios y busca el archivo `.tag.php`.
3. `TagC::init()` configura la carpeta de vistas y la carpeta de caché.
4. `Parser` reconoce directivas, expresiones y etiquetas `<x-nombre>`.
5. `Compiler` convierte esos tokens a PHP.
6. `TagC` ejecuta el PHP compilado o el código generado al vuelo.
7. Cuando aparece un componente, el código llama a `TagC::renderComponent()`.
8. `renderComponent()` busca el archivo del componente anónimo y delega en `AnonymousComponent`.

La inicialización se realiza automáticamente desde `App/Http/Controllers/Controller.php`; una vista no debería llamar a `TagC::init()` por sí misma.

## Estructura de archivos

### Vistas

```text
Resources/Views/
├── layouts/
│   └── app.tag.php
├── Welcome/
│   └── index.tag.php
```

El nombre `Welcome.index` corresponde a `Resources/Views/Welcome/index.tag.php`.

### Componentes anónimos TagC

La convención actual es estricta:

```text
Resources/Components/
└── hello-world/
    └── hello-world.tag.php
```

Los archivos `.html`, `.php`, `.css` o `.js` de una carpeta de componentes no se cargan automáticamente mediante `<x-...>`. Pueden seguir utilizándose con `include` o desde JavaScript, pero no son la plantilla TagC del componente anónimo.

## Crear y renderizar una vista

Un controlador puede pasar datos a la vista:

```php
public function index(): string
{
    return $this->view('Welcome.index', [
        'heading' => 'Resumen',
        'showTable' => true,
        'items' => ['Uno', 'Dos'],
    ]);
}
```

La vista `Resources/Views/Welcome/index.tag.php` puede usar esos valores:

```php
<h1>{{ $heading }}</h1>

@if($showTable)
    <ul>
        @foreach($items as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
@endif
```

## Sintaxis de vistas TagC

### Expresiones escapadas

```php
<h1>{{ $title }}</h1>
<p>{{ $userName }}</p>
```

`{{ ... }}` se compila usando `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Es la forma recomendada para texto procedente de usuarios, bases de datos o peticiones.

### HTML sin escapar

```php
{!! $trustedHtml !!}
```

`{!! ... !!}` imprime el resultado directamente. Solo debe usarse con HTML generado por la aplicación y previamente validado.

### Condicionales

```php
@if($enabled)
    <span>Activo</span>
@elseif($pending)
    <span>Pendiente</span>
@else
    <span>Inactivo</span>
@endif
```

### Bucles

```php
@foreach($items as $item)
    <li>{{ $item }}</li>
@endforeach

@for($index = 0; $index < 3; $index++)
    <span>{{ $index }}</span>
@endfor

@while($condition)
    <div>Procesando</div>
@endwhile
```

### `switch`

```php
@switch($status)
@case('active')
    <span>Activo</span>
    @break
@case('blocked')
    <span>Bloqueado</span>
    @break
@default
    <span>Desconocido</span>
@endswitch
```

### Bloques PHP

Es posible incluir PHP normal en una vista:

```php
<?php $total = count($items); ?>
<strong>{{ $total }}</strong>
```

TagC protege los bloques PHP, comentarios HTML y el contenido de `code`, `pre`, `script` y `style` para que sus directivas internas no se interpreten accidentalmente.

## Componentes anónimos

Un componente anónimo es una plantilla `.tag.php` sin una clase PHP asociada. Su nombre lo determinan la carpeta y el archivo.

### Crear un componente

Archivo `Resources/Components/hello-world/hello-world.tag.php`:

```php
<section class="hello {{ $class }}">
    <h2>Hola, {{ $name }}</h2>
</section>
```

Uso en cualquier vista TagC:

```php
<x-hello-world name="NanoCore" />
```

El parser convierte la etiqueta en una llamada equivalente a:

```php
<?php echo \Lib\TagC\TagC::renderComponent('hello-world', $props, $slots); ?>
```

El componente recibe los props y slots, combina los datos y sustituye los placeholders simples de su plantilla.

### Autocierre y etiqueta con contenido

```php
<x-alert type="success" />

<x-card title="Detalle">
    <x-slot name="default">
        <p>Contenido del cuerpo.</p>
    </x-slot>
</x-card>
```

La forma autocerrada es la más predecible para la implementación actual. Las etiquetas con contenido se usan principalmente para pasar `x-slot` nombrados.

## Props

Los atributos se convierten en props del componente.

### Atributos estáticos

```php
<x-card title="Ejemplo" width="24rem" active="true" count="3" />
```

El compilador intenta convertir valores estáticos numéricos a números y los textos `true` y `false` a booleanos. Los demás valores permanecen como strings.

### Atributos dinámicos

La sintaxis prevista para enlazar un valor de la vista es `:nombre`:

```php
<x-card :title="$title" :count="$total" />
```

En la implementación actual, el valor de un atributo dinámico se conserva como texto durante la compilación; no se evalúa contra las variables de la vista. Por tanto, `:title="$title"` puede llegar al componente como la cadena literal `$title`, y no como el contenido de `$title`. No dependas de esta sintaxis para datos dinámicos hasta que se corrija el compilador.

Para valores dinámicos, pasa los datos al controlador y usa el componente desde una integración que los prepare explícitamente. La forma siguiente documenta la sintaxis prevista, pero no debe considerarse equivalente a un binding evaluado:

```php
<x-card :title="$title" />
```

No se deben asumir como soportadas expresiones complejas, llamadas a funciones, arrays o cálculos dentro del atributo:

```php
<!-- No recomendado actualmente -->
<x-card :count="$total + 5" />
```

### Valores por defecto

Un componente puede evitar variables inexistentes con la sintaxis PHP habitual:

```php
<header class="{{ $class ?? '' }}">
    <span>{{ $brand ?? 'NanoCore' }}</span>
</header>
```

Sin embargo, el renderizador anónimo actual solo sustituye expresiones de variable simples. Expresiones como `??`, acceso a propiedades o llamadas a métodos no se evalúan dentro del componente. Para mantener compatibilidad, conviene pasar siempre los valores ya preparados y usar placeholders simples:

```php
<header class="{{ $class }}">
    <span>{{ $brand }}</span>
</header>
```

## Slots

Los slots permiten enviar contenido a una plantilla de componente. El componente los solicita con `$slot('nombre')`.

### Definir un slot en el componente

```php
<article class="card">
    <header>{{ $slot('header') }}</header>
    <main>{{ $slot('default') }}</main>
    <footer>{{ $slot('footer') }}</footer>
</article>
```

### Enviar slots desde la vista

```php
<x-card>
    <x-slot name="header">
        <h2>Usuarios</h2>
    </x-slot>

    <x-slot name="default">
        <p>Contenido del componente.</p>
    </x-slot>

    <x-slot name="footer">
        <small>Actualizado hoy</small>
    </x-slot>
</x-card>
```

El compilador reconoce `<x-slot name="...">contenido</x-slot>` dentro de un componente y crea un mapa `nombre => contenido`. Si un slot no fue enviado, `$slot('nombre')` produce una cadena vacía.

### Slots predeterminados definidos por el componente

También se puede declarar un valor predeterminado en la plantilla:

```php
<footer>
    @slot('footer', 'Sin acciones disponibles')
    {{ $slot('footer') }}
</footer>
```

`AnonymousComponent` elimina la directiva `@slot(...)`, guarda su contenido y lo usa solo cuando la vista no envía ese slot.

### HTML de los slots

El contenido de un slot se inserta como HTML, no se escapa automáticamente. Esto permite enviar etiquetas como `<h2>` o `<button>`, pero obliga a validar cualquier dato externo antes de construir el slot.

## Componentes anidados

La sintaxis del parser permite escribir componentes dentro del contenido de otro componente:

```php
<x-card title="Padre">
    <x-card title="Hijo" />
</x-card>
```

En la implementación actual, el contenido del componente exterior se analiza como texto al extraer slots. El renderizado anidado no debe considerarse una capacidad estable: puede llegar al componente como contenido literal o no ser procesado de la forma esperada. Para composiciones complejas, renderiza cada componente desde la vista principal o usa includes PHP explícitos hasta que exista un compilador recursivo de componentes.

## Layouts y componentes juntos

Una vista puede extender un layout y usar componentes dentro de sus secciones:

```php
@extends('layouts.app')

@section('title')
Bienvenido
@endsection

@section('content')
    <x-hello-world name="NanoCore" />
    <main>
        <x-card title="Resumen" />
    </main>
@endsection
```

El layout imprime las secciones mediante `@yield`:

```php
<title>@yield('title', 'NanoCore')</title>
@yield('content')
```

La herencia de layouts se resuelve en `TagC::render()`: primero se capturan las secciones de la vista hija y después se renderiza el layout con esas secciones.

## Renderizado directo desde PHP

También se puede renderizar un componente sin escribir `<x-...>`:

```php
use Lib\TagC\TagC;

echo TagC::renderComponent('hello-world', [
    'name' => 'NanoCore',
], []);
```

La firma actual es:

```php
TagC::renderComponent(
    string $name,
    array $props = [],
    array $slots = []
): string
```

Este método requiere que `TagC::init()` se haya ejecutado previamente. En el flujo normal de controladores ya ocurre durante `view()`.

Si no existe la plantilla, devuelve un comentario HTML indicando que el componente no fue encontrado. Si ocurre una excepción durante el renderizado, devuelve un comentario HTML de error. En producción conviene revisar logs y no depender de esos comentarios como mecanismo de manejo de errores.

## Caché

La configuración está en `Config/app.php`:

```php
define('TAGC_ENABLED', true);
define('TAGC_VIEWS_PATH', __DIR__ . '/../Resources/Views');
define('TAGC_CACHE_PATH', __DIR__ . '/../Storage/Cache/Views');
define('TAGC_CACHE_ENABLED', false);
define('TAGC_CACHE_LIMIT', 100);
define('TAGC_CACHE_MAX_SIZE_MB', 50);
```

### Desarrollo

Con `TAGC_CACHE_ENABLED` en `false`, las vistas se compilan en cada petición y se limpian los archivos compilados existentes. Es cómodo para desarrollar porque los cambios se ven inmediatamente, con un coste de rendimiento.

### Producción

Con `TAGC_CACHE_ENABLED` en `true`, TagC guarda el PHP compilado en `Storage/Cache/Views` y recompila cuando la vista fuente es más reciente que su caché. `TAGC_CACHE_LIMIT` limita la cantidad de archivos y `TAGC_CACHE_MAX_SIZE_MB` limita el tamaño total.

Los componentes anónimos no tienen una caché independiente en la implementación actual. Su plantilla se lee y procesa cada vez que `renderComponent()` es llamado.

## Seguridad

- Usa `{{ ... }}` para texto dinámico. Esta salida se escapa con `htmlspecialchars` en las vistas TagC principales.
- Usa `{!! ... !!}` solo con HTML confiable.
- Los slots se insertan sin escape automático; valida su contenido antes de generarlo.
- Los componentes anónimos actuales sustituyen variables sin aplicar escape HTML. Si una prop procede de un usuario, escápala antes de pasarla al componente o evita imprimirla directamente.
- No expongas detalles de errores de componentes en producción. Configura `APP_DEBUG=false` en el entorno productivo.
- Recuerda que las vistas TagC se convierten en PHP y pueden contener bloques PHP. Solo personas con control del código de la aplicación deben modificar plantillas.

## Limitaciones actuales

| Capacidad | Estado actual |
|---|---|
| `<x-nombre />` | Soportada para archivos `nombre/nombre.tag.php`. |
| Props estáticos | Se extraen; en la práctica llegan al componente como valores de atributo. |
| Props dinámicos `:prop` | Sintaxis reconocida, pero el valor no se evalúa actualmente. |
| `{{ $variable }}` en vistas | Soportado con escape HTML. |
| `{{ $variable }}` en componentes | Sustitución simple, sin escape automático. |
| `{{ $slot('name') }}` | Soportado en componentes anónimos. |
| Slots nombrados `<x-slot>` | Soportados de forma básica. |
| Slot default por contenido directo | No es fiable; usa `<x-slot name="default">`. |
| `@slot` con valor por defecto | Soportado con strings literales simples. |
| `@if` y `@foreach` en vistas | Soportados por `Parser` y `Compiler`. |
| `@if` y `@foreach` dentro de componentes anónimos | No se compilan; pueden aparecer como texto literal. |
| Componentes anidados | No es una capacidad estable en esta MVI. |
| Componentes basados en clases | No implementados por `renderComponent()`. |
| Attribute bag, merge de clases y estilos | No implementados. |
| Descubrimiento automático | No implementado; se usa una ruta fija por convención. |
| Caché específica de componentes | No implementada. |

## Depuración

### El componente aparece como texto

Comprueba:

1. Que la vista sea `.tag.php` y se renderice mediante `Controller::view()`.
2. Que `TAGC_ENABLED` sea `true`.
3. Que la etiqueta tenga el formato `<x-nombre />` o `<x-nombre>...</x-nombre>`.
4. Que exista `Resources/Components/nombre/nombre.tag.php`.
5. Que no esté dentro de `code`, `pre`, `script`, `style` o un comentario HTML, porque esas regiones están protegidas.

### `Component ... not found`

Para `<x-hello-world />`, la ruta debe ser exactamente:

```text
Resources/Components/hello-world/hello-world.tag.php
```

El nombre de la carpeta, el nombre del archivo y el nombre después de `x-` deben coincidir.

### Las props salen vacías

El renderizador anónimo solo reconoce placeholders sencillos. Prefiere:

```php
{{ $title }}
```

y prepara el valor desde el controlador. No dependas de expresiones como `{{ $user->name }}`, `{{ $data['title'] }}` o `{{ $title ?? 'Default' }}` dentro de un componente anónimo.

### Las directivas del componente salen impresas

Es el comportamiento conocido de la MVI. `AnonymousComponent` no ejecuta `Parser` ni `Compiler`; solo hace sustitución de variables y slots. Mueve la lógica condicional a la vista padre o escribe el HTML final dentro del componente.

### Se muestran cambios antiguos

En desarrollo, confirma que `TAGC_CACHE_ENABLED` esté en `false`. Si la caché está activa, elimina la caché con los comandos del proyecto o borra los archivos compilados de `Storage/Cache/Views`.

## Referencia rápida

```php
<!-- Vista TagC -->
@extends('layouts.app')

@section('content')
    <x-hello-world name="NanoCore" />

    <x-card title="Ejemplo">
        <x-slot name="header">
            <h2>Contenido</h2>
        </x-slot>
        <x-slot name="default">
            <p>{{ $description }}</p>
        </x-slot>
    </x-card>
@endsection
```

```php
<!-- Resources/Components/card/card.tag.php -->
<article class="card {{ $class }}">
    <header>{{ $slot('header') }}</header>
    <div>{{ $slot('default') }}</div>
    <footer>{{ $slot('footer') }}</footer>
</article>
```

```php
// Controlador
return $this->view('Welcome.index', [
    'description' => 'Contenido de ejemplo',
]);
```

## Evolución prevista

La arquitectura descrita en `COMPONENT_SYSTEM_SOLID_PLAN.md` propone separar resolución, descubrimiento, factories, compilación, caché, props tipadas y componentes basados en clases. Esa arquitectura es un plan de evolución, no la API disponible actualmente. Los ejemplos de esta guía deben considerarse el contrato de la MVI hasta que esas piezas se implementen y se cubran con pruebas.
