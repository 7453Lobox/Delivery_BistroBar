<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\SolicitudFormulario;

/** Ubicación GPS del repartidor. */
class UbicacionRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ];
    }
}
