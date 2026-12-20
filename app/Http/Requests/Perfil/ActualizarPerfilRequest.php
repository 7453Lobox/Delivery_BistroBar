<?php

namespace App\Http\Requests\Perfil;

use App\Http\Requests\SolicitudFormulario;
use App\Rules\TelefonoValido;

/** Datos del propio perfil. */
class ActualizarPerfilRequest extends SolicitudFormulario
{
    /** F3-05: se guardan en E.164 */
    protected array $telefonos = ['telefono'];

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'telefono' => ['nullable', 'string', 'max:20', new TelefonoValido],
        ];
    }
}
