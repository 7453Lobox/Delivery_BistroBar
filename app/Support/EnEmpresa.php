<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Reglas de validación limitadas a la empresa actual (F2-03).
 *
 * Las reglas exists/unique consultan la tabla directamente, sin el filtro de
 * Eloquent: sin esto se podría enviar el id de un cliente de otra empresa o
 * chocar con el código de producto de otro negocio.
 */
class EnEmpresa
{
    public static function existe(string $tabla, string $columna = 'id'): Exists
    {
        return Rule::exists($tabla, $columna)->where('empresa_id', EmpresaActual::id() ?? 0);
    }

    public static function unico(string $tabla, string $columna): Unique
    {
        return Rule::unique($tabla, $columna)->where('empresa_id', EmpresaActual::id() ?? 0);
    }
}
