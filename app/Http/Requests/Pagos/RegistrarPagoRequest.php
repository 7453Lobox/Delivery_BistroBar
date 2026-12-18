<?php

namespace App\Http\Requests\Pagos;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EnEmpresa;

/** Registrar un pago (sobrepago y vuelto los controla PagoService). */
class RegistrarPagoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'pedido_id' => ['required', EnEmpresa::existe('pedidos')],
            'metodo' => 'required|in:efectivo,tarjeta,transferencia,yape,plin,otro',
            'monto' => 'required|numeric|min:0.01|max:99999999',
            'recibido' => 'nullable|numeric|min:0|max:99999999',
            'referencia' => 'nullable|string|max:60',
            'comprobante_tipo' => 'nullable|in:boleta,factura,ninguno',
            'comprobante_numero' => 'nullable|string|max:30',
            'notas' => 'nullable|string|max:500',
        ];
    }
}
