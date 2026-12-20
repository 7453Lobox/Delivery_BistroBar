<?php

namespace App\Http\Requests\Pagos;

use App\Http\Requests\SolicitudFormulario;
use App\Models\Pedido;
use App\Support\EnEmpresa;
use App\Support\MetodosPago;
use Illuminate\Validation\Rule;

/** Registrar un pago (sobrepago y vuelto los controla PagoService). */
class RegistrarPagoRequest extends SolicitudFormulario
{
    private function tipoPagoDelPedido(): ?string
    {
        $id = $this->input('pedido_id');

        return is_scalar($id) ? Pedido::query()->whereKey($id)->value('tipo_pago') : null;
    }

    public function rules(): array
    {
        return [
            'pedido_id' => ['required', EnEmpresa::existe('pedidos')],
            // F3-08: métodos de la empresa (+ "otro" y el que eligió el pedido)
            'metodo' => ['required', Rule::in(MetodosPago::paraPagos($this->tipoPagoDelPedido()))],
            'monto' => 'required|numeric|min:0.01|max:99999999',
            'recibido' => 'nullable|numeric|min:0|max:99999999',
            'referencia' => 'nullable|string|max:60',
            'comprobante_tipo' => 'nullable|in:boleta,factura,ninguno',
            'comprobante_numero' => 'nullable|string|max:30',
            'notas' => 'nullable|string|max:500',
        ];
    }
}
