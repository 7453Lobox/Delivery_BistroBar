<?php

use App\Exceptions\SinEmpresa;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\EmpresaActual;
use App\Support\Secuencia;
use Illuminate\Support\Facades\DB;

/*
| F2-05: numeración de pedidos por empresa con secuencia y bloqueo.
| (La prueba de concurrencia real se hizo en MySQL con 6 procesos a la vez:
| 360 números del 1 al 360, sin repetidos ni huecos.)
*/

beforeEach(function () {
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create(['zona_horaria' => 'Europe/Madrid']);
});

function pedidoSinNumero(Empresa $empresa): Pedido
{
    return EmpresaActual::con($empresa, function () {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '300'.random_int(1000000, 9999999), 'direccion' => 'Calle 1']);

        return Pedido::forceCreate([
            'cliente_id' => $cliente->id, 'user_id' => usuarioConRol('operador')->id,
            'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 10, 'total' => 10,
        ]);
    });
}

it('cada empresa tiene su propia secuencia', function () {
    expect(Secuencia::siguiente('pedidos', $this->a->id))->toBe(1)
        ->and(Secuencia::siguiente('pedidos', $this->a->id))->toBe(2)
        ->and(Secuencia::siguiente('pedidos', $this->b->id))->toBe(1)
        ->and(Secuencia::actual('pedidos', $this->a->id))->toBe(2);
});

it('una empresa nueva nace con su secuencia de pedidos', function () {
    expect(DB::table('secuencias')->where('empresa_id', $this->b->id)->where('clave', 'pedidos')->value('ultimo'))->toBe(0);
});

it('el pedido recibe el número de la secuencia de su empresa con la fecha de su zona horaria', function () {
    $a1 = pedidoSinNumero($this->a);
    $a2 = pedidoSinNumero($this->a);
    $b1 = pedidoSinNumero($this->b);

    $hoyMadrid = now('Europe/Madrid')->format('Ymd');

    expect($a1->numero)->toEndWith('-0001')
        ->and($a2->numero)->toEndWith('-0002')
        ->and($b1->numero)->toBe("PED-{$hoyMadrid}-0001");
});

it('si el pedido no se guarda, el número no se pierde', function () {
    try {
        DB::transaction(function () {
            Secuencia::siguiente('pedidos', $this->a->id);
            throw new RuntimeException('falla al guardar el pedido');
        });
    } catch (RuntimeException) {
    }

    expect(Secuencia::siguiente('pedidos', $this->a->id))->toBe(1);
});

it('el formulario de pedidos usa la secuencia', function () {
    $operador = usuarioConRol('operador');
    $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $producto = Producto::forceCreate([
        'categoria_id' => Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos'])->id,
        'codigo' => 'P-1', 'nombre' => 'Hamburguesa', 'precio' => 10, 'stock' => 5, 'activo' => true, 'disponible' => true,
    ]);
    DB::table('secuencias')->where('empresa_id', $this->a->id)->update(['ultimo' => 41]);

    $this->actingAs($operador)->post(route('pedidos.store'), [
        'cliente_id' => $cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
    ])->assertSessionHasNoErrors();

    expect(Pedido::latest('id')->value('numero'))->toEndWith('-0042');
});

it('sin empresa no se puede pedir un número', function () {
    EmpresaActual::porDefecto(null);

    Secuencia::siguiente('pedidos');
})->throws(SinEmpresa::class);
