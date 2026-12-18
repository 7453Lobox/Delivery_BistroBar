<?php

use App\Models\Repartidor;
use App\Models\User;
use App\Support\AbilitiesApi;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Permission\PermissionRegistrar;

/*
| F1-10..F1-13: seguridad de la API (límites, abilities, vencimiento y
| llaves de integración) y sin env() fuera de config/.
*/

beforeEach(fn () => sembrarRoles());

function loginApi($test, User $user, array $extra = [])
{
    // Sin doble factor (operador y repartidor no lo necesitan para la API)
    $user->forceFill(['two_factor_confirmed_at' => null])->save();

    return $test->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'device' => 'Teléfono'] + $extra);
}

function repartidorConFicha(): User
{
    $user = usuarioConRol('repartidor');
    Repartidor::forceCreate([
        'nombre' => 'Luis', 'apellido' => 'Pérez', 'dni' => (string) random_int(10000000, 99999999), 'telefono' => '3009876543',
        'estado' => 'disponible', 'activo' => true, 'total_entregas' => 0, 'user_id' => $user->id,
    ]);

    return $user;
}

/** Hace una petición con un token Bearer real, sin arrastrar la sesión de otras peticiones. */
function conToken($test, string $token)
{
    app('auth')->forgetGuards();

    return $test->withHeader('Authorization', 'Bearer '.$token);
}

// ---------- F1-10: límites ----------

it('todas las rutas de la API pasan por un límite de peticiones', function () {
    $grupoApi = app('router')->getMiddlewareGroups()['api'] ?? [];
    $grupoConLimite = collect($grupoApi)->contains(fn ($m) => is_string($m) && str_contains($m, 'throttle:api'));
    expect($grupoConLimite)->toBeTrue();

    $sinLimite = collect(Route::getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri(), 'api/'))
        ->reject(fn ($r) => collect($r->gatherMiddleware())->contains(fn ($m) => $m === 'api' || (is_string($m) && str_starts_with($m, 'throttle'))))
        ->map(fn ($r) => $r->uri())->values()->all();

    expect($sinLimite)->toBe([]);
});

it('todas las rutas protegidas de la API piden ability y permiso', function () {
    $sinProteger = collect(Route::getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri(), 'api/') && ! in_array($r->uri(), ['api/login', 'api/me', 'api/logout'], true))
        ->reject(function ($r) {
            $mw = collect($r->gatherMiddleware())->filter(fn ($m) => is_string($m));

            return $mw->contains(fn ($m) => str_starts_with($m, 'abilities:')) && $mw->contains(fn ($m) => str_starts_with($m, 'can:'));
        })
        ->map(fn ($r) => $r->uri())->values()->all();

    expect($sinProteger)->toBe([]);
});

it('el login de la API tiene límite de intentos', function () {
    $user = usuarioConRol('operador');
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'mala']);
    }

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
});

// ---------- F1-11: abilities ----------

it('el token del repartidor solo trae abilities de entregas', function () {
    $res = loginApi($this, repartidorConFicha())->assertOk();

    expect($res->json('abilities'))->toBe(['entregas:leer', 'entregas:actualizar', 'ubicacion:enviar']);
});

it('el token del operador trae catálogo, pedidos y lectura de entregas', function () {
    $res = loginApi($this, usuarioConRol('operador'))->assertOk();

    expect($res->json('abilities'))->toBe(['catalogo:leer', 'pedidos:leer', 'entregas:leer']);
});

it('el repartidor no puede leer el catálogo ni los pedidos con su token', function () {
    $token = loginApi($this, repartidorConFicha())->json('token');

    conToken($this, $token)->getJson('/api/productos')->assertForbidden();
    conToken($this, $token)->getJson('/api/pedidos')->assertForbidden();
    conToken($this, $token)->getJson('/api/repartidor/entregas')->assertOk();
});

it('un token sin la ability no sirve aunque el usuario tenga el permiso', function () {
    $user = usuarioConRol('admin');
    $token = $user->createToken('limitado', ['catalogo:leer'], now()->addDay())->plainTextToken;

    conToken($this, $token)->getJson('/api/productos')->assertOk();
    conToken($this, $token)->getJson('/api/pedidos')->assertForbidden();
});

it('si al usuario le quitan el permiso, su token deja de servir para eso', function () {
    $user = usuarioConRol('operador');
    $token = loginApi($this, $user)->json('token');
    conToken($this, $token)->getJson('/api/productos')->assertOk();

    $user->syncRoles(['repartidor']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    conToken($this, $token)->getJson('/api/productos')->assertForbidden();
});

it('las abilities se derivan de los permisos', function () {
    expect(AbilitiesApi::paraUsuario(usuarioConRol('super-admin')))->toBe(array_keys(AbilitiesApi::TODAS));
});

// ---------- F1-12: vencimiento ----------

it('el token de la app vence según API_TOKEN_DIAS', function () {
    config(['auth.api_token_dias' => 7]);

    $res = loginApi($this, usuarioConRol('operador'))->assertOk();
    $token = PersonalAccessToken::findToken($res->json('token'));

    expect($token->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()))->toBeTrue()
        ->and($res->json('expira'))->not->toBeNull()
        ->and($token->name)->toBe('app: Teléfono')
        ->and($res->json('token'))->toContain('|crmd_'); // prefijo para escáneres de secretos
});

it('un token vencido ya no sirve', function () {
    $token = usuarioConRol('operador')->createToken('viejo', ['*'], now()->subMinute())->plainTextToken;

    conToken($this, $token)->getJson('/api/me')->assertUnauthorized();
});

it('/me informa las abilities y el vencimiento del token', function () {
    $token = loginApi($this, usuarioConRol('operador'))->json('token');

    conToken($this, $token)->getJson('/api/me')->assertOk()
        ->assertJsonPath('token.abilities', ['catalogo:leer', 'pedidos:leer', 'entregas:leer'])
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.two_factor_secret');
});

it('logout revoca solo el token usado', function () {
    $user = usuarioConRol('operador');
    $t1 = loginApi($this, $user)->json('token');
    loginApi($this, $user);

    conToken($this, $t1)->postJson('/api/logout')->assertOk();

    expect($user->tokens()->count())->toBe(1)
        ->and(PersonalAccessToken::findToken($t1))->toBeNull();
});

it('la migración pone vencimiento a los tokens viejos sin fecha', function () {
    $user = usuarioConRol('operador');
    $user->createToken('viejo');
    expect($user->tokens()->first()->expires_at)->toBeNull();

    (require database_path('migrations/2026_12_18_100000_vencer_tokens_api_sin_fecha.php'))->up();

    expect($user->tokens()->first()->expires_at)->not->toBeNull();
});

it('se programa la limpieza de tokens vencidos', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('sanctum:prune-expired');
});

// ---------- F1-13: llaves de integración ----------

it('la pantalla de integraciones pide confirmar la contraseña', function () {
    $this->actingAs(usuarioConRol('admin'))->get(route('integraciones.index'))
        ->assertRedirect(route('password.confirm'));
});

it('solo admin y super-admin gestionan integraciones', function (string $rol, int $estado) {
    $this->actingAs(usuarioConRol($rol))->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('integraciones.index'))->assertStatus($estado);
})->with([['super-admin', 200], ['admin', 200], ['operador', 403], ['repartidor', 403]]);

it('crea una llave que se muestra una vez y se guarda como hash', function () {
    $admin = usuarioConRol('admin');

    $res = $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('integraciones.store'), ['nombre' => 'Tienda web', 'abilities' => ['catalogo:leer'], 'dias' => 90])
        ->assertRedirect(route('integraciones.index'));

    $llave = session('llave_nueva');
    $guardado = $admin->tokens()->first();

    expect($llave)->toStartWith($guardado->id.'|crmd_')
        ->and($guardado->token)->toBe(hash('sha256', explode('|', $llave, 2)[1])) // solo el hash
        ->and($guardado->name)->toBe('integración: Tienda web')
        ->and($guardado->abilities)->toBe(['catalogo:leer'])
        ->and($guardado->expires_at->isAfter(now()->addDays(89)))->toBeTrue();
    $this->assertDatabaseHas('activity_log', ['event' => 'llave_api_creada']);

    // Se muestra en la pantalla siguiente a crearla, y nunca más
    $this->get(route('integraciones.index'))->assertSee($llave);
    $this->get(route('integraciones.index'))->assertSee('Tienda web')->assertDontSee($llave);

    // La llave sirve para el catálogo y nada más
    conToken($this, $llave)->getJson('/api/productos')->assertOk();
    conToken($this, $llave)->getJson('/api/pedidos')->assertForbidden();
});

it('no permite abilities de repartidor en una llave de integración', function () {
    $this->actingAs(usuarioConRol('admin'))
        ->post(route('integraciones.store'), ['nombre' => 'X', 'abilities' => ['ubicacion:enviar'], 'dias' => 30])
        ->assertSessionHasErrors('abilities.0');
});

it('exige un vencimiento de la lista (máximo un año)', function () {
    $this->actingAs(usuarioConRol('admin'))
        ->post(route('integraciones.store'), ['nombre' => 'X', 'abilities' => ['catalogo:leer'], 'dias' => 5000])
        ->assertSessionHasErrors('dias');
});

it('revoca una llave y deja de funcionar', function () {
    $admin = usuarioConRol('admin');
    $nuevo = $admin->createToken('integración: Contabilidad', ['pedidos:leer'], now()->addDays(30));

    $this->actingAs($admin)->delete(route('integraciones.destroy', $nuevo->accessToken->id))
        ->assertSessionHas('success');

    expect(PersonalAccessToken::find($nuevo->accessToken->id))->toBeNull();
    $this->assertDatabaseHas('activity_log', ['event' => 'llave_api_revocada']);
});

it('la pantalla de integraciones no puede revocar tokens de la app', function () {
    $user = usuarioConRol('operador');
    $app = $user->createToken('app: Teléfono', ['pedidos:leer'], now()->addDays(30));

    $this->actingAs(usuarioConRol('admin'))->delete(route('integraciones.destroy', $app->accessToken->id))
        ->assertNotFound();
});

// ---------- env() solo en config/ ----------

it('no hay env() fuera de config/', function () {
    $archivos = array_merge(
        glob(app_path('{,*/,*/*/,*/*/*/}*.php'), GLOB_BRACE),
        glob(base_path('routes/*.php')),
        glob(base_path('bootstrap/*.php')),
        glob(database_path('{migrations,seeders}/*.php'), GLOB_BRACE),
    );

    $conEnv = collect($archivos)
        ->filter(fn ($f) => preg_match('/(?<![\w>:$])env\(/', preg_replace('#//.*|/\*.*?\*/#s', '', file_get_contents($f))))
        ->map(fn ($f) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $f))
        ->values()->all();

    expect($conEnv)->toBe([]);
});

it('los proxies de confianza se leen de la configuración', function () {
    expect(config('app.proxies_confiables'))->toContain('173.245.48.0/20')->toContain('127.0.0.1');
});
