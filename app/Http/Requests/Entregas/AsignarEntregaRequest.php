<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\SolicitudFormulario;

/** Asignar un repartidor a un pedido. */
class AsignarEntregaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'pedido_id' => 'required|exists:pedidos,id',
            'repartidor_id' => 'required|exists:repartidores,id',
            'fecha_entrega_estimada' => 'nullable|date',
            'observaciones' => 'nullable|string|max:500',
        ];
    }
}
