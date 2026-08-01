<?php

    namespace App\Http\Interfaces;

    interface IMiddleware {

        public function setNext(IMiddleware $next): IMiddleware;
        
        public function process($request=null);

    }

