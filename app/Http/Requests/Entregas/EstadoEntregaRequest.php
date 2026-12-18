<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\SolicitudFormulario;

/** Cambiar el estado de una entrega desde el panel de entregas. */
class EstadoEntregaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'estado' => 'required|in:recogido,en_camino,entregado,fallido,devuelto',
            'observaciones' => 'nullable|string|max:500',
        ];
    }
}
