<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Repartidor;
use App\Models\User;
use App\Support\AbilitiesApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\PersonalAccessToken;

class AuthApiController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device' => 'nullable|string|max:60',
            'codigo' => 'nullable|string|max:20',
        ]);

        $user = User::where('email', $request->email)->first();

        // Usuario inexistente, contraseña incorrecta o usuario desactivado:
        // siempre el mismo mensaje, para no revelar qué cuentas existen.
        if (! $user || ! Hash::check($request->password, $user->password) || ! $user->activo) {
            activity('seguridad')->event('login_fallido')
                ->withProperties(['correo' => mb_substr((string) $request->email, 0, 120)])
                ->log('intento de inicio de sesión fallido (API)');

            throw ValidationException::withMessages(['email' => ['Credenciales inválidas.']]);
        }

        // Doble factor también en la API (F1-05)
        if ($user->two_factor_confirmed_at) {
            $codigo = preg_replace('/\s+/', '', (string) $request->input('codigo'));
            $valido = $codigo !== '' && app(TwoFactorAuthenticationProvider::class)->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                $codigo
            );

            if (! $valido) {
                activity('seguridad')->event('2fa_fallido')->causedBy($user)->performedOn($user)
                    ->log('código de doble factor incorrecto (API)');

                return response()->json([
                    'message' => 'Se requiere el código de verificación en dos pasos.',
                    'requiere_2fa' => true,
                ], 422);
            }
        } elseif (config('auth.exigir_2fa') && $user->hasAnyRole(config('auth.roles_con_2fa'))) {
            return response()->json([
                'message' => 'Tu rol requiere doble factor. Actívalo desde tu perfil en la web antes de usar la API.',
            ], 403);
        }

        // F1-11/F1-12: solo las abilities que permite su rol, y con vencimiento.
        $abilities = AbilitiesApi::paraUsuario($user);
        $vence = now()->addDays(max(1, (int) config('auth.api_token_dias', 30)));
        $token = $user->createToken(
            'app: '.mb_substr((string) ($request->device ?? 'mobile'), 0, 60),
            $abilities,
            $vence
        )->plainTextToken;

        activity('seguridad')->event('inicio_sesion')->causedBy($user)->performedOn($user)
            ->withProperties(['dispositivo' => mb_substr((string) ($request->device ?? 'mobile'), 0, 60)])
            ->log('inició sesión (API)');
        $repartidor = Repartidor::where('user_id', $user->id)->first();

        return response()->json([
            'token' => $token,
            'expira' => $vence->toIso8601String(),
            'abilities' => $abilities,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
            'repartidor' => $repartidor ? [
                'id' => $repartidor->id,
                'nombre' => $repartidor->nombre,
                'estado' => $repartidor->estado,
                'telefono' => $repartidor->telefono,
            ] : null,
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        // Con sesión web (SPA) es un TransientToken, no un token guardado.
        /** @var \Laravel\Sanctum\Contracts\HasAbilities|null $token */
        $token = $user->currentAccessToken();
        $esToken = $token instanceof PersonalAccessToken;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
            'token' => $esToken ? [
                'nombre' => $token->name,
                'abilities' => $token->abilities,
                'expira' => $token->expires_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function logout(Request $request)
    {
        /** @var \Laravel\Sanctum\Contracts\HasAbilities|null $token */
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['ok' => true]);
    }
}
