<?php

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/*
| F1-04: recuperación de contraseña de punta a punta y comando crm:probar-correo.
*/

beforeEach(function () {
    sembrarRoles();
    $this->user = usuarioConRol('operador');
});

const MENSAJE_ENVIADO = 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña.';

it('recupera la contraseña de punta a punta', function () {
    Notification::fake();

    // 1. Pide el enlace
    $this->from(route('password.request'))->post(route('password.email'), ['email' => $this->user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', MENSAJE_ENVIADO);

    // 2. Llega el correo con el enlace a la pantalla de nueva contraseña
    $token = null;
    Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
        $token = $n->token;
        $correo = $n->toMail($this->user);

        return str_contains($correo->actionUrl, '/reset-password/'.$token)
            && $correo->subject === 'Restablece tu contraseña';
    });

    // 3. Abre el enlace y pone la nueva contraseña
    $this->get(route('password.reset', ['token' => $token, 'email' => $this->user->email]))->assertOk();

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $this->user->email,
        'password' => 'Nueva-Clave-2026!', 'password_confirmation' => 'Nueva-Clave-2026!',
    ])->assertRedirect(route('login'))->assertSessionHas('status', 'Tu contraseña ha sido restablecida.');

    expect(Hash::check('Nueva-Clave-2026!', $this->user->fresh()->password))->toBeTrue();

    // 4. Entra con la nueva contraseña; el enlace ya no sirve otra vez
    $this->post(route('login.store'), ['email' => $this->user->email, 'password' => 'Nueva-Clave-2026!']);
    $this->assertAuthenticatedAs($this->user);
    auth()->logout();

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $this->user->email,
        'password' => 'Otra-Clave-2026!', 'password_confirmation' => 'Otra-Clave-2026!',
    ])->assertSessionHasErrors('email');
});

it('el correo de recuperación está en español', function () {
    $correo = (new ResetPassword('token-de-prueba'))->toMail($this->user);

    expect($correo->subject)->toBe('Restablece tu contraseña')
        ->and($correo->greeting ?? '¡Hola!')->toBe('¡Hola!')
        ->and(implode(' ', $correo->introLines))->toContain('Recibes este correo porque se solicitó restablecer')
        ->and($correo->actionText)->toBe('Restablecer contraseña');
});

it('responde igual con un correo que no existe (no delata cuentas)', function () {
    Notification::fake();

    $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nadie@ejemplo.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', MENSAJE_ENVIADO)
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('responde igual si se vuelve a pedir enseguida', function () {
    Notification::fake();
    $this->post(route('password.email'), ['email' => $this->user->email]);

    $this->from(route('password.request'))->post(route('password.email'), ['email' => $this->user->email])
        ->assertSessionHas('status', MENSAJE_ENVIADO)
        ->assertSessionHasNoErrors();

    Notification::assertSentToTimes($this->user, ResetPassword::class, 1);
});

it('si el SMTP falla no muestra error 500 y lo registra', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);
    Log::spy();

    $this->from(route('password.request'))->post(route('password.email'), ['email' => $this->user->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', MENSAJE_ENVIADO);

    Log::shouldHaveReceived('error')->atLeast()->once();
    $this->assertDatabaseHas('activity_log', ['event' => 'enlace_recuperacion_fallido']);
});

it('deja en la bitácora la solicitud del enlace', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => $this->user->email]);

    $this->assertDatabaseHas('activity_log', ['log_name' => 'seguridad', 'event' => 'enlace_recuperacion']);
});

// ---------- crm:probar-correo ----------

it('el comando envía un correo de prueba y muestra la configuración sin la contraseña', function () {
    config(['mail.default' => 'array', 'mail.mailers.smtp.password' => 'super-secreta']);

    $this->artisan('crm:probar-correo', ['correo' => 'prueba@ejemplo.com'])
        ->expectsOutputToContain('Correo de prueba enviado a prueba@ejemplo.com')
        ->doesntExpectOutputToContain('super-secreta')
        ->assertSuccessful();

    $enviados = app('mailer')->getSymfonyTransport()->messages();
    expect($enviados)->toHaveCount(1)
        ->and($enviados->first()->getEnvelope()->getRecipients()[0]->getAddress())->toBe('prueba@ejemplo.com');
});

it('el comando muestra el error exacto si el SMTP falla', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);

    $this->artisan('crm:probar-correo', ['correo' => 'prueba@ejemplo.com'])
        ->expectsOutputToContain('No se pudo enviar')
        ->assertFailed();
});

it('el comando puede enviar un enlace real de recuperación', function () {
    Notification::fake();

    $this->artisan('crm:probar-correo', ['correo' => $this->user->email, '--recuperacion' => true])
        ->expectsOutputToContain('Enlace de recuperación enviado')
        ->assertSuccessful();

    Notification::assertSentTo($this->user, ResetPassword::class);
});

it('el comando rechaza un correo sin usuario al pedir recuperación', function () {
    $this->artisan('crm:probar-correo', ['correo' => 'nadie@ejemplo.com', '--recuperacion' => true])
        ->expectsOutputToContain('No hay ningún usuario con ese correo')
        ->assertFailed();
});

it('el correo renderizado no tiene textos en inglés', function () {
    $html = (string) (new ResetPassword('token-de-prueba'))->toMail($this->user)->render();
    $texto = html_entity_decode(strip_tags($html));

    expect($texto)->toContain('Restablecer contraseña')
        ->toContain('Este enlace vence en 60 minutos')
        ->toContain('Si el botón')
        ->not->toContain('Reset')
        ->not->toContain('Regards')
        ->not->toContain('Hello')
        ->not->toContain('trouble')
        ->not->toContain('rights reserved');
});
