<?php

namespace App\Enums;

use App\Models\User;

/**
 * Estados del pedido y sus transiciones válidas (F4-01).
 *
 * Reglas:
 *  - Nunca se retrocede. Para corregir un error se cancela y se crea otro pedido.
 *  - Hacia adelante se pueden saltar pasos (confirmado → listo), pero no se llega
 *    a "en camino" sin pasar por "confirmado", que es donde se descuenta el stock.
 *  - "entregado" solo pasa a "devuelto", y solo un administrador puede hacerlo.
 *  - "cancelado" y "devuelto" son finales.
 *  - Cancelar y devolver exigen un motivo.
 */
enum EstadoPedido: string
{
    case Pendiente = 'pendiente';
    case Confirmado = 'confirmado';
    case Preparando = 'preparando';
    case Listo = 'listo';
    case EnCamino = 'en_camino';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';
    case Devuelto = 'devuelto';

    /** Roles que pueden hacer las transiciones restringidas. */
    public const ROLES_ADMIN = ['super-admin', 'admin'];

    /** @return list<self> */
    public function transiciones(): array
    {
        return match ($this) {
            self::Pendiente => [self::Confirmado, self::Cancelado],
            self::Confirmado => [self::Preparando, self::Listo, self::EnCamino, self::Cancelado],
            self::Preparando => [self::Listo, self::EnCamino, self::Cancelado],
            self::Listo => [self::EnCamino, self::Cancelado],
            self::EnCamino => [self::Entregado, self::Devuelto],
            self::Entregado => [self::Devuelto],
            self::Cancelado, self::Devuelto => [],
        };
    }

    public function puedePasarA(self $nuevo): bool
    {
        return in_array($nuevo, $this->transiciones(), true);
    }

    /** La transición existe pero solo la puede hacer un administrador. */
    public static function soloAdmin(self $desde, self $hacia): bool
    {
        return $desde === self::Entregado && $hacia === self::Devuelto;
    }

    /** Transiciones que exigen motivo. */
    public function exigeMotivo(): bool
    {
        return in_array($this, [self::Cancelado, self::Devuelto], true);
    }

    public function esFinal(): bool
    {
        return $this->transiciones() === [];
    }

    /**
     * Estados a los que este usuario puede mover el pedido (para los menús).
     *
     * @return list<self>
     */
    public function siguientesPara(?User $user): array
    {
        $esAdmin = $user?->hasAnyRole(self::ROLES_ADMIN) ?? false;

        return array_values(array_filter(
            $this->transiciones(),
            fn (self $e) => $esAdmin || ! self::soloAdmin($this, $e)
        ));
    }

    public function texto(): string
    {
        return match ($this) {
            self::Pendiente => __('Pendiente'),
            self::Confirmado => __('Confirmado'),
            self::Preparando => __('En Preparación'),
            self::Listo => __('Listo para recoger'),
            self::EnCamino => __('En Camino'),
            self::Entregado => __('Entregado'),
            self::Cancelado => __('Cancelado'),
            self::Devuelto => __('Devuelto'),
        };
    }

    /** Texto del botón que lleva a este estado. */
    public function accion(): string
    {
        return match ($this) {
            self::Pendiente => __('Volver a pendiente'),
            self::Confirmado => __('Confirmar'),
            self::Preparando => __('En preparación'),
            self::Listo => __('Listo para enviar'),
            self::EnCamino => __('Enviar'),
            self::Entregado => __('Marcar entregado'),
            self::Cancelado => __('Cancelar pedido'),
            self::Devuelto => __('Marcar devuelto'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'warning',
            self::Confirmado => 'info',
            self::Preparando => 'primary',
            self::Listo => 'secondary',
            self::EnCamino => 'info',
            self::Entregado => 'success',
            self::Cancelado => 'danger',
            self::Devuelto => 'dark',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
