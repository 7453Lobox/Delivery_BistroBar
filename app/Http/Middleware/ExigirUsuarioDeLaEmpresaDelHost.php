<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\HostEmpresa;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * En la dirección de una empresa solo puede haber sesión de sus usuarios.
 * Si llega otro (otra empresa o el super-admin), se cierra la sesión.
 * El login ya lo impide (FortifyServiceProvider); esto cubre lo demás
 * (passkeys, una sesión abierta antes, una cookie compartida).
 */
class ExigirUsuarioDeLaEmpresaDelHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $empresa = HostEmpresa::actual();
        $user = $request->user();

        if ($empresa !== null && $user instanceof User && $user->empresa_id !== $empresa->id) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => __('Tu usuario no pertenece a esta empresa.')], 403);
            }

            return redirect()->route('login')->withErrors(['email' => __('Esta es la dirección de :empresa. Tu usuario no pertenece a esta empresa.', ['empresa' => $empresa->nombre])]);
        }

        return $next($request);
    }
}
