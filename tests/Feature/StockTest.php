<?php

namespace Tests\Feature;

use App\Exceptions\StockInsuficiente;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\MovimientoStock;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\User;
use App\Services\PedidoEstadoService;
use App\Services\StockService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4-02: stock validado al crear, descontado al confirmar, devuelto al cancelar,
 * y nunca negativo.
 */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private Categoria $categoria;
    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $this->categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->cliente   = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    }

    // ---------- Ayudantes ----------

    private function usuario(string $rol): User
    {
        $user = User::factory()->create(['activo' => true]);
        $user->forceFill(['two_factor_confirmed_at' => now()])->save(); // admin exige 2FA
        $user->assignRole($rol);

        return $user;
    }

    private function producto(int $stock, array $extra = []): Producto
    {
        return Producto::forceCreate(array_merge([
            'categoria_id' => $this->categoria->id, 'codigo' => 'P-' . uniqid(), 'nombre' => 'Producto ' . uniqid(),
            'precio' => 10, 'stock' => $stock, 'disponible' => true, 'activo' => true,
        ], $extra));
    }

    /** @param array<int, array{0: Producto, 1: int}> $lineas */
    private function pedido(array $lineas, string $estado = 'pendiente'): Pedido
    {
        $pedido = Pedido::forceCreate([
            'numero' => 'PED-' . uniqid(), 'cliente_id' => $this->cliente->id, 'user_id' => $this->usuario('operador')->id,
            'direccion_entrega' => 'Calle 1', 'estado' => $estado, 'subtotal' => 0, 'total' => 0,
        ]);
        foreach ($lineas as [$producto, $cantidad]) {
            PedidoItem::forceCreate([
                'pedido_id' => $pedido->id, 'producto_id' => $producto->id, 'nombre_producto' => $producto->nombre,
                'precio_unitario' => 10, 'cantidad' => $cantidad, 'subtotal' => 10 * $cantidad,
            ]);
        }

        return $pedido;
    }

    private function datosPedido(array $items): array
    {
        return [
            'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
            'costo_delivery' => 0, 'items' => $items,
        ];
    }

    private function estados(): PedidoEstadoService
    {
        return app(PedidoEstadoService::class);
    }

    // ---------- StockService ----------

    public function test_una_salida_mayor_que_el_stock_se_rechaza_sin_tocar_nada(): void
    {
        $producto = $this->producto(3);

        try {
            StockService::registrar($producto, 'salida', 5);
            $this->fail('Se permitió dejar el stock negativo');
        } catch (StockInsuficiente $e) {
            $this->assertStringContainsString('se piden 5, hay 3', $e->getMessage());
        }

        $this->assertSame(3, $producto->fresh()->stock);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_el_ajuste_conserva_su_signo(): void
    {
        $producto = $this->producto(10);

        StockService::registrar($producto, 'ajuste', -4, ['motivo' => 'Conteo']);
        $this->assertSame(6, $producto->fresh()->stock);

        StockService::registrar($producto, 'ajuste', 2, ['motivo' => 'Conteo']);
        $this->assertSame(8, $producto->fresh()->stock);

        $this->expectException(StockInsuficiente::class);
        StockService::registrar($producto, 'ajuste', -9, ['motivo' => 'Conteo']);
    }

    // ---------- Al crear el pedido ----------

    public function test_crear_pedido_sin_stock_suficiente_se_rechaza(): void
    {
        $producto = $this->producto(2);

        $this->actingAs($this->usuario('operador'))
            ->post(route('pedidos.store'), $this->datosPedido([['producto_id' => $producto->id, 'cantidad' => 3]]))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_crear_pedido_suma_las_lineas_del_mismo_producto(): void
    {
        $producto = $this->producto(4);

        $this->actingAs($this->usuario('operador'))
            ->post(route('pedidos.store'), $this->datosPedido([
                ['producto_id' => $producto->id, 'cantidad' => 3],
                ['producto_id' => $producto->id, 'cantidad' => 2],
            ]))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_crear_pedido_con_producto_no_disponible_se_rechaza(): void
    {
        $producto = $this->producto(10, ['disponible' => false]);

        $this->actingAs($this->usuario('operador'))
            ->post(route('pedidos.store'), $this->datosPedido([['producto_id' => $producto->id, 'cantidad' => 1]]))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_crear_pedido_no_descuenta_stock_todavia(): void
    {
        $producto = $this->producto(5);

        $this->actingAs($this->usuario('operador'))
            ->post(route('pedidos.store'), $this->datosPedido([['producto_id' => $producto->id, 'cantidad' => 2]]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame(5, $producto->fresh()->stock);
    }

    // ---------- Al confirmar ----------

    public function test_confirmar_descuenta_y_deja_movimiento(): void
    {
        $producto = $this->producto(5);
        $pedido   = $this->pedido([[$producto, 2]]);

        $this->estados()->cambiar($pedido, 'confirmado', null, $this->usuario('operador'));

        $this->assertSame(3, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', [
            'producto_id' => $producto->id, 'pedido_id' => $pedido->id, 'tipo' => 'salida', 'cantidad' => -2,
        ]);
    }

    public function test_confirmar_sin_stock_es_todo_o_nada_y_el_pedido_sigue_pendiente(): void
    {
        $conStock = $this->producto(10);
        $sinStock = $this->producto(1);
        $pedido   = $this->pedido([[$conStock, 2], [$sinStock, 3]]);

        $this->actingAs($this->usuario('operador'))
            ->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'confirmado'])
            ->assertStatus(422)
            ->assertJsonFragment(['success' => false]);

        $this->assertSame('pendiente', $pedido->fresh()->estado);
        $this->assertSame(10, $conStock->fresh()->stock); // tampoco se descontó el que sí tenía
        $this->assertSame(1, $sinStock->fresh()->stock);
        $this->assertDatabaseCount('movimientos_stock', 0);
        $this->assertDatabaseCount('pedido_estados', 0);
    }

    public function test_dos_pedidos_no_pueden_vender_la_misma_unidad(): void
    {
        $producto = $this->producto(3);
        $a = $this->pedido([[$producto, 2]]);
        $b = $this->pedido([[$producto, 2]]);
        $operador = $this->usuario('operador');

        $this->estados()->cambiar($a, 'confirmado', null, $operador);

        $this->expectException(StockInsuficiente::class);
        try {
            $this->estados()->cambiar($b, 'confirmado', null, $operador);
        } finally {
            $this->assertSame(1, $producto->fresh()->stock);
            $this->assertSame('pendiente', $b->fresh()->estado);
        }
    }

    // ---------- Al cancelar ----------

    public function test_cancelar_un_pedido_confirmado_devuelve_el_stock(): void
    {
        $producto = $this->producto(5);
        $pedido   = $this->pedido([[$producto, 2]]);
        $operador = $this->usuario('operador');

        $this->estados()->cambiar($pedido, 'confirmado', null, $operador);
        $this->estados()->cambiar($pedido, 'preparando', null, $operador);
        $this->estados()->cambiar($pedido, 'cancelado', 'El cliente desistió', $operador);

        $this->assertSame(5, $producto->fresh()->stock);
        $devolucion = MovimientoStock::where('pedido_id', $pedido->id)->where('tipo', 'entrada')->firstOrFail();
        $this->assertSame(2, $devolucion->cantidad);
        $this->assertSame('Devolución (pedido)', $devolucion->tipoTexto());
    }

    public function test_cancelar_un_pedido_pendiente_no_mueve_stock(): void
    {
        $producto = $this->producto(5);
        $pedido   = $this->pedido([[$producto, 2]]);

        $this->estados()->cambiar($pedido, 'cancelado', 'Duplicado', $this->usuario('operador'));

        $this->assertSame(5, $producto->fresh()->stock);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    public function test_un_pedido_devuelto_no_repone_stock_solo(): void
    {
        $producto = $this->producto(5);
        $pedido   = $this->pedido([[$producto, 2]]);
        $operador = $this->usuario('operador');

        $this->estados()->cambiar($pedido, 'confirmado', null, $operador);
        $this->estados()->cambiar($pedido, 'en_camino', null, $operador);
        $this->estados()->cambiar($pedido, 'devuelto', 'Cliente rechazó el pedido', $operador);

        $this->assertSame(3, $producto->fresh()->stock);
    }

    // ---------- Productos sin control de stock ----------

    public function test_producto_sin_control_de_stock_se_vende_sin_descontar(): void
    {
        $plato  = $this->producto(0, ['controla_stock' => false]);
        $pedido = $this->pedido([[$plato, 4]]);

        $this->estados()->cambiar($pedido, 'confirmado', null, $this->usuario('operador'));

        $this->assertSame('confirmado', $pedido->fresh()->estado);
        $this->assertSame(0, $plato->fresh()->stock);
        $this->assertDatabaseCount('movimientos_stock', 0);
    }

    // ---------- Ficha del producto e inventario ----------

    public function test_el_stock_inicial_de_un_producto_nuevo_queda_en_el_kardex(): void
    {
        $this->actingAs($this->usuario('admin'))
            ->post(route('productos.store'), [
                'categoria_id' => $this->categoria->id, 'codigo' => 'NUEVO-1', 'nombre' => 'Arepa',
                'precio' => 8, 'unidad' => 'unidad', 'stock' => 12, 'disponible' => 1, 'controla_stock' => 1,
            ])
            ->assertSessionHasNoErrors();

        $producto = Producto::where('codigo', 'NUEVO-1')->firstOrFail();
        $this->assertSame(12, $producto->stock);
        $this->assertTrue($producto->controla_stock);
        $this->assertDatabaseHas('movimientos_stock', ['producto_id' => $producto->id, 'tipo' => 'entrada', 'cantidad' => 12]);
    }

    public function test_cambiar_el_stock_en_la_ficha_crea_un_ajuste_sin_pisar_ventas(): void
    {
        $producto = $this->producto(10);
        $admin    = $this->usuario('admin');
        $datos    = [
            'categoria_id' => $this->categoria->id, 'codigo' => $producto->codigo, 'nombre' => $producto->nombre,
            'precio' => 10, 'unidad' => 'unidad', 'disponible' => 1, 'activo' => 1, 'controla_stock' => 1,
        ];

        // Mientras el admin tiene la ficha abierta (stock 10), se venden 2
        StockService::registrar($producto, 'salida', 2);

        // Guarda sin tocar el stock: no debe crear un ajuste de +2
        $this->actingAs($admin)->put(route('productos.update', $producto), $datos + ['stock' => 10, 'stock_original' => 10]);
        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertDatabaseMissing('movimientos_stock', ['producto_id' => $producto->id, 'tipo' => 'ajuste']);

        // Ahora sí lo cambia de 8 a 15: ajuste de +7
        $this->actingAs($admin)->put(route('productos.update', $producto), $datos + ['stock' => 15, 'stock_original' => 8]);
        $this->assertSame(15, $producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', ['producto_id' => $producto->id, 'tipo' => 'ajuste', 'cantidad' => 7]);
    }

    public function test_ajuste_negativo_desde_inventario(): void
    {
        $producto = $this->producto(10);

        $this->actingAs($this->usuario('admin'))
            ->post(route('inventario.ajustar', $producto), ['tipo' => 'ajuste', 'cantidad' => -3, 'motivo' => 'Conteo físico'])
            ->assertSessionHas('success');

        $this->assertSame(7, $producto->fresh()->stock);
    }

    public function test_merma_mayor_que_el_stock_se_rechaza(): void
    {
        $producto = $this->producto(2);

        $this->actingAs($this->usuario('admin'))
            ->post(route('inventario.ajustar', $producto), ['tipo' => 'merma', 'cantidad' => 5, 'motivo' => 'Vencido'])
            ->assertSessionHas('error');

        $this->assertSame(2, $producto->fresh()->stock);
    }
}
