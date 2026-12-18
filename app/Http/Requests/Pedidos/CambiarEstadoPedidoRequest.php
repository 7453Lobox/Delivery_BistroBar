<?php

namespace App\Http\Requests\Pedidos;

use App\Enums\EstadoPedido;
use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;

/** Cambiar el estado de un pedido (la transición la valida PedidoEstadoService). */
class CambiarEstadoPedidoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
            'motivo' => 'nullable|string|max:500',
        ];
    }
}
