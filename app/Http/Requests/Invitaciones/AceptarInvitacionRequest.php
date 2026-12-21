<?php

namespace App\Http\Requests\Invitaciones;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rules\Password;

/** F1-06: la persona invitada crea su contraseña. */
class AceptarInvitacionRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
