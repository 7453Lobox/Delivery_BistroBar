<?php

namespace App\Http\Requests\Backups;

use App\Http\Requests\SolicitudFormulario;

/** Reiniciar datos (escribiendo RESET para confirmar). */
class ResetSistemaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'nivel' => 'required|in:transaccional,operativo,total',
            'confirmacion' => 'required|in:RESET',
        ];
    }
}
