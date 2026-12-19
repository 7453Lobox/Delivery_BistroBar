<?php

namespace App\Services;

use App\Exceptions\StockInsuficiente;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Modulos;
use Illuminate\Support\Facades\DB;

/**
 * Inventario (F4-02).
 *
 * - El stock nunca queda negativo: si no alcanza, se lanza StockInsuficiente
 *   (antes se ocultaba la sobreventa con max(0, …)).
 * - Todo cambio de stock deja un movimiento en el kárdex (movimientos_stock).
 * - Pedido: se valida al crear, se descuenta al confirmar (esa es la reserva)
 *   y se devuelve al cancelar lo que realmente se descontó.
 * - Los productos con controla_stock = false no se validan ni se descuentan.
 */
class StockService
{
    /**
     * Registra un movimiento y actualiza el stock del producto.
     *
     * entrada: suma | salida y merma: restan | ajuste: con su signo (+ o -).
     */
    public static function registrar(Producto $producto, string $tipo, int $cantidad, array $extra = []): MovimientoStock
    {
        return DB::transaction(function () use ($producto, $tipo, $cantidad, $extra) {
            $bloqueado = Producto::whereKey($producto->getKey())->lockForUpdate()->firstOrFail();
            $stockAnterior = (int) $bloqueado->stock;

            $delta = match ($tipo) {
                'entrada' => abs($cantidad),
                'salida', 'merma' => -abs($cantidad),
                'ajuste' => $cantidad,
                default => throw new \InvalidArgumentException("Tipo de movimiento desconocido: {$tipo}"),
            };

            $stockNuevo = $stockAnterior + $delta;
            if ($stockNuevo < 0) {
                throw StockInsuficiente::para([[
                    'nombre' => $bloqueado->nombre, 'pedido' => abs($delta), 'disponible' => $stockAnterior,
                ]]);
            }

            $bloqueado->update(['stock' => $stockNuevo]);
            $producto->setRawAttributes($bloqueado->getAttributes(), true);

            return MovimientoStock::create([
                'producto_id' => $bloqueado->id,
                'user_id' => auth()->id(),
                'pedido_id' => $extra['pedido_id'] ?? null,
                'tipo' => $tipo,
                'cantidad' => $delta,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'costo_unitario' => $extra['costo_unitario'] ?? null,
                'motivo' => $extra['motivo'] ?? null,
            ]);
        });
    }

    /**
     * Productos de la lista que no tienen stock suficiente (sin bloquear).
     * Se usa al crear el pedido para avisar antes de guardarlo.
     *
     * @param  array<int, int>  $cantidades  producto_id => cantidad total
     * @return array<int, array{nombre: string, pedido: int, disponible: int}>
     */
    public static function faltantes(array $cantidades, bool $bloquear = false): array
    {
        if (! Modulos::activo('inventario')) {
            return [];
        }

        $query = Producto::whereIn('id', array_keys($cantidades))->orderBy('id');
        if ($bloquear) {
            $query->lockForUpdate(); // orden fijo por id: evita bloqueos cruzados
        }

        $faltantes = [];
        foreach ($query->get() as $producto) {
            $pedido = $cantidades[$producto->id];
            if ($producto->controla_stock && $pedido > (int) $producto->stock) {
                $faltantes[] = ['nombre' => $producto->nombre, 'pedido' => $pedido, 'disponible' => (int) $producto->stock];
            }
        }

        return $faltantes;
    }

    /**
     * Descuenta el stock de un pedido al confirmarlo. Todo o nada: si un
     * producto no alcanza, no se descuenta ninguno y se lanza StockInsuficiente.
     */
    public static function descontarPedido(Pedido $pedido): void
    {
        // F2-09: sin el módulo de inventario no se controla stock (devolverPedido
        // sí devuelve lo que se haya descontado antes, según los movimientos).
        if (! Modulos::activo('inventario', $pedido->empresa)) {
            return;
        }

        DB::transaction(function () use ($pedido) {
            $cantidades = self::cantidadesDelPedido($pedido);
            if ($cantidades === []) {
                return;
            }

            if ($faltantes = self::faltantes($cantidades, bloquear: true)) {
                throw StockInsuficiente::para($faltantes);
            }

            foreach (Producto::whereIn('id', array_keys($cantidades))->orderBy('id')->get() as $producto) {
                self::registrar($producto, 'salida', $cantidades[$producto->id], [
                    'pedido_id' => $pedido->id,
                    'motivo' => "Venta pedido {$pedido->numero}",
                ]);
            }
        });
    }

    /**
     * Devuelve al inventario lo que el pedido tiene descontado según el kárdex
     * (salidas menos devoluciones anteriores). Si no se descontó nada, no hace nada.
     */
    public static function devolverPedido(Pedido $pedido, string $motivo = 'Cancelación'): void
    {
        DB::transaction(function () use ($pedido, $motivo) {
            $netos = MovimientoStock::where('pedido_id', $pedido->id)
                ->groupBy('producto_id')
                ->selectRaw('producto_id, SUM(cantidad) as neto')
                ->pluck('neto', 'producto_id');

            foreach ($netos as $productoId => $neto) {
                $neto = (int) $neto;
                if ($neto >= 0) {
                    continue; // nada pendiente de devolver
                }
                $producto = Producto::withTrashed()->find($productoId);
                if ($producto) {
                    self::registrar($producto, 'entrada', -$neto, [
                        'pedido_id' => $pedido->id,
                        'motivo' => "{$motivo} pedido {$pedido->numero}",
                    ]);
                }
            }
        });
    }

    /**
     * Cantidad total por producto de los items que controlan stock.
     *
     * @return array<int, int>
     */
    private static function cantidadesDelPedido(Pedido $pedido): array
    {
        $pedido->loadMissing('items.producto');

        $cantidades = [];
        foreach ($pedido->items as $item) {
            if ($item->producto && $item->producto->controla_stock) {
                $cantidades[$item->producto_id] = ($cantidades[$item->producto_id] ?? 0) + (int) $item->cantidad;
            }
        }

        return $cantidades;
    }
}
