<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EmpresaActual;
use App\Support\MetodosPago;
use Illuminate\Validation\Rule;

/** F3-08: métodos de pago de la empresa (al menos uno, solo de su país). */
class ActualizarMetodosPagoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'metodos_pago' => 'required|array|min:1',
            'metodos_pago.*' => ['string', Rule::in(MetodosPago::delPais(EmpresaActual::empresa()?->pais))],
        ];
    }

    public function messages(): array
    {
        return ['metodos_pago.required' => __('Elige al menos un método de pago.')];
    }
}
