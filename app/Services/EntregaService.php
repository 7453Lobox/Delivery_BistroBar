<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Exceptions\TransicionInvalida;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Entregas del pedido (F4-03). Por ahora: asignar y reasignar repartidor.
 * F4-06 moverá aquí también la actualización de entregas (admin, panel y API).
 */
class EntregaService
{
    /** Estados de entrega que todavía no han terminado. */
    public const ABIERTAS = ['asignado', 'recogido', 'en_camino'];

    /** Estados del pedido en los que se puede asignar repartidor. */
    public const PEDIDO_ASIGNABLE = [
        EstadoPedido::Confirmado, EstadoPedido::Preparando, EstadoPedido::Listo, EstadoPedido::EnCamino,
    ];

    /**
     * Asigna (o reasigna) un repartidor al pedido.
     *
     * - Solo pedidos confirmados en adelante: confirmar es lo que descuenta el
     *   stock, así que asignar ya no se lo salta.
     * - El pedido NO pasa a "en camino" al asignar: lo hace cuando el repartidor
     *   lo recoge o sale (o alguien pulsa "Enviar").
     * - Al reasignar, la entrega anterior se cierra como fallida y su repartidor
     *   queda libre si no tiene otras entregas abiertas.
     */
    public function asignar(
        Pedido $pedido,
        Repartidor $repartidor,
        ?CarbonInterface $estimada = null,
        ?string $observaciones = null,
        ?User $usuario = null,
    ): Entrega {
        $usuario ??= auth()->user();

        return DB::transaction(function () use ($pedido, $repartidor, $estimada, $observaciones, $usuario) {
            $pedido = Pedido::whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $estado = EstadoPedido::from($pedido->estado);

            if (! in_array($estado, self::PEDIDO_ASIGNABLE, true)) {
                throw new TransicionInvalida(match ($estado) {
                    EstadoPedido::Pendiente => 'Confirma el pedido antes de asignar repartidor.',
                    default                 => "No se puede asignar repartidor a un pedido \"{$estado->texto()}\".",
                });
            }

            if (! $repartidor->activo || $repartidor->estado === 'inactivo') {
                throw new TransicionInvalida("{$repartidor->nombre_completo} no está activo.");
            }

            $anteriores = $pedido->entregas()->whereIn('estado', self::ABIERTAS)->with('repartidor')->get();
            if ($anteriores->contains('repartidor_id', $repartidor->id)) {
                throw new TransicionInvalida("El pedido ya está asignado a {$repartidor->nombre_completo}.");
            }

            // Reasignación: cerrar las entregas anteriores
            foreach ($anteriores as $anterior) {
                $anterior->update([
                    'estado'        => 'fallido',
                    'observaciones' => trim(($anterior->observaciones ? $anterior->observaciones . ' | ' : '')
                        . "Reasignado a {$repartidor->nombre_completo}"),
                ]);
                if ($anterior->repartidor) {
                    $this->liberarSiNoTieneOtras($anterior->repartidor);
                }
            }

            $entrega = Entrega::create([
                'pedido_id'              => $pedido->id,
                'repartidor_id'          => $repartidor->id,
                'asignado_por'           => $usuario?->id,
                'estado'                 => 'asignado',
                'fecha_asignacion'       => now(),
                // F4-05: sin hora indicada, se usa el tiempo estimado de la zona del pedido.
                'fecha_entrega_estimada' => $estimada ?? now()->addMinutes($pedido->zona?->tiempo_estimado_min ?: 45),
                'observaciones'          => $observaciones,
            ]);

            $pedido->update(['repartidor_id' => $repartidor->id]);
            $repartidor->update(['estado' => 'ocupado']);

            return $entrega;
        });
    }

    /** Deja al repartidor disponible si ya no tiene entregas abiertas. */
    public function liberarSiNoTieneOtras(Repartidor $repartidor): void
    {
        $abiertas = Entrega::where('repartidor_id', $repartidor->id)->whereIn('estado', self::ABIERTAS)->exists();

        if (! $abiertas && $repartidor->estado === 'ocupado') {
            $repartidor->update(['estado' => 'disponible']);
        }
    }
}
