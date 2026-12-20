<?php

namespace App\Support;

/**
 * F3-06: direcciones con el formato de cada país.
 *
 * Cambia el nombre de la zona de la ciudad (barrio en Colombia y España,
 * colonia en México, distrito en Perú), los ejemplos de los campos, si se usa
 * código postal y cómo se arma la dirección en una línea:
 *   CO  Calle 45 # 12-30, Apto 301, Chapinero, Bogotá 110231
 *   MX  Av. Reforma 123, Int. 4, Col. Juárez, 06600 Ciudad de México
 *   ES  Calle Mayor 10, 3.º B, 28013 Madrid
 *   PE  Av. Larco 123, Dpto. 401, Miraflores, Lima
 * Las columnas siguen siendo las mismas (distrito = barrio/colonia/distrito).
 */
final class Direccion
{
    /**
     * país => [nombre del sector, ejemplo de dirección, ejemplo de sector,
     *          ejemplo de ciudad, usa código postal, patrón del código postal,
     *          prefijo del sector al escribirlo, código postal después de la ciudad]
     * El código postal siempre es opcional; si se escribe, se valida con el patrón.
     */
    public const FORMATOS = [
        'CO' => ['Barrio', 'Ej.: Calle 45 # 12-30, Apto 301', 'Ej.: Chapinero', 'Ej.: Bogotá', true, '/^\d{6}$/', '', true],
        'MX' => ['Colonia', 'Ej.: Av. Reforma 123, Int. 4', 'Ej.: Juárez', 'Ej.: Ciudad de México', true, '/^\d{5}$/', 'Col. ', false],
        'ES' => ['Barrio', 'Ej.: Calle Mayor 10, 3.º B', 'Ej.: Malasaña', 'Ej.: Madrid', true, '/^\d{5}$/', '', false],
        'PE' => ['Distrito', 'Ej.: Av. Larco 123, Dpto. 401', 'Ej.: Miraflores', 'Ej.: Lima', false, null, '', false],
    ];

    public static function pais(?string $pais = null): string
    {
        $pais = strtoupper((string) ($pais ?? EmpresaActual::empresa()->pais ?? Paises::POR_DEFECTO));

        return isset(self::FORMATOS[$pais]) ? $pais : Paises::POR_DEFECTO;
    }

    /** "Barrio", "Colonia", "Distrito" (traducido). */
    public static function sector(?string $pais = null): string
    {
        return __(self::FORMATOS[self::pais($pais)][0]);
    }

    public static function ejemplo(?string $pais = null): string
    {
        return __(self::FORMATOS[self::pais($pais)][1]);
    }

    public static function ejemploSector(?string $pais = null): string
    {
        return __(self::FORMATOS[self::pais($pais)][2]);
    }

    public static function ejemploCiudad(?string $pais = null): string
    {
        return __(self::FORMATOS[self::pais($pais)][3]);
    }

    public static function usaCodigoPostal(?string $pais = null): bool
    {
        return self::FORMATOS[self::pais($pais)][4];
    }

    /** ¿El código postal tiene la forma del país? (vacío vale: es opcional). */
    public static function codigoPostalValido(?string $codigo, ?string $pais = null): bool
    {
        $patron = self::FORMATOS[self::pais($pais)][5];

        return $codigo === null || trim($codigo) === '' || $patron === null || preg_match($patron, trim($codigo)) === 1;
    }

    /** La dirección completa en una línea, en el orden del país. */
    public static function linea(?string $direccion, ?string $sector = null, ?string $ciudad = null, ?string $codigoPostal = null, ?string $pais = null): string
    {
        [, , , , $usaCp, , $prefijo, $cpDespues] = self::FORMATOS[self::pais($pais)];
        $sector = trim((string) $sector);
        $ciudad = trim((string) $ciudad);
        $cp = $usaCp ? trim((string) $codigoPostal) : '';

        $partes = [trim((string) $direccion)];
        if ($sector !== '') {
            $partes[] = $prefijo.$sector;
        }
        $partes[] = trim($cpDespues ? $ciudad.' '.$cp : $cp.' '.$ciudad);

        return implode(', ', array_filter($partes, fn ($p) => $p !== ''));
    }

    /** Texto para buscar en el mapa: la línea completa más el país. */
    public static function paraMapa(?string $direccion, ?string $sector = null, ?string $ciudad = null, ?string $codigoPostal = null, ?string $pais = null): string
    {
        $pais = self::pais($pais);

        return self::linea($direccion, $sector, $ciudad, $codigoPostal, $pais).', '.Paises::datos($pais)['nombre'];
    }
}
