<?php

use Lib\Route;
use Lib\MiddlewareManager;
use App\Provider\AppServiceProvider;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\WellcomeController;

/**
 * INICIALIZACIÓN DE SERVICIOS PRINCIPALES
 */

// Instancia el contenedor de inyección de dependencias.
// AppServiceProvider registra todas las dependencias/servicios de la aplicación.
$container = new AppServiceProvider;

// Instancia el gestor de middlewares.
// Registra internamente todos los middlewares disponibles (auth, admin, csrf, etc).
$middlewareManager = new MiddlewareManager;

// Comunica al router cuál es el gestor de middlewares.
// El router necesita esto para registrar y ejecutar middlewares en cada ruta.
Route::setMiddlewares($middlewareManager);

//Route::get('/', [WellcomeController::class, 'index']);

Route::get('/', [WellcomeController::class, 'index']);

/**
 * DEFINICIÓN DE RUTAS CON GRUPOS Y MIDDLEWARES
 */

// Grupo de rutas que hereda el middleware 'auth'.
// Todas las rutas dentro de este closure heredarán automáticamente 'auth'.
Route::group(['middleware' => 'auth'], function () {
    
    // GET /users
    // Hereda middleware 'auth' del grupo.
    // Handler: instancia DashboardController y llama al método 'index'.
    Route::get('users', [DashboardController::class, 'index']);
});


/**
 * RUTAS INDIVIDUALES
 */

// GET /
// Handler: instancia HomeController y llama a 'index'.
// Sin middlewares específicos.
//Route::get('/', [HomeController::class, 'index']);

Route::get('test', [HomeController::class, 'index']);

// GET /dashboard
// Handler: instancia DashboardController y llama a 'index'.
// Middlewares específicos: ['auth', 'admin']
// Orden de ejecución: primero 'auth', luego 'admin'.
Route::get('dashboard', [DashboardController::class, 'index'], ["auth", "admin"]);

// GET /home
// Handler: Closure (función anónima).
// Se ejecuta directamente sin instanciar un controlador.
Route::get('home', function() {
    echo 'hola desde la Homepage'; 
});

// GET /home/:id
// Handler: Closure que recibe parámetro dinámico.
// ':id' es un parámetro que se extrae de la URI usando regex.
// Ejemplo: /home/123 → $id = '123'
Route::get('home/:id', function($id) {
    echo 'hola desde la Homepage id: ' . $id; 
});


/**
 * INYECCIÓN DE DEPENDENCIAS Y DESPACHO
 */

// Asigna el contenedor de dependencias al router.
// El router lo usa para instanciar controladores automáticamente
// en lugar de hacer 'new ControllerClass()' directamente.
Route::setContainer($container);

// Procesa la solicitud HTTP actual:
// 1. Lee la URI desde $_GET['url'] y el método HTTP.
// 2. Busca la ruta que coincida con la URI (usando regex para parámetros dinámicos).
// 3. Extrae los parámetros de la URI si existen.
// 4. Ejecuta los middlewares registrados para esa ruta (en orden).
// 5. Ejecuta el handler (Closure o método del controlador).
// 6. Envía la respuesta (JSON si es array/objeto, string si es texto).
Route::dispatch();

?>
