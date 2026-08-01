<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Models\User;
use App\Http\Interfaces\IHome;

/**
 * DashboardController
 * 
 * Controlador responsable de manejar las peticiones relacionadas con el
 * panel de control (dashboard) de la aplicación.
 * 
 * Depende de:
 * - IHome: servicio que encapsula la lógica de la "home" (texto, datos, etc.).
 * - User: modelo de usuarios para acceder a la base de datos.
 */
class DashboardController extends Controller {

    /**
     * Servicio de la capa de dominio/negocio para la sección Home/Dashboard.
     * Debe implementar la interfaz IHome.
     */
    protected IHome $homeService;

    /**
     * Modelo User para realizar operaciones sobre la tabla de usuarios.
     */
    protected User $userModel;
    
    /**
     * Constructor con inyección de dependencias.
     * 
     * El contenedor de servicios (AppServiceProvider) se encarga de pasar:
     * - Una implementación concreta de IHome.
     * - Una instancia de User (modelo).
     * 
     * @param IHome $homeService Servicio que maneja la lógica de la home.
     * @param User $user Modelo de usuario para acceso a datos.
     */
    public function __construct(IHome $homeService, User $user)
    {
        $this->homeService = $homeService;
        $this->userModel   = $user;
    }

    /**
     * Acción principal del Dashboard.
     * 
     * Responsabilidades típicas:
     * - Obtener datos necesarios para mostrar el panel (usuarios, métricas, etc.).
     * - Delegar a servicios de dominio (IHome) la lógica de negocio.
     * - Retornar una vista o datos en formato JSON.
     * 
     * En tu código actual:
     * - Llama al servicio homeService->showView().
     * - Retorna todos los usuarios (lo que suele transformarse en JSON por el router).
     * - Después del return de all() el código siguiente no se ejecuta.
     * 
     * @return mixed Respuesta que el router enviará al cliente
     *               (array/JSON o vista renderizada).
     */
    public function index()
    {
        $phpVersion = PHP_VERSION;
        // Ejemplo alternativo: devolver una vista simple del dashboard.
        // return $this->view("Home.index");

        // Llama al servicio de Home para obtener algún mensaje o contenido.
        $message = $this->homeService->showView();

        // Devuelve todos los usuarios.
        // Tu router, si ve que la respuesta es un array, la serializa como JSON.
        //return $this->userModel->all();

        // Ejemplos de uso del modelo User (comentados):
        // return $this->userModel->where('id', '=', '1')->get();
        // return $this->userModel->create([
        //     "nombre"   => "carlos",
        //     "apellido" => "Castro",
        //     "dni"      => "29971473",
        //     "email"    => "carlos@gmail.com",
        //     "status"   => "1"
        // ]);
        // return $this->userModel->update(1, [
        //     "nombre"   => "carlos",
        //     "apellido" => "Castro",
        //     "dni"      => "29971473",
        //     "email"    => "carlos@gmail.com",
        //     "status"   => "1"
        // ]);
        // return $this->userModel->delete(1);

        // IMPORTANTE: Este return nunca se ejecuta porque antes ya hay un return.
        // Si quisieras renderizar la vista del dashboard usando $message,
        // deberías eliminar o mover el return $this->userModel->all();
        /*return $this->view("Dashboard.index", [
            'title'   => 'Dashboard',
            'content' => $message,
        ]);*/

        return $this->view("Dashboard.index",['php_version'  => $phpVersion]);
    }
}

?>
