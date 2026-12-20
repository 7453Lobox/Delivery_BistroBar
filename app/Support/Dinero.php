<?php

namespace App\Support;

use Brick\Math\RoundingMode;
use Brick\Money\Context\CustomContext;
use Brick\Money\Money;

/**
 * F3-04: montos con la moneda de la empresa (ISO 4217) en vez del "S/" fijo.
 *
 * El importe se redondea con brick/money (sin errores de coma flotante) y se
 * escribe con el símbolo de la moneda y los separadores del país (Formato):
 *   Dinero::formato(25000)          → "$ 25.000" (COP, Colombia)
 *   Dinero::formato(12.5, 'EUR')    → "12,50 €" (España)
 *   Dinero::formato($p->total, $p->moneda) → con la moneda del pedido
 * En JavaScript: CrmDinero.formato(n) (public/js/app.js) lee <meta name="crm-moneda">.
 */
final class Dinero
{
    /** código => [símbolo, decimales que se muestran, símbolo después del número] */
    public const MONEDAS = [
        'COP' => ['$', 0, false],
        'MXN' => ['$', 2, false],
        'EUR' => ['€', 2, true],
        'PEN' => ['S/', 2, false],
        'USD' => ['US$', 2, false],
    ];

    public const POR_DEFECTO = 'COP';

    /** Moneda de la empresa actual. */
    public static function moneda(): string
    {
        $moneda = strtoupper((string) (EmpresaActual::empresa()->moneda ?? ''));

        return isset(self::MONEDAS[$moneda]) ? $moneda : self::POR_DEFECTO;
    }

    public static function simbolo(?string $moneda = null): string
    {
        return self::datos($moneda)[0];
    }

    /** Decimales que se muestran (y paso de los campos de monto). */
    public static function decimales(?string $moneda = null): int
    {
        return self::datos($moneda)[1];
    }

    /** Paso para <input type="number" step="...">: 1 sin decimales, 0.01 con dos. */
    public static function paso(?string $moneda = null): string
    {
        $decimales = self::decimales($moneda);

        return $decimales === 0 ? '1' : '0.'.str_repeat('0', $decimales - 1).'1';
    }

    /** Importe redondeado a los decimales de la moneda (para mostrar). */
    public static function redondear(int|float|string|null $monto, ?string $moneda = null): Money
    {
        $moneda = self::codigo($moneda);
        $texto = is_float($monto) ? number_format($monto, 6, '.', '') : (string) ($monto ?? 0);

        return Money::of($texto === '' ? '0' : $texto, $moneda, new CustomContext(self::decimales($moneda)), RoundingMode::HalfUp);
    }

    /** Solo el número, con separadores del país: "25.000" / "1,234.56". */
    public static function numero(int|float|string|null $monto, ?string $moneda = null): string
    {
        $pais = Formato::pais();
        $decimales = self::decimales($moneda);
        $importe = self::redondear($monto, $moneda)->getAmount();
        $negativo = $importe->isNegative();
        [$entero, $fraccion] = array_pad(explode('.', (string) $importe->abs()), 2, '');
        $entero = strrev(implode($pais['miles'], str_split(strrev($entero), 3)));
        $texto = $decimales > 0 ? $entero.$pais['decimal'].str_pad($fraccion, $decimales, '0') : $entero;

        return ($negativo ? '-' : '').$texto;
    }

    /** "$ 25.000", "S/ 25.00", "12,50 €" */
    public static function formato(int|float|string|null $monto, ?string $moneda = null): string
    {
        [$simbolo, , $despues] = self::datos($moneda);
        $numero = self::numero($monto, $moneda);

        return $despues ? $numero.' '.$simbolo : $simbolo.' '.$numero;
    }

    /**
     * Datos para el JavaScript de las pantallas (meta crm-moneda).
     *
     * @return array{codigo: string, simbolo: string, decimales: int, despues: bool, miles: string, decimal: string}
     */
    public static function paraJs(?string $moneda = null): array
    {
        $moneda = self::codigo($moneda);
        [$simbolo, $decimales, $despues] = self::MONEDAS[$moneda];
        $pais = Formato::pais();

        return ['codigo' => $moneda, 'simbolo' => $simbolo, 'decimales' => $decimales, 'despues' => $despues, 'miles' => $pais['miles'], 'decimal' => $pais['decimal']];
    }

    private static function codigo(?string $moneda): string
    {
        $moneda = strtoupper((string) $moneda);

        return isset(self::MONEDAS[$moneda]) ? $moneda : self::moneda();
    }

    /** @return array{0: string, 1: int, 2: bool} */
    private static function datos(?string $moneda): array
    {
        return self::MONEDAS[self::codigo($moneda)];
    }
}
