<?php

namespace App\Provider;
use App\Core\Container;
use App\Core\MySQLConnection; // Importar la nueva clase de conexión

use App\Services\HomeService;
use App\Http\Interfaces\IHome;

/**
 * 
 * @class 
 */
class AppServiceProvider extends Container
{
    public function __construct()
    {
        $this->Register();
    }

    public function Register(){

        // 1. REGISTRO DE CONEXIÓN SINGLETON (mysqli)
        /**$this->singleton(mysqli::class, function () {
            // CLAVE: Instancia la clase que contiene la lógica 
            return (new MySQLConnection())->get(); 
        });
        */
        // ----------------------------------------------------------------------


        $this->bind(IHome::class, HomeService::class);

    }

}