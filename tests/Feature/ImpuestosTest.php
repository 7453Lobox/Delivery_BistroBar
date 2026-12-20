<?php

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\EmpresaActual;
use App\Support\Impuestos;

/*
| F3-07: impuestos configurables por empresa.
*/

function empresaConImpuesto(bool $activo, float $tasa = 19, bool $incluido = true, string $moneda = 'COP'): Empresa
{
    $empresa = Empresa::query()->firstOrFail();
    $empresa->update(['impuesto_activo' => $activo, 'impuesto_nombre' => 'IVA', 'impuesto_tasa' => $tasa, 'precios_con_impuesto' => $incluido, 'moneda' => $moneda]);
    EmpresaActual::olvidar($empresa->id);

    return $empresa->fresh();
}

beforeEach(function () {
    sembrarRoles();
    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $this->producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
        'precio' => 11900, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->exento = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'AGU', 'nombre' => 'Agua',
        'precio' => 2000, 'impuesto_tasa' => 0, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $this->admin = usuarioConRol('admin');
});

afterEach(fn () => EmpresaActual::fijar(null));

function crearPedidoImpuesto($test, array $items, float $envio = 5000, float $descuento = 0): Pedido
{
    $test->actingAs($test->admin)->post(route('pedidos.store'), [
        'cliente_id' => $test->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'costo_delivery' => $envio, 'descuento' => $descuento, 'items' => $items,
    ])->assertSessionHasNoErrors();

    return Pedido::query()->latest('id')->firstOrFail();
}

it('sin impuesto activo el total no cambia', function () {
    empresaConImpuesto(false);
    $pedido = crearPedidoImpuesto($this, [['producto_id' => $this->producto->id, 'cantidad' => 1]]);

    expect((float) $pedido->total)->toBe(16900.0)
        ->and((float) $pedido->impuesto)->toBe(0.0)
        ->and($pedido->impuesto_nombre)->toBeNull();
});

it('con precios que incluyen el impuesto, informa la parte de impuesto sin cambiar el total', function () {
    empresaConImpuesto(true, 19, true);
    $pedido = crearPedidoImpuesto($this, [['producto_id' => $this->producto->id, 'cantidad' => 1]]);

    // 11.900 con IVA 19 % incluido → base 10.000, IVA 1.900; el envío no lleva impuesto
    expect((float) $pedido->total)->toBe(16900.0)
        ->and((float) $pedido->impuesto)->toBe(1900.0)
        ->and($pedido->impuesto_nombre)->toBe('IVA')
        ->and($pedido->precios_con_impuesto)->toBeTrue()
        ->and((float) $pedido->items()->first()->impuesto_tasa)->toBe(19.0);
});

it('con precios sin impuesto, lo suma al total', function () {
    empresaConImpuesto(true, 16, false, 'MXN');
    $pedido = crearPedidoImpuesto($this, [['producto_id' => $this->producto->id, 'cantidad' => 1]], envio: 50);

    // 11.900 + 16 % = 1.904 de IVA; + envío 50 sin impuesto
    expect((float) $pedido->impuesto)->toBe(1904.0)
        ->and((float) $pedido->total)->toBe(11900.0 + 1904 + 50);
});

it('el producto exento no lleva impuesto y el descuento baja la base', function () {
    empresaConImpuesto(true, 19, false);
    // 11.900 gravado + 2.000 exento = 13.900; descuento 1.390 (10 %) se reparte
    $pedido = crearPedidoImpuesto($this, [
        ['producto_id' => $this->producto->id, 'cantidad' => 1],
        ['producto_id' => $this->exento->id, 'cantidad' => 1],
    ], envio: 0, descuento: 1390);

    // base gravada 11.900 × 0,9 = 10.710 → IVA 19 % = 2.034,9 → COP sin decimales: 2.035
    expect((float) $pedido->impuesto)->toBe(2035.0)
        ->and((float) $pedido->total)->toBe(13900.0 - 1390 + 2035);
});

it('las tasas sugeridas dependen del país', function () {
    expect(Impuestos::sugerido('CO'))->toBe(['INC', 8.0])
        ->and(Impuestos::sugerido('MX'))->toBe(['IVA', 16.0])
        ->and(Impuestos::sugerido('ES'))->toBe(['IVA', 10.0])
        ->and(Impuestos::sugerido('PE'))->toBe(['IGV', 18.0]);
});

it('el admin configura los impuestos y los pedidos viejos no cambian', function () {
    empresaConImpuesto(false);
    $viejo = crearPedidoImpuesto($this, [['producto_id' => $this->producto->id, 'cantidad' => 1]]);

    $this->actingAs($this->admin)->put(route('configuracion.impuestos'), [
        'impuesto_activo' => '1', 'impuesto_nombre' => 'INC', 'impuesto_tasa' => '8', 'precios_con_impuesto' => '1',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $empresa = Empresa::query()->firstOrFail();
    expect($empresa->impuesto_activo)->toBeTrue()
        ->and((float) $empresa->impuesto_tasa)->toBe(8.0)
        ->and((float) $viejo->fresh()->impuesto)->toBe(0.0);

    $this->actingAs($this->admin)->put(route('configuracion.impuestos'), [
        'impuesto_activo' => '1', 'impuesto_nombre' => '', 'impuesto_tasa' => '150',
    ])->assertSessionHasErrors(['impuesto_nombre', 'impuesto_tasa']);
});

it('un operador no puede cambiar los impuestos', function () {
    $this->actingAs(usuarioConRol('operador'))->put(route('configuracion.impuestos'), [
        'impuesto_activo' => '1', 'impuesto_nombre' => 'IVA', 'impuesto_tasa' => '19',
    ])->assertForbidden();
});

it('las pantallas muestran el impuesto', function () {
    empresaConImpuesto(true, 16, false, 'MXN');
    $pedido = crearPedidoImpuesto($this, [['producto_id' => $this->producto->id, 'cantidad' => 1]], envio: 50);

    $this->actingAs($this->admin)->get(route('configuracion.index'))->assertOk()
        ->assertSee('name="impuesto_tasa"', false);
    $this->actingAs($this->admin)->get(route('pedidos.create'))->assertOk()
        ->assertSee('id="resumenImpuesto"', false)->assertSee('data-tasa=', false);
    $this->actingAs($this->admin)->get(route('pedidos.show', $pedido))->assertOk()
        ->assertSeeText('IVA 16 %');
    $this->actingAs($this->admin)->get(route('productos.create'))->assertOk()
        ->assertSee('name="impuesto_tasa"', false);
});

it('al editar un producto sin enviar la tasa, la conserva', function () {
    empresaConImpuesto(false);
    $this->actingAs($this->admin)->put(route('productos.update', $this->exento), [
        'categoria_id' => $this->exento->categoria_id, 'codigo' => 'AGU', 'nombre' => 'Agua fría',
        'precio' => 2000, 'unidad' => 'unidad', 'stock' => 10,
    ]);

    expect($this->exento->fresh()->impuesto_tasa)->not->toBeNull();
});
