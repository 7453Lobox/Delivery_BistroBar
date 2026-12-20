<?php

namespace App\Support;

use App\Models\Empresa;

/**
 * F3-08: métodos de pago según el país de la empresa.
 *
 * Efectivo, tarjeta y transferencia sirven en todos los países; los demás solo
 * en el suyo (Bre-B, Nequi, Daviplata y PSE en Colombia; SPEI y OXXO en México;
 * Bizum en España; Yape y Plin en Perú). Cada empresa puede apagar los que no
 * usa en Configuración (empresas.metodos_pago; NULL = todos los de su país).
 * "otro" solo existe al registrar un pago.
 */
final class MetodosPago
{
    /** clave => [nombre, ícono de Bootstrap Icons, países (null = todos)] */
    public const LISTA = [
        'efectivo' => ['Efectivo', 'bi-cash-coin', null],
        'tarjeta' => ['Tarjeta', 'bi-credit-card', null],
        'transferencia' => ['Transferencia', 'bi-bank', null],
        'breb' => ['Bre-B', 'bi-lightning-charge', ['CO']],
        'nequi' => ['Nequi', 'bi-phone', ['CO']],
        'daviplata' => ['Daviplata', 'bi-phone-fill', ['CO']],
        'pse' => ['PSE', 'bi-bank2', ['CO']],
        'spei' => ['SPEI', 'bi-arrow-left-right', ['MX']],
        'oxxo' => ['OXXO', 'bi-shop', ['MX']],
        'bizum' => ['Bizum', 'bi-phone', ['ES']],
        'yape' => ['Yape', 'bi-phone', ['PE']],
        'plin' => ['Plin', 'bi-phone-fill', ['PE']],
    ];

    public const OTRO = 'otro';

    /** @return list<string> métodos que existen en el país */
    public static function delPais(?string $pais = null): array
    {
        $pais = strtoupper((string) ($pais ?? EmpresaActual::empresa()->pais ?? Paises::POR_DEFECTO));

        return array_keys(array_filter(self::LISTA, fn ($m) => $m[2] === null || in_array($pais, $m[2], true)));
    }

    /** @return list<string> métodos que la empresa acepta (los de su país que no apagó) */
    public static function activos(?Empresa $empresa = null): array
    {
        $empresa ??= EmpresaActual::empresa();
        $delPais = self::delPais($empresa?->pais);
        /** @var mixed $elegidos columna json con cast array (NULL = todos los del país) */
        $elegidos = $empresa?->metodos_pago;

        if (! is_array($elegidos) || $elegidos === []) {
            return $delPais;
        }

        $activos = array_values(array_intersect($delPais, $elegidos));

        return $activos === [] ? ['efectivo'] : $activos;
    }

    /** @return list<string> para registrar un pago: los activos + "otro" (y el del pedido, aunque ya no esté activo) */
    public static function paraPagos(?string $delPedido = null): array
    {
        return array_values(array_unique(array_filter([...self::activos(), $delPedido, self::OTRO])));
    }

    public static function nombre(?string $clave): string
    {
        if ($clave === self::OTRO) {
            return __('Otro');
        }

        return isset(self::LISTA[$clave]) ? __(self::LISTA[$clave][0]) : (string) $clave;
    }

    public static function icono(?string $clave): string
    {
        return self::LISTA[$clave][1] ?? 'bi-wallet2';
    }
}
