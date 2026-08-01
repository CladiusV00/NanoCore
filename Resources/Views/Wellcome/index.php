<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>NanoCore | Bienvenido</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="Public/img/NanoCoreLogo.png" type="image/png">
    <link rel="stylesheet" href="Public/css/nanocore.css">
</head>
<body class="nc-welcome-page">
    <div class="nc-welcome-shell">
        <div class="nc-welcome-panel nc-reveal">
            <div class="nc-welcome-brand">
                <img src="Public/img/NanoCoreLogo.png" alt="Logo NanoCore" class="nc-welcome-logo">
                <div>
                    <div class="nc-welcome-badge">NanoCore 2026</div>
                    <h1>Tu framework PHP ligero y moderno</h1>
                </div>
            </div>

            <img src="Public/img/NanoCoreBanner.png" alt="Banner NanoCore" class="nc-welcome-banner">

            <p class="nc-welcome-lead">
                Arranca rápido con migraciones, rutas, vistas y CLI integrados, todo pensado para desarrollo ágil.
            </p>

            <div class="nc-welcome-actions">
                <a href="dashboard" class="nc-btn nc-btn-primary">Ir al Dashboard</a>
                <a href="https://github.com/CladiusV00/nanocore" class="nc-btn nc-btn-outline">Ver en GitHub</a>
            </div>

            <div class="nc-welcome-features">
                <article class="nc-reveal">
                    <h2>SQL moderno</h2>
                    <p>Migraciones con UUID/ULID y rollback seguro.</p>
                </article>
                <article class="nc-reveal">
                    <h2>UI limpia</h2>
                    <p>Interfaz responsive con componentes reutilizables.</p>
                </article>
                <article class="nc-reveal">
                    <h2>CLI potente</h2>
                    <p>Genera código, ejecuta migraciones y controla tu app desde la terminal.</p>
                </article>
            </div>

            <section class="nc-example-list nc-reveal">
                <div class="nc-section-title">Ejemplos rápidos</div>
                <ul class="nc-example-items">
                    <li><strong>Rutas:</strong> define controladores y middlewares de forma simple.</li>
                    <li><strong>Migraciones:</strong> crea tablas con schema builder y tipos UUID/ULID.</li>
                    <li><strong>Views:</strong> organiza plantillas con layouts y componentes reutilizables.</li>
                    <li><strong>CLI:</strong> genera modelos, controladores y migraciones desde la terminal.</li>
                </ul>
            </section>
        </div>

        <aside class="nc-welcome-aside">
            <div class="nc-card nc-welcome-card nc-reveal">
                <div class="nc-card-header">
                    <span>¿Qué incluye?</span>
                </div>
                <div class="nc-card-body">
                    <ul class="nc-list nc-list-check">
                        <li>Enrutado simple y flexible</li>
                        <li>Migraciones con UUID/ULID</li>
                        <li>Vistas con TagC y componentes</li>
                        <li>CLI para generar y ejecutar tareas</li>
                    </ul>
                </div>
            </div>

            <div class="nc-card nc-welcome-card nc-welcome-code nc-reveal">
                <div class="nc-card-header">
                    <span>Código ejemplo</span>
                </div>
                <pre><code>// database/migrations/xxxx_create_users_table.php
$this->create('users', function ($table) {
    $table->id();
    $table->uuid('public_id')->unique();
    $table->string('name');
    $table->string('email')->unique();
    $table->timestamps();
});</code></pre>
            </div>
        </aside>
    </div>

    <footer class="nc-welcome-footer">
        <span>© 2026 NanoCore • Built for speed and simplicity</span>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reveals = document.querySelectorAll('.nc-reveal');
            reveals.forEach(function (el, index) {
                window.setTimeout(function () {
                    el.classList.add('is-visible');
                }, 90 * index);
            });
        });
    </script>
</body>
</html>

