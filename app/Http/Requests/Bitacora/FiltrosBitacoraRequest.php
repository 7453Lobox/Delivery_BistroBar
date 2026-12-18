<?php

namespace App\Http\Requests\Bitacora;

use App\Http\Requests\SolicitudFormulario;

/** Filtros de la bitácora (pantalla y exportación). */
class FiltrosBitacoraRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'usuario' => 'nullable|integer',
            'modulo' => 'nullable|string|max:50',
            'evento' => 'nullable|string|max:50',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'buscar' => 'nullable|string|max:100',
            'lote' => 'nullable|string|max:64',
            'alertas' => 'nullable|boolean',
            'formato' => 'nullable|in:xlsx,pdf,txt,csv',
        ];
    }
}
