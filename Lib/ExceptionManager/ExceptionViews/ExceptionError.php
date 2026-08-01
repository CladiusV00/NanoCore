<?php
/**
 * Vista genérica de error para NanoCore.
 *
 * Variables disponibles (provistas por ExceptionManager):
 *   - int    $errorCode      Código HTTP (500, etc).
 *   - string $errorTitle     Título legible del error.
 *   - string $errorMessage   Mensaje de la excepción.
 *   - string $errorFile      Archivo donde ocurrió.
 *   - int    $errorLine      Línea donde ocurrió.
 *   - string $errorType      Clase de la excepción (Throwable).
 *   - string $stackTrace     Traza completa.
 *   - string $requestUri     URI solicitada.
 *   - string $requestMethod  Método HTTP.
 *   - bool   $debug          true = modo debug, false = producción.
 *   - string $env            Entorno ('local' | 'production').
 *
 * Modo debug:    muestra panel técnico con todos los detalles.
 * Modo producción: muestra solo un mensaje amigable.
 */
?>

<?php
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$basePath = basename($scriptDir) === 'Public'
    ? dirname($scriptDir)
    : $scriptDir;
$basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
$assetPath = function (string $path) use ($basePath): string {
    return $basePath . '/' . ltrim($path, '/');
};
$exceptionCss = '';
$cssFile = __DIR__ . '/css/Exception.css';
if (is_file($cssFile)) {
    $exceptionCss = file_get_contents($cssFile) ?: '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars((string)$errorCode) ?> — <?= htmlspecialchars((string)$errorTitle) ?> · NanoCore</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($assetPath('Public/css/nanocore.css')) ?>">
    <style>
<?= $exceptionCss ? $exceptionCss : '' ?>
    </style>
</head>
<body>

    <div class="error-page">

        <!-- Branding -->
        <div class="error-brand">
            <svg class="error-brand-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                <path d="M2 17l10 5 10-5"/>
                <path d="M2 12l10 5 10-5"/>
            </svg>
            <span class="error-brand-name">NanoCore</span>
        </div>

        <!-- Main Card -->
        <div class="error-card">

            <!-- Error Header -->
            <div class="error-header">
                <div class="error-code-block">
                    <span class="error-code"><?= htmlspecialchars((string)$errorCode) ?></span>
                    <span class="error-code-sep" aria-hidden="true"></span>
                    <span class="error-http"><?= htmlspecialchars((string)$errorTitle) ?></span>
                </div>
                <p class="error-divider" aria-hidden="true"></p>
            </div>

            <?php
                $friendlyMessage = match ($errorCode) {
                    400 => 'La solicitud enviada no es válida.',
                    403 => 'No tienes permisos para acceder a este recurso.',
                    404 => 'La página que buscas no existe o fue movida.',
                    405 => 'El método HTTP utilizado no está permitido.',
                    408 => 'La solicitud tardó demasiado en responder.',
                    429 => 'Demasiadas solicitudes. Intenta de nuevo en unos segundos.',
                    500 => 'Ocurrió un error interno en el servidor.',
                    502 => 'El servidor no pudo obtener una respuesta válida.',
                    503 => 'El servicio no está disponible temporalmente.',
                    504 => 'El servidor tardó demasiado en responder.',
                    default => 'Algo salió mal. Nuestro equipo ha sido notificado.',
                };

                $errorIcon = match (true) {
                    $errorCode >= 500 => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
                    $errorCode === 404 => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg>',
                    $errorCode === 403 => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
                    default     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
                };
            ?>

            <!-- Body -->
            <div class="error-body">
                <div class="error-icon-wrap <?= $errorCode >= 500 ? 'is-server' : ($errorCode === 404 ? 'is-404' : 'is-client') ?>">
                    <?= $errorIcon ?>
                </div>

                <p class="error-message"><?= htmlspecialchars((string)$friendlyMessage) ?></p>

                <?php if (!$debug): ?>
                    <p class="error-hint">Si el problema persiste, contacta al administrador.</p>
                <?php endif; ?>
            </div>

            <?php if ($debug): ?>
            <!-- Debug Panel -->
            <div class="debug-panel">
                <div class="debug-panel-header">
                    <div class="debug-panel-title">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        <span>Diagnóstico</span>
                    </div>
                    <span class="debug-env-badge"><?= htmlspecialchars((string)$env) ?></span>
                </div>

                <div class="debug-grid-2">
                    <div class="debug-field">
                        <span class="debug-field-label">Tipo</span>
                        <span class="debug-field-value"><?= htmlspecialchars((string)$errorType) ?></span>
                    </div>
                    <div class="debug-field">
                        <span class="debug-field-label">Método</span>
                        <span class="debug-field-value"><?= htmlspecialchars((string)$requestMethod) ?></span>
                    </div>
                </div>

                <div class="debug-field">
                    <span class="debug-field-label">Mensaje</span>
                    <span class="debug-field-value mono"><?= htmlspecialchars((string)$errorMessage) ?></span>
                </div>

                <div class="debug-field">
                    <span class="debug-field-label">Ubicación</span>
                    <div class="debug-field-value debug-location">
                        <span class="mono"><?= htmlspecialchars((string)$errorFile) ?></span>
                        <span class="debug-line-badge">Línea <?= (int)$errorLine ?></span>
                    </div>
                </div>

                <div class="debug-field">
                    <span class="debug-field-label">URI</span>
                    <span class="debug-field-value mono"><?= htmlspecialchars((string)$requestUri) ?></span>
                </div>

                <div class="debug-trace-section">
                    <div class="debug-trace-header">
                        <span class="debug-field-label" style="margin:0;">Stack Trace</span>
                        <button class="debug-copy-btn" onclick="navigator.clipboard.writeText(this.closest('.debug-trace-section').querySelector('pre').textContent).then(()=>{this.textContent='Copiado';setTimeout(()=>this.textContent='Copiar',1500)})" title="Copiar al portapapeles">Copiar</button>
                    </div>
                    <pre class="debug-trace"><code><?= htmlspecialchars((string)$stackTrace) ?></code></pre>
                </div>
            </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="error-actions">
                <a href="/" class="error-btn error-btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Inicio
                </a>
                <button class="error-btn error-btn-ghost" onclick="history.back()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Volver atrás
                </button>
            </div>

            <!-- Footer -->
            <div class="error-footer">
                <span><?= date('d M Y · H:i') ?></span>
                <span class="error-footer-dot" aria-hidden="true"></span>
                <span>Ref: <span class="mono" style="font-size:inherit;"><?= substr(md5($errorFile . $errorLine . $errorCode), 0, 8) ?></span></span>
            </div>

        </div>
    </div>

</body>
</html>