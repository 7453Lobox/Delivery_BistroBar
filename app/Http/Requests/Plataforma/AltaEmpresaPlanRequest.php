<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoEmpresa;
use App\Http\Requests\SolicitudFormulario;
use App\Support\Paises;
use Illuminate\Validation\Rule;

/** F2-14, paso 2: moneda, zona horaria, idioma, plan y estado inicial. */
class AltaEmpresaPlanRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'moneda' => ['required', Rule::in(Paises::monedas())],
            'zona_horaria' => ['required', 'timezone:all'],
            'idioma' => ['required', Rule::in(Paises::idiomas())],
            'plan_id' => ['required', 'integer', Rule::exists('planes', 'id')->where('activo', true)],
            'estado' => ['required', Rule::in([EstadoEmpresa::Prueba->value, EstadoEmpresa::Activa->value])],
        ];
    }

    public function attributes(): array
    {
        return ['plan_id' => __('plan')];
    }
}
