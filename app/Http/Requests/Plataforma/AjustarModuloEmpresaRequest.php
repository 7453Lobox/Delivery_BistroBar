<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use App\Support\Modulos;
use Illuminate\Validation\Rule;

/**
 * F2-12: activar aparte, bloquear o devolver al plan un módulo opcional de una
 * empresa. Bloquear exige motivo (queda en la bitácora de la empresa).
 */
class AjustarModuloEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'modulo' => ['required', Rule::in(Modulos::opcionales())],
            'accion' => ['required', Rule::in(['activar', 'bloquear', 'restablecer'])],
            'motivo' => [Rule::requiredIf(fn () => $this->input('accion') === 'bloquear'), 'nullable', 'string', 'max:255'],
        ];
    }
}
