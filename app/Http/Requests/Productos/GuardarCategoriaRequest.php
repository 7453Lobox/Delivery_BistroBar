<?php

namespace App\Http\Requests\Productos;

use App\Http\Requests\SolicitudFormulario;

/** Crear o editar una categoría. */
class GuardarCategoriaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:80',
            'descripcion' => 'nullable|string|max:1000',
            'icono' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
            'color' => ['nullable', 'string', 'max:20', 'regex:/^(#[0-9a-fA-F]{3,8}|[a-z]+)$/'],
            'orden' => 'nullable|integer|min:0|max:9999',
            'activo' => 'sometimes|boolean',
        ];
    }
}
