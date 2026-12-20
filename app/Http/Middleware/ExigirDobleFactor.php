<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obliga a los roles configurados (super-admin y admin por defecto) a tener el
 * doble factor activado y confirmado antes de usar el sistema (F1-05).
 * Mientras no lo tengan, solo pueden entrar a su perfil para configurarlo.
 */
class ExigirDobleFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('auth.exigir_2fa') || ! $user || $request->routeIs('profile.*')) {
            return $next($request);
        }

        if ($user->hasAnyRole(config('auth.roles_con_2fa')) && is_null($user->two_factor_confirmed_at)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Debes activar el doble factor en tu perfil.')], 403);
            }

            return redirect()->route('profile.edit')
                ->with('warning', __('Por seguridad, tu rol requiere doble factor. Actívalo para continuar.'));
        }

        return $next($request);
    }
}
