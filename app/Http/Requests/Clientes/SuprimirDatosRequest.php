<?php

namespace App\Http\Requests\Clientes;

use App\Http\Requests\SolicitudFormulario;

/** F3-10: suprimir los datos de un cliente pide escribir SUPRIMIR (no se puede deshacer). */
class SuprimirDatosRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return ['confirmacion' => ['required', 'string', 'in:SUPRIMIR,suprimir']];
    }

    public function messages(): array
    {
        return ['confirmacion.*' => __('Escribe SUPRIMIR para confirmar.')];
    }
}
