<?php

namespace App\Services;

use App\Exceptions\CuponInvalido;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Support\Modulos;

/**
 * F4-04: el cupón se valida y se cuenta en el servidor, dentro de la misma
 * transacción que crea el pedido. La fila del cupón se bloquea, así dos pedidos
 * simultáneos no pueden pasar el límite de usos.
 */
class CuponService
{
    /**
     * Valida el código, calcula el descuento y suma un uso.
     * Debe llamarse dentro de una transacción (la que crea el pedido).
     *
     * @return array{0: Cupon, 1: float} el cupón y el descuento
     *
     * @throws CuponInvalido
     */
    public function aplicar(string $codigo, float $subtotal, ?Cliente $cliente = null): array
    {
        // F2-09: sin el módulo de cupones no se aplica ninguno
        if (! Modulos::activo('cupones')) {
            throw new CuponInvalido(__('El plan de tu empresa no incluye cupones.'));
        }

        $cupon = Cupon::where('codigo', self::normalizar($codigo))->lockForUpdate()->first()
            ?? throw new CuponInvalido(__('El cupón ":codigo" no existe.', ['codigo' => self::normalizar($codigo)]));

        $descuento = $cupon->calcularDescuento($subtotal, $cliente);
        $cupon->increment('usos_actuales');

        return [$cupon, $descuento];
    }

    /**
     * Solo calcula (para la vista previa del formulario); no cuenta el uso.
     *
     * @throws CuponInvalido
     */
    public function previsualizar(string $codigo, float $subtotal, ?Cliente $cliente = null): array
    {
        $cupon = Cupon::where('codigo', self::normalizar($codigo))->first()
            ?? throw new CuponInvalido(__('El cupón ":codigo" no existe.', ['codigo' => self::normalizar($codigo)]));

        return [$cupon, $cupon->calcularDescuento($subtotal, $cliente)];
    }

    /** Al cancelar el pedido el uso vuelve a quedar libre. */
    public function liberar(Pedido $pedido): void
    {
        if (! $pedido->cupon_id) {
            return;
        }

        Cupon::whereKey($pedido->cupon_id)->where('usos_actuales', '>', 0)->decrement('usos_actuales');
    }

    public static function normalizar(string $codigo): string
    {
        return mb_strtoupper(trim($codigo));
    }
}
