<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Tamaño de página con tope (F1-18).
 *
 * El cliente puede pedir ?por_pagina=N, pero nunca más de MAXIMO: así nadie descarga
 * toda una tabla en una sola petición. Un valor inválido usa el tamaño por defecto.
 */
class Paginacion
{
    public const POR_DEFECTO = 20;

    public const MAXIMO = 100;

    public static function porPagina(Request $request, int $defecto = self::POR_DEFECTO): int
    {
        $valor = filter_var($request->query('por_pagina'), FILTER_VALIDATE_INT);

        if ($valor === false) {
            return min($defecto, self::MAXIMO);
        }

        return max(1, min(self::MAXIMO, $valor));
    }
}
