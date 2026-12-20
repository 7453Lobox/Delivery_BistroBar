<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\EmpresaActual;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F2-13: el super-admin no pertenece a ninguna empresa. Para ver o tocar datos
 * de un negocio primero entra a una desde el panel de la plataforma (queda en
 * la bitácora). Sin elegir, las pantallas del negocio lo mandan al panel.
 */
class ExigirEmpresaElegida
{
    /** Rutas que no necesitan empresa. */
    public const SIN_EMPRESA = [
        'plataforma.*', 'profile.*', 'sesion.*',
        'backups.index', 'backups.crear', 'backups.descargar', 'backups.eliminar',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->empresa_id === null && $user->hasRole('super-admin')
            && EmpresaActual::id() === null && ! $request->routeIs(...self::SIN_EMPRESA)) {
            $mensaje = __('Elige una empresa en el panel de la plataforma ("Entrar") para ver y trabajar con sus datos.');

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensaje], 409);
            }

            return redirect()->route('plataforma.empresas.index')->with('warning', $mensaje);
        }

        return $next($request);
    }
}
