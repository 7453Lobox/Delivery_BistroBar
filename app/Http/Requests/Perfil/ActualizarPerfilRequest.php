<?php

namespace App\Http\Requests\Perfil;

use App\Http\Requests\SolicitudFormulario;

/** Datos del propio perfil. */
class ActualizarPerfilRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'telefono' => 'nullable|string|max:20',
        ];
    }
}
