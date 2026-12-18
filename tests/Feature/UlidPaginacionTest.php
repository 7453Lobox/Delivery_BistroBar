<?php

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\User;
use App\Support\Paginacion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

/*
| F1-18: ULID como identificador público en URLs y API, y tope de paginación.
*/

beforeEach(function () {
    sembrarRoles();
    $this->operador = usuarioConRol('operador');
    $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'apellido' => 'Ruiz', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $this->categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
});

function pedidoDe(User $usuario, Cliente $cliente): Pedido
{
    $pedido = Pedido::forceCreate([
        'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $usuario->id,
        'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 20, 'total' => 20,
    ]);
    PedidoItem::forceCreate([
        'pedido_id' => $pedido->id, 'nombre_producto' => 'Hamburguesa',
        'precio_unitario' => 10, 'cantidad' => 2, 'subtotal' => 20,
    ]);

    return $pedido;
}

function productos(Categoria $categoria, int $n): void
{
    for ($i = 1; $i <= $n; $i++) {
        Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => "P-{$i}", 'nombre' => "Producto {$i}",
            'precio' => 10, 'stock' => 5, 'activo' => true, 'disponible' => true,
        ]);
    }
}

// ---------- ULID en los modelos y las URLs ----------

it('los registros nuevos reciben un ULID y el id sigue siendo entero', function () {
    expect($this->cliente->ulid)->toBeString()
        ->and(Str::isUlid($this->cliente->ulid))->toBeTrue()
        ->and($this->cliente->id)->toBeInt()
        ->and($this->operador->ulid)->not->toBeEmpty();
});

it('las URLs usan el ULID y no el id', function () {
    $pedido = pedidoDe($this->operador, $this->cliente);

    expect(route('pedidos.show', $pedido))->toEndWith('/pedidos/'.$pedido->ulid)
        ->and(route('clientes.show', $this->cliente))->toEndWith('/clientes/'.$this->cliente->ulid);

    $this->actingAs($this->operador)->get('/pedidos/'.$pedido->ulid)->assertOk();
    $this->actingAs($this->operador)->get('/clientes/'.$this->cliente->ulid)->assertOk();
});

it('el id entero o un valor inventado en la URL responde 404', function () {
    $pedido = pedidoDe($this->operador, $this->cliente);

    $this->actingAs($this->operador)->get('/pedidos/'.$pedido->id)->assertNotFound();
    $this->actingAs($this->operador)->get('/clientes/'.$this->cliente->id)->assertNotFound();
    $this->actingAs($this->operador)->get("/pedidos/1' OR '1'='1")->assertNotFound();
    $this->actingAs($this->operador)->get('/pedidos/'.Str::lower((string) Str::ulid()))->assertNotFound();
});

// ---------- API ----------

it('la API publica el ULID como id y no expone columnas internas', function () {
    $pedido = pedidoDe($this->operador, $this->cliente);
    Sanctum::actingAs($this->operador, ['pedidos:leer']);

    $json = $this->getJson('/api/pedidos/'.$pedido->ulid)->assertOk()->json('data');

    expect($json['id'])->toBe($pedido->ulid)
        ->and($json['cliente']['id'])->toBe($this->cliente->ulid)
        ->and($json['items'])->toHaveCount(1)
        ->and($json)->not->toHaveKeys(['cliente_id', 'user_id', 'repartidor_id', 'zona_id', 'cupon_id', 'deleted_at']);

    $this->getJson('/api/pedidos/'.$pedido->id)->assertNotFound();
});

it('la lista de pedidos de la API va paginada con ULID', function () {
    pedidoDe($this->operador, $this->cliente);
    Sanctum::actingAs($this->operador, ['pedidos:leer']);

    $r = $this->getJson('/api/pedidos')->assertOk();
    expect(Str::isUlid($r->json('data.0.id')))->toBeTrue()
        ->and($r->json('meta.per_page'))->toBe(Paginacion::POR_DEFECTO);
});

it('los productos de la API van paginados y filtran por el ULID de la categoría', function () {
    productos($this->categoria, 3);
    $otra = Categoria::forceCreate(['nombre' => 'Bebidas', 'slug' => 'bebidas']);
    Producto::forceCreate([
        'categoria_id' => $otra->id, 'codigo' => 'B-1', 'nombre' => 'Agua',
        'precio' => 2, 'stock' => 5, 'activo' => true, 'disponible' => true,
    ]);
    Sanctum::actingAs($this->operador, ['catalogo:leer']);

    $r = $this->getJson('/api/productos?por_pagina=2')->assertOk();
    expect($r->json('data'))->toHaveCount(2)
        ->and($r->json('meta.total'))->toBe(4)
        ->and($r->json('data.0.categoria.id'))->toBeString();

    $r = $this->getJson('/api/productos?categoria='.$otra->ulid)->assertOk();
    expect(collect($r->json('data'))->pluck('nombre')->all())->toBe(['Agua']);

    $this->getJson('/api/categorias')->assertOk()
        ->assertJsonPath('data.0.id', fn ($id) => Str::isUlid($id));
});

it('por_pagina nunca pasa del máximo', function () {
    productos($this->categoria, 3);
    Sanctum::actingAs($this->operador, ['catalogo:leer']);

    expect($this->getJson('/api/productos?por_pagina=100000')->json('meta.per_page'))->toBe(Paginacion::MAXIMO)
        ->and($this->getJson('/api/productos?por_pagina=0')->json('meta.per_page'))->toBe(1)
        ->and($this->getJson('/api/productos?por_pagina=abc')->json('meta.per_page'))->toBe(50)
        ->and($this->getJson('/api/productos?por_pagina[]=5')->json('meta.per_page'))->toBe(50);
});

it('Paginacion::porPagina respeta el tope', function (mixed $valor, int $esperado) {
    expect(Paginacion::porPagina(Request::create('/x', 'GET', ['por_pagina' => $valor])))->toBe($esperado);
})->with([
    ['10', 10],
    ['500', Paginacion::MAXIMO],
    ['-3', 1],
    ['', Paginacion::POR_DEFECTO],
    ['1e3', Paginacion::POR_DEFECTO],
]);
