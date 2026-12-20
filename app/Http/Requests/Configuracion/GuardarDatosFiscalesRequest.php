<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;

/** F3-09: datos fiscales de la empresa. */
class GuardarDatosFiscalesRequest extends SolicitudFormulario
{
    protected function prepareForValidation(): void
    {
        $this->merge(['nit' => preg_replace('/\D/', '', (string) $this->input('nit'))]);
    }

    public function rules(): array
    {
        return [
            'nit' => 'required|digits_between:5,15',
            'nit_dv' => 'nullable|digits:1',
            'razon_social' => 'required|string|max:150',
            'regimen_fiscal' => ['required', Rule::in(array_keys(config('facturacion.regimenes')))],
        ];
    }

    public function attributes(): array
    {
        return ['nit' => 'NIT', 'nit_dv' => __('dígito de verificación'), 'razon_social' => __('razón social'), 'regimen_fiscal' => __('régimen')];
    }
}
