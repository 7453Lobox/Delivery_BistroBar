<?php

namespace App\Http\Requests\Repartidores;

use App\Http\Requests\SolicitudFormulario;

/** Cambiar la disponibilidad de un repartidor. */
class CambiarEstadoRepartidorRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return ['estado' => 'required|in:disponible,ocupado,inactivo,descanso'];
    }
}
