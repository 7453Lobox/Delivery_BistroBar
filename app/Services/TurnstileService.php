<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * F1-03: Cloudflare Turnstile (el "no soy un robot" sin imágenes).
 *
 * Se activa solo cuando TURNSTILE_SITE_KEY y TURNSTILE_SECRET_KEY están en
 * el .env; sin ellas el login funciona como antes (útil en local y pruebas).
 */
class TurnstileService
{
    public const URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function activo(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    /** true si Cloudflare confirma que el token es válido para esta IP. */
    public function verificar(?string $token, ?string $ip = null): bool
    {
        if (blank($token) || strlen($token) > 2048) {
            return false;
        }

        try {
            $respuesta = Http::asForm()->timeout(5)->retry(1, 200, throw: false)->post(self::URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]));
        } catch (\Throwable $e) {
            // Sin respuesta de Cloudflare no se deja pasar; queda registrado.
            report($e);

            return false;
        }

        if (! $respuesta->successful()) {
            Log::warning('Turnstile respondió HTTP '.$respuesta->status());

            return false;
        }

        if ($respuesta->json('success') !== true) {
            $errores = (array) $respuesta->json('error-codes', []);
            // Clave mal configurada: es un error nuestro, no del usuario.
            if (array_intersect($errores, ['missing-input-secret', 'invalid-input-secret'])) {
                Log::error('Turnstile: la clave secreta no es válida ('.implode(', ', $errores).').');
            }

            return false;
        }

        return true;
    }
}
