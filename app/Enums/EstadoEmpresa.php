<?php

namespace App\Enums;

/**
 * Estado de una empresa cliente de la plataforma (F2-01).
 *
 *  - activa: opera con normalidad.
 *  - prueba: periodo de prueba; opera igual que activa.
 *  - suspendida: el super-admin la bloqueó (falta de pago, abuso). Sus usuarios no entran.
 *  - cancelada: dio de baja el servicio. Los datos se conservan hasta su borrado.
 */
enum EstadoEmpresa: string
{
    case Activa = 'activa';
    case Prueba = 'prueba';
    case Suspendida = 'suspendida';
    case Cancelada = 'cancelada';

    public function texto(): string
    {
        return match ($this) {
            self::Activa => __('Activa'),
            self::Prueba => __('En prueba'),
            self::Suspendida => __('Suspendida'),
            self::Cancelada => __('Cancelada'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Activa => 'success',
            self::Prueba => 'info',
            self::Suspendida => 'warning',
            self::Cancelada => 'secondary',
        };
    }

    /** Puede usar el sistema (iniciar sesión, crear pedidos, usar la API). */
    public function permiteOperar(): bool
    {
        return in_array($this, [self::Activa, self::Prueba], true);
    }
}
