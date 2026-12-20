<?php

namespace App\Http\Middleware;

use App\Support\Modulos;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * F2-09: la ruta solo funciona si la empresa actual tiene el módulo.
 * Uso: ->middleware('modulo:inventario') (varios: 'modulo:pagos,cupones').
 *
 * Sin el módulo: 403 con un mensaje que lo dice (JSON en la API).
 * Corre después de la autenticación: la empresa sale del usuario conectado.
 */
class ExigirModulo
{
    public function handle(Request $request, Closure $next, string ...$modulos): Response
    {
        foreach ($modulos as $modulo) {
            if (! Modulos::existe($modulo)) {
                throw new InvalidArgumentException("Módulo desconocido en la ruta: {$modulo}");
            }

            if (! Modulos::activo($modulo)) {
                $mensaje = __('El plan de tu empresa no incluye el módulo «:modulo».', ['modulo' => Modulos::nombre($modulo)]);

                return $request->expectsJson()
                    ? response()->json(['message' => $mensaje, 'modulo' => $modulo], 403)
                    : abort(403, $mensaje);
            }
        }

        return $next($request);
    }
}
