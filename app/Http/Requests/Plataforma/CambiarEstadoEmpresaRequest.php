<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoEmpresa;
use App\Http\Requests\SolicitudFormulario;
use Illuminate\Validation\Rule;

/** F2-11: suspender, cancelar o reactivar una empresa. Suspender o cancelar exige motivo. */
class CambiarEstadoEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoEmpresa::class)],
            'motivo' => [
                Rule::requiredIf(fn () => in_array($this->input('estado'), [EstadoEmpresa::Suspendida->value, EstadoEmpresa::Cancelada->value], true)),
                'nullable', 'string', 'max:255',
            ],
        ];
    }

    public function attributes(): array
    {
        return ['motivo' => __('motivo')];
    }
}
