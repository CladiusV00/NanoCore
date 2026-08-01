<?php

namespace App\Http\Middlewares;

use Lib\Middleware;

use App\Http\Interfaces\IMiddleware;

class AuthMiddleware implements IMiddleware
{
    private ?IMiddleware $nextMiddleware = null;

    public function setNext(IMiddleware $next): IMiddleware
    {
        $this->nextMiddleware = $next;
        return $next;
    }

    public function process($request = null)
    {
        // Aquí deberías implementar la lógica de autenticación,
        // por ejemplo verificar si existe una sesión o token válido
        /*if (!$this->isAuthenticated($request)) {
            // Puedes lanzar una excepción, devolver error, o detener cadena
            throw new \Exception("No autorizado - Autenticación requerida");
            // O bien: return respuesta de error o redirección
        }*/

        // echo " Authhola ";

        if ($this->nextMiddleware) {
            return $this->nextMiddleware->process($request);
        }

        return null;
    }

    private function isAuthenticated($request): bool
    {
        // Ejemplo simple: verificar si existe usuario en sesión
        session_start();
        return isset($_SESSION['user_id']);
    }
}