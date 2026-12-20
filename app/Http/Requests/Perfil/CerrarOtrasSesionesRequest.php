<?php

namespace App\Http\Requests\Perfil;

use App\Http\Requests\SolicitudFormulario;

/** Cerrar la sesión en los demás dispositivos (pide la contraseña). */
class CerrarOtrasSesionesRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'password_sesiones' => ['required', 'current_password'],
            'tambien_app' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'password_sesiones.required' => __('Escribe tu contraseña para confirmar.'),
            'password_sesiones.current_password' => __('La contraseña no es correcta.'),
        ];
    }
}
