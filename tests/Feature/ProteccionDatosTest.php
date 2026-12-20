<?php

use App\Models\Actividad;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\ProteccionDatos;

/*
| F3-10: protección de datos personales (Ley 1581): autorización, política,
| exportar (acceso) y suprimir (supresión).
*/

beforeEach(function () {
    sembrarRoles();
    $this->admin = usuarioConRol('admin');
    $this->cliente = Cliente::forceCreate([
        'nombre' => 'Ana', 'apellido' => 'Gómez', 'email' => 'ana@ejemplo.com',
        'telefono' => '3001234567', 'direccion' => 'Calle 45 # 12-30', 'referencia' => 'Portón verde',
    ]);
    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
        'precio' => 20000, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->actingAs($this->admin)->post(route('pedidos.store'), [
        'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 45 # 12-30', 'referencia_entrega' => 'Portón verde',
        'tipo_pago' => 'efectivo', 'costo_delivery' => 0, 'notas' => 'Llamar a Ana al llegar',
        'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
    ])->assertSessionHasNoErrors();
    $this->pedido = Pedido::query()->firstOrFail();
});

it('guarda la autorización del cliente con fecha y medio', function () {
    $this->actingAs($this->admin)->put(route('clientes.update', $this->cliente), [
        'nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 45 # 12-30', 'tipo' => 'regular',
        'autoriza_datos' => '1', 'autoriza_datos_medio' => 'whatsapp', 'acepta_publicidad' => '0',
    ])->assertSessionHasNoErrors();

    $cliente = $this->cliente->fresh();
    expect($cliente->autoriza_datos_at)->not->toBeNull()
        ->and($cliente->autoriza_datos_medio)->toBe('whatsapp')
        ->and($cliente->acepta_publicidad)->toBeFalse();

    // Autorizar sin decir cómo: error
    $this->actingAs($this->admin)->put(route('clientes.update', $this->cliente), [
        'nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1', 'tipo' => 'regular',
        'autoriza_datos' => '1', 'autoriza_datos_medio' => '',
    ])->assertSessionHasErrors('autoriza_datos_medio');
});

it('exporta todos los datos del cliente y lo deja en la bitácora', function () {
    $respuesta = $this->actingAs($this->admin)->get(route('clientes.datos.exportar', $this->cliente))->assertOk();
    $datos = json_decode($respuesta->streamedContent(), true);

    expect($datos['cliente']['telefono'])->toBe('3001234567')
        ->and($datos['cliente']['direccion'])->toBe('Calle 45 # 12-30')
        ->and($datos['pedidos'])->toHaveCount(1)
        ->and($datos['pedidos'][0]['notas'])->toBe('Llamar a Ana al llegar')
        ->and(Actividad::query()->where('event', 'datos_exportados')->exists())->toBeTrue();
});

it('suprime los datos personales y conserva el pedido sin ellos', function () {
    $this->actingAs($this->admin)->delete(route('clientes.datos.suprimir', $this->cliente), ['confirmacion' => 'otra cosa'])
        ->assertSessionHasErrors('confirmacion');
    expect($this->cliente->fresh()->anonimizado_at)->toBeNull();

    $this->actingAs($this->admin)->delete(route('clientes.datos.suprimir', $this->cliente), ['confirmacion' => 'SUPRIMIR'])
        ->assertRedirect(route('clientes.index'));

    $cliente = Cliente::withTrashed()->findOrFail($this->cliente->id);
    $pedido = $this->pedido->fresh();
    expect($cliente->anonimizado_at)->not->toBeNull()
        ->and($cliente->nombre)->toBe(__('Cliente suprimido'))
        ->and($cliente->email)->toBeNull()
        ->and($cliente->telefono)->toBe('')
        ->and($cliente->direccion)->toBe('')
        ->and($cliente->telefono_hash)->toBeNull()
        ->and(Cliente::buscar('3001234567')->count())->toBe(0)
        ->and($pedido)->not->toBeNull()
        ->and((float) $pedido->total)->toBe(20000.0)
        ->and($pedido->direccion_entrega)->toBe('')
        ->and($pedido->referencia_entrega)->toBeNull()
        ->and($pedido->notas)->toBeNull();

    // La bitácora tiene un solo registro de la supresión, sin los datos viejos
    $registros = Actividad::query()->where('subject_type', Cliente::class)->where('subject_id', $cliente->id)
        ->where('created_at', '>=', now()->subMinute())->latest('id')->get();
    expect($registros->first()->event)->toBe('datos_suprimidos')
        ->and(json_encode($registros->first()->properties))->not->toContain('Gómez');

    // Ya no se puede exportar ni volver a suprimir
    $this->actingAs($this->admin)->get(route('clientes.datos.exportar', $cliente))->assertNotFound();
});

it('un operador no puede exportar ni suprimir datos', function () {
    $operador = usuarioConRol('operador');
    $this->actingAs($operador)->get(route('clientes.datos.exportar', $this->cliente))->assertForbidden();
    $this->actingAs($operador)->delete(route('clientes.datos.suprimir', $this->cliente), ['confirmacion' => 'SUPRIMIR'])->assertForbidden();
});

it('la política es pública y la empresa puede cambiarla', function () {
    auth()->logout();
    $this->get(route('politica-datos'))->assertOk()->assertSeeText(__('Política de tratamiento de datos personales'));

    $this->actingAs($this->admin)->put(route('configuracion.politica-datos'), ['politica_datos' => 'Nuestra política propia.'])
        ->assertSessionHasNoErrors();
    auth()->logout();
    $this->get(route('politica-datos'))->assertSeeText('Nuestra política propia.');

    // Vacía: vuelve el borrador
    $this->actingAs($this->admin)->put(route('configuracion.politica-datos'), ['politica_datos' => '']);
    expect(Empresa::query()->first()->politica_datos)->toBeNull()
        ->and(ProteccionDatos::politica(Empresa::query()->first()))->toContain('BORRADOR');
});

it('los formularios de edición no traen comillas escapadas en el teléfono', function () {
    $html = $this->actingAs($this->admin)->get(route('clientes.edit', $this->cliente))->assertOk()->getContent();
    expect($html)->not->toContain('value=\\"')
        ->and($html)->toContain('name="autoriza_datos"');

    $this->actingAs($this->admin)->get(route('clientes.show', $this->cliente))->assertOk()
        ->assertSeeText(__('Sin autorización de datos'))->assertSee(route('clientes.datos.exportar', $this->cliente), false);
});
