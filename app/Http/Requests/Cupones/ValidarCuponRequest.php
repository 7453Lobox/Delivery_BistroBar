<?php

namespace App\Http\Requests\Cupones;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EnEmpresa;

/** Vista previa de un cupón al armar el pedido. */
class ValidarCuponRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'codigo' => 'required|string|max:30',
            'subtotal' => 'required|numeric|min:0|max:99999999',
            'cliente_id' => ['nullable', EnEmpresa::existe('clientes')],
        ];
    }
}
