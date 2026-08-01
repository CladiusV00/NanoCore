<?php

namespace App\Http\Interfaces;
// Asumimos que Request y Response son clases de objetos DTO (Data Transfer Object)
// que encapsulan los datos HTTP.

interface IRequest
{
    /**
     * @param Request $request El objeto que contiene los datos de la solicitud HTTP.
     * @return Response El objeto que contiene la respuesta HTTP a enviar al cliente.
     */
    public function handle($request);
}