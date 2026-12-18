<?php

use App\Http\Controllers\ProfileController;
use App\Http\Middleware\CerrarSesionPorInactividad as Inactividad;
use Illuminate\Support\Facades\DB;

/*
| F1-02: cierre de sesión por inactividad y "cerrar sesión en otros dispositivos".
*/

beforeEach(function () {
    sembrarRoles();
    config(['auth.inactividad_minutos' => 30]);
    $this->user = usuarioConRol('operador');
});

/** Sesión cuya última actividad fue hace $minutos. */
function inactivoDesde(int $minutos, int $userId): array
{
    return [Inactividad::CLAVE => time() - $minutos * 60, Inactividad::CLAVE_USUARIO => $userId];
}

// ---------- Inactividad ----------

it('cierra la sesión tras 30 minutos sin actividad', function () {
    $this->actingAs($this->user)
        ->withSession(inactivoDesde(31, $this->user->id))
        ->get(route('pedidos.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', fn ($m) => str_contains($m, '30 minutos sin actividad'));

    $this->assertGuest();
    $this->assertDatabaseHas('activity_log', ['log_name' => 'seguridad', 'event' => 'cierre_inactividad']);
});

it('deja seguir a quien tuvo actividad reciente y renueva el plazo', function () {
    $this->actingAs($this->user)
        ->withSession(inactivoDesde(29, $this->user->id))
        ->get(route('pedidos.index'))
        ->assertOk()
        ->assertSessionHas(Inactividad::CLAVE, fn ($t) => $t >= time() - 5);

    $this->assertAuthenticatedAs($this->user);
});

it('responde 401 a las peticiones JSON de una sesión vencida', function () {
    $this->actingAs($this->user)
        ->withSession(inactivoDesde(45, $this->user->id))
        ->getJson(route('sesion.estado'))
        ->assertStatus(401)
        ->assertJson(['sesion_cerrada' => true]);

    $this->assertGuest();
});

it('consultar el estado no cuenta como actividad', function () {
    $hace10 = time() - 600;

    $this->actingAs($this->user)
        ->withSession([Inactividad::CLAVE => $hace10, Inactividad::CLAVE_USUARIO => $this->user->id])
        ->getJson(route('sesion.estado'))
        ->assertOk()
        ->assertJson(fn ($json) => $json->where('restante', fn ($r) => $r > 1150 && $r <= 1200))
        ->assertSessionHas(Inactividad::CLAVE, $hace10);
});

it('"Seguir conectado" renueva el plazo completo', function () {
    $this->actingAs($this->user)
        ->withSession(inactivoDesde(29, $this->user->id))
        ->postJson(route('sesion.mantener'))
        ->assertOk()
        ->assertJson(fn ($json) => $json->where('restante', fn ($r) => $r >= 1795));
});

it('con 0 minutos el cierre por inactividad está desactivado', function () {
    config(['auth.inactividad_minutos' => 0]);

    $this->actingAs($this->user)
        ->withSession(inactivoDesde(600, $this->user->id))
        ->get(route('pedidos.index'))
        ->assertOk();
});

it('una marca de otro usuario no expulsa al que acaba de entrar', function () {
    $this->actingAs($this->user)
        ->withSession(inactivoDesde(90, 999999))
        ->get(route('pedidos.index'))
        ->assertOk();
});

it('el layout incluye el aviso de inactividad', function () {
    $this->actingAs($this->user)->get(route('pedidos.index'))
        ->assertSee('id="modalInactividad"', false)
        ->assertSee('Seguir conectado');
});

// ---------- Otros dispositivos ----------

function sesionGuardada(string $id, int $userId, string $agente = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0'): void
{
    DB::table('sessions')->insert([
        'id' => $id, 'user_id' => $userId, 'ip_address' => '10.0.0.'.random_int(1, 200),
        'user_agent' => $agente, 'payload' => '', 'last_activity' => time() - 300,
    ]);
}

it('cierra las demás sesiones con la contraseña correcta', function () {
    config(['session.driver' => 'database']);
    sesionGuardada('otra-1', $this->user->id);
    sesionGuardada('otra-2', $this->user->id);
    $ajeno = usuarioConRol('operador');
    sesionGuardada('ajena', $ajeno->id);
    $huellaAntes = $this->user->fresh()->password;

    $this->actingAs($this->user)
        ->post(route('profile.sesiones.cerrar'), ['password_sesiones' => 'password'])
        ->assertSessionHas('status', 'sessions-closed');

    expect(DB::table('sessions')->whereIn('id', ['otra-1', 'otra-2'])->count())->toBe(0)
        ->and(DB::table('sessions')->where('id', 'ajena')->exists())->toBeTrue()
        ->and($this->user->fresh()->password)->not->toBe($huellaAntes); // auth.session expulsa a las demás
    $this->assertDatabaseHas('activity_log', ['event' => 'cierre_otros_dispositivos']);
});

it('no cierra nada si la contraseña es incorrecta', function () {
    sesionGuardada('otra-1', $this->user->id);
    $huellaAntes = $this->user->fresh()->password;

    $this->actingAs($this->user)
        ->post(route('profile.sesiones.cerrar'), ['password_sesiones' => 'incorrecta'])
        ->assertSessionHasErrors('password_sesiones');

    expect(DB::table('sessions')->where('id', 'otra-1')->exists())->toBeTrue()
        ->and($this->user->fresh()->password)->toBe($huellaAntes);
});

it('puede revocar también los tokens de la app', function () {
    $this->user->createToken('app-repartidor');
    $this->user->createToken('integracion');

    $this->actingAs($this->user)
        ->post(route('profile.sesiones.cerrar'), ['password_sesiones' => 'password', 'tambien_app' => '1'])
        ->assertSessionHas('status', 'sessions-closed');

    expect($this->user->tokens()->count())->toBe(0);
});

it('sin marcar la casilla los tokens de la app siguen activos', function () {
    $this->user->createToken('app-repartidor');

    $this->actingAs($this->user)
        ->post(route('profile.sesiones.cerrar'), ['password_sesiones' => 'password']);

    expect($this->user->tokens()->count())->toBe(1);
});

it('el perfil lista las sesiones abiertas', function () {
    config(['session.driver' => 'database']);
    sesionGuardada('iphone', $this->user->id, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1');

    $this->actingAs($this->user)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Sesiones abiertas')
        ->assertSee('Safari en iPhone');
});

it('describe el navegador de forma legible', function (string $agente, string $esperado) {
    expect(ProfileController::describirNavegador($agente))->toBe($esperado);
})->with([
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36', 'Chrome en Windows'],
    ['Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/124.0 Safari/537.36 Edg/124.0', 'Edge en Windows'],
    ['Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/124.0 Mobile Safari/537.36', 'Chrome en Android'],
    ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0; rv:125.0) Gecko/20100101 Firefox/125.0', 'Firefox en Mac'],
    ['', 'Navegador desconocido'],
]);
