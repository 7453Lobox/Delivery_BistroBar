<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;
use App\Support\Paises;
use Illuminate\Validation\Rule;

/** F2-11: datos de una empresa que corrige el super-admin (el subdominio no se cambia aquí). */
class ActualizarEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'pais' => ['required', Rule::in(Paises::codigos())],
            'moneda' => ['required', Rule::in(Paises::monedas())],
            'zona_horaria' => ['required', 'timezone:all'],
            'idioma' => ['required', Rule::in(Paises::idiomas())],
        ];
    }
}
