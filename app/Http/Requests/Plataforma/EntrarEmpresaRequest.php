<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\SolicitudFormulario;

/** F2-13: motivo (opcional) por el que el super-admin entra a una empresa. */
class EntrarEmpresaRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
