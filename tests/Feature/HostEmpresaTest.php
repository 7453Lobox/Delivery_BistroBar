<?php

use App\Enums\EstadoEmpresa;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Support\EmpresaActual;
use App\Support\HostEmpresa;

/*
| Identificación de la empresa por su dirección: crm-{subdominio}.xatrix.co.
*/

const HAPPY = 'http://crm-happywok.xatrix.co';

beforeEach(function () {
    sembrarRoles();
    config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);

    $this->happy = Empresa::factory()->create(['nombre' => 'Happy Wok', 'subdominio' => 'happywok']);
    $this->adminHappy = usuarioConRol('admin', con2fa: false, empresa: $this->happy);
    $this->adminHappy->forceFill(['email' => 'admin@happywok.co', 'password' => bcrypt('Clave-Segura-2026!')])->save();
    $this->otro = usuarioConRol('operador'); // de la empresa inicial
    $this->otro->forceFill(['email' => 'otro@ejemplo.com', 'password' => bcrypt('Clave-Segura-2026!')])->save();
});

it('lee el subdominio solo de direcciones que siguen el patrón', function (string $host, ?string $esperado) {
    expect(HostEmpresa::subdominioDe($host))->toBe($esperado);
})->with([
    ['crm-happywok.xatrix.co', 'happywok'],
    ['CRM-HappyWok.Xatrix.co', 'happywok'],
    ['crm-pizza-norte.xatrix.co', 'pizza-norte'],
    ['delibistro.xatrix.co', null],
    ['crm-.xatrix.co', null],
    ['crm-admin.xatrix.co', null],                 // nombre reservado
    ['crm-happywok.xatrix.co.otro.com', null],
    ['xcrm-happywok.xatrix.co', null],
    ['crm-happywok.xatrixxco', null],
]);

it('sin patrón la función está apagada', function () {
    config(['app.patron_empresas' => null]);

    expect(HostEmpresa::subdominioDe('crm-happywok.xatrix.co'))->toBeNull()
        ->and(HostEmpresa::url($this->happy))->toBeNull();
    $this->get(HAPPY.'/login')->assertOk()->assertSee('CRM Delivery');
});

it('arma la dirección de la empresa', function () {
    config(['app.url' => 'https://delibistro.xatrix.co']);

    expect(HostEmpresa::url($this->happy))->toBe('https://crm-happywok.xatrix.co')
        ->and(HostEmpresa::url($this->happy, 'login'))->toBe('https://crm-happywok.xatrix.co/login');
});

it('el login de la dirección muestra la empresa y oculta las passkeys', function () {
    config(['fortify.passkeys.relying_party_id' => 'delibistro.xatrix.co']);

    $this->get(HAPPY.'/login')->assertOk()->assertSee('Happy Wok')->assertDontSee('Entrar con passkey');
    $this->get('http://delibistro.xatrix.co/login')->assertOk()->assertSee('CRM Delivery')->assertSee('Entrar con passkey');
});

it('una dirección de empresa que no existe responde 404', function () {
    $this->get('http://crm-noexiste.xatrix.co/login')->assertNotFound();
});

it('una empresa suspendida muestra el aviso', function () {
    $this->happy->cambiarEstado(EstadoEmpresa::Suspendida, 'Falta de pago');

    $this->get(HAPPY.'/login')->assertForbidden()->assertSee('Happy Wok')->assertSee('no está disponible');
});

it('en la dirección de la empresa solo entran sus usuarios', function () {
    $this->post(HAPPY.'/login', ['email' => 'otro@ejemplo.com', 'password' => 'Clave-Segura-2026!'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post(HAPPY.'/login', ['email' => 'admin@happywok.co', 'password' => 'Clave-Segura-2026!']);
    $this->assertAuthenticatedAs($this->adminHappy);
});

it('el super-admin tampoco entra por la dirección de una empresa', function () {
    $super = usuarioConRol('super-admin');
    $super->forceFill(['email' => 'super@plataforma.co', 'password' => bcrypt('Clave-Segura-2026!')])->save();

    $this->post(HAPPY.'/login', ['email' => 'super@plataforma.co', 'password' => 'Clave-Segura-2026!'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('una sesión de otra empresa en la dirección se cierra', function () {
    $this->actingAs($this->otro)->get(HAPPY.'/clientes')
        ->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('dentro de su dirección el usuario ve los datos de su empresa', function () {
    EmpresaActual::con($this->happy, fn () => Cliente::forceCreate(['nombre' => 'Cliente Wok', 'telefono' => '3001112222', 'direccion' => 'Calle W']));
    $admin = usuarioConRol('admin', empresa: $this->happy);

    $this->actingAs($admin)->get(HAPPY.'/clientes')->assertOk()->assertSee('Cliente Wok');
});

it('la dirección principal sigue igual para todos', function () {
    $this->post('http://delibistro.xatrix.co/login', ['email' => 'otro@ejemplo.com', 'password' => 'Clave-Segura-2026!']);
    $this->assertAuthenticatedAs($this->otro);
});

it('la ficha de la plataforma muestra la dirección de la empresa', function () {
    $this->actingAs(usuarioConRol('super-admin'))->get(route('plataforma.empresas.show', $this->happy))
        ->assertOk()->assertSee('crm-happywok.xatrix.co');
});
