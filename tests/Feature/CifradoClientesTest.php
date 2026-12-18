<?php

use App\Models\Actividad;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Support\IndiceBusqueda;
use Illuminate\Support\Facades\DB;

/*
| F1-20: teléfono y dirección de clientes cifrados, con índice ciego para buscar
| por teléfono. La dirección de entrega del pedido también va cifrada.
*/

beforeEach(function () {
    sembrarRoles();
    $this->operador = usuarioConRol('operador');
    $this->juan = Cliente::create([
        'nombre' => 'Juan', 'apellido' => 'García', 'telefono' => '+57 300 123 4567',
        'telefono_alt' => '601 765 4321', 'direccion' => 'Calle 80 # 12-34', 'referencia' => 'Torre 2',
    ]);
    $this->roberto = Cliente::create(['nombre' => 'Roberto', 'telefono' => '310 123 4567', 'direccion' => 'Carrera 7']);
});

it('guarda teléfono y dirección cifrados y los lee en claro', function () {
    $crudo = DB::table('clientes')->where('id', $this->juan->id)->first();

    foreach (['telefono', 'telefono_alt', 'direccion', 'referencia'] as $campo) {
        expect($crudo->{$campo})->toStartWith('eyJ')               // JSON base64 de Laravel
            ->and($crudo->{$campo})->not->toContain('4567')
            ->and($crudo->{$campo})->not->toContain('Calle 80');
    }

    $juan = Cliente::find($this->juan->id);
    expect($juan->telefono)->toBe('+57 300 123 4567')
        ->and($juan->direccion)->toBe('Calle 80 # 12-34')
        ->and($crudo->telefono_hash)->toHaveLength(64)
        ->and($juan->toArray())->not->toHaveKeys(['telefono_hash', 'telefono_alt_hash']);
});

it('busca por teléfono con o sin prefijo, espacios o guiones', function (string $consulta) {
    expect(Cliente::buscar($consulta)->pluck('nombre')->all())->toBe(['Juan']);
})->with(['3001234567', '+57 300 123 4567', '300-123-4567', '573001234567', '6017654321']);

it('no confunde números que solo comparten los últimos dígitos', function () {
    // Juan 3001234567 y Roberto 3101234567 comparten los últimos 7 dígitos.
    expect(Cliente::buscar('3101234567')->pluck('nombre')->all())->toBe(['Roberto'])
        ->and(Cliente::buscar('1234567')->count())->toBe(0);
});

it('sigue buscando por nombre', function () {
    expect(Cliente::buscar('rober')->pluck('nombre')->all())->toBe(['Roberto']);
});

it('al cambiar el teléfono se actualiza el índice', function () {
    $this->juan->update(['telefono' => '315 999 8888']);

    expect(Cliente::buscar('3159998888')->pluck('nombre')->all())->toBe(['Juan'])
        ->and(Cliente::buscar('3001234567')->count())->toBe(0);
});

it('el índice no se calcula para valores que no son teléfonos', function () {
    expect(IndiceBusqueda::telefono('123'))->toBeNull()
        ->and(IndiceBusqueda::telefono(null))->toBeNull()
        ->and(IndiceBusqueda::telefono(['3001234567']))->toBeNull()
        ->and(IndiceBusqueda::telefono('300 123 4567'))->toBe(IndiceBusqueda::telefono('+573001234567'));
});

it('el buscador de clientes de la web encuentra por teléfono', function () {
    $this->actingAs($this->operador)
        ->get('/clientes?buscar='.urlencode('300 123 4567'))
        ->assertOk()
        ->assertSee('Juan')
        ->assertDontSee('Roberto');
});

it('la bitácora registra el cambio de teléfono sin guardar su valor', function () {
    $this->actingAs($this->operador);
    $this->juan->update(['telefono' => '315 999 8888', 'nombre' => 'Juan Carlos']);

    $registro = Actividad::where('subject_type', Cliente::class)->where('subject_id', $this->juan->id)
        ->where('event', 'updated')->latest('id')->firstOrFail();
    $props = $registro->properties->toArray();

    expect($props['attributes']['telefono'])->toBe(Cliente::PROTEGIDO)
        ->and($props['old']['telefono'])->toBe(Cliente::PROTEGIDO)
        ->and($props['attributes']['nombre'])->toBe('Juan Carlos')
        ->and(json_encode($props))->not->toContain('9998888')
        ->and(json_encode($props))->not->toContain('1234567');
});

it('la dirección de entrega del pedido también va cifrada', function () {
    $pedido = Pedido::forceCreate([
        'numero' => 'PED-1', 'cliente_id' => $this->juan->id, 'user_id' => $this->operador->id,
        'direccion_entrega' => 'Calle 80 # 12-34', 'referencia_entrega' => 'Torre 2',
        'estado' => 'pendiente', 'subtotal' => 10, 'total' => 10,
    ]);

    $crudo = DB::table('pedidos')->where('id', $pedido->id)->first();
    expect($crudo->direccion_entrega)->not->toContain('Calle 80')
        ->and($crudo->referencia_entrega)->not->toContain('Torre')
        ->and($pedido->fresh()->direccion_entrega)->toBe('Calle 80 # 12-34');
});
