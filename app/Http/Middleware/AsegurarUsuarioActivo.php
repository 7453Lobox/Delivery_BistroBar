<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Expulsa a un usuario desactivado aunque ya tuviera una sesión o un token
 * abiertos antes de que lo desactivaran.
 *
 * F2-03: también a los usuarios de una empresa suspendida o cancelada.
 */
class AsegurarUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->activo) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $token = $user->currentAccessToken();
                if ($token instanceof PersonalAccessToken) {
                    $token->delete();
                }

                return response()->json(['message' => __('Usuario inactivo.')], 403);
            }

            return $this->expulsar($request, __('Tu cuenta está desactivada. Contacta al administrador.'));
        }

        // Empresa suspendida: no se revocan sus tokens (se reactivan si la empresa vuelve).
        if ($user && $user->empresa_id !== null && ! ($user->empresa?->puedeOperar() ?? false)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => __('La empresa está suspendida.')], 403);
            }

            return $this->expulsar($request, __('El acceso de tu empresa está suspendido. Contacta con soporte.'));
        }

        return $next($request);
    }

    private function expulsar(Request $request, string $mensaje): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
