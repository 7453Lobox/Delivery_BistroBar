<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\User;
use App\Support\HostEmpresa;
use App\Support\LoginGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Symfony\Component\HttpFoundation\RedirectResponse as RedireccionExterna;

/**
 * F1-06: entrar con Google, solo para usuarios ya invitados.
 *
 * Reglas:
 *  - el correo de Google debe estar verificado y ser el de un usuario existente,
 *    activo y de una empresa que puede operar (User::puedeEntrar);
 *  - la primera vez se vincula la cuenta de Google (su "sub"); después solo
 *    entra esa misma cuenta, aunque otra tenga el mismo correo;
 *  - en la dirección de una empresa solo entran sus usuarios;
 *  - si el usuario tiene doble factor, se le pide igual: Google no lo reemplaza;
 *  - nunca crea usuarios ni toca roles.
 */
class GoogleController extends Controller
{
    private const SESION_EMPRESA = 'login_google.empresa';

    /** Botón "Entrar con Google": va a Google (siempre desde la dirección principal). */
    public function redirigir(Request $request): RedirectResponse|RedireccionExterna
    {
        abort_unless(LoginGoogle::activo(), 404);

        // Desde la dirección de una empresa, el viaje empieza en la principal.
        $empresaHost = HostEmpresa::actual();
        if ($empresaHost !== null) {
            return redirect()->away(LoginGoogle::urlPrincipal('auth/google?empresa='.urlencode($empresaHost->subdominio)));
        }

        $empresa = null;
        $subdominio = $request->query('empresa');
        if (is_string($subdominio) && $subdominio !== '' && HostEmpresa::patron() !== null) {
            $empresa = Empresa::where('subdominio', strtolower($subdominio))->first();
        }
        $request->session()->put(self::SESION_EMPRESA, $empresa?->id);

        return $this->google()->with(['prompt' => 'select_account'])->redirect();
    }

    /** Google devuelve al usuario aquí (dirección principal). */
    public function regreso(Request $request): RedirectResponse
    {
        abort_unless(LoginGoogle::activo(), 404);

        $empresaId = $request->session()->pull(self::SESION_EMPRESA);
        $empresa = $empresaId ? Empresa::find($empresaId) : null;

        // Canceló en la pantalla de Google.
        if ($request->filled('error')) {
            return $this->volverAlLogin($empresa, __('Se canceló el ingreso con Google.'));
        }

        try {
            /** @var UsuarioGoogle $google */
            $google = $this->google()->user();
        } catch (InvalidStateException) {
            return $this->volverAlLogin($empresa, __('El ingreso con Google expiró. Inténtalo de nuevo.'));
        } catch (\Throwable $e) {
            report($e);

            return $this->volverAlLogin($empresa, __('No pudimos comunicarnos con Google. Inténtalo de nuevo.'));
        }

        $correo = mb_strtolower(trim((string) $google->getEmail()));
        $verificado = filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $user = ($correo !== '' && $verificado) ? User::where('email', $correo)->first() : null;

        $permitido = $user !== null
            && $user->puedeEntrar()
            && ($user->google_id === null || hash_equals($user->google_id, (string) $google->getId()))
            && ($empresa === null || $user->empresa_id === $empresa->id);

        if (! $permitido) {
            $log = activity('seguridad')->event('google_rechazado')
                ->withProperties(['correo' => mb_substr($correo, 0, 120)]);
            if ($user !== null) {
                $log->causedBy($user)->performedOn($user);
            }
            $log->log('intento de entrar con Google rechazado');

            return $this->volverAlLogin($empresa, __('Esa cuenta de Google no tiene acceso. Pide a tu administrador que te invite con ese correo.'));
        }

        // Primera vez: se vincula la cuenta de Google.
        if ($user->google_id === null) {
            $user->forceFill(['google_id' => (string) $google->getId(), 'google_vinculado_at' => now()])->save();
            activity('seguridad')->event('google_vinculado')
                ->causedBy($user)->performedOn($user)
                ->withProperties(['correo' => $correo])
                ->log('vinculó su cuenta de Google');
        }

        // Empezó en la dirección de su empresa: se pasa allá con un enlace de un solo uso.
        if ($empresa !== null && ($url = HostEmpresa::url($empresa, 'auth/google/entrar/'.$this->tokenDeEntrada($user, $empresa))) !== null) {
            return redirect()->away($url);
        }

        return $this->iniciarSesion($request, $user);
    }

    /** Llegada a la dirección de la empresa con el enlace de un solo uso. */
    public function entrar(Request $request, string $token): RedirectResponse
    {
        $datos = Cache::pull(LoginGoogle::CACHE.hash('sha256', $token));
        $empresaHost = HostEmpresa::actual();

        $user = is_array($datos) ? User::find($datos['user']) : null;
        if ($user === null || $empresaHost === null || $empresaHost->id !== $datos['empresa']
            || $user->empresa_id !== $empresaHost->id || ! $user->puedeEntrar()) {
            return redirect()->route('login')->withErrors(['email' => __('El ingreso con Google expiró. Inténtalo de nuevo.')]);
        }

        return $this->iniciarSesion($request, $user);
    }

    /** Proveedor de Google con la dirección de regreso registrada. */
    private function google(): AbstractProvider
    {
        $proveedor = Socialite::driver('google');
        if (! $proveedor instanceof AbstractProvider) {
            throw new \LogicException('El proveedor de Google de Socialite no es OAuth 2.');
        }

        return $proveedor->redirectUrl(LoginGoogle::urlRegreso());
    }

    private function tokenDeEntrada(User $user, Empresa $empresa): string
    {
        $token = Str::random(48);
        Cache::put(LoginGoogle::CACHE.hash('sha256', $token), ['user' => $user->id, 'empresa' => $empresa->id], LoginGoogle::VIGENCIA);

        return $token;
    }

    private function iniciarSesion(Request $request, User $user): RedirectResponse
    {
        activity('seguridad')->event('google_login')
            ->causedBy($user)->performedOn($user)
            ->log('se identificó con Google');

        // Con doble factor activado, Google no lo reemplaza: se pide el código.
        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    private function volverAlLogin(?Empresa $empresa, string $mensaje): RedirectResponse
    {
        // Si empezó en la dirección de una empresa, vuelve a su login (el error no
        // viaja entre direcciones: allá se muestra uno general).
        $url = $empresa ? HostEmpresa::url($empresa, 'login?google=error') : null;

        return $url !== null
            ? redirect()->away($url)
            : redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
