<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;

/** F2-11: plan de una empresa (vacío = sin plan, solo módulos básicos). */
class CambiarPlanEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'plan_id' => ['nullable', 'integer', 'exists:planes,id'],
        ];
    }
}
