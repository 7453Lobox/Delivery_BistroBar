<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;
use App\Support\Paises;
use Illuminate\Validation\Rule;

/** País y región de la empresa (desde su Configuración). */
class ActualizarRegionRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'pais' => ['required', Rule::in(Paises::codigos())],
            'moneda' => ['required', Rule::in(Paises::monedas())],
            'zona_horaria' => ['required', 'timezone:all'],
            'idioma' => ['required', Rule::in(Paises::idiomas())],
        ];
    }
}
