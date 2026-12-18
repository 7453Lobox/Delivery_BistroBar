<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Reglas del subdominio de cada empresa (F2-01): miempresa.dominio.com.
 *
 * Solo minúsculas, números y guiones (sin guion al inicio ni al final),
 * de 3 a 63 caracteres (límite de una etiqueta DNS), y sin nombres
 * reservados por la plataforma.
 */
class Subdominio
{
    public const MINIMO = 3;

    public const MAXIMO = 63;

    public const PATRON = '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/';

    public const RESERVADOS = [
        'www', 'app', 'api', 'admin', 'administrador', 'panel', 'plataforma', 'superadmin',
        'mail', 'correo', 'smtp', 'imap', 'pop', 'ftp', 'webmail', 'mx', 'ns', 'ns1', 'ns2', 'dns',
        'cdn', 'static', 'assets', 'media', 'img', 'files', 'archivos', 'storage',
        'soporte', 'support', 'ayuda', 'help', 'docs', 'blog', 'status', 'estado',
        'login', 'registro', 'cuenta', 'auth', 'sso', 'oauth', 'billing', 'facturacion', 'pagos',
        'demo', 'test', 'pruebas', 'staging', 'dev', 'local', 'localhost', 'reverb', 'ws', 'horizon',
    ];

    /**
     * Propone un subdominio a partir de un nombre ("Bistro Bar Ñapa" → "bistro-bar-napa").
     * Si el resultado es muy corto o reservado, propone uno aleatorio.
     */
    public static function desdeNombre(string $nombre): string
    {
        $base = Str::slug(Str::ascii($nombre));
        $base = trim(substr($base, 0, self::MAXIMO), '-');

        return self::esValido($base) ? $base : 'empresa-'.Str::lower(Str::random(6));
    }

    public static function esValido(string $valor): bool
    {
        $largo = strlen($valor);

        return $largo >= self::MINIMO
            && $largo <= self::MAXIMO
            && preg_match(self::PATRON, $valor) === 1
            && ! str_contains($valor, '--')
            && ! in_array($valor, self::RESERVADOS, true);
    }
}
