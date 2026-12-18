<?php

namespace App\Support;

/**
 * Índice de búsqueda ciego para datos cifrados (F1-20).
 *
 * El teléfono del cliente se guarda cifrado, así que no se puede buscar con LIKE.
 * Junto a él se guarda un HMAC-SHA256 de sus últimos 9 dígitos: buscar un teléfono es
 * calcular el mismo HMAC y comparar. Sin la llave (derivada de APP_KEY) el índice no
 * permite recuperar el número.
 *
 * Se usan los últimos 9 dígitos para que el cliente aparezca aunque se escriba con o
 * sin prefijo de país, con espacios o guiones (+57 300 123 4567 = 3001234567). 9 cubre
 * los móviles de CO/MX (10) y PE/ES (9) sin choques; con 7 dos números distintos
 * coincidían a menudo. Los números de 7 u 8 dígitos (fijos) se indexan completos.
 * Contra: ya no se puede buscar por un fragmento del número.
 */
class IndiceBusqueda
{
    /** Dígitos finales que se indexan. */
    public const DIGITOS = 9;

    /** Un número más corto no se indexa (no es un teléfono). */
    public const MINIMO = 7;

    public static function telefono(mixed $telefono): ?string
    {
        if (! is_string($telefono) && ! is_int($telefono)) {
            return null;
        }

        $digitos = preg_replace('/\D+/', '', (string) $telefono) ?? '';
        if (strlen($digitos) < self::MINIMO) {
            return null;
        }

        return hash_hmac('sha256', substr($digitos, -min(strlen($digitos), self::DIGITOS)), self::llave());
    }

    /** Llave propia del índice, derivada de APP_KEY (no se reutiliza la de cifrado tal cual). */
    private static function llave(): string
    {
        return hash_hmac('sha256', 'crm-indice-busqueda-v1', (string) config('app.key'), true);
    }
}
