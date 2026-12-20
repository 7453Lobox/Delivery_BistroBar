<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Support\Dinero;
use App\Support\EmpresaActual;

/*
| F3-04: montos con la moneda de la empresa (ISO 4217), sin el "S/" fijo.
*/

afterEach(fn () => EmpresaActual::fijar(null));

function enEmpresa(string $pais, string $moneda): Empresa
{
    $empresa = Empresa::factory()->create(['pais' => $pais, 'moneda' => $moneda]);
    EmpresaActual::fijar($empresa);

    return $empresa;
}

it('escribe el monto con el símbolo, decimales y separadores del país', function () {
    enEmpresa('CO', 'COP');
    expect(Dinero::formato(25000))->toBe('$ 25.000')
        ->and(Dinero::formato(1234567.5))->toBe('$ 1.234.568')
        ->and(Dinero::paso())->toBe('1');

    enEmpresa('MX', 'MXN');
    expect(Dinero::formato(1234.5))->toBe('$ 1,234.50')
        ->and(Dinero::paso())->toBe('0.01');

    enEmpresa('ES', 'EUR');
    expect(Dinero::formato(12.5))->toBe('12,50 €');

    enEmpresa('PE', 'PEN');
    expect(Dinero::formato(0.1 + 0.2))->toBe('S/ 0.30');
});

it('redondea sin errores de coma flotante', function () {
    enEmpresa('PE', 'PEN');

    expect(Dinero::formato(1.005))->toBe('S/ 1.01')
        ->and(Dinero::formato('19.995'))->toBe('S/ 20.00')
        ->and(Dinero::formato(null))->toBe('S/ 0.00')
        ->and(Dinero::formato(-3.2))->toBe('S/ -3.20');
});

it('un monto puede ir en otra moneda (la del pedido)', function () {
    enEmpresa('CO', 'COP');

    expect(Dinero::formato(10, 'EUR'))->toBe('10,00 €')
        ->and(Dinero::formato(10, 'XXX'))->toBe('$ 10');
});

it('el pedido guarda la moneda de su empresa al crearse', function () {
    sembrarRoles();
    $empresa = enEmpresa('MX', 'MXN');
    $usuario = usuarioConRol('operador', empresa: $empresa);
    $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '5512345678', 'direccion' => 'Calle 1']);

    $pedido = Pedido::forceCreate([
        'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $usuario->id,
        'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 20, 'total' => 20,
    ]);

    expect($pedido->fresh()->moneda)->toBe('MXN');
});

it('las pantallas reciben la moneda para el JavaScript', function () {
    sembrarRoles();
    $empresa = Empresa::query()->first();
    $empresa->update(['moneda' => 'COP', 'pais' => 'CO']);
    $admin = usuarioConRol('admin', empresa: $empresa);

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertSee('name="crm-moneda"', false)
        ->assertSee('&quot;codigo&quot;:&quot;COP&quot;', false);
});
