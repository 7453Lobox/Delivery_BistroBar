<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;

/** F3-09: resolución de numeración de facturas. */
class GuardarResolucionRequest extends SolicitudFormulario
{
    protected function prepareForValidation(): void
    {
        $this->merge(['prefijo' => strtoupper(trim((string) $this->input('prefijo')))]);
    }

    public function rules(): array
    {
        return [
            'prefijo' => 'nullable|alpha_num|max:10',
            'numero_resolucion' => 'required|string|max:30',
            'desde' => 'required|integer|min:1',
            'hasta' => 'required|integer|gt:desde',
            'vigente_desde' => 'required|date',
            'vigente_hasta' => 'required|date|after:vigente_desde',
        ];
    }

    public function attributes(): array
    {
        return ['numero_resolucion' => __('número de resolución'), 'vigente_desde' => __('vigente desde'), 'vigente_hasta' => __('vigente hasta')];
    }

    /** @return array<string, mixed> */
    public function validated($key = null, $default = null): mixed
    {
        $datos = parent::validated($key, $default);
        if (is_array($datos) && $key === null) {
            $datos['prefijo'] = (string) ($datos['prefijo'] ?? '');
        }

        return $datos;
    }
}
