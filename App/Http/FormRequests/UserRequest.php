<?php

namespace App\Http\FormRequests;

use App\Http\FormRequests\Request;

class UserRequest extends Request
{
    protected $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email',
    ];

    protected $messages = [
        'name' => ['required' => 'El nombre es obligatorio.'],
        'email' => ['required' => 'El email es requerido.', 'email' => 'Email inválido.'],
    ];
}