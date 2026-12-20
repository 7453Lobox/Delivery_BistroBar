<?php

namespace App\Support;

/**
 * F3-01: texto visible de los valores que se guardan como código en la base
 * (método de pago, estado del pago, vehículo, tipo de cliente, unidad...).
 * Las vistas los mostraban con ucfirst(): "en_camino" → "En_camino".
 *
 * Valores::texto('en_camino') → __('En camino'). El valor guardado no cambia.
 */
final class Valores
{
    public const TEXTOS = [
        // Métodos y tipos de pago
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        // Los de cada país (Nequi, Bre-B, SPEI...) salen de MetodosPago (F3-08)
        'yape' => 'Yape',
        'plin' => 'Plin',
        'otro' => 'Otro',
        // Estado del pago del pedido / de un pago
        'pendiente' => 'Pendiente',
        'pagado' => 'Pagado',
        'parcial' => 'Parcial',
        'completado' => 'Completado',
        'rechazado' => 'Rechazado',
        'reembolsado' => 'Reembolsado',
        // Comprobante
        'boleta' => 'Boleta',
        'factura' => 'Factura',
        'ninguno' => 'Ninguno',
        // Repartidor
        'moto' => 'Moto',
        'bicicleta' => 'Bicicleta',
        'auto' => 'Auto',
        'pie' => 'A pie',
        'disponible' => 'Disponible',
        'ocupado' => 'Ocupado',
        'inactivo' => 'Inactivo',
        'descanso' => 'Descanso',
        // Entrega
        'asignado' => 'Asignado',
        'recogido' => 'Recogido',
        'en_camino' => 'En camino',
        'entregado' => 'Entregado',
        'fallido' => 'Fallido',
        'devuelto' => 'Devuelto',
        // Tipo de cliente
        'regular' => 'Regular',
        'frecuente' => 'Frecuente',
        'vip' => 'VIP',
        // Unidades del producto
        'unidad' => 'Unidad',
        'porción' => 'Porción',
        'litro' => 'Litro',
        'kg' => 'Kg',
        'docena' => 'Docena',
        // Cupón
        'porcentaje' => 'Porcentaje',
        'monto' => 'Monto fijo',
    ];

    public static function texto(?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        if (! isset(self::TEXTOS[$valor]) && isset(MetodosPago::LISTA[$valor])) {
            return MetodosPago::nombre($valor); // F3-08: Bre-B, Nequi, SPEI...
        }

        return __(self::TEXTOS[$valor] ?? ucfirst(str_replace('_', ' ', $valor)));
    }
}
