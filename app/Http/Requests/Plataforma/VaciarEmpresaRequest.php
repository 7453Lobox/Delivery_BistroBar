<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use App\Models\Empresa;
use Illuminate\Validation\Rule;

/** Borrar los datos del negocio de una empresa: hay que escribir su subdominio para confirmar. */
class VaciarEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        $empresa = $this->route('empresa');

        return [
            'confirmacion' => ['required', 'string', Rule::in([$empresa instanceof Empresa ? $empresa->subdominio : ''])],
        ];
    }

    public function messages(): array
    {
        return ['confirmacion.in' => __('Escribe el subdominio de la empresa exactamente para confirmar.')];
    }

    public function attributes(): array
    {
        return ['confirmacion' => __('confirmación')];
    }
}
