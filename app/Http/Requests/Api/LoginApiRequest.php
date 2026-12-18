<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\SolicitudFormulario;

/** Login de la API (app del repartidor). */
class LoginApiRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'email' => 'required|email|max:150',
            'password' => 'required|string|max:255',
            'device' => 'nullable|string|max:60',
            'codigo' => 'nullable|string|max:20',
        ];
    }
}
