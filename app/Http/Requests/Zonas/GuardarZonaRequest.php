<?php

namespace App\Http\Requests\Zonas;

use App\Http\Requests\SolicitudFormulario;

/** Crear o editar una zona de reparto. */
class GuardarZonaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'distrito' => 'nullable|string|max:100',
            'costo_delivery' => 'required|numeric|min:0|max:99999999',
            'tiempo_estimado_min' => 'required|integer|min:1|max:240',
            'monto_minimo_pedido' => 'nullable|numeric|min:0|max:99999999',
            'descripcion' => 'nullable|string|max:1000',
            'activo' => 'boolean',
        ];
    }
}
