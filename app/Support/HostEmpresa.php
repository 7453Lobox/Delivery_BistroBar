<?php

namespace App\Support;

use App\Models\Empresa;

/**
 * Dirección propia de cada empresa (identificación por subdominio).
 *
 * El patrón sale de EMPRESA_HOST_PATRON (config app.patron_empresas), con
 * {subdominio} donde va el de la empresa:
 *   - pruebas:    crm-{subdominio}.xatrix.co    → crm-happywok.xatrix.co
 *   - producción: {subdominio}.dominio-del-producto.com
 * Sin patrón, la función está apagada: todo entra por APP_URL como siempre.
 *
 * En la dirección de una empresa solo entran sus usuarios (ni los de otras
 * empresas ni el super-admin, que trabaja desde la dirección principal).
 */
final class HostEmpresa
{
    /** Atributo de la petición con la empresa de la dirección. */
    public const ATRIBUTO = 'empresa_host';

    public static function patron(): ?string
    {
        $patron = config('app.patron_empresas');

        return is_string($patron) && str_contains($patron, '{subdominio}') ? strtolower(trim($patron)) : null;
    }

    /** Subdominio de empresa que trae el host, o null si el host no sigue el patrón. */
    public static function subdominioDe(string $host): ?string
    {
        $patron = self::patron();
        if ($patron === null) {
            return null;
        }

        $regex = '/^'.str_replace(preg_quote('{subdominio}', '/'), '([a-z0-9](?:[a-z0-9-]*[a-z0-9])?)', preg_quote($patron, '/')).'$/';

        return preg_match($regex, strtolower($host), $m) === 1 && Subdominio::esValido($m[1]) ? $m[1] : null;
    }

    /** URL de la empresa (null si no hay patrón). */
    public static function url(Empresa $empresa, string $ruta = '/'): ?string
    {
        $patron = self::patron();
        if ($patron === null) {
            return null;
        }
        $esquema = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return $esquema.'://'.str_replace('{subdominio}', $empresa->subdominio, $patron).($ruta === '/' ? '' : '/'.ltrim($ruta, '/'));
    }

    /** Empresa de la dirección de esta petición (la fija IdentificarEmpresaPorHost). */
    public static function actual(): ?Empresa
    {
        $request = app()->bound('request') ? request() : null;
        $empresa = $request?->attributes->get(self::ATRIBUTO);

        return $empresa instanceof Empresa ? $empresa : null;
    }

    /**
     * Las passkeys están atadas a un dominio (relying party). Solo se ofrecen
     * donde funcionan: en ese dominio o en uno de sus subdominios.
     */
    public static function passkeysDisponibles(): bool
    {
        $rp = (string) config('fortify.passkeys.relying_party_id');
        $host = app()->bound('request') ? strtolower(request()->getHost()) : '';

        return $rp !== '' && ($host === $rp || str_ends_with($host, '.'.$rp));
    }
}
