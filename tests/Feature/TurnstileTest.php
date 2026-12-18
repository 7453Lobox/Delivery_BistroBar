<?php

use App\Services\TurnstileService;
use Illuminate\Http\Client\Request as PeticionHttp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/*
| F1-03: Cloudflare Turnstile en el login y en "olvidé mi contraseña".
| Las respuestas de Cloudflare se simulan con Http::fake.
*/

beforeEach(function () {
    sembrarRoles();
    $this->user = usuarioConRol('operador');
});

function activarTurnstile(): void
{
    config(['services.turnstile.site_key' => 'clave-del-sitio', 'services.turnstile.secret_key' => 'clave-secreta']);
}

function cloudflareResponde(bool $exito, array $errores = []): void
{
    Http::fake([TurnstileService::URL => Http::response(['success' => $exito, 'error-codes' => $errores])]);
}

// ---------- Desactivado (sin llaves) ----------

it('sin llaves no aparece ni se exige', function () {
    Http::fake();

    $this->get(route('login'))->assertOk()->assertDontSee('cf-turnstile', false);
    $this->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password'])
        ->assertRedirect();

    $this->assertAuthenticatedAs($this->user);
    Http::assertNothingSent();
});

// ---------- Activado ----------

it('con llaves muestra el widget en el login y en recuperar contraseña', function () {
    activarTurnstile();

    $this->get(route('login'))->assertOk()
        ->assertSee('class="cf-turnstile"', false)
        ->assertSee('data-sitekey="clave-del-sitio"', false)
        ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
        ->assertDontSee('clave-secreta');

    $this->get(route('password.request'))->assertOk()->assertSee('class="cf-turnstile"', false);
});

it('deja entrar cuando Cloudflare confirma el token', function () {
    activarTurnstile();
    cloudflareResponde(true);

    $this->post(route('login.store'), [
        'email' => $this->user->email, 'password' => 'password', 'cf-turnstile-response' => 'token-ok',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($this->user);
    Http::assertSent(fn (PeticionHttp $p) => $p->url() === TurnstileService::URL
        && $p['secret'] === 'clave-secreta' && $p['response'] === 'token-ok');
});

it('no deja entrar sin token aunque la contraseña sea correcta', function () {
    activarTurnstile();
    Http::fake();

    $this->from(route('login'))->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('turnstile')
        ->assertSessionHasInput('email', $this->user->email)
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest();
    Http::assertNothingSent(); // ni siquiera se consulta a Cloudflare
});

it('no deja entrar si Cloudflare rechaza el token', function () {
    activarTurnstile();
    cloudflareResponde(false, ['invalid-input-response']);

    $this->post(route('login.store'), [
        'email' => $this->user->email, 'password' => 'password', 'cf-turnstile-response' => 'token-falso',
    ])->assertSessionHasErrors('turnstile');

    $this->assertGuest();
});

it('si Cloudflare no responde no deja pasar', function () {
    activarTurnstile();
    Http::fake([TurnstileService::URL => Http::response('', 500)]);

    $this->post(route('login.store'), [
        'email' => $this->user->email, 'password' => 'password', 'cf-turnstile-response' => 'token',
    ])->assertSessionHasErrors('turnstile');

    $this->assertGuest();
});

it('registra en el log una clave secreta mal configurada', function () {
    activarTurnstile();
    cloudflareResponde(false, ['invalid-input-secret']);
    Log::spy();

    $this->post(route('login.store'), [
        'email' => $this->user->email, 'password' => 'password', 'cf-turnstile-response' => 'token',
    ]);

    Log::shouldHaveReceived('error')
        ->withArgs(fn ($m) => str_contains($m, 'clave secreta'))->once();
});

it('protege también la recuperación de contraseña', function () {
    activarTurnstile();
    Http::fake();
    Notification::fake();

    $this->post(route('password.email'), ['email' => $this->user->email])
        ->assertSessionHasErrors('turnstile');

    Notification::assertNothingSent();
});

it('no afecta al resto de formularios ni a la API', function () {
    activarTurnstile();
    Http::fake();

    // Formulario interno con sesión iniciada
    $this->actingAs($this->user)->patch(route('profile.update'), ['name' => 'Nuevo nombre'])
        ->assertSessionHasNoErrors();

    // Login de la API (app del repartidor)
    auth()->logout();
    $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'password', 'device_name' => 'test'])
        ->assertJsonMissingValidationErrors('turnstile');

    Http::assertNothingSent();
});

it('la CSP permite el script y el iframe de Turnstile', function () {
    $csp = $this->get(route('login'))->headers->get('Content-Security-Policy-Report-Only')
        ?? $this->get(route('login'))->headers->get('Content-Security-Policy');

    expect($csp)->toContain('script-src')->toContain('https://challenges.cloudflare.com')
        ->toContain('frame-src https://challenges.cloudflare.com');
});
