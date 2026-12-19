<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\RespuestaEnlaceRecuperacion;
use App\Models\User;
use App\Support\HostEmpresa;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // F1-04: "olvidé mi contraseña" responde igual exista o no el correo.
        $this->app->singleton(
            FailedPasswordResetLinkRequestResponse::class,
            RespuestaEnlaceRecuperacion::class,
        );
        $this->app->singleton(
            SuccessfulPasswordResetLinkRequestResponse::class,
            RespuestaEnlaceRecuperacion::class,
        );
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Login: solo usuarios activos (F0-01). Un usuario inactivo recibe el mismo
        // mensaje que unas credenciales incorrectas.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input(Fortify::username()))->first();

            // En la dirección de una empresa solo entran sus usuarios (mismo mensaje que una
            // contraseña errada: no se revela que el correo existe en otra empresa).
            $empresaHost = HostEmpresa::actual();
            if ($user && $empresaHost && $user->empresa_id !== $empresaHost->id) {
                return null;
            }

            if ($user && $user->puedeEntrar() && Hash::check((string) $request->input('password'), $user->password)) {
                return $user;
            }

            return null;
        });

        // Vistas (Bootstrap, en español)
        // Passkeys (F1-07): un usuario desactivado tampoco entra con passkey.
        Passkeys::authorizeLoginUsing(
            fn (Request $request, $user) => $user instanceof User && $user->puedeEntrar()
                && (HostEmpresa::actual() === null || HostEmpresa::actual()->id === $user->empresa_id)
        );

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        // El limitador 'login' (5 por minuto por correo e IP) se define en AppServiceProvider.

        // Código de doble factor: 5 intentos por minuto por intento de login.
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id').'|'.$request->ip());
        });

        // Recuperar contraseña: el broker de Laravel permite una solicitud por correo
        // cada 60 segundos (config/auth.php, passwords.users.throttle).
    }
}
