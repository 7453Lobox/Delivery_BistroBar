<?php

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\Zona;

/*
| F4-09: un pedido de punta a punta por las pantallas, como lo usa el negocio:
| crear (con zona y cupón) → confirmar → asignar → el repartidor entrega →
| cobrar. Las reglas sueltas están en PedidoEstadoTest, StockTest, CuponTest,
| ZonaPedidoTest, EntregaEstadoTest y PagoTest.
*/

beforeEach(function () {
    sembrarRoles();

    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $this->producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
        'precio' => 20, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $this->zona    = Zona::forceCreate([
        'nombre' => 'Norte', 'distrito' => 'Chapinero', 'costo_delivery' => 5,
        'tiempo_estimado_min' => 30, 'monto_minimo_pedido' => 30, 'activo' => true,
    ]);
    Cupon::forceCreate(['codigo' => 'BIENVENIDA', 'tipo' => 'porcentaje', 'valor' => 10, 'monto_minimo' => 0, 'activo' => true, 'usos_maximos' => 5]);

    $this->admin = usuarioConRol('admin');

    $this->usuarioRepartidor = usuarioConRol('repartidor');
    $this->repartidor = Repartidor::forceCreate([
        'nombre' => 'Luis', 'apellido' => 'Pérez', 'dni' => '12345678', 'telefono' => '3009876543',
        'estado' => 'disponible', 'activo' => true, 'total_entregas' => 0, 'user_id' => $this->usuarioRepartidor->id,
    ]);
});

it('recorre todo el pedido y deja stock, cupón, entrega y pago en orden', function () {
    // 1. Crear: 3 hamburguesas = 60; cupón 10% = 6; envío de la zona = 5 → total 59
    $this->actingAs($this->admin)->post(route('pedidos.store'), [
        'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'zona_id' => $this->zona->id, 'costo_delivery' => 0, 'codigo_cupon' => 'bienvenida',
        'items' => [['producto_id' => $this->producto->id, 'cantidad' => 3]],
    ])->assertSessionHasNoErrors();

    $pedido = Pedido::firstOrFail();
    expect($pedido)
        ->estado->toBe('pendiente')
        ->and((float) $pedido->total)->toBe(59.0)
        ->and($pedido->codigo_cupon)->toBe('BIENVENIDA')
        ->and($this->producto->fresh()->stock)->toBe(10); // crear no descuenta

    // 2. Confirmar: se descuenta el stock
    $this->actingAs($this->admin)->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'confirmado'])->assertOk();
    expect($this->producto->fresh()->stock)->toBe(7);

    // 3. Asignar repartidor: el pedido sigue confirmado
    $this->actingAs($this->admin)->post(route('entregas.asignar'), [
        'pedido_id' => $pedido->id, 'repartidor_id' => $this->repartidor->id,
    ])->assertSessionHas('success');
    expect($pedido->fresh()->estado)->toBe('confirmado')
        ->and($this->repartidor->fresh()->estado)->toBe('ocupado');

    // 4. El repartidor recoge y entrega desde su panel
    $entrega = $pedido->entregas()->firstOrFail();
    $this->actingAs($this->usuarioRepartidor)->post(route('repartidor.actualizar', $entrega), ['estado' => 'recogido']);
    expect($pedido->fresh()->estado)->toBe('en_camino');

    $this->actingAs($this->usuarioRepartidor)->post(route('repartidor.actualizar', $entrega), ['estado' => 'entregado']);
    expect($pedido->fresh()->estado)->toBe('entregado')
        ->and($this->repartidor->fresh())->estado->toBe('disponible')->total_entregas->toBe(1);

    // 5. Cobrar en efectivo con vuelto; no se puede cobrar de más
    $this->actingAs($this->admin)->post(route('pagos.store'), [
        'pedido_id' => $pedido->id, 'metodo' => 'efectivo', 'monto' => 59, 'recibido' => 100,
    ])->assertSessionHas('success');
    $this->actingAs($this->admin)->post(route('pagos.store'), [
        'pedido_id' => $pedido->id, 'metodo' => 'efectivo', 'monto' => 1,
    ])->assertSessionHas('error');

    $pedido->refresh();
    expect($pedido->estado_pago)->toBe('pagado')
        ->and((float) $pedido->pagos()->first()->vuelto)->toBe(41.0)
        ->and(Cupon::first()->usos_actuales)->toBe(1);

    // 6. El historial guarda cada paso, con su origen
    expect($pedido->historialEstados->pluck('estado_nuevo')->map->value->all())
        ->toBe(['pendiente', 'confirmado', 'en_camino', 'entregado'])
        ->and($pedido->historialEstados->last()->origen)->toBe('repartidor');
});

it('cancelar devuelve stock y cupón, y libera al repartidor', function () {
    $this->actingAs($this->admin)->post(route('pedidos.store'), [
        'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'zona_id' => $this->zona->id, 'codigo_cupon' => 'BIENVENIDA',
        'items' => [['producto_id' => $this->producto->id, 'cantidad' => 2]],
    ])->assertSessionHasNoErrors();
    $pedido = Pedido::firstOrFail();

    $this->actingAs($this->admin)->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'confirmado'])->assertOk();
    $this->actingAs($this->admin)->post(route('entregas.asignar'), ['pedido_id' => $pedido->id, 'repartidor_id' => $this->repartidor->id]);

    $this->actingAs($this->admin)->delete(route('pedidos.destroy', $pedido), ['motivo' => 'El cliente desistió'])
        ->assertRedirect(route('pedidos.index'));

    expect($pedido->fresh()->estado)->toBe('cancelado')
        ->and($this->producto->fresh()->stock)->toBe(10)
        ->and(Cupon::first()->usos_actuales)->toBe(0)
        ->and($pedido->entregas()->first()->estado)->toBe('fallido')
        ->and($this->repartidor->fresh()->estado)->toBe('disponible');
});
