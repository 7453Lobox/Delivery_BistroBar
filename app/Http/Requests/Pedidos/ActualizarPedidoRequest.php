<?php

namespace App\Http\Requests\Pedidos;

use App\Http\Requests\SolicitudFormulario;

/** Editar notas y fecha programada de un pedido (el estado tiene su propio flujo). */
class ActualizarPedidoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'notas' => 'nullable|string|max:2000',
            'fecha_programada' => 'nullable|date',
        ];
    }
}
