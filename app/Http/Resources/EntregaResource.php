<?php

namespace App\Http\Resources;

use App\Models\Entrega;
use App\Support\Direccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Entrega del repartidor en la API (F1-18): el id público es el ULID, que es el que
 * se usa en POST /api/repartidor/entregas/{id}/estado.
 *
 * @mixin Entrega
 */
class EntregaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pedido = $this->pedido;

        return [
            'id' => $this->ulid,
            'estado' => $this->estado,
            'asignada' => $this->fecha_asignacion->toIso8601String(),
            'pedido' => [
                'id' => $pedido->ulid,
                'numero' => $pedido->numero,
                'total' => $pedido->total,
                'moneda' => $pedido->moneda,
                'tipo_pago' => $pedido->tipo_pago,
                'direccion' => $pedido->direccion_entrega,
                'referencia' => $pedido->referencia_entrega,
                // F3-06: dirección completa en el orden del país (para el mapa del repartidor)
                'direccion_completa' => Direccion::paraMapa($pedido->direccion_entrega, $pedido->distrito_entrega, $pedido->ciudad_entrega, $pedido->codigo_postal_entrega),
                'cliente' => [
                    'nombre' => $pedido->cliente->nombre,
                    'telefono' => $pedido->cliente->telefono,
                ],
                'items' => $pedido->items->map(fn ($i) => [
                    'cantidad' => $i->cantidad,
                    'producto' => $i->nombre_producto,
                    'subtotal' => $i->subtotal,
                    'notas' => $i->notas,
                ]),
            ],
        ];
    }
}
