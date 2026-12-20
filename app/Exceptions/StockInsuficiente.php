<?php

namespace App\Exceptions;

use DomainException;

/**
 * No hay stock para la operación (F4-02). El stock nunca queda negativo:
 * en vez de ocultar la sobreventa, la operación se rechaza con este mensaje,
 * que está en español y se muestra tal cual (ver bootstrap/app.php).
 */
class StockInsuficiente extends DomainException
{
    /**
     * @param  array<int, array{nombre: string, pedido: int, disponible: int}>  $faltantes
     */
    public static function para(array $faltantes): self
    {
        $detalle = collect($faltantes)
            ->map(fn ($f) => __(':producto (se piden :pedido, hay :disponible)', ['producto' => $f['nombre'], 'pedido' => $f['pedido'], 'disponible' => $f['disponible']]))
            ->implode('; ');

        return new self(__('No hay stock suficiente: :detalle.', ['detalle' => $detalle]));
    }
}
