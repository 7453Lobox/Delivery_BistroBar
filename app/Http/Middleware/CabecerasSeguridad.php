<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas (F1-17 y F1-18 del plan).
 *
 * Política de contenido (CSP) en modo estricto (F1-17):
 * - Scripts: solo archivos propios (public/js, public/vendor) y bloques <script> con el
 *   nonce de la petición (@nonce en Blade). Sin 'unsafe-inline': un onclick="..." o un
 *   <script> inyectado no se ejecuta. Los eventos se enlazan con addEventListener
 *   (comunes en public/js/app.js: data-confirmar, data-autoenviar, data-cargando).
 * - Estilos: archivos propios y bloques <style> con nonce. Los atributos style="..."
 *   siguen permitidos (style-src-attr) porque no ejecutan código y hay ~75 en las
 *   vistas de Bootstrap; desaparecen con Tailwind en la fase 5.
 * - Únicos externos: Cloudflare Turnstile (script e iframe del login).
 *
 * CSP_MODO=reporte vuelve a "solo reporte" (avisa en la consola sin bloquear) por si
 * una pantalla falla en producción mientras se corrige.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nonce nuevo en cada petición; las vistas lo imprimen con @nonce.
        $nonce = Vite::useCspNonce();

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
            "script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com",
            "style-src 'self' 'nonce-{$nonce}'",
            "style-src-attr 'unsafe-inline'",
            "font-src 'self' data:",
            "img-src 'self' data: blob:",
            "connect-src 'self'",
            "script-src-attr 'none'",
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
