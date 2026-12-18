<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas (F1-17 y F1-18 del plan).
 *
 * La política de contenido (CSP) va en modo "solo reporte" mientras la interfaz
 * cargue Bootstrap desde un CDN y tenga JavaScript dentro de las vistas: el navegador
 * avisa en la consola lo que bloquearía, sin romper nada. Al terminar la fase 5
 * se pasa a modo estricto con CSP_MODO=estricto.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');

        // El CRM no debe aparecer en buscadores ni ser leído por rastreadores.
        $h->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // HSTS solo en producción y por HTTPS (en local rompería el acceso por http).
        if ($request->isSecure() && app()->environment('production')) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://challenges.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
            "font-src 'self' data: https://cdn.jsdelivr.net",
            "img-src 'self' data: blob: https://ui-avatars.com",
            "connect-src 'self'",
            // Turnstile (F1-03) se muestra en un iframe de Cloudflare
            'frame-src https://challenges.cloudflare.com',
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);

        $cabecera = config('app.csp_modo') === 'estricto'
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';

        $h->set($cabecera, $csp);

        return $response;
    }
}
