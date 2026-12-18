<?php

namespace App\Http\Resources;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Categoría en la API (F1-18): el id público es el ULID.
 *
 * @mixin Categoria
 */
class CategoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'nombre' => $this->nombre,
            'icono' => $this->icono,
            'color' => $this->color,
        ];
    }
}
