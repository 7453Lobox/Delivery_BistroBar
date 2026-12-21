<?php

namespace App\Http\Requests\Usuarios;

use App\Http\Requests\SolicitudFormulario;
use App\Rules\TelefonoValido;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Crear o editar un usuario del sistema. */
class GuardarUsuarioRequest extends SolicitudFormulario
{
    /** F3-05: se guardan en E.164 */
    protected array $telefonos = ['telefono'];

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        return [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario)],
            'telefono' => ['nullable', 'string', 'max:20', new TelefonoValido],
            // F1-06: al crear, sin contraseña se envía una invitación por correo.
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'rol' => 'required|exists:roles,name',
            'activo' => 'sometimes|boolean',
        ];
    }
}
