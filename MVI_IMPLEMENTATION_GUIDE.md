# Guía de Implementación: Sistema de Componentes MVI (Minimum Viable Implementation)

## 🎯 Objetivo de esta Guía
Esta guía describe el **Sistema de Componentes Mínimo Viable (MVI)** de TagC y cómo probar componentes anónimos como `<x-hello-world />`.

## 📋 Qué se Implementará
En esta fase MVI, crearemos:
1. ✅ `Lib/TagC/Component/AnonymousComponent.php` - Componente anónimo básico
2. ✅ Método `TagC::renderComponent()` - API simple para renderizar componentes
3. 📝 Esta guía de instrucciones

## 🔧 Requisitos Previos
Antes de comenzar, asegúrate de que:
- Tu proyecto tenga la estructura básica de TagC (ya existente)
- Exista la carpeta `Resources/Components/` con el ejemplo `hello-world/`
- Tengas permisos de escritura en las carpetas `Lib/TagC/Component/` y `Lib/TagC/`

## 🛠️ Paso a Paso: Implementación MVI

### Paso 1: Crear el Componente Anónimo MVI
**Archivo:** `Lib/TagC/Component/AnonymousComponent.php`

Este archivo ya ha sido creado. Contiene:
- Una clase `AnonymousComponent` simple y segura
- Carga de plantillas desde archivos `.tag.php`
- Sustitución de variables con sintaxis `{{ $variable }}` o `{{ variable }}`
- **Sin uso de `eval()`** (seguro para producción básica)
- Manejo básico de errores

### Paso 2: Extender la Clase TagC
**Archivo:** `Lib/TagC/TagC.php`

Se ha añadido el método estático:
```php
public static function renderComponent(string $name, array $props = []): string
```

Este método:
- Construye la ruta al componente: `Resources/Components/{name}/{name}.tag.php`
- Verifica que el archivo exista
- Instancia `AnonymousComponent` y lo renderiza con las props
- Maneja errores gracefully devolviendo comentarios HTML informativos

### Paso 3: Verificar la Estructura de Componentes
Asegúrate de que tus componentes sigan esta estructura:
```
Resources/Components/
└── hello-world/
    └── hello-world.tag.php
```

### Paso 4: Probar la Implementación
Crea un archivo de prueba o modifica una vista existente para usar el nuevo método:

**Ejemplo de uso en una vista PHP:**
```php
<?php
// Asegúrate de que TagC esté inicializado (probablemente ya lo esté en tu bootstrap)
\Lib\TagC\TagC::init(__DIR__ . '/../../Resources/Views', __DIR__ . '/../../Storage/Cache/Views');

// Renderizar un componente
echo \Lib\TagC\TagC::renderComponent('hello-world', [
    'name' => 'NanoCore',
]);
?>
```

**Ejemplo de componente `Resources/Components/hello-world/hello-world.tag.php`:**
```html
<section>
    <h1>Hola, {{ $name }}.</h1>
</section>
```

> **Nota Importante sobre Directivas:** En esta MVI, las directivas como `@if($user)` **no serán procesadas** y aparecerán como texto literal en el output. Esto es una limitación intencional de la MVI que superaremos en las fases de refactoring hacia SOLID.

## 🧪 Cómo Probar que Funciona
1. Accede a una página que use `TagC::renderComponent()`
2. Deberías ver el HTML del componente renderizado
3. La variable `{{ $name }}` debería reemplazarse por su valor
4. Las directivas como `@if` aparecerán como texto (esto es normal en MVI)
5. Inspecciona el código fuente para ver comentarios de error si algo falla

## 🔄 Próximos Pasos: Evolución hacia SOLID
Una vez que tengas el MVI funcionando, seguiremos este plan de refactoring incremental:

### Fase 1: Eliminar Limitaciones de la MVI (Semana 1)
**Objetivo:** Soportar directivas básicas y mejorar la seguridad
- Crear `Lib/TagC/Component/TemplateParser.php` - Parser seguro para directivas
- Mejorar `AnonymousComponent` para usar el parser en lugar de solo regex
- Soportar: `@if`, `@else`, `@endforeach`, `@slot`, `@props`
- Mantener compatibilidad hacia atrás con la sintaxis MVI existente

### Fase 2: Introducir Abstracciones (Semana 2)
**Objetivo:** Aplicar DIP y ISP
- Crear interfaces: `ComponentInterface`, `ComponentFactoryInterface`
- Refactorizar `AnonymousComponent` para implementar `ComponentInterface`
- Crear `AnonymousComponentFactory` que crea instancias
- TagC depende de abstracciones, no de concretos

### Fase 3: Descubrimiento Automático (Semana 3)
**Objetivo:** Aplicar OCP y SRP
- Crear `ComponentDiscoveryInterface` y `FilesystemDiscovery`
- TagC ya no conoce rutas hardcodeadas
- Nuevos tipos de descubrimiento (base de datos, remoto) pueden añadirse sin cambiar código existente

### Fase 4: Soporte para Componentes de Clase (Semana 4)
**Objetivo:** Aplicar LSP y completar el patrón Strategy
- Crear `ClassComponent` que implemente `ComponentInterface`
- Crear `ClassComponentFactory`
- Actualizar el factory para decidir qué tipo de componente crear
- Los componentes anónimos y de clase son intercambiables

### Fase 5: Sistema de Caché Adecuado (Semana 5)
**Objetivo:** Mejorar rendimiento y testabilidad
- Crear `ComponentCacheServiceInterface` y `FilesystemCacheService`
- Inyectar el servicio de caché en los componentes
- Permitir sustituir la caché por mocks en tests o por Redis en producción

### Fase 6: Integración Completa y Testing (Semana 6)
**Objetivo:** Validar la arquitectura SOLID
- Escribir unit tests para cada interfaz y implementación
- Crear tests de integración que verifiquen el flujo completo
- Documentar cómo extender el sistema con nuevos tipos de componente
- Ejemplo: crear un `BladeLikeComponent` que use sintaxis de Laravel Blade

## 📈 Beneficios de este Enfoque Incremental
1. **Valor Inmediato:** Tienes componentes funcionando hoy
2. **Riesgo Bajo:** Cada cambio es pequeño, reversible y testeable
3. **Aprendizaje Continuo:** Ves los beneficios de SOLID en la práctica
4. **Adaptabilidad:** Si cambian los requisitos, puedes ajustar el camino
5. **Base Sólida:** Cada fase refactoriza hacia código más limpio sin perder funcionalidad

## ⚠️ Limitaciones Actuales de la MVI (Mejorables en Futuras Iteraciones)
- ❌ No soporta directivas Blade-like (`@if`, `@foreach`, etc.) - aparecen como texto
- ❌ No hay escaping automático de variables (riesgo de XSS si no se tiene cuidado)
- ❌ Sistema de caché muy básico (usa el de TagC existente, no específico para componentes)
- ❌ No soporta componentes anidados complejos en la MVI inicial
- ❌ No hay validación de tipos de props
- ❌ No hay soporte para slots nombrados en esta versión

**Todas estas limitaciones serán abordadas sistemáticamente en las fases de refactoring hacia SOLID.**

## 📝 Próximos Pasos Sugeridos
1. **Hoy:** Verifica que el MVI funcione con un componente simple
2. **Mañana:** Crea un componente de prueba y experimenta con las limitaciones
3. **Esta Semana:** Planifica qué fase de refactoring abordar primero basado en tus necesidades inmediatas
4. **Próxima Sesión:** Empezaremos con la Fase 1 (mejorar el parser para soportar directivas)

## 💡 Tips para el Éxito
- **Commitea frecuentemente:** Después de cada archivo creado o modificado
- **Escribe pruebas simples:** Incluso si son solo verificaciones manuales al principio
- **Documenta lo que aprendes:** Cada limitación que encuentres es una oportunidad de mejora
- **Mantén el enfoque:** No intentes hacer todo SOLID de una vez; avanza paso a paso
- **Celebra los pequeños wins:** Tener `<x-hello-world />` funcionando es un logro significativo

---

**¡Listo para comenzar!** Con esta MVI tienes una base funcional sobre la cual podemos construir una arquitectura de componentes profesional y mantenible siguiendo los principios SOLID, pero entregando valor desde el primer día.

¿Tienes alguna pregunta sobre la implementación actual o sobre cómo proceder con las próximas fases? Estoy aquí para ayudarte a avanzar a tu ritmo.