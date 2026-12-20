<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Support\Direccion;
use App\Support\EmpresaActual;

/*
| F3-06: direcciones con el formato del país de la empresa.
*/

afterEach(fn () => EmpresaActual::fijar(null));

it('arma la dirección en el orden de cada país', function () {
    expect(Direccion::linea('Calle 45 # 12-30', 'Chapinero', 'Bogotá', null, 'CO'))->toBe('Calle 45 # 12-30, Chapinero, Bogotá')
        ->and(Direccion::linea('Calle 45 # 12-30', 'Chapinero', 'Bogotá', '110231', 'CO'))->toBe('Calle 45 # 12-30, Chapinero, Bogotá 110231')
        ->and(Direccion::linea('Av. Reforma 123', 'Juárez', 'Ciudad de México', '06600', 'MX'))->toBe('Av. Reforma 123, Col. Juárez, 06600 Ciudad de México')
        ->and(Direccion::linea('Calle Mayor 10', null, 'Madrid', '28013', 'ES'))->toBe('Calle Mayor 10, 28013 Madrid')
        ->and(Direccion::linea('Av. Larco 123', 'Miraflores', 'Lima', null, 'PE'))->toBe('Av. Larco 123, Miraflores, Lima')
        ->and(Direccion::linea('Calle 1', null, null, null, 'CO'))->toBe('Calle 1');
});

it('el mapa recibe la dirección con ciudad y país', function () {
    expect(Direccion::paraMapa('Calle 45 # 12-30', 'Chapinero', 'Bogotá', null, 'CO'))->toBe('Calle 45 # 12-30, Chapinero, Bogotá, Colombia');
});

it('el sector y el código postal dependen del país', function () {
    expect(Direccion::sector('CO'))->toBe('Barrio')
        ->and(Direccion::sector('MX'))->toBe('Colonia')
        ->and(Direccion::sector('PE'))->toBe('Distrito')
        ->and(Direccion::usaCodigoPostal('MX'))->toBeTrue()
        ->and(Direccion::usaCodigoPostal('CO'))->toBeTrue()
        ->and(Direccion::usaCodigoPostal('PE'))->toBeFalse()
        ->and(Direccion::codigoPostalValido('110231', 'CO'))->toBeTrue()
        ->and(Direccion::codigoPostalValido('11023', 'CO'))->toBeFalse()
        ->and(Direccion::codigoPostalValido('06600', 'MX'))->toBeTrue()
        ->and(Direccion::codigoPostalValido('6600', 'MX'))->toBeFalse()
        ->and(Direccion::codigoPostalValido('', 'MX'))->toBeTrue();
});

it('el formulario del cliente pide el código postal en México y lo valida', function () {
    sembrarRoles();
    $empresa = Empresa::query()->first();
    $empresa->update(['pais' => 'MX']);
    EmpresaActual::olvidar($empresa->id);
    $admin = usuarioConRol('admin', empresa: $empresa);

    $this->actingAs($admin)->get(route('clientes.create'))->assertOk()
        ->assertSee('name="codigo_postal"', false)->assertSeeText('Colonia');

    $this->actingAs($admin)->post(route('clientes.store'), [
        'nombre' => 'Ana', 'telefono' => '55 1234 5678', 'direccion' => 'Av. Reforma 123', 'tipo' => 'regular', 'codigo_postal' => '123',
    ])->assertSessionHasErrors('codigo_postal');

    $this->actingAs($admin)->post(route('clientes.store'), [
        'nombre' => 'Ana', 'telefono' => '55 1234 5678', 'direccion' => 'Av. Reforma 123', 'tipo' => 'regular', 'codigo_postal' => '06600',
        'distrito' => 'Juárez', 'ciudad' => 'Ciudad de México',
    ])->assertSessionHasNoErrors();

    expect(Cliente::query()->where('nombre', 'Ana')->value('codigo_postal'))->toBe('06600');
});

it('en Colombia el código postal es opcional y la ciudad no trae Lima', function () {
    sembrarRoles();
    $empresa = Empresa::query()->first();
    $empresa->update(['pais' => 'CO']);
    EmpresaActual::olvidar($empresa->id);
    $admin = usuarioConRol('admin', empresa: $empresa);

    $this->actingAs($admin)->get(route('clientes.create'))->assertOk()
        ->assertSee('name="codigo_postal"', false)->assertSeeText('Barrio')->assertDontSee('value="Lima"', false);
});
