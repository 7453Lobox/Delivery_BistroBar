<?php

namespace App\Http\Middleware;

use App\Http\Controllers\IntegracionController;
use App\Support\Modulos;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * F2-09: una llave de integración (creada en /integraciones) solo funciona si
 * la empresa tiene el módulo "integraciones". Los tokens de la app (login de
 * la API) no son llaves de integración y no se ven afectados.
 */
class ExigirModuloIntegraciones
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken
            && str_starts_with((string) $token->name, IntegracionController::PREFIJO)
            && ! Modulos::activo('integraciones')) {
            return response()->json([
                'message' => __('El plan de tu empresa no incluye el módulo «:modulo».', ['modulo' => Modulos::nombre('integraciones')]),
                'modulo' => 'integraciones',
            ], 403);
        }

        return $next($request);
    }
}
