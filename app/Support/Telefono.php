<?php

namespace App\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * F3-05: teléfonos en formato internacional E.164 (+573001234567).
 *
 * Lo que se escribe sin prefijo (300 123 4567) se entiende como número del
 * país de la empresa; con prefijo (+52 55 1234 5678) se respeta. Se guarda en
 * E.164 y se muestra en formato nacional si es del mismo país, o internacional
 * si es de otro. WhatsApp usa el número completo (sin el +51 fijo de antes).
 */
final class Telefono
{
    /** País (ISO 3166-1 alfa-2) para los números escritos sin prefijo. */
    public static function region(): string
    {
        return strtoupper((string) (EmpresaActual::empresa()->pais ?? Paises::POR_DEFECTO));
    }

    public static function leer(?string $texto, ?string $region = null): ?PhoneNumber
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return null;
        }

        try {
            $numero = PhoneNumberUtil::getInstance()->parse($texto, $region ?? self::region());
        } catch (NumberParseException) {
            return null;
        }

        return PhoneNumberUtil::getInstance()->isPossibleNumber($numero) ? $numero : null;
    }

    /** ¿Se puede entender como teléfono (del país de la empresa o con prefijo)? */
    public static function esValido(?string $texto, ?string $region = null): bool
    {
        return self::leer($texto, $region) !== null;
    }

    /** +573001234567, o null si no es un teléfono. */
    public static function e164(?string $texto, ?string $region = null): ?string
    {
        $numero = self::leer($texto, $region);

        return $numero ? PhoneNumberUtil::getInstance()->format($numero, PhoneNumberFormat::E164) : null;
    }

    /** Para guardar: E.164 si se entiende; si no, el texto tal cual (datos viejos). */
    public static function normalizar(?string $texto, ?string $region = null): ?string
    {
        if ($texto === null || trim($texto) === '') {
            return null;
        }

        return self::e164($texto, $region) ?? trim($texto);
    }

    /** "300 1234567" si es del país de la empresa; "+52 55 1234 5678" si es de otro. */
    public static function mostrar(?string $telefono, string $vacio = '—'): string
    {
        $numero = self::leer($telefono);
        if (! $numero) {
            return $telefono !== null && trim($telefono) !== '' ? $telefono : $vacio;
        }

        $util = PhoneNumberUtil::getInstance();
        $formato = $util->getRegionCodeForNumber($numero) === self::region()
            ? PhoneNumberFormat::NATIONAL : PhoneNumberFormat::INTERNATIONAL;

        return $util->format($numero, $formato);
    }

    /** Para enlaces tel: (E.164). */
    public static function enlace(?string $telefono): ?string
    {
        $e164 = self::e164($telefono);

        return $e164 ? 'tel:'.$e164 : null;
    }

    /** Dígitos para wa.me (código de país incluido), o null. */
    public static function whatsapp(?string $telefono): ?string
    {
        $e164 = self::e164($telefono);

        return $e164 ? ltrim($e164, '+') : null;
    }
}
