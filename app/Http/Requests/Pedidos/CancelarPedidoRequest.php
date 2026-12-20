<?php

namespace App\Http\Requests\Pedidos;

use App\Http\Requests\SolicitudFormulario;

/** Cancelar un pedido con su motivo. */
class CancelarPedidoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return ['motivo' => 'required|string|max:500'];
    }

    public function messages(): array
    {
        return ['motivo.required' => __('Indica el motivo de la cancelación.')];
    }
}
