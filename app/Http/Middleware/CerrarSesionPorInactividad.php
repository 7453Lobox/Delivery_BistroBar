<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * F1-02: cierra la sesión web tras AUTH_INACTIVIDAD_MINUTOS sin uso
 * (30 por defecto; 0 lo desactiva). La API con tokens no se ve afectada.
 *
 * La ruta sesion.estado solo consulta el tiempo restante (no cuenta como
 * actividad), así el aviso del navegador funciona bien con varias pestañas.
 */
class CerrarSesionPorInactividad
{
    public const CLAVE = 'inactividad.ultima';

    public const CLAVE_USUARIO = 'inactividad.usuario';

    public function handle(Request $request, Closure $next): Response
    {
        $limite = self::limiteSegundos();
        $usuario = Auth::guard('web')->user();

        if ($limite <= 0 || ! $usuario || ! $request->hasSession()) {
            return $next($request);
        }

        $sesion = $request->session();
        $ultima = (int) $sesion->get(self::CLAVE, 0);

        // Una marca de otro usuario (o ninguna) empieza de cero.
        if ($sesion->get(self::CLAVE_USUARIO) !== $usuario->getAuthIdentifier()) {
            $ultima = 0;
        }

        if ($ultima > 0 && time() - $ultima > $limite) {
            activity('seguridad')->event('cierre_inactividad')
                ->causedBy($usuario)->performedOn($usuario)
                ->withProperties(['minutos' => intdiv($limite, 60)])
                ->log('sesión cerrada por inactividad');

            // logout() también borra la cookie de "Recordarme".
            Auth::guard('web')->logout();
            $sesion->invalidate();
            $sesion->regenerateToken();

            $mensaje = __('Tu sesión se cerró tras :minutos minutos sin actividad. Vuelve a iniciar sesión.', ['minutos' => intdiv($limite, 60)]);

            if ($request->expectsJson()) {
                // El aviso del navegador lleva al login: que el mensaje se vea allí.
                $sesion->flash('status', $mensaje);

                return response()->json(['message' => $mensaje, 'sesion_cerrada' => true], 401);
            }

            return redirect()->route('login')->with('status', $mensaje);
        }

        if (! $request->routeIs('sesion.estado')) {
            $sesion->put(self::CLAVE, time());
            $sesion->put(self::CLAVE_USUARIO, $usuario->getAuthIdentifier());
        }

        return $next($request);
    }

    public static function limiteSegundos(): int
    {
        return max(0, (int) config('auth.inactividad_minutos', 30)) * 60;
    }

    /** Segundos que le quedan a la sesión actual antes de cerrarse. */
    public static function restante(Request $request): int
    {
        $ultima = (int) $request->session()->get(self::CLAVE, time());

        return max(0, self::limiteSegundos() - (time() - $ultima));
    }
}
