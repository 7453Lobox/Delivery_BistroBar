<?php

namespace App\Http\Middleware;

use App\Services\TurnstileService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F1-03: exige Turnstile al enviar el login y la recuperación de contraseña.
 * Va en el grupo "web" y solo actúa sobre esas dos rutas de Fortify.
 */
class VerificarTurnstile
{
    /** Rutas protegidas (POST). */
    public const RUTAS = ['login.store', 'password.email'];

    public function __construct(private TurnstileService $turnstile) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! $request->routeIs(self::RUTAS) || ! TurnstileService::activo()) {
            return $next($request);
        }

        if ($this->turnstile->verificar($request->input('cf-turnstile-response'), $request->ip())) {
            return $next($request);
        }

        $mensaje = __('No pudimos confirmar que no eres un robot. Espera a que aparezca la marca verde e inténtalo de nuevo.');

        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje, 'errors' => ['turnstile' => [$mensaje]]], 422);
        }

        return back()->withErrors(['turnstile' => $mensaje])->withInput($request->except('password'));
    }
}
