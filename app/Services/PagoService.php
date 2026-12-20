<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Exceptions\PagoInvalido;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Support\Dinero;
use Illuminate\Support\Facades\DB;

/**
 * F4-07: pagos del pedido en una transacción, con la fila del pedido bloqueada,
 * para que dos cobros a la vez no superen el total (sobrepago).
 * Los montos se comparan en centavos para evitar errores de redondeo.
 */
class PagoService
{
    /** Estados del pedido en los que ya no se cobra. */
    private const SIN_COBRO = [EstadoPedido::Cancelado, EstadoPedido::Devuelto];

    /** Lo que falta por pagar (nunca negativo). */
    public static function saldo(Pedido $pedido): float
    {
        $pagado = self::centavos((float) $pedido->pagos()->where('estado', 'completado')->sum('monto'));

        return max(0, self::centavos((float) $pedido->total) - $pagado) / 100;
    }

    /**
     * Registra un pago completado y actualiza el estado de pago del pedido.
     *
     * @param array{metodo: string, monto: mixed, recibido?: mixed, referencia?: ?string,
     *              comprobante_tipo?: ?string, comprobante_numero?: ?string, notas?: ?string} $datos
     *
     * @throws PagoInvalido
     */
    public function registrar(Pedido $pedido, array $datos, ?User $usuario = null): Pago
    {
        $usuario ??= auth()->user();

        return DB::transaction(function () use ($pedido, $datos, $usuario) {
            $pedido = Pedido::whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();

            $estado = EstadoPedido::tryFrom((string) $pedido->estado);
            if (in_array($estado, self::SIN_COBRO, true)) {
                throw new PagoInvalido(__('No se registran pagos de un pedido ":estado".', ['estado' => $estado->texto()]));
            }

            $monto = self::centavos((float) $datos['monto']);
            $saldo = self::centavos(self::saldo($pedido));

            if ($monto <= 0) {
                throw new PagoInvalido(__('El monto debe ser mayor que cero.'));
            }
            if ($saldo === 0) {
                throw new PagoInvalido(__('El pedido ya está pagado por completo.'));
            }
            if ($monto > $saldo) {
                $mensaje = __('El monto (:monto) supera lo que falta por pagar (:saldo).', ['monto' => self::texto($monto, $pedido), 'saldo' => self::texto($saldo, $pedido)]);
                if ($datos['metodo'] === 'efectivo') {
                    $mensaje .= ' '.__('Si el cliente pagó con más, registra :saldo y escribe lo recibido: el vuelto se calcula solo.', ['saldo' => self::texto($saldo, $pedido)]);
                }
                throw new PagoInvalido($mensaje);
            }

            // El vuelto lo calcula el servidor a partir de lo recibido (solo efectivo).
            $vuelto = 0;
            if ($datos['metodo'] === 'efectivo' && is_numeric($datos['recibido'] ?? null)) {
                $recibido = self::centavos((float) $datos['recibido']);
                if ($recibido < $monto) {
                    throw new PagoInvalido(__('Lo recibido (:recibido) es menos que el monto del pago (:monto).', ['recibido' => self::texto($recibido, $pedido), 'monto' => self::texto($monto, $pedido)]));
                }
                $vuelto = $recibido - $monto;
            }

            $pago = Pago::create([
                'pedido_id' => $pedido->id,
                'registrado_por' => $usuario?->id,
                'metodo' => $datos['metodo'],
                'monto' => $monto / 100,
                'vuelto' => $vuelto / 100,
                'referencia' => $datos['referencia'] ?? null,
                'comprobante_tipo' => $datos['comprobante_tipo'] ?? null,
                'comprobante_numero' => $datos['comprobante_numero'] ?? null,
                'notas' => $datos['notas'] ?? null,
                'estado' => 'completado',
                'fecha_pago' => now(),
            ]);

            $this->actualizarEstadoPago($pedido);

            return $pago;
        });
    }

    /** pendiente / parcial / pagado según lo cobrado. */
    public function actualizarEstadoPago(Pedido $pedido): void
    {
        $saldo = self::centavos(self::saldo($pedido));
        $pagado = self::centavos((float) $pedido->pagos()->where('estado', 'completado')->sum('monto'));

        $estado = match (true) {
            $saldo === 0 && $pagado > 0 => 'pagado',
            $pagado > 0 => 'parcial',
            default => 'pendiente',
        };

        if ($pedido->estado_pago !== $estado) {
            $pedido->update(['estado_pago' => $estado]);
        }
    }

    private static function centavos(float $monto): int
    {
        return (int) round($monto * 100);
    }

    /** F3-04: con la moneda del pedido ("$ 25.000", "S/ 25.00"). */
    private static function texto(int $centavos, Pedido $pedido): string
    {
        return Dinero::formato($centavos / 100, $pedido->moneda);
    }
}
