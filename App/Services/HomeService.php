<?php

    namespace App\Services;

    use App\Http\Interfaces\IHome;

    class HomeService implements IHome
    {
        public function showView()
        {
            return "hola desde la vistaa";
        }
    }