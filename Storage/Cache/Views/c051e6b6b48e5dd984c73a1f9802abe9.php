<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>NanoCore | PHP Micro Framework</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="Public/img/NanoCoreLogo.png" type="image/png">
    <link rel="stylesheet" href="Public/css/nanocore.css">
</head>
<body>
    <div class="nc-page">
    <header class="nc-header">
        <img src="Public/img/NanoCore.png" alt="NanoCore Logo" class="nc-logo-img">
        <div class="nc-tagline">Micro‑framework PHP para proyectos ligeros</div>
    </header>


        <main class="nc-main">
            <section class="nc-card">
                <h1>Bienvenido a NanoCore</h1>
                <p class="nc-lead">
                    El núcleo mínimo para construir aplicaciones web en PHP 8:
                    router, middlewares, contenedor de dependencias y modelos sencillos.
                    Inspirado en las ideas de los frameworks modernos como Laravel, pero en versión ligera.
                </p>

                <div class="nc-grid">
                    <div class="nc-box">
                        <h2>Router</h2>
                        <p>Define rutas con grupos, middlewares y parámetros dinámicos como <code>/home/:id</code>.</p>
                    </div>
                    <div class="nc-box">
                        <h2>Middlewares</h2>
                        <p>Encadena middlewares para autenticar, autorizar o filtrar peticiones antes del controlador.</p>
                    </div>
                    <div class="nc-box">
                        <h2>DI Container</h2>
                        <p>Resuelve controladores y servicios mediante inyección de dependencias automática.</p>
                    </div>
                    <div class="nc-box">
                        <h2>Modelos</h2>
                        <p>Accede a la base de datos con un modelo base sobre <code>mysqli</code> y consultas preparadas.</p>
                    </div>
                </div>

                <div class="nc-actions">
                    <a href="dashboard" class="nc-btn nc-btn-white nc-btn-primary">Ir al Dashboard</a>
                    <a href="https://github.com/CladiusV00/nanocore" class="nc-btn nc-btn-ghost">
                        Ver código en GitHub
                    </a>
                </div>

                <section class="nc-snippet-block">
    <div class="nc-snippet-header">
        <span class="nc-snippet-label">NanoCore en acción</span>
        <span class="nc-snippet-desc">Un vistazo rápido al router, controladores, modelos y middlewares</span>
    </div>

    <!-- Ejemplo 1: Rutas -->
    <div class="nc-snippet-item">
        <button class="nc-snippet-toggle" data-target="snippet-routes">
            <span>Rutas: routes/web.php</span>
            <span class="nc-snippet-toggle-icon">▼</span>
        </button>
        <pre id="snippet-routes" class="nc-snippet nc-snippet-collapsed"><code>// routes/web.php

use Lib\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;

Route::get('/', [HomeController::class, 'index']);

Route::get(
    'dashboard',
    [DashboardController::class, 'index'],
    ['auth', 'admin'] // middlewares
);</code></pre>
    </div>

    <!-- Ejemplo 2: Controlador -->
    <div class="nc-snippet-item">
        <button class="nc-snippet-toggle" data-target="snippet-controller">
            <span>Controlador: DashboardController.php</span>
            <span class="nc-snippet-toggle-icon">▼</span>
        </button>
        <pre id="snippet-controller" class="nc-snippet nc-snippet-collapsed"><code>// App/Http/Controllers/DashboardController.php

use App\Http\Models\User;
use App\Http\Interfaces\IHome;

class DashboardController extends Controller
{
    public function __construct(
        protected IHome $homeService,
        protected User $userModel
    ) {}

    public function index()
    {
        return $this->userModel->all(); // JSON en la respuesta
    }
}</code></pre>
    </div>

    <!-- Ejemplo 3: Modelo base -->
    <div class="nc-snippet-item">
        <button class="nc-snippet-toggle" data-target="snippet-model">
            <span>Modelo: User.php</span>
            <span class="nc-snippet-toggle-icon">▼</span>
        </button>
        <pre id="snippet-model" class="nc-snippet nc-snippet-collapsed"><code>// App/Http/Models/User.php

use App\Http\Models\Model;

class User extends Model
{
    protected $table = 'users';
}

// Uso desde cualquier controlador:
// $users = $this->userModel->where('status', 1)->get();</code></pre>
    </div>

    <!-- Ejemplo 4: Middleware -->
    <div class="nc-snippet-item">
        <button class="nc-snippet-toggle" data-target="snippet-middleware">
            <span>Middleware: AuthMiddleware.php</span>
            <span class="nc-snippet-toggle-icon">▼</span>
        </button>
        <pre id="snippet-middleware" class="nc-snippet nc-snippet-collapsed"><code>// App/Http/Middlewares/AuthMiddleware.php

use App\Http\Interfaces\IMiddleware;

class AuthMiddleware implements IMiddleware
{
    public function __construct(
        protected ?IMiddleware $next = null
    ) {}

    public function setNext(IMiddleware $middleware): void
    {
        $this->next = $middleware;
    }

    public function process($request)
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }

        return $this->next?->process($request);
    }
}</code></pre>
    </div>

    <!-- Ejemplo 5: Contenedor -->
    <div class="nc-snippet-item">
        <button class="nc-snippet-toggle" data-target="snippet-container">
            <span>Contenedor: AppServiceProvider.php</span>
            <span class="nc-snippet-toggle-icon">▼</span>
        </button>
        <pre id="snippet-container" class="nc-snippet nc-snippet-collapsed"><code>// App/Provider/AppServiceProvider.php

use App\Core\Container;
use App\Services\HomeService;
use mysqli;

class AppServiceProvider extends Container
{
    public function __construct()
    {
        // DB singleton
        $this->singleton(mysqli::class, function () {
            return new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        });

        // Servicios
        $this->bind('HomeService', HomeService::class);
    }
}</code></pre>
    </div>
</section>


            </section>
        </main>

        <footer class="nc-footer">
            <span>NanoCore • PHP Micro Framework</span>
            <span>© 2026 – C.Castro</span>
        </footer>
    </div>
</body>
</html>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggles = document.querySelectorAll('.nc-snippet-toggle');
