<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CerrarSesionPorInactividad;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Mostrar formulario de perfil.
     */
    public function edit(Request $request)
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'sesiones' => $this->sesiones($request),
            'passkeys' => $request->user()->passkeys()->latest()->get(),
        ]);
    }

    /**
     * Actualizar datos del perfil.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        $user->fill($request->only('name', 'telefono'));
        $user->save();

        return back()->with('status', 'profile-updated');
    }

    /**
     * Cambiar contraseña del perfil.
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'new_password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->new_password),
        ]);

        return back()->with('status', 'password-updated');
    }

    /**
     * F1-02: cierra la sesión en todos los demás navegadores y equipos.
     * Pide la contraseña. Opcionalmente revoca también los tokens de la app.
     */
    public function cerrarOtrasSesiones(Request $request)
    {
        $request->validate([
            'password_sesiones' => ['required', 'current_password'],
        ], [
            'password_sesiones.required' => 'Escribe tu contraseña para confirmar.',
            'password_sesiones.current_password' => 'La contraseña no es correcta.',
        ]);

        $user = $request->user();

        // Cambia la huella de la contraseña: el middleware auth.session expulsa
        // a las demás sesiones en su siguiente petición.
        Auth::logoutOtherDevices($request->password_sesiones);

        // Con sesiones en base de datos, además se borran ya.
        $borradas = 0;
        if (config('session.driver') === 'database') {
            $borradas = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $tokens = 0;
        if ($request->boolean('tambien_app')) {
            $tokens = $user->tokens()->count();
            $user->tokens()->delete();
        }

        activity('seguridad')->event('cierre_otros_dispositivos')
            ->causedBy($user)->performedOn($user)
            ->withProperties(['sesiones' => $borradas, 'tokens_app' => $tokens])
            ->log('cerró la sesión en sus otros dispositivos');

        return back()->with('status', 'sessions-closed');
    }

    /** F1-02: segundos que le quedan a la sesión antes del cierre por inactividad. */
    public function estadoSesion(Request $request)
    {
        return response()->json(['restante' => CerrarSesionPorInactividad::restante($request)]);
    }

    /** Sesiones abiertas del usuario (solo con sesiones en base de datos). */
    private function sesiones(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($s) => (object) [
                'dispositivo' => self::describirNavegador((string) $s->user_agent),
                'ip' => $s->ip_address,
                'actual' => $s->id === $request->session()->getId(),
                'ultima' => Carbon::createFromTimestamp($s->last_activity)->timezone(config('app.zona_horaria_visual')),
            ]);
    }

    /** "Chrome en Windows", "Safari en iPhone"... a partir del user agent. */
    public static function describirNavegador(string $agente): string
    {
        $navegador = match (true) {
            str_contains($agente, 'Edg/') => 'Edge',
            str_contains($agente, 'OPR/') || str_contains($agente, 'Opera') => 'Opera',
            str_contains($agente, 'Firefox/') => 'Firefox',
            str_contains($agente, 'Chrome/') => 'Chrome',
            str_contains($agente, 'Safari/') => 'Safari',
            $agente === '' => 'Navegador desconocido',
            default => 'Otro navegador',
        };

        $sistema = match (true) {
            str_contains($agente, 'Android') => 'Android',
            str_contains($agente, 'iPhone') => 'iPhone',
            str_contains($agente, 'iPad') => 'iPad',
            str_contains($agente, 'Windows') => 'Windows',
            str_contains($agente, 'Mac OS') => 'Mac',
            str_contains($agente, 'Linux') => 'Linux',
            default => null,
        };

        return $sistema ? "{$navegador} en {$sistema}" : $navegador;
    }
}
