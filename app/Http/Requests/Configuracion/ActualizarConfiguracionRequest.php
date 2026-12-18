<?php

namespace App\Http\Requests\Configuracion;

use App\Http\Requests\SolicitudFormulario;
use App\Models\Configuracion;

/** Guardar la configuración: solo claves que ya existen (F1-15). */
class ActualizarConfiguracionRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return Configuracion::pluck('clave')
            ->mapWithKeys(fn ($clave) => [$clave => 'nullable|string|max:1000'])
            ->all();
    }
}
