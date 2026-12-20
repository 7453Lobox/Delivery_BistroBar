<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;

/** F3-07: impuestos de la empresa. */
class ActualizarImpuestosRequest extends SolicitudFormulario
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'impuesto_activo' => $this->boolean('impuesto_activo'),
            'precios_con_impuesto' => $this->boolean('precios_con_impuesto'),
        ]);
    }

    public function rules(): array
    {
        return [
            'impuesto_activo' => 'boolean',
            'impuesto_nombre' => 'required_if:impuesto_activo,true|nullable|string|max:20',
            'impuesto_tasa' => 'required_if:impuesto_activo,true|nullable|numeric|min:0|max:100',
            'precios_con_impuesto' => 'boolean',
        ];
    }

    public function attributes(): array
    {
        return ['impuesto_nombre' => __('nombre del impuesto'), 'impuesto_tasa' => __('tasa')];
    }

    /** @return array<string, mixed> */
    public function validated($key = null, $default = null): mixed
    {
        $datos = parent::validated($key, $default);
        if (is_array($datos) && $key === null) {
            $datos['impuesto_tasa'] = (float) ($datos['impuesto_tasa'] ?? 0);
        }

        return $datos;
    }
}
