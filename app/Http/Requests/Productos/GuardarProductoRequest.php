<?php

namespace App\Http\Requests\Productos;

use App\Http\Requests\SolicitudFormulario;
use App\Support\EnEmpresa;

/** Crear o editar un producto. */
class GuardarProductoRequest extends SolicitudFormulario
{
    public function rules(): array
    {
        return [
            'categoria_id' => ['required', EnEmpresa::existe('categorias')],
            'codigo' => ['required', 'string', 'max:30', EnEmpresa::unico('productos', 'codigo')->ignore($this->route('producto'))],
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string|max:2000',
            'precio' => 'required|numeric|min:0|max:99999999',
            'precio_delivery' => 'nullable|numeric|min:0|max:99999999',
            // F3-07: vacío = la tasa de la empresa; 0 = exento
            'impuesto_tasa' => 'nullable|numeric|min:0|max:100',
            'unidad' => 'required|string|max:30',
            'stock' => 'required|integer|min:0|max:9999999',
            'stock_original' => 'nullable|integer',
            'disponible' => 'boolean',
            'controla_stock' => 'boolean',
            'activo' => 'sometimes|boolean',
            // Solo fotos comunes (sin SVG, que puede llevar código).
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }
}
