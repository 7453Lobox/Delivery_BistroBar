<?php

namespace App\Http\Requests\Cupones;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EnEmpresa;

/** Crear o editar un cupón. */
class GuardarCuponRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', EnEmpresa::unico('cupones', 'codigo')->ignore($this->route('cupon'))],
            'descripcion' => 'nullable|string|max:200',
            'tipo' => 'required|in:porcentaje,monto',
            'valor' => ['required', 'numeric', 'min:0', $this->input('tipo') === 'porcentaje' ? 'max:100' : 'max:99999999'],
            'monto_minimo' => 'nullable|numeric|min:0|max:99999999',
            'descuento_maximo' => 'nullable|numeric|min:0|max:99999999',
            'usos_maximos' => 'nullable|integer|min:1',
            'valido_desde' => 'nullable|date',
            'valido_hasta' => 'nullable|date|after_or_equal:valido_desde',
            'solo_primer_pedido' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.regex' => __('El código solo puede tener letras, números, guion y guion bajo.'),
            'valor.max' => __('Un descuento en porcentaje no puede pasar de 100.'),
        ];
    }
}
