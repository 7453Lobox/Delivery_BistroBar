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
 * Único punto para las entregas del pedido: asignar/reasignar repartidor (F4-03)
 * y cambiar su estado (F4-06). Panel de entregas, ficha del pedido, panel del
 * repartidor y API usan los mismos métodos, así las reglas son iguales en todos.
 */
class EntregaService
{
    /** Estados de entrega que todavía no han terminado. */
    public const ABIERTAS = ['asignado', 'recogido', 'en_camino'];

    /** Transiciones válidas de la entrega (nunca retrocede). */
    public const TRANSICIONES = [
        'asignado' => ['recogido', 'en_camino', 'entregado', 'fallido'],
        'recogido' => ['en_camino', 'entregado', 'fallido'],
        'en_camino' => ['entregado', 'fallido', 'devuelto'],
        'entregado' => [],
        'fallido' => [],
        'devuelto' => [],
    ];

    /** Lo que el repartidor puede marcar desde su panel o la app. */
    public const PARA_REPARTIDOR = ['recogido', 'en_camino', 'entregado', 'fallido'];

    public const TEXTOS = [
        'asignado' => 'Asignado',
        'recogido' => 'Recogido',
        'en_camino' => 'En camino',
        'entregado' => 'Entregado',
        'fallido' => 'Fallido',
        'devuelto' => 'Devuelto',
    ];

    public static function texto(string $estado): string
    {
        return isset(self::TEXTOS[$estado]) ? __(self::TEXTOS[$estado]) : ucfirst($estado);
    }

    /**
     * Estados a los que puede pasar la entrega. "devuelto" no se ofrece en las
     * listas rápidas: pide motivo y se marca desde el pedido (botón Devuelto).
     */
    public static function siguientes(Entrega $entrega, bool $soloRepartidor = false): array
    {
        $siguientes = self::TRANSICIONES[$entrega->estado] ?? [];

        return array_values(array_filter($siguientes, fn ($e) => $soloRepartidor
            ? in_array($e, self::PARA_REPARTIDOR, true)
            : $e !== 'devuelto'));
    }

    /**
     * Cambia el estado de una entrega y refleja el cambio en el pedido y el repartidor.
     *
     * @param  array{observaciones?: ?string, lat?: mixed, lng?: mixed}  $datos
     *
     * @throws TransicionInvalida si el cambio no es válido (no se guarda nada)
     */
    public function actualizarEstado(
        Entrega $entrega,
        string $nuevo,
        array $datos = [],
        ?User $usuario = null,
        string $origen = PedidoEstadoService::ORIGEN_WEB,
    ): Entrega {
        $usuario ??= auth()->user();
        $observaciones = trim((string) ($datos['observaciones'] ?? '')) ?: null;

        return DB::transaction(function () use ($entrega, $nuevo, $datos, $usuario, $origen, $observaciones) {
            // Estado real, con la fila bloqueada: dos toques seguidos no cuentan doble.
            $entrega = Entrega::whereKey($entrega->getKey())->lockForUpdate()->firstOrFail();
            $actual = $entrega->estado;

            if (! array_key_exists($nuevo, self::TRANSICIONES)) {
                throw new TransicionInvalida(__('El estado de entrega ":estado" no existe.', ['estado' => $nuevo]));
            }
            if ($origen !== PedidoEstadoService::ORIGEN_WEB && ! in_array($nuevo, self::PARA_REPARTIDOR, true)) {
                throw new TransicionInvalida(__('El repartidor no puede marcar la entrega como ":estado".', ['estado' => self::texto($nuevo)]));
            }
            if ($actual === $nuevo) {
                throw new TransicionInvalida(__('La entrega ya está ":estado".', ['estado' => self::texto($actual)]));
            }
            if (! in_array($nuevo, self::TRANSICIONES[$actual] ?? [], true)) {
                $mensaje = __('Una entrega ":actual" no puede pasar a ":nuevo".', ['actual' => self::texto($actual), 'nuevo' => self::texto($nuevo)]);
                if (! in_array($actual, self::ABIERTAS, true)) {
                    $mensaje .= ' '.__('Ya terminó.');
                }
                throw new TransicionInvalida($mensaje);
            }
            if ($nuevo === 'devuelto' && $observaciones === null) {
                throw new TransicionInvalida(__('Indica el motivo de la devolución.'));
            }

            $cambios = ['estado' => $nuevo];
            if ($observaciones !== null) {
                $cambios['observaciones'] = self::sumarNota($entrega->observaciones, $observaciones);
            }
            if (in_array($nuevo, ['recogido', 'en_camino'], true) && ! $entrega->fecha_recogida) {
                $cambios['fecha_recogida'] = now();
            }
            if ($nuevo === 'entregado') {
                $cambios += self::datosDeEntregado($entrega);
                if (is_numeric($datos['lat'] ?? null) && is_numeric($datos['lng'] ?? null)) {
                    $cambios['lat_entrega'] = $datos['lat'];
                    $cambios['lng_entrega'] = $datos['lng'];
                }
            }
            $entrega->forceFill($cambios)->save();

            if ($nuevo === 'entregado') {
                $entrega->repartidor?->increment('total_entregas');
            }

            // El pedido cambia por su máquina de estados (F4-01). Si la transición
            // no es válida, se deshace también el cambio de la entrega.
            if ($pedido = $entrega->pedido) {
                if ($nuevo === 'devuelto') {
                    if ($pedido->estado !== EstadoPedido::Devuelto->value) {
                        app(PedidoEstadoService::class)->cambiar($pedido, EstadoPedido::Devuelto, $observaciones, $usuario, $origen);
                    }
                } else {
                    // fallido: el pedido sigue igual; se reasigna o se marca devuelto desde el pedido.
                    app(PedidoEstadoService::class)->sincronizarDesdeEntrega($pedido, $nuevo, $usuario, $origen);
                }
            }

            if (! in_array($nuevo, self::ABIERTAS, true) && $entrega->repartidor) {
                $this->liberarSiNoTieneOtras($entrega->repartidor->fresh());
            }

            return $entrega;
        });
    }

    /**
     * Cierra las entregas abiertas cuando el pedido termina desde la ficha
     * (entregado, cancelado o devuelto). Lo llama PedidoEstadoService.
     */
    public function cerrarAbiertas(Pedido $pedido, string $estado, ?string $nota = null): void
    {
        $abiertas = $pedido->entregas()->whereIn('estado', self::ABIERTAS)->with('repartidor')->lockForUpdate()->get();

        foreach ($abiertas as $entrega) {
            $cambios = ['estado' => $estado];
            if ($nota) {
                $cambios['observaciones'] = self::sumarNota($entrega->observaciones, $nota);
            }
            if ($estado === 'entregado') {
                $cambios += self::datosDeEntregado($entrega);
            }
            $entrega->forceFill($cambios)->save();

            if ($estado === 'entregado') {
                $entrega->repartidor?->increment('total_entregas');
            }
            if ($entrega->repartidor) {
                $this->liberarSiNoTieneOtras($entrega->repartidor->fresh());
            }
        }
    }

    private static function datosDeEntregado(Entrega $entrega): array
    {
        return [
            'fecha_entrega_real' => now(),
            'tiempo_minutos' => $entrega->fecha_asignacion
                ? (int) round($entrega->fecha_asignacion->diffInMinutes(now(), true))
                : null,
        ];
    }

    private static function sumarNota(?string $anterior, string $nota): string
    {
        return trim(($anterior ? $anterior.' | ' : '').$nota);
    }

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
                    EstadoPedido::Pendiente => __('Confirma el pedido antes de asignar repartidor.'),
                    default => __('No se puede asignar repartidor a un pedido ":estado".', ['estado' => $estado->texto()]),
                });
            }

            if (! $repartidor->activo || $repartidor->estado === 'inactivo') {
                throw new TransicionInvalida(__(':repartidor no está activo.', ['repartidor' => $repartidor->nombre_completo]));
            }

            $anteriores = $pedido->entregas()->whereIn('estado', self::ABIERTAS)->with('repartidor')->get();
            if ($anteriores->contains('repartidor_id', $repartidor->id)) {
                throw new TransicionInvalida(__('El pedido ya está asignado a :repartidor.', ['repartidor' => $repartidor->nombre_completo]));
            }

            // Reasignación: cerrar las entregas anteriores
            foreach ($anteriores as $anterior) {
                $anterior->update([
                    'estado' => 'fallido',
                    'observaciones' => self::sumarNota($anterior->observaciones, "Reasignado a {$repartidor->nombre_completo}"),
                ]);
                if ($anterior->repartidor) {
                    $this->liberarSiNoTieneOtras($anterior->repartidor);
                }
            }

            $entrega = Entrega::create([
                'pedido_id' => $pedido->id,
                'repartidor_id' => $repartidor->id,
                'asignado_por' => $usuario?->id,
                'estado' => 'asignado',
                'fecha_asignacion' => now(),
                // F4-05: sin hora indicada, se usa el tiempo estimado de la zona del pedido.
                'fecha_entrega_estimada' => $estimada ?? now()->addMinutes($pedido->zona?->tiempo_estimado_min ?: 45),
                'observaciones' => $observaciones,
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
