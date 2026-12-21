<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\InvitacionUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * F1-06: invitación por correo a un usuario nuevo.
 *
 * El admin crea el usuario sin contraseña y la persona recibe un enlace firmado
 * para crear la suya (o entra con Google si su cuenta tiene ese correo).
 *
 * El enlace:
 *  - vence a los AUTH_INVITACION_DIAS días (7 por defecto);
 *  - sirve una sola vez: lleva una huella de la contraseña actual, que cambia
 *    al crear la nueva (o si la persona la restablece por su cuenta);
 *  - apunta a la dirección desde la que se invitó (la principal o la de la
 *    empresa); la firma es relativa (no incluye el dominio), así que también
 *    sirve en la principal. En la dirección de otra empresa no sirve.
 */
final class Invitacion
{
    public static function dias(): int
    {
        return max(1, (int) config('auth.invitacion_dias', 7));
    }

    /** Envía (o reenvía) la invitación y la deja pendiente. */
    public static function enviar(User $user): void
    {
        $user->forceFill(['invitado_at' => now()])->save();

        try {
            $user->notify(new InvitacionUsuario(self::enlace($user), $user->empresa_id !== null ? $user->empresa->nombre : Marca::actual()['nombre']));

            activity('seguridad')->event('invitacion_enviada')
                ->causedBy(auth()->user())->performedOn($user)
                ->withProperties(['correo' => $user->email])
                ->log('envió una invitación por correo');
        } catch (\Throwable $e) {
            report($e);

            activity('seguridad')->event('invitacion_fallida')
                ->causedBy(auth()->user())->performedOn($user)
                ->withProperties(['error' => mb_substr($e->getMessage(), 0, 200)])
                ->log('no se pudo enviar la invitación');
        }
    }

    /** Usuario nuevo invitado: contraseña al azar que nadie conoce hasta crear la suya. */
    public static function contrasenaProvisional(): string
    {
        return Str::password(40);
    }

    public static function enlace(User $user): string
    {
        $relativa = URL::temporarySignedRoute('invitacion.mostrar', now()->addDays(self::dias()), [
            'invitado' => $user->ulid,
            'h' => self::huella($user),
        ], absolute: false);

        return self::base().$relativa;
    }

    /**
     * Dirección del enlace: la misma que está usando quien invita (sabemos que
     * existe). Una empresa puede tener subdominio sin registro DNS todavía, así
     * que no se arma la dirección propia a ciegas. En consola, Laravel arma la
     * petición con APP_URL.
     */
    private static function base(): string
    {
        $host = app()->bound('request') ? request()->getSchemeAndHttpHost() : '';

        return rtrim($host !== '' ? $host : (string) config('app.url'), '/');
    }

    /** El enlace de la petición es válido para este usuario. */
    public static function valida(Request $request, ?User $user): bool
    {
        return $user !== null
            && $user->invitado_at !== null
            && $user->puedeEntrar()
            && $request->hasValidSignature(absolute: false)
            && hash_equals(self::huella($user), (string) $request->query('h'))
            && (HostEmpresa::actual() === null || HostEmpresa::actual()->id === $user->empresa_id);
    }

    /** Cambia cuando cambia la contraseña: el enlace deja de servir después de usarlo. */
    private static function huella(User $user): string
    {
        return substr(hash_hmac('sha256', 'invitacion|'.$user->getKey().'|'.$user->password, (string) config('app.key')), 0, 32);
    }
}
