<?php

namespace App\Support;

/**
 * Países donde se ofrece el servicio y sus valores por defecto (F2-01).
 *
 * Al dar de alta una empresa, el país propone moneda (ISO 4217), zona horaria
 * (IANA) e idioma; se pueden cambiar después. F3-03: formato de la hora
 * (12 o 24 horas) y separadores de miles y decimales. La fase 3 agrega impuestos,
 * formatos de teléfono y dirección y métodos de pago por país.
 */
class Paises
{
    /** @var array<string, array{nombre: string, moneda: string, zona_horaria: string, idioma: string, hora: string, miles: string, decimal: string}> */
    public const LISTA = [
        'CO' => ['nombre' => 'Colombia', 'moneda' => 'COP', 'zona_horaria' => 'America/Bogota', 'idioma' => 'es-CO', 'hora' => 'h:i a', 'miles' => '.', 'decimal' => ','],
        'MX' => ['nombre' => 'México', 'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City', 'idioma' => 'es-MX', 'hora' => 'h:i a', 'miles' => ',', 'decimal' => '.'],
        'ES' => ['nombre' => 'España', 'moneda' => 'EUR', 'zona_horaria' => 'Europe/Madrid', 'idioma' => 'es-ES', 'hora' => 'H:i', 'miles' => '.', 'decimal' => ','],
        'PE' => ['nombre' => 'Perú', 'moneda' => 'PEN', 'zona_horaria' => 'America/Lima', 'idioma' => 'es-PE', 'hora' => 'h:i a', 'miles' => ',', 'decimal' => '.'],
    ];

    public const POR_DEFECTO = 'CO';

    /** @return list<string> */
    /** Para <select data-pais-region>: país => moneda, zona horaria e idioma (JSON). */
    public static function paraFormulario(): string
    {
        return (string) json_encode(array_map(
            fn ($p) => ['moneda' => $p['moneda'], 'zona_horaria' => $p['zona_horaria'], 'idioma' => $p['idioma']],
            self::LISTA,
        ));
    }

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

    /** @return array{nombre: string, moneda: string, zona_horaria: string, idioma: string, hora: string, miles: string, decimal: string} */
    public static function datos(string $codigo): array
    {
        return self::LISTA[strtoupper($codigo)] ?? self::LISTA[self::POR_DEFECTO];
    }
}
