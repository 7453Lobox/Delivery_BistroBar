<?php

use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\User;
use App\Notifications\InvitacionUsuario;
use Illuminate\Support\Facades\Notification;

/*
| F1-06: invitación por correo. El admin crea el usuario sin contraseña y la
| persona crea la suya con un enlace firmado, que vence y sirve una sola vez.
*/

beforeEach(function () {
    sembrarRoles();
    Notification::fake();
    config(['app.url' => 'http://localhost']);
    $this->admin = usuarioConRol('admin');
});

function invitarA(object $test, string $correo = 'nuevo@ejemplo.com', string $rol = 'operador'): User
{
    $test->actingAs($test->admin)->post(route('usuarios.store'), [
        'name' => 'Persona Nueva', 'email' => $correo, 'rol' => $rol,
    ])->assertRedirect(route('usuarios.index'))->assertSessionHas('success');

    return User::where('email', $correo)->firstOrFail();
}

function enlaceDe(User $user): string
{
    $enlace = null;
    Notification::assertSentTo($user, InvitacionUsuario::class, function (InvitacionUsuario $n) use (&$enlace) {
        $enlace = $n->enlace;

        return true;
    });

    return $enlace;
}

it('crear un usuario sin contraseña le envía una invitación', function () {
    $user = invitarA($this);

    expect($user->invitado_at)->not->toBeNull()
        ->and($user->empresa_id)->toBe($this->admin->empresa_id)
        ->and($user->hasRole('operador'))->toBeTrue()
        ->and(Actividad::where('event', 'invitacion_enviada')->exists())->toBeTrue();
    expect(enlaceDe($user))->toContain('/invitacion/'.$user->ulid.'?');

    $this->actingAs($this->admin)->get(route('usuarios.index'))->assertSee(__('Invitación pendiente'));
});

it('con contraseña se crea como antes, sin invitación', function () {
    $this->actingAs($this->admin)->post(route('usuarios.store'), [
        'name' => 'Con Clave', 'email' => 'conclave@ejemplo.com', 'rol' => 'operador',
        'password' => 'Clave-Segura-2026', 'password_confirmation' => 'Clave-Segura-2026',
    ])->assertRedirect(route('usuarios.index'));

    $user = User::where('email', 'conclave@ejemplo.com')->firstOrFail();
    expect($user->invitado_at)->toBeNull();
    Notification::assertNothingSentTo($user);
});

it('la persona crea su contraseña con el enlace y después entra', function () {
    $user = invitarA($this);
    $enlace = enlaceDe($user);
    auth()->logout();

    $this->get($enlace)->assertOk()->assertSee($user->email);
    $this->post($enlace, ['password' => 'Mi-Clave-Nueva-2026', 'password_confirmation' => 'Mi-Clave-Nueva-2026'])
        ->assertRedirect(route('login'));

    $user->refresh();
    expect($user->invitado_at)->toBeNull()
        ->and(Hash::check('Mi-Clave-Nueva-2026', $user->password))->toBeTrue()
        ->and(Actividad::where('event', 'invitacion_aceptada')->exists())->toBeTrue();

    $this->post('/login', ['email' => $user->email, 'password' => 'Mi-Clave-Nueva-2026']);
    $this->assertAuthenticatedAs($user);
});

it('el enlace sirve una sola vez', function () {
    $user = invitarA($this);
    $enlace = enlaceDe($user);
    auth()->logout();

    $this->post($enlace, ['password' => 'Mi-Clave-Nueva-2026', 'password_confirmation' => 'Mi-Clave-Nueva-2026']);
    $this->get($enlace)->assertOk()->assertSee(__('Invitación no válida'));
    $this->post($enlace, ['password' => 'Otra-Clave-2026x', 'password_confirmation' => 'Otra-Clave-2026x'])
        ->assertSee(__('Invitación no válida'));

    expect(Hash::check('Mi-Clave-Nueva-2026', $user->fresh()->password))->toBeTrue();
});

it('el enlace vence y no se puede alterar', function () {
    $user = invitarA($this);
    $enlace = enlaceDe($user);
    auth()->logout();

    $this->get($enlace.'x')->assertSee(__('Invitación no válida'));
    $this->get(str_replace($user->ulid, $this->admin->ulid, $enlace))->assertSee(__('Invitación no válida'));

    $this->travel(8)->days();
    $this->get($enlace)->assertSee(__('Invitación no válida'));
});

it('un usuario desactivado no puede aceptar la invitación', function () {
    $user = invitarA($this);
    $enlace = enlaceDe($user);
    $user->forceFill(['activo' => false])->save();
    auth()->logout();

    $this->get($enlace)->assertSee(__('Invitación no válida'));
});

it('entrar por cualquier vía (Google, passkey) cierra la invitación', function () {
    $user = invitarA($this);
    auth()->logout();

    auth()->login($user);
    expect($user->fresh()->invitado_at)->toBeNull();
});

it('el admin puede reenviar la invitación mientras esté pendiente', function () {
    $user = invitarA($this);

    $this->actingAs($this->admin)->post(route('usuarios.invitacion', $user))->assertSessionHas('success');
    Notification::assertSentToTimes($user, InvitacionUsuario::class, 2);

    $user->forceFill(['invitado_at' => null])->save();
    $this->actingAs($this->admin)->post(route('usuarios.invitacion', $user))->assertSessionHas('error');
    Notification::assertSentToTimes($user, InvitacionUsuario::class, 2);
});

it('un operador no puede reenviar invitaciones', function () {
    $user = invitarA($this);
    $operador = usuarioConRol('operador');

    $this->actingAs($operador)->post(route('usuarios.invitacion', $user))->assertForbidden();
});

it('no se reenvía la invitación de un usuario de otra empresa', function () {
    $otra = Empresa::factory()->create(['subdominio' => 'otra']);
    $ajeno = usuarioConRol('operador', empresa: $otra);
    $ajeno->forceFill(['invitado_at' => now()])->save();

    $this->actingAs($this->admin)->post(route('usuarios.invitacion', $ajeno))->assertNotFound();
    Notification::assertNothingSentTo($ajeno);
});

it('el enlace usa la dirección desde la que se invitó y no sirve en la de otra empresa', function () {
    config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);
    $happy = Empresa::factory()->create(['nombre' => 'Happy Wok', 'subdominio' => 'happywok']);
    $adminHappy = usuarioConRol('admin', empresa: $happy);

    // Desde la dirección de la empresa: el enlace va a esa dirección
    $this->actingAs($adminHappy)->post('http://crm-happywok.xatrix.co/usuarios', [
        'name' => 'Cocina', 'email' => 'cocina@happywok.co', 'rol' => 'operador',
    ])->assertSessionHasNoErrors();
    $user = User::where('email', 'cocina@happywok.co')->firstOrFail();
    $enlace = enlaceDe($user);
    expect($enlace)->toStartWith('http://crm-happywok.xatrix.co/invitacion/');
    auth()->logout();

    $this->get($enlace)->assertOk()->assertSee(__('Crea tu contraseña'));
    // La firma no depende del dominio: también sirve en la dirección principal
    $this->get(str_replace('http://crm-happywok.xatrix.co', '', $enlace))->assertOk()->assertSee(__('Crea tu contraseña'));

    Empresa::factory()->create(['subdominio' => 'pizza']);
    $this->get(str_replace('crm-happywok', 'crm-pizza', $enlace))->assertSee(__('Invitación no válida'));
});

it('invitando desde la dirección principal, el enlace va a la principal aunque la empresa tenga subdominio', function () {
    config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);
    $user = invitarA($this);

    expect(enlaceDe($user))->not->toContain('crm-')->toContain('/invitacion/');
});

it('el formulario explica la invitación y el correo se arma bien', function () {
    $this->actingAs($this->admin)->get(route('usuarios.create'))->assertOk()
        ->assertSee(__('Contraseña (opcional)'));

    $user = invitarA($this);
    $correo = (new InvitacionUsuario('https://ejemplo.test/invitacion/x', 'Happy Wok'))->toMail($user);
    $html = (string) $correo->render();

    expect($correo->subject)->toBe(__('Te invitaron a :empresa', ['empresa' => 'Happy Wok']))
        ->and($html)->toContain('https://ejemplo.test/invitacion/x')
        ->and($html)->toContain(e(__('Crear mi contraseña')));
});
