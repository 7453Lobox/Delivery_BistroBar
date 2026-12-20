<?php

namespace App\Support;

/**
 * F1-06: entrar con Google.
 *
 * Solo para usuarios que ya existen (invitados por su empresa): nunca crea
 * cuentas ni asigna roles. Se apaga sola si faltan GOOGLE_CLIENT_ID o
 * GOOGLE_CLIENT_SECRET.
 *
 * Google exige registrar cada dirección de regreso, así que el viaje a Google
 * sale y vuelve siempre por la dirección principal (APP_URL). Si empezó en la
 * dirección de una empresa, al volver se pasa allá con un enlace de un solo uso.
 */
final class LoginGoogle
{
    /** Prefijo en caché del enlace de un solo uso hacia la dirección de la empresa. */
    public const CACHE = 'login-google:';

    /** Segundos que vive ese enlace. */
    public const VIGENCIA = 120;

    public static function activo(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** Dirección de regreso registrada en Google Cloud. */
    public static function urlRegreso(): string
    {
        return (string) config('services.google.redirect');
    }

    /** Dirección principal (APP_URL) con la ruta dada. */
    public static function urlPrincipal(string $ruta): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($ruta, '/');
    }
}
