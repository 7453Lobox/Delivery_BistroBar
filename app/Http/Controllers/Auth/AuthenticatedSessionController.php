<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Mostrar formulario de login.
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Procesar intento de login.
     *
     * Los intentos se limitan con el limitador 'login' (ver AppServiceProvider).
     * Un usuario desactivado recibe el mismo mensaje que unas credenciales
     * incorrectas, para no revelar qué cuentas existen.
     */
    public function store(Request $request)
    {
        $credenciales = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $ok = Auth::attemptWhen(
            $credenciales,
            fn (User $user) => (bool) $user->activo,
            $request->boolean('remember')
        );

        if (! $ok) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Cerrar sesión.
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
