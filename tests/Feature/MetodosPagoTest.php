<?php

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\EmpresaActual;
use App\Support\MetodosPago;

/*
| F3-08: métodos de pago por país, y los que cada empresa acepta.
*/

function empresaDePais(string $pais, ?array $metodos = null): Empresa
{
    $empresa = Empresa::query()->firstOrFail();
    $empresa->update(['pais' => $pais, 'metodos_pago' => $metodos]);
    EmpresaActual::olvidar($empresa->id);

    return $empresa->fresh();
}

beforeEach(function () {
    sembrarRoles();
    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $this->producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
        'precio' => 20000, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $this->admin = usuarioConRol('admin');
});

afterEach(fn () => EmpresaActual::fijar(null));

function pedidoCon($test, string $metodo)
{
    return $test->actingAs($test->admin)->post(route('pedidos.store'), [
        'cliente_id' => $test->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => $metodo,
        'costo_delivery' => 0, 'items' => [['producto_id' => $test->producto->id, 'cantidad' => 1]],
    ]);
}

it('cada país tiene sus métodos', function () {
    expect(MetodosPago::delPais('CO'))->toContain('breb', 'nequi', 'daviplata', 'pse', 'efectivo')->not->toContain('yape', 'spei', 'bizum')
        ->and(MetodosPago::delPais('MX'))->toContain('spei', 'oxxo')->not->toContain('nequi', 'yape')
        ->and(MetodosPago::delPais('ES'))->toContain('bizum')->not->toContain('oxxo')
        ->and(MetodosPago::delPais('PE'))->toContain('yape', 'plin')->not->toContain('breb')
        ->and(MetodosPago::nombre('breb'))->toBe('Bre-B');
});

it('en Colombia se crea un pedido con Bre-B y se rechaza Yape', function () {
    empresaDePais('CO');

    pedidoCon($this, 'breb')->assertSessionHasNoErrors();
    expect(Pedido::query()->latest('id')->value('tipo_pago'))->toBe('breb');

    pedidoCon($this, 'yape')->assertSessionHasErrors('tipo_pago');
});

it('el formulario del pedido muestra solo los métodos de la empresa', function () {
    empresaDePais('CO', ['efectivo', 'breb', 'nequi']);

    $this->actingAs($this->admin)->get(route('pedidos.create'))->assertOk()
        ->assertSee('value="breb"', false)->assertSeeText('Bre-B')
        ->assertDontSee('value="daviplata"', false)->assertDontSee('value="yape"', false);

    pedidoCon($this, 'daviplata')->assertSessionHasErrors('tipo_pago');
});

it('el admin elige los métodos de pago de su país', function () {
    empresaDePais('CO');

    $this->actingAs($this->admin)->put(route('configuracion.metodos-pago'), ['metodos_pago' => ['efectivo', 'nequi', 'breb']])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    expect(Empresa::query()->first()->metodos_pago)->toBe(['efectivo', 'nequi', 'breb']);

    // Uno de otro país o ninguno: rechazado
    $this->actingAs($this->admin)->put(route('configuracion.metodos-pago'), ['metodos_pago' => ['yape']])
        ->assertSessionHasErrors('metodos_pago.0');
    $this->actingAs($this->admin)->put(route('configuracion.metodos-pago'), ['metodos_pago' => []])
        ->assertSessionHasErrors('metodos_pago');

    // Todos los del país se guardan como NULL (los nuevos del país quedan activos)
    $this->actingAs($this->admin)->put(route('configuracion.metodos-pago'), ['metodos_pago' => MetodosPago::delPais('CO')]);
    expect(Empresa::query()->first()->metodos_pago)->toBeNull();
});

it('un pago se registra con un método de la empresa o con el que eligió el pedido', function () {
    empresaDePais('CO');
    pedidoCon($this, 'nequi')->assertSessionHasNoErrors();
    $pedido = Pedido::query()->latest('id')->firstOrFail();

    // La empresa deja de aceptar Nequi: el pedido que ya lo tenía puede pagarse con él
    empresaDePais('CO', ['efectivo']);
    $this->actingAs($this->admin)->post(route('pagos.store'), [
        'pedido_id' => $pedido->id, 'metodo' => 'nequi', 'monto' => 1000,
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->post(route('pagos.store'), [
        'pedido_id' => $pedido->id, 'metodo' => 'daviplata', 'monto' => 1000,
    ])->assertSessionHasErrors('metodo');
});
