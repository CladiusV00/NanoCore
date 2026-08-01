<?php

namespace App\Http\Middlewares;

use App\Http\Interfaces\IMiddleware;

class AdminMiddleware implements IMiddleware
{
    private ?IMiddleware $nextMiddleware = null;

    public function setNext(IMiddleware $next): IMiddleware
    {
        $this->nextMiddleware = $next;
        return $next;
    }

    public function process($request = null)
    {
        // implementar la lógica de autenticación...
        // verificar si existe una sesión o token válido...
        /*if (!$this->isAuthenticated($request)) {
            // Puedes lanzar una excepción, devolver error, o detener cadena
            throw new \Exception("No autorizado - Autenticación requerida");
            // O bien: return respuesta de error o redirección
        }*/

        // echo " Adminhola ";

        if ($this->nextMiddleware) {
            return $this->nextMiddleware->process($request);
        }

        return null;
    }

    private function isAuthenticated($request): bool
    {
        // verificar si existe usuario en sesión
        session_start();
        return isset($_SESSION['user_id']);
    }
}