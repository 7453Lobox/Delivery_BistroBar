<?php

namespace App\Http\Requests\Perfil;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rules\Password;

/** Cambiar la propia contraseña (pide la actual). */
class CambiarContrasenaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'current_password'],
            'new_password' => ['required', Password::defaults(), 'confirmed'],
        ];
    }
}
