<?php

namespace App\Policies;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\User;

/**
 * Reglas por pedido (F1-09).
 * Los permisos generales vienen de spatie/laravel-permission; aquí se suma el
 * estado del pedido: uno cerrado solo lo modifica un administrador.
 */
class PedidoPolicy
{
    public const ESTADOS_CERRADOS = ['entregado', 'cancelado', 'devuelto'];

    public function update(User $user, Pedido $pedido): bool
    {
        if (! $user->can('editar pedidos')) {
            return false;
        }

        return ! in_array($pedido->estado, self::ESTADOS_CERRADOS, true)
            || $user->hasAnyRole(['super-admin', 'admin']);
    }

    /** Cancelar: solo si la máquina de estados lo permite (F4-01). */
    public function delete(User $user, Pedido $pedido): bool
    {
        return $user->can('cancelar pedidos')
            && ($pedido->estado_enum?->puedePasarA(EstadoPedido::Cancelado) ?? false);
    }
}
