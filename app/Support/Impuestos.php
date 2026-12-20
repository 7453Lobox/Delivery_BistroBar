<?php

namespace App\Support;

use App\Models\Empresa;

/**
 * F3-07: impuestos configurables por empresa.
 *
 * La empresa decide si cobra impuesto, cómo se llama (IVA, INC, IGV), la tasa y si
 * los precios del catálogo ya lo incluyen. Cada producto puede tener su propia
 * tasa (0 = exento). Reglas del cálculo:
 *  - El descuento (cupón + manual) se reparte entre los productos en proporción a
 *    su valor: baja la base gravable.
 *  - El costo de envío no lleva impuesto.
 *  - Precios con impuesto: el total no cambia; se informa cuánto de él es impuesto.
 *    Precios sin impuesto: el impuesto se suma al total.
 * Las tasas sugeridas por país son orientativas: las confirma el contador.
 */
final class Impuestos
{
    /** país => [nombre, tasa sugerida para restaurantes y comidas a domicilio] */
    public const SUGERIDOS = [
        'CO' => ['INC', 8.0],   // Impuesto Nacional al Consumo (restaurantes)
        'MX' => ['IVA', 16.0],
        'ES' => ['IVA', 10.0],  // tipo reducido de hostelería
        'PE' => ['IGV', 18.0],
    ];

    /**
     * Configuración de la empresa (la actual si no se indica).
     *
     * @return array{activo: bool, nombre: string, tasa: float, incluido: bool}
     */
    public static function de(?Empresa $empresa = null): array
    {
        $empresa ??= EmpresaActual::empresa();
        if ($empresa === null) {
            return ['activo' => false, 'nombre' => __('Impuesto'), 'tasa' => 0.0, 'incluido' => true];
        }

        return [
            'activo' => (bool) $empresa->impuesto_activo && (float) $empresa->impuesto_tasa > 0,
            'nombre' => (string) ($empresa->impuesto_nombre ?: __('Impuesto')),
            'tasa' => (float) $empresa->impuesto_tasa,
            'incluido' => (bool) ($empresa->precios_con_impuesto ?? true),
        ];
    }

    /** @return array{0: string, 1: float} */
    public static function sugerido(?string $pais = null): array
    {
        return self::SUGERIDOS[strtoupper((string) ($pais ?? EmpresaActual::empresa()->pais ?? ''))] ?? ['IVA', 0.0];
    }

    /**
     * Calcula el impuesto y el total del pedido.
     *
     * @param  list<array{subtotal: float|int|string, tasa: float|int|string|null}>  $lineas  tasa NULL = la de la empresa
     * @return array{impuesto: float, total: float, tasas: list<float|null>}
     */
    public static function calcular(array $lineas, float $descuento, float $costoEnvio, ?Empresa $empresa = null): array
    {
        $conf = self::de($empresa);
        $moneda = ($empresa ?? EmpresaActual::empresa())?->moneda;
        $subtotal = array_sum(array_map(fn ($l) => (float) $l['subtotal'], $lineas));
        $tasas = array_map(fn ($l) => $l['tasa'] === null ? $conf['tasa'] : (float) $l['tasa'], $lineas);

        if (! $conf['activo'] || $subtotal <= 0) {
            return [
                'impuesto' => 0.0,
                'total' => round($subtotal - $descuento + $costoEnvio, 2),
                'tasas' => $conf['activo'] ? $tasas : array_fill(0, count($lineas), null),
            ];
        }

        $proporcion = max(0.0, 1 - $descuento / $subtotal);
        $impuesto = 0.0;
        foreach ($lineas as $i => $linea) {
            $neto = (float) $linea['subtotal'] * $proporcion;
            $tasa = $tasas[$i];
            $impuesto += $conf['incluido'] ? $neto * $tasa / (100 + $tasa) : $neto * $tasa / 100;
        }
        // Redondeado a los decimales de la moneda (COP sin decimales)
        $impuesto = Dinero::redondear($impuesto, $moneda)->getAmount()->toFloat();

        $total = $subtotal - $descuento + $costoEnvio + ($conf['incluido'] ? 0 : $impuesto);

        return ['impuesto' => $impuesto, 'total' => round($total, 2), 'tasas' => $tasas];
    }

    /** Texto de la línea: "IVA 16 %" / "INC 8 % (incluido)". */
    public static function etiqueta(?string $nombre, float|string|null $tasa, ?bool $incluido): string
    {
        $texto = trim(($nombre ?: __('Impuesto')).' '.Formato::numero((float) $tasa, ((float) $tasa == floor((float) $tasa)) ? 0 : 2).' %');

        return $incluido ? __(':impuesto (incluido)', ['impuesto' => $texto]) : $texto;
    }
}
