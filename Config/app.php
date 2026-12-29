<?php

// ─── Entorno de la aplicación ────────────────────────────────────────
// 'local'  → muestra errores con todo el detalle (modo debug).
// 'production' → oculta detalles técnicos al usuario final.
//
// Recomendación: usa 'local' en desarrollo y 'production' en el servidor real.
define('APP_ENV', getenv('APP_ENV') ?: 'production');

// ─── Modo debug del ExceptionManager ─────────────────────────────────
// true  → muestra stack trace, archivo, línea, query SQL, etc.
// false → muestra una vista amigable sin detalles técnicos.
//
// En producción SIEMPRE debe estar en false.
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: (APP_ENV !== 'production'), FILTER_VALIDATE_BOOLEAN));

// Configuración de TagC: habilita o deshabilita el motor de plantillas.
// Si se deshabilita, el sistema renderiza las vistas tradicionales .php.
define('TAGC_ENABLED', true);

define('TAGC_VIEWS_PATH', __DIR__ . '/../Resources/Views');
define('TAGC_CACHE_PATH', __DIR__ . '/../Storage/Cache/Views');
// Habilita o deshabilita el sistema de caché de vistas compiladas.
// Si se establece en false, las vistas se recompilan en cada petición (más lento, sin caché en disco).
define('TAGC_CACHE_ENABLED', false);
// Número máximo de vistas compiladas que se conservarán en caché.
// Cuando se supere, se eliminarán las más antiguas. Usa 0 para desactivar este límite.
define('TAGC_CACHE_LIMIT', 100);
// Tamaño máximo de la caché de vistas en megabytes (MB).
// Cuando se supere, se eliminarán los archivos más antiguos hasta bajar del límite. Usa 0 para desactivar este límite.
define('TAGC_CACHE_MAX_SIZE_MB', 50);
