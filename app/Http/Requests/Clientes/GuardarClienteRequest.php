<?php

namespace App\Http\Requests\Clientes;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;

/** Crear o editar un cliente. */
class GuardarClienteRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'apellido' => 'nullable|string|max:100',
            'email' => ['nullable', 'email', 'max:150', Rule::unique('clientes', 'email')->ignore($this->route('cliente'))],
            'telefono' => 'required|string|max:20',
            'telefono_alt' => 'nullable|string|max:20',
            'direccion' => 'required|string|max:500',
            'referencia' => 'nullable|string|max:255',
            'distrito' => 'nullable|string|max:80',
            'ciudad' => 'nullable|string|max:80',
            'tipo' => 'required|in:regular,frecuente,vip',
            'notas' => 'nullable|string|max:2000',
            'activo' => 'sometimes|boolean',
        ];
    }
}
