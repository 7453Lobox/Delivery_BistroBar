<?php

use App\Enums\EstadoEmpresa;
use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\User;
use App\Support\LoginGoogle;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as UsuarioGoogle;

/*
| F1-06: entrar con Google. Google se simula: aquí se prueba lo nuestro
| (solo usuarios invitados, vínculo de la cuenta, doble factor, empresas).
*/

beforeEach(function () {
    sembrarRoles();
    config([
        'services.google.client_id' => 'cliente-de-prueba',
        'services.google.client_secret' => 'secreto-de-prueba',
        'services.google.redirect' => 'http://localhost/auth/google/callback',
        'app.url' => 'http://localhost',
    ]);
    $this->user = usuarioConRol('operador');
    $this->user->forceFill(['email' => 'ana@ejemplo.com'])->save();
});

/** Simula que Google devuelve esta cuenta. */
function googleDevuelve(string $correo, string $id = 'google-123', bool $verificado = true): void
{
    $cuenta = (new UsuarioGoogle)
        ->setRaw(['sub' => $id, 'email' => $correo, 'email_verified' => $verificado])
        ->map(['id' => $id, 'email' => $correo, 'name' => 'Ana']);

    $proveedor = Mockery::mock(GoogleProvider::class);
    $proveedor->shouldReceive('redirectUrl')->andReturnSelf();
    $proveedor->shouldReceive('user')->andReturn($cuenta);
    Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);
}

it('sin llaves no hay botón ni rutas', function () {
    config(['services.google.client_id' => null]);

    expect(LoginGoogle::activo())->toBeFalse();
    $this->get('/login')->assertOk()->assertDontSee(__('Entrar con Google'));
    $this->get('/auth/google')->assertNotFound();
});

it('con llaves muestra el botón y manda a Google', function () {
    $this->get('/login')->assertOk()->assertSee(__('Entrar con Google'));

    $this->get('/auth/google')->assertRedirect();
    expect($this->get('/auth/google')->headers->get('Location'))->toStartWith('https://accounts.google.com/');
});

it('un usuario invitado entra y su cuenta de Google queda vinculada', function () {
    googleDevuelve('Ana@Ejemplo.com');

    $this->get('/auth/google/callback?code=x&state=y')->assertRedirect(route('inicio'));

    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh()->google_id)->toBe('google-123')
        ->and($this->user->fresh()->google_vinculado_at)->not->toBeNull()
        ->and(Actividad::where('event', 'google_vinculado')->exists())->toBeTrue()
        ->and(Actividad::where('event', 'google_login')->exists())->toBeTrue();
});

it('nunca crea cuentas para correos que no existen', function () {
    googleDevuelve('intruso@gmail.com');
    $antes = User::count();

    $this->get('/auth/google/callback?code=x&state=y')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe($antes)
        ->and(Actividad::where('event', 'google_rechazado')->exists())->toBeTrue();
});

it('rechaza correos de Google sin verificar', function () {
    googleDevuelve('ana@ejemplo.com', verificado: false);

    $this->get('/auth/google/callback?code=x&state=y')->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('rechaza usuarios inactivos y de empresas suspendidas', function () {
    $this->user->forceFill(['activo' => false])->save();
    googleDevuelve('ana@ejemplo.com');
    $this->get('/auth/google/callback?code=x&state=y')->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->user->forceFill(['activo' => true])->save();
    $this->user->empresa->forceFill(['estado' => EstadoEmpresa::Suspendida])->save();
    $this->get('/auth/google/callback?code=x&state=y')->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('ya vinculada, otra cuenta de Google con el mismo correo no entra', function () {
    $this->user->forceFill(['google_id' => 'google-original'])->save();
    googleDevuelve('ana@ejemplo.com', 'google-otro');

    $this->get('/auth/google/callback?code=x&state=y')->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($this->user->fresh()->google_id)->toBe('google-original');
});

it('con doble factor activado pide el código', function () {
    $this->user->forceFill(['two_factor_secret' => encrypt('secreto'), 'two_factor_confirmed_at' => now()])->save();
    googleDevuelve('ana@ejemplo.com');

    $this->get('/auth/google/callback?code=x&state=y')
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $this->user->id);

    $this->assertGuest();
});

it('si se cancela en Google vuelve al login con aviso', function () {
    $this->get('/auth/google/callback?error=access_denied')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

it('si el viaje expiró vuelve al login con aviso', function () {
    $proveedor = Mockery::mock(GoogleProvider::class);
    $proveedor->shouldReceive('redirectUrl')->andReturnSelf();
    $proveedor->shouldReceive('user')->andThrow(new InvalidStateException);
    Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);

    $this->get('/auth/google/callback?code=x&state=y')->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('puede quitar la cuenta de Google desde su perfil', function () {
    $this->user->forceFill(['google_id' => 'google-123', 'google_vinculado_at' => now()])->save();

    $this->actingAs($this->user)->get(route('profile.edit'))->assertOk()->assertSee(__('Quitar cuenta de Google'));
    $this->actingAs($this->user)->delete(route('profile.google.desvincular'))->assertRedirect();

    expect($this->user->fresh()->google_id)->toBeNull()
        ->and(Actividad::where('event', 'google_desvinculado')->exists())->toBeTrue();
});

describe('en la dirección de una empresa', function () {
    beforeEach(function () {
        config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);
        $this->happy = Empresa::factory()->create(['nombre' => 'Happy Wok', 'subdominio' => 'happywok']);
        $this->cocinero = usuarioConRol('operador', con2fa: false, empresa: $this->happy);
        $this->cocinero->forceFill(['email' => 'cocina@happywok.co'])->save();
    });

    it('el viaje empieza en la dirección principal', function () {
        $this->get('http://crm-happywok.xatrix.co/auth/google')
            ->assertRedirect('http://localhost/auth/google?empresa=happywok');
    });

    it('al volver pasa a la empresa con un enlace de un solo uso', function () {
        $this->get('/auth/google?empresa=happywok');
        googleDevuelve('cocina@happywok.co');

        $regreso = $this->get('/auth/google/callback?code=x&state=y');
        $destino = $regreso->headers->get('Location');
        expect($destino)->toStartWith('http://crm-happywok.xatrix.co/auth/google/entrar/');
        $this->assertGuest();

        $this->get($destino)->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($this->cocinero);

        // El enlace no sirve dos veces.
        auth()->logout();
        $this->get($destino)->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('un usuario de otra empresa no entra por la dirección de esta', function () {
        $this->get('/auth/google?empresa=happywok');
        googleDevuelve('ana@ejemplo.com');

        $this->get('/auth/google/callback?code=x&state=y')
            ->assertRedirect('http://crm-happywok.xatrix.co/login?google=error');
        $this->assertGuest();
    });

    it('el enlace no sirve en la dirección de otra empresa', function () {
        $pizza = Empresa::factory()->create(['nombre' => 'Pizza', 'subdominio' => 'pizza']);
        $this->get('/auth/google?empresa=happywok');
        googleDevuelve('cocina@happywok.co');

        $destino = $this->get('/auth/google/callback?code=x&state=y')->headers->get('Location');
        $this->get(str_replace('crm-happywok', 'crm-pizza', $destino))->assertRedirect(route('login'));
        $this->assertGuest();
    });
});
