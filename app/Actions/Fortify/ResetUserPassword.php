<?php

namespace App\Actions\Fortify;

use App\Mail\CorreoTexto;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Restablece la contraseña olvidada (F1-04).
     *
     * Además de cambiarla: revoca los tokens de la API, invalida el "recordarme"
     * y avisa por correo. Las sesiones web abiertas se cierran solas porque la
     * contraseña cambió (middleware auth.session).
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();

        // F4-08: el aviso va en cola; si falla se reintenta y queda registrado.
        try {
            Mail::to($user->email)->queue(new CorreoTexto(
                __('Tu contraseña de CRM Delivery cambió'),
                __('Hola :nombre, la contraseña de tu cuenta en CRM Delivery se cambió el :fecha. Si no fuiste tú, avisa de inmediato al administrador.', [
                    'nombre' => $user->name,
                    'fecha' => now(config('app.zona_horaria_visual'))->format('d/m/Y h:i a'),
                ])
            ));
        } catch (\Throwable $e) {
            report($e); // el cambio de contraseña ya se hizo: no se revierte por el aviso
        }
    }
}
