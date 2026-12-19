<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;

/** Nombre y logo de la plataforma (dirección principal y panel del super-admin). */
class AjustesPlataformaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'quitar_logo' => ['nullable', 'boolean'],
        ];
    }
}
