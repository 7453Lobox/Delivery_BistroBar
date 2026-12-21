<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/**
 * Eventos de seguridad en la bitácora (log "seguridad"):
 * inicios y cierres de sesión, intentos fallidos, restablecimiento de
 * contraseña y cambios del doble factor.
 */
class RegistrarEventosSeguridad
{
    public function subscribe(Dispatcher $events): array
    {
        $mapa = [
            Login::class => 'login',
            Logout::class => 'logout',
            Failed::class => 'fallido',
            PasswordReset::class => 'restablecida',
        ];

        $fortify = [
            'Laravel\Fortify\Events\TwoFactorAuthenticationEnabled' => 'dosfa_habilitado',
            'Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed' => 'dosfa_confirmado',
            'Laravel\Fortify\Events\TwoFactorAuthenticationDisabled' => 'dosfa_desactivado',
            'Laravel\Fortify\Events\RecoveryCodesGenerated' => 'codigos_regenerados',
            'Laravel\Fortify\Events\RecoveryCodeReplaced' => 'codigo_recuperacion_usado',
            'Laravel\Fortify\Events\TwoFactorAuthenticationFailed' => 'dosfa_fallido',
            // Passkeys (F1-07)
            'Laravel\Passkeys\Events\PasskeyRegistered' => 'passkey_registrada',
            'Laravel\Passkeys\Events\PasskeyDeleted' => 'passkey_eliminada',
            'Laravel\Passkeys\Events\PasskeyVerified' => 'passkey_usada',
        ];

        foreach ($fortify as $clase => $metodo) {
            if (class_exists($clase)) {
                $mapa[$clase] = $metodo;
            }
        }

        return $mapa;
    }

    public function login(Login $e): void
    {
        $this->registrar('inicio_sesion', 'inició sesión', $e->user);

        // F1-06: al entrar por primera vez (contraseña, Google o passkey) la invitación deja de estar pendiente.
        if ($e->user instanceof User && $e->user->invitado_at !== null) {
            $e->user->forceFill(['invitado_at' => null])->save();
        }
    }

    public function logout(Logout $e): void
    {
        if ($e->user) {
            $this->registrar('cierre_sesion', 'cerró sesión', $e->user);
        }
    }

    public function fallido(Failed $e): void
    {
        // Solo el correo intentado; nunca la contraseña.
        $this->registrar('login_fallido', 'intento de inicio de sesión fallido', $e->user, [
            'correo' => mb_substr((string) ($e->credentials['email'] ?? ''), 0, 120),
        ]);
    }

    public function restablecida(PasswordReset $e): void
    {
        $this->registrar('clave_restablecida', 'restableció su contraseña', $e->user);
    }

    public function dosfa_habilitado($e): void
    {
        $this->registrar('2fa_iniciado', 'empezó a activar el doble factor', $e->user);
    }

    public function dosfa_confirmado($e): void
    {
        $this->registrar('2fa_activado', 'activó el doble factor', $e->user);
    }

    public function dosfa_desactivado($e): void
    {
        $this->registrar('2fa_desactivado', 'desactivó el doble factor', $e->user);
    }

    public function codigos_regenerados($e): void
    {
        $this->registrar('2fa_codigos', 'generó nuevos códigos de recuperación', $e->user);
    }

    public function codigo_recuperacion_usado($e): void
    {
        $this->registrar('2fa_codigo_recuperacion', 'entró con un código de recuperación', $e->user);
    }

    public function dosfa_fallido($e): void
    {
        $this->registrar('2fa_fallido', 'código de doble factor incorrecto', $e->user);
    }

    public function passkey_registrada($e): void
    {
        $this->registrar('passkey_agregada', 'agregó una passkey', $e->user, ['nombre' => $e->passkey->name]);
    }

    public function passkey_eliminada($e): void
    {
        $this->registrar('passkey_eliminada', 'eliminó una passkey', $e->user, ['nombre' => $e->passkey->name]);
    }

    public function passkey_usada($e): void
    {
        // Al entrar, el evento Login ya deja "inició sesión"; aquí se anota con qué passkey.
        $alEntrar = request()->routeIs('passkey.login');
        $this->registrar(
            $alEntrar ? 'passkey_login' : 'passkey_confirmacion',
            $alEntrar ? 'entró con passkey' : 'confirmó su identidad con passkey',
            $e->user,
            ['nombre' => $e->passkey->name]
        );
    }

    private function registrar(string $evento, string $descripcion, $usuario = null, array $extra = []): void
    {
        $log = activity('seguridad')->event($evento)->withProperties($extra);

        if ($usuario) {
            $log->causedBy($usuario)->performedOn($usuario);
        }

        $log->log($descripcion);
    }
}
