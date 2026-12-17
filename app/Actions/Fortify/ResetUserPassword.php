<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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
            'password'       => Hash::make($input['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();

        try {
            Mail::raw(
                "Hola {$user->name}, la contraseña de tu cuenta en CRM Delivery se cambió el "
                .now()->format('d/m/Y H:i').'. Si no fuiste tú, avisa de inmediato al administrador.',
                fn ($m) => $m->to($user->email)->subject('Tu contraseña de CRM Delivery cambió')
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar el aviso de cambio de contraseña: '.$e->getMessage());
        }
    }
}
