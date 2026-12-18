<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EnEmpresa;

/** Asignar un repartidor a un pedido. */
class AsignarEntregaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'pedido_id' => ['required', EnEmpresa::existe('pedidos')],
            'repartidor_id' => ['required', EnEmpresa::existe('repartidores')],
            'fecha_entrega_estimada' => 'nullable|date',
            'observaciones' => 'nullable|string|max:500',
        ];
    }
}
