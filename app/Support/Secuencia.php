<?php

namespace App\Support;

use App\Exceptions\SinEmpresa;
use Illuminate\Support\Facades\DB;

/**
 * Números consecutivos por empresa (F2-05).
 *
 * siguiente() bloquea la fila de la secuencia (SELECT ... FOR UPDATE) hasta
 * que termina la transacción que lo llama: dos pedidos creados al mismo
 * tiempo esperan su turno y nunca reciben el mismo número. Si la transacción
 * se deshace (el pedido falla), el número también se devuelve: no quedan huecos.
 *
 * Llamarlo siempre dentro de la transacción que guarda el documento.
 */
class Secuencia
{
    public static function siguiente(string $clave, ?int $empresa = null): int
    {
        $empresa ??= EmpresaActual::id() ?? throw SinEmpresa::alCrear("la secuencia {$clave}");

        return DB::transaction(function () use ($empresa, $clave) {
            $fila = fn () => DB::table('secuencias')->where('empresa_id', $empresa)->where('clave', $clave);

            // Primero el bloqueo exclusivo. Insertar antes (INSERT IGNORE) deja un candado
            // compartido que choca con el FOR UPDATE de otra petición (deadlock).
            $ultimo = $fila()->lockForUpdate()->value('ultimo');

            if ($ultimo === null) {
                // Solo la primera vez (la de pedidos se crea con la empresa: ver Empresa::booted).
                DB::table('secuencias')->insertOrIgnore([
                    'empresa_id' => $empresa, 'clave' => $clave, 'ultimo' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $ultimo = $fila()->lockForUpdate()->value('ultimo');
            }

            $nuevo = (int) $ultimo + 1;
            $fila()->update(['ultimo' => $nuevo, 'updated_at' => now()]);

            return $nuevo;
        });
    }

    /** Crea la secuencia si no existe (al dar de alta una empresa). */
    public static function crear(string $clave, int $empresa, int $desde = 0): void
    {
        DB::table('secuencias')->insertOrIgnore([
            'empresa_id' => $empresa, 'clave' => $clave, 'ultimo' => $desde,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Último número dado, sin consumir uno (para mostrar o revisar). */
    public static function actual(string $clave, ?int $empresa = null): int
    {
        $empresa ??= EmpresaActual::id();

        return (int) DB::table('secuencias')->where('empresa_id', $empresa)->where('clave', $clave)->value('ultimo');
    }
}
