<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;

/**
 * Logo de una empresa o de la plataforma. Solo imágenes de mapa de bits:
 * un SVG puede llevar código y el logo se muestra en la pantalla de login.
 */
class ActualizarLogoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'logo' => ['required_without:quitar_logo', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'quitar_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['logo.required_without' => __('Elige una imagen para el logo.')];
    }
}
