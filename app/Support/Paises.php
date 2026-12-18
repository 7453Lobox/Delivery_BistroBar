<?php

namespace App\Support;

/**
 * Países donde se ofrece el servicio y sus valores por defecto (F2-01).
 *
 * Al dar de alta una empresa, el país propone moneda (ISO 4217), zona horaria
 * (IANA) e idioma; se pueden cambiar después. La fase 3 agrega impuestos,
 * formatos de teléfono y dirección y métodos de pago por país.
 */
class Paises
{
    /** @var array<string, array{nombre: string, moneda: string, zona_horaria: string, idioma: string}> */
    public const LISTA = [
        'CO' => ['nombre' => 'Colombia', 'moneda' => 'COP', 'zona_horaria' => 'America/Bogota', 'idioma' => 'es-CO'],
        'MX' => ['nombre' => 'México', 'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City', 'idioma' => 'es-MX'],
        'ES' => ['nombre' => 'España', 'moneda' => 'EUR', 'zona_horaria' => 'Europe/Madrid', 'idioma' => 'es-ES'],
        'PE' => ['nombre' => 'Perú', 'moneda' => 'PEN', 'zona_horaria' => 'America/Lima', 'idioma' => 'es-PE'],
    ];

    public const POR_DEFECTO = 'CO';

    /** @return list<string> */
    public static function codigos(): array
    {
        return array_keys(self::LISTA);
    }

    /** @return list<string> */
    public static function monedas(): array
    {
        return array_values(array_unique(array_column(self::LISTA, 'moneda')));
    }

    /** @return list<string> */
    public static function idiomas(): array
    {
        return array_values(array_unique(array_column(self::LISTA, 'idioma')));
    }

    /** @return array{nombre: string, moneda: string, zona_horaria: string, idioma: string} */
    public static function datos(string $codigo): array
    {
        return self::LISTA[strtoupper($codigo)] ?? self::LISTA[self::POR_DEFECTO];
    }
}
