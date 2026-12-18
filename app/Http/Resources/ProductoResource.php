<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Producto en la API (F1-18): el id público es el ULID.
 *
 * @mixin Producto
 */
class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'precio' => $this->precio,
            'precio_delivery' => $this->precio_delivery ?? $this->precio,
            'unidad' => $this->unidad,
            'imagen' => $this->imagen ? asset('storage/'.$this->imagen) : null,
            'stock' => $this->stock,
            'categoria' => $this->whenLoaded('categoria', fn () => $this->categoria ? [
                'id' => $this->categoria->ulid,
                'nombre' => $this->categoria->nombre,
            ] : null),
        ];
    }
}
