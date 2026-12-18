<?php

namespace App\Http\Requests\Productos;

use App\Http\Requests\SolicitudFormulario;

/** Ajuste manual de inventario. */
class AjustarStockRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'tipo' => 'required|in:entrada,ajuste,merma',
            'cantidad' => 'required|integer|not_in:0|between:-9999999,9999999',
            'motivo' => 'required|string|max:200',
            'costo_unitario' => 'nullable|numeric|min:0|max:99999999',
        ];
    }
}
