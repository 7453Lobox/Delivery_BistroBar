<?php

namespace App\Http\Resources;

use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pedido en la API (F1-18).
 *
 * Solo los campos que la app necesita, con el ULID como id. Antes se devolvía el
 * modelo completo con todas sus columnas internas y las de sus relaciones.
 * El detalle (ítems, pagos, repartidor) aparece cuando se cargan esas relaciones.
 *
 * @mixin Pedido
 */
class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'numero' => $this->numero,
            'estado' => $this->estado,
            'estado_texto' => $this->estado_texto,
            'tipo_pago' => $this->tipo_pago,
            'estado_pago' => $this->estado_pago,
            'subtotal' => $this->subtotal,
            'costo_delivery' => $this->costo_delivery,
            'descuento' => $this->descuento,
            'codigo_cupon' => $this->codigo_cupon,
            // F3-07: impuesto aplicado (incluido = ya estaba dentro de los precios)
            'impuesto' => $this->impuesto_nombre ? [
                'nombre' => $this->impuesto_nombre,
                'tasa' => $this->impuesto_tasa,
                'monto' => $this->impuesto,
                'incluido' => $this->precios_con_impuesto,
            ] : null,
            'total' => $this->total,
            'moneda' => $this->moneda, // F3-04: ISO 4217
            'direccion' => $this->direccion_entrega,
            'referencia' => $this->referencia_entrega,
            'distrito' => $this->distrito_entrega,
            'ciudad' => $this->ciudad_entrega, // F3-06
            'codigo_postal' => $this->codigo_postal_entrega,
            'notas' => $this->notas,
            'creado' => $this->created_at?->toIso8601String(),
            'fecha_entrega' => $this->fecha_entrega?->toIso8601String(),
            'cliente' => $this->whenLoaded('cliente', fn () => $this->cliente ? [
                'id' => $this->cliente->ulid,
                'nombre' => $this->cliente->nombre_completo,
                'telefono' => $this->cliente->telefono,
            ] : null),
            'repartidor' => $this->whenLoaded('repartidor', fn () => $this->repartidor ? [
                'id' => $this->repartidor->ulid,
                'nombre' => $this->repartidor->nombre_completo,
                'telefono' => $this->repartidor->telefono,
            ] : null),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'producto' => $i->nombre_producto,
                'precio_unitario' => $i->precio_unitario,
                'cantidad' => $i->cantidad,
                'subtotal' => $i->subtotal,
                'notas' => $i->notas,
            ])),
            'pagos' => $this->whenLoaded('pagos', fn () => $this->pagos->map(fn ($p) => [
                'metodo' => $p->metodo,
                'monto' => $p->monto,
                'estado' => $p->estado,
                'fecha' => $p->fecha_pago->toIso8601String(),
            ])),
        ];
    }
}
