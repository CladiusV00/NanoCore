<?php

    namespace Lib;

    use App\Http\Interfaces\IMiddleware;

    class Middleware implements IMiddleware{

        private ?IMiddleware $nextMiddleware=null;

        public function setNext(IMiddleware $next):IMiddleware
        {
            $this->nextMiddleware= $next;

            return $next;
        }
        
        public function process($request=null)
        {
            if( $this->nextMiddleware)
            {
                return $this->nextMiddleware->process($request);
            }
            // Se maneja la excepcion o el error y se evita pasar al siguiente
            // eslabon de la cadena...
            return null;
        }

    }

