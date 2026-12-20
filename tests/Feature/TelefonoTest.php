<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Services\NotificacionService;
use App\Support\EmpresaActual;
use App\Support\Telefono;

/*
| F3-05: teléfonos en E.164 con el país de la empresa; WhatsApp sin el +51 fijo.
*/

afterEach(fn () => EmpresaActual::fijar(null));

function empresaDelPais(string $pais): Empresa
{
    $empresa = Empresa::factory()->create(['pais' => $pais]);
    EmpresaActual::fijar($empresa);

    return $empresa;
}

it('entiende el número sin prefijo como del país de la empresa', function () {
    empresaDelPais('CO');
    expect(Telefono::e164('300 123 4567'))->toBe('+573001234567')
        ->and(Telefono::e164('+52 55 1234 5678'))->toBe('+525512345678');

    empresaDelPais('ES');
    expect(Telefono::e164('612 34 56 78'))->toBe('+34612345678');

    empresaDelPais('PE');
    expect(Telefono::e164('987 654 321'))->toBe('+51987654321');
});

it('rechaza lo que no es un teléfono', function () {
    empresaDelPais('CO');

    expect(Telefono::esValido('300'))->toBeFalse()
        ->and(Telefono::esValido('hola'))->toBeFalse()
        ->and(Telefono::e164(''))->toBeNull();
});

it('muestra el número nacional si es del país y el internacional si no', function () {
    empresaDelPais('CO');

    expect(Telefono::mostrar('+573001234567'))->toBe('300 1234567')
        ->and(Telefono::mostrar('+34612345678'))->toBe('+34 612 34 56 78')
        ->and(Telefono::mostrar(null))->toBe('—')
        ->and(Telefono::mostrar('texto viejo'))->toBe('texto viejo');
});

it('el enlace de WhatsApp usa el código del país de la empresa, no +51', function () {
    $servicio = app(NotificacionService::class);

    empresaDelPais('CO');
    expect($servicio->linkWhatsapp('300 123 4567', 'Hola'))->toBe('https://wa.me/573001234567?text=Hola');

    empresaDelPais('MX');
    expect($servicio->linkWhatsapp('55 1234 5678', 'Hola'))->toStartWith('https://wa.me/52');

    expect($servicio->linkWhatsapp('300', 'Hola'))->toBeNull();
});

it('el cliente se guarda en E.164 y se sigue encontrando por su número', function () {
    sembrarRoles();
    $empresa = Empresa::query()->first();
    $empresa->update(['pais' => 'CO']);
    EmpresaActual::olvidar($empresa->id);
    $admin = usuarioConRol('admin', empresa: $empresa);

    $this->actingAs($admin)->post(route('clientes.store'), [
        'nombre' => 'Ana', 'telefono' => '300 123 4567', 'direccion' => 'Calle 1', 'tipo' => 'regular',
    ])->assertSessionHasNoErrors();

    $cliente = Cliente::query()->where('nombre', 'Ana')->firstOrFail();
    expect($cliente->telefono)->toBe('+573001234567')
        ->and(Cliente::buscar('3001234567')->pluck('id')->all())->toContain($cliente->id);

    $this->actingAs($admin)->post(route('clientes.store'), [
        'nombre' => 'Beto', 'telefono' => '123', 'direccion' => 'Calle 2', 'tipo' => 'regular',
    ])->assertSessionHasErrors('telefono');
});
