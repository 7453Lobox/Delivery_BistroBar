<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;

/** F3-10: política de tratamiento de datos de la empresa (vacía = el borrador). */
class GuardarPoliticaDatosRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return ['politica_datos' => 'nullable|string|max:30000'];
    }
}
