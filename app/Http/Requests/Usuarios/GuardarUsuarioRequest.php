<?php

namespace App\Http\Requests\Usuarios;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Crear o editar un usuario del sistema. */
class GuardarUsuarioRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        $usuario = $this->route('usuario');

        return [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario)],
            'telefono' => 'nullable|string|max:20',
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'rol' => 'required|exists:roles,name',
            'activo' => 'sometimes|boolean',
        ];
    }
}
