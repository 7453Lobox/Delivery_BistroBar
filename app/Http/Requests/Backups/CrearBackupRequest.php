<?php

namespace App\Http\Requests\Backups;

use App\Http\Requests\SolicitudFormulario;

/** Crear una copia de seguridad. */
class CrearBackupRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return ['descripcion' => 'nullable|string|max:120'];
    }
}
