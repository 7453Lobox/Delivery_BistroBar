<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invitaciones\AceptarInvitacionRequest;
use App\Models\User;
use App\Support\Invitacion;
use App\Support\LoginGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * F1-06: la persona invitada abre el enlace del correo y crea su contraseña.
 * Después entra por el login normal (con su doble factor, si su rol lo exige).
 */
class InvitacionController extends Controller
{
    public function mostrar(Request $request, string $invitado): View
    {
        $user = $this->invitado($invitado);

        if (! Invitacion::valida($request, $user)) {
            return view('auth.invitacion-vencida');
        }

        return view('auth.invitacion', ['usuario' => $user, 'conGoogle' => LoginGoogle::activo()]);
    }

    public function aceptar(AceptarInvitacionRequest $request, string $invitado): RedirectResponse|View
    {
        $user = $this->invitado($invitado);

        if (! Invitacion::valida($request, $user)) {
            return view('auth.invitacion-vencida');
        }

        $user->forceFill([
            'password' => $request->validated('password'),
            'invitado_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        activity('seguridad')->event('invitacion_aceptada')
            ->causedBy($user)->performedOn($user)
            ->log('aceptó la invitación y creó su contraseña');

        return redirect()->route('login')
            ->with('status', __('Listo, ya tienes contraseña. Entra con tu correo :correo.', ['correo' => $user->email]));
    }

    private function invitado(string $ulid): ?User
    {
        return User::where('ulid', $ulid)->first();
    }
}
