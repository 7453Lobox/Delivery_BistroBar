<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use App\Models\Zona;
use App\Services\EntregaService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4-05: la zona fija el costo de envío y el pedido mínimo; el formulario no puede cambiarlos.
 */
class ZonaPedidoTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;
    private Producto $producto;
    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $categoria      = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->cliente  = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1', 'distrito' => 'Chapinero']);
        $this->producto = Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => 'P-1', 'nombre' => 'Hamburguesa',
            'precio' => 25, 'stock' => 100, 'disponible' => true, 'activo' => true,
        ]);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');
    }

    private function zona(array $extra = []): Zona
    {
        return Zona::forceCreate(array_merge([
            'nombre' => 'Norte', 'distrito' => 'Chapinero', 'costo_delivery' => 7,
            'tiempo_estimado_min' => 30, 'monto_minimo_pedido' => 0, 'activo' => true,
        ], $extra));
    }

    /** 2 hamburguesas = subtotal 50 */
    private function crearPedido(array $extra = [], int $cantidad = 2)
    {
        return $this->actingAs($this->operador)->post(route('pedidos.store'), array_merge([
            'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
            'items' => [['producto_id' => $this->producto->id, 'cantidad' => $cantidad]],
        ], $extra));
    }

    public function test_el_costo_de_envio_sale_de_la_zona_y_no_del_formulario(): void
    {
        $zona = $this->zona();

        $this->crearPedido(['zona_id' => $zona->id, 'costo_delivery' => 0])->assertSessionHasNoErrors();

        $pedido = Pedido::firstOrFail();
        $this->assertSame($zona->id, $pedido->zona_id);
        $this->assertEquals(7.00, (float) $pedido->costo_delivery);
        $this->assertEquals(57.00, (float) $pedido->total);
    }

    public function test_si_hay_zonas_activas_la_zona_es_obligatoria(): void
    {
        $this->zona();

        $this->crearPedido(['costo_delivery' => 0])->assertSessionHasErrors('zona_id');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_una_zona_inactiva_no_se_puede_usar(): void
    {
        $this->zona();
        $inactiva = $this->zona(['nombre' => 'Vieja', 'activo' => false]);

        $this->crearPedido(['zona_id' => $inactiva->id])->assertSessionHasErrors('zona_id');
    }

    public function test_sin_zonas_configuradas_el_costo_se_escribe_a_mano(): void
    {
        $this->crearPedido(['costo_delivery' => 4])->assertSessionHasNoErrors();

        $pedido = Pedido::firstOrFail();
        $this->assertNull($pedido->zona_id);
        $this->assertEquals(4.00, (float) $pedido->costo_delivery);
    }

    public function test_el_pedido_minimo_de_la_zona_se_exige(): void
    {
        $zona = $this->zona(['monto_minimo_pedido' => 60]);

        $this->crearPedido(['zona_id' => $zona->id])->assertSessionHasErrors('zona_id');      // 50
        $this->assertDatabaseCount('pedidos', 0);

        $this->crearPedido(['zona_id' => $zona->id], 3)->assertSessionHasNoErrors();          // 75
    }

    public function test_el_minimo_se_mide_antes_del_descuento(): void
    {
        $zona = $this->zona(['monto_minimo_pedido' => 50]);

        $this->crearPedido(['zona_id' => $zona->id, 'descuento' => 10])->assertSessionHasNoErrors();

        $this->assertEquals(47.00, (float) Pedido::firstOrFail()->total); // 50 + 7 - 10
    }

    public function test_sin_distrito_escrito_se_usa_el_de_la_zona(): void
    {
        $zona = $this->zona();

        $this->crearPedido(['zona_id' => $zona->id])->assertSessionHasNoErrors();

        $this->assertSame('Chapinero', Pedido::firstOrFail()->distrito_entrega);
    }

    public function test_asignar_usa_el_tiempo_estimado_de_la_zona(): void
    {
        $zona = $this->zona(['tiempo_estimado_min' => 20]);
        $this->crearPedido(['zona_id' => $zona->id])->assertSessionHasNoErrors();
        $pedido = Pedido::firstOrFail();
        $pedido->forceFill(['estado' => 'confirmado'])->save();
        $repartidor = Repartidor::forceCreate([
            'nombre' => 'Luis', 'apellido' => 'Pérez', 'telefono' => '3000000000', 'dni' => '123',
            'estado' => 'disponible', 'activo' => true,
        ]);

        $this->freezeTime(function () use ($pedido, $repartidor) {
            $entrega = app(EntregaService::class)->asignar($pedido, $repartidor);
            $this->assertEquals(now()->addMinutes(20)->timestamp, $entrega->fecha_entrega_estimada->timestamp);
        });
    }

    public function test_el_formulario_y_la_ficha_muestran_la_zona(): void
    {
        $zona = $this->zona();

        $this->actingAs($this->operador)->get(route('pedidos.create'))
            ->assertOk()->assertSee('name="zona_id"', false);

        $this->crearPedido(['zona_id' => $zona->id])->assertSessionHasNoErrors();

        $this->actingAs($this->operador)->get(route('pedidos.show', Pedido::firstOrFail()))
            ->assertOk()->assertSee('Zona: Norte');
    }

    public function test_la_tarifa_exige_permiso_de_crear_pedidos(): void
    {
        $zona = $this->zona();
        $repartidor = User::factory()->create(['activo' => true]);
        $repartidor->assignRole('repartidor');

        $this->actingAs($repartidor)->getJson(route('zonas.tarifa', $zona))->assertForbidden();
        $this->actingAs($this->operador)->getJson(route('zonas.tarifa', $zona))->assertOk()->assertJson(['costo_delivery' => 7]);
    }
}
