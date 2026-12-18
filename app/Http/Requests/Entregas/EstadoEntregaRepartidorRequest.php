<?php

namespace App\Http\Requests\Entregas;

use App\Http\Requests\SolicitudFormulario;
use App\Services\EntregaService;
use Illuminate\Validation\Rule;

/** El repartidor cambia el estado de su entrega (panel web y API). */
class EstadoEntregaRepartidorRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(EntregaService::PARA_REPARTIDOR)],
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'observaciones' => 'nullable|string|max:300',
        ];
    }
}
