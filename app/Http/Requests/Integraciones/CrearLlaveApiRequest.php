<?php

namespace App\Http\Requests\Integraciones;

use App\Http\Controllers\IntegracionController;
use App\Http\Requests\SolicitudFormulario;
use App\Support\AbilitiesApi;
use Illuminate\Validation\Rule;

/** Nueva llave de API para una integración (F1-13). */
class CrearLlaveApiRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(AbilitiesApi::INTEGRACION)],
            'dias' => ['required', 'integer', Rule::in(IntegracionController::DIAS)],
        ];
    }

    public function messages(): array
    {
        return ['abilities.required' => __('Elige al menos un permiso para la llave.')];
    }
}
