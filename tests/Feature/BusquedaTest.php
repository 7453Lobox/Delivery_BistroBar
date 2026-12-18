<?php

use App\Models\Cliente;
use App\Support\Busqueda;

/*
| F1-16: las búsquedas LIKE enlazan el texto como parámetro y escapan los comodines.
*/

beforeEach(function () {
    Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    Cliente::forceCreate(['nombre' => 'Promo 50% Luis', 'telefono' => '3109876543', 'direccion' => 'Calle 2']);
    Cliente::forceCreate(['nombre' => 'mario_bros', 'telefono' => '3205550000', 'direccion' => 'Calle 3']);
});

it('encuentra por cualquiera de las columnas', function () {
    // (El teléfono va cifrado desde F1-20: se busca por índice, ver CifradoClientesTest.)
    expect(Cliente::whereBuscar(['nombre', 'distrito'], 'ana')->pluck('nombre')->all())->toBe(['Ana'])
        ->and(Cliente::whereBuscar(['distrito', 'nombre'], 'luis')->pluck('nombre')->all())->toBe(['Promo 50% Luis']);
});

it('trata % y _ como texto, no como comodines', function () {
    expect(Cliente::whereBuscar(['nombre'], '%')->pluck('nombre')->all())->toBe(['Promo 50% Luis'])
        ->and(Cliente::whereBuscar(['nombre'], '_')->pluck('nombre')->all())->toBe(['mario_bros'])
        ->and(Cliente::whereBuscar(['nombre'], '!')->count())->toBe(0);
});

it('no filtra con texto vacío ni con valores que no son texto', function () {
    expect(Cliente::whereBuscar(['nombre'], '')->count())->toBe(3)
        ->and(Cliente::whereBuscar(['nombre'], null)->count())->toBe(3)
        ->and(Cliente::whereBuscar(['nombre'], ['x'])->count())->toBe(3);
});

it('un intento de inyección es solo texto', function () {
    expect(Cliente::whereBuscar(['nombre'], "' OR 1=1 --")->count())->toBe(0)
        ->and(Cliente::count())->toBe(3);
});

it('recorta el texto buscado', function () {
    expect(mb_strlen(Busqueda::patron(str_repeat('a', 500))))->toBe(Busqueda::LARGO_MAXIMO + 2);
});

it('el buscador de clientes usa la búsqueda escapada', function () {
    sembrarRoles();
    $this->actingAs(usuarioConRol('operador'))
        ->get('/clientes?buscar='.urlencode('%'))
        ->assertOk()
        ->assertSee('Promo 50% Luis')
        ->assertDontSee('mario_bros');
});
