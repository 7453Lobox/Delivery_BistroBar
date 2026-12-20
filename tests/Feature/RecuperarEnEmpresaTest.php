<?php

use App\Models\Empresa;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    sembrarRoles();
    config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);
    $this->empresa = Empresa::factory()->create(['nombre' => 'Happy Wok', 'subdominio' => 'happywok']);
    $this->admin = usuarioConRol('admin', empresa: $this->empresa);
});

it('el admin de una empresa restablece la contraseña en su dirección y entra con ella', function () {
    Notification::fake();
    $host = 'http://crm-happywok.xatrix.co';

    $this->post($host.'/forgot-password', ['email' => $this->admin->email])->assertSessionHasNoErrors();

    $token = null;
    Notification::assertSentTo($this->admin, ResetPassword::class, function (ResetPassword $n) use (&$token) {
        $token = $n->token;

        return true;
    });

    $this->post($host.'/reset-password', [
        'token' => $token, 'email' => $this->admin->email,
        'password' => 'Nueva-Clave-2026!', 'password_confirmation' => 'Nueva-Clave-2026!',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('Nueva-Clave-2026!', $this->admin->fresh()->password))->toBeTrue();

    $r = $this->post($host.'/login', ['email' => $this->admin->email, 'password' => 'Nueva-Clave-2026!']);
    $r->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($this->admin);
});

it('en la dirección de una empresa no envía el enlace a usuarios de fuera, y responde igual', function () {
    Notification::fake();
    $superAdmin = usuarioConRol('super-admin');
    $otraEmpresa = usuarioConRol('admin', empresa: Empresa::factory()->create(['subdominio' => 'otra']));

    foreach ([$superAdmin, $otraEmpresa] as $usuario) {
        $this->from('http://crm-happywok.xatrix.co/forgot-password')
            ->post('http://crm-happywok.xatrix.co/forgot-password', ['email' => $usuario->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña.');
    }

    Notification::assertNothingSent();

    // En la dirección principal el super-admin sí lo recibe (pasado el minuto de espera
    // del broker, que cuenta la solicitud anterior aunque no se haya enviado)
    $this->travel(61)->seconds();
    $this->post(rtrim((string) config('app.url'), '/').'/forgot-password', ['email' => $superAdmin->email]);
    Notification::assertSentTo($superAdmin, ResetPassword::class);
});
