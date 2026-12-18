<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Services\PedidoEstadoService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * F4-04: el cupón se valida, se calcula y se cuenta en el servidor, en la misma
 * transacción que crea el pedido.
 */
class CuponTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;
    private Producto $producto;
    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $categoria       = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->cliente   = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
        $this->producto  = Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => 'P-1', 'nombre' => 'Hamburguesa',
            'precio' => 25, 'stock' => 100, 'disponible' => true, 'activo' => true,
        ]);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');
    }

    // ---------- Ayudantes ----------

    private function cupon(array $extra = []): Cupon
    {
        return Cupon::forceCreate(array_merge([
            'codigo' => 'PROMO10', 'tipo' => 'porcentaje', 'valor' => 10, 'monto_minimo' => 0, 'activo' => true,
        ], $extra));
    }

    /** 2 hamburguesas = subtotal 50 */
    private function crearPedido(array $extra = [], int $cantidad = 2)
    {
        return $this->actingAs($this->operador)->post(route('pedidos.store'), array_merge([
            'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
            'costo_delivery' => 5, 'items' => [['producto_id' => $this->producto->id, 'cantidad' => $cantidad]],
        ], $extra));
    }

    // ---------- Al crear el pedido ----------

    public function test_el_cupon_se_aplica_en_el_servidor_y_cuenta_el_uso(): void
    {
        $cupon = $this->cupon();

        $this->crearPedido(['codigo_cupon' => ' promo10 '])->assertSessionHasNoErrors();

        $pedido = Pedido::firstOrFail();
        $this->assertSame($cupon->id, $pedido->cupon_id);
        $this->assertSame('PROMO10', $pedido->codigo_cupon);
        $this->assertEquals(5.00, (float) $pedido->descuento);   // 10% de 50
        $this->assertEquals(50.00, (float) $pedido->total);      // 50 + 5 - 5
        $this->assertSame(1, $cupon->fresh()->usos_actuales);
    }

    public function test_el_descuento_del_formulario_no_reemplaza_el_del_cupon(): void
    {
        $this->cupon(['tipo' => 'monto', 'valor' => 8]);

        // El navegador no puede inflar el descuento del cupón: solo suma el manual que se ve.
        $this->crearPedido(['codigo_cupon' => 'PROMO10', 'descuento' => 2])->assertSessionHasNoErrors();

        $this->assertEquals(10.00, (float) Pedido::firstOrFail()->descuento);
    }

    public function test_cupon_inexistente_no_crea_el_pedido(): void
    {
        $this->crearPedido(['codigo_cupon' => 'NOEXISTE'])->assertSessionHasErrors('codigo_cupon');

        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_cupon_inactivo_se_rechaza(): void
    {
        $cupon = $this->cupon(['activo' => false]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(0, $cupon->fresh()->usos_actuales);
    }

    public function test_cupon_vencido_se_rechaza(): void
    {
        $this->cupon(['valido_hasta' => Carbon::now('America/Bogota')->subDay()->toDateString()]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon');
    }

    public function test_cupon_que_aun_no_empieza_se_rechaza(): void
    {
        $this->cupon(['valido_desde' => Carbon::now('America/Bogota')->addDays(2)->toDateString()]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon');
    }

    public function test_cupon_valido_hasta_hoy_se_acepta(): void
    {
        $this->cupon(['valido_hasta' => Carbon::now('America/Bogota')->toDateString()]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
    }

    public function test_cupon_sin_usos_disponibles_se_rechaza(): void
    {
        $cupon = $this->cupon(['usos_maximos' => 1]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon');

        $this->assertDatabaseCount('pedidos', 1);
        $this->assertSame(1, $cupon->fresh()->usos_actuales);
    }

    public function test_cupon_con_monto_minimo_se_rechaza_si_no_se_alcanza(): void
    {
        $this->cupon(['monto_minimo' => 60]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon'); // subtotal 50
        $this->crearPedido(['codigo_cupon' => 'PROMO10'], 3)->assertSessionHasNoErrors();          // subtotal 75
    }

    public function test_el_descuento_maximo_limita_el_porcentaje(): void
    {
        $this->cupon(['valor' => 50, 'descuento_maximo' => 10]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();

        $this->assertEquals(10.00, (float) Pedido::firstOrFail()->descuento);
    }

    public function test_cupon_de_monto_nunca_supera_el_subtotal(): void
    {
        $this->cupon(['tipo' => 'monto', 'valor' => 80]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();

        $pedido = Pedido::firstOrFail();
        $this->assertEquals(50.00, (float) $pedido->descuento);
        $this->assertEquals(5.00, (float) $pedido->total); // solo el delivery
    }

    public function test_cupon_mas_descuento_manual_no_pueden_superar_el_subtotal(): void
    {
        $cupon = $this->cupon(['tipo' => 'monto', 'valor' => 45]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10', 'descuento' => 10])->assertSessionHasErrors('descuento');

        $this->assertDatabaseCount('pedidos', 0);
        $this->assertSame(0, $cupon->fresh()->usos_actuales); // el uso se deshizo con la transacción
    }

    public function test_cupon_de_primer_pedido(): void
    {
        $this->cupon(['solo_primer_pedido' => true]);

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasErrors('codigo_cupon');

        $this->assertDatabaseCount('pedidos', 1);
    }

    public function test_un_pedido_cancelado_no_cuenta_como_primer_pedido(): void
    {
        $this->cupon(['solo_primer_pedido' => true]);
        $this->crearPedido()->assertSessionHasNoErrors();
        Pedido::firstOrFail()->forceFill(['estado' => 'cancelado'])->save();

        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
    }

    // ---------- Al cancelar ----------

    public function test_cancelar_el_pedido_libera_el_uso_del_cupon(): void
    {
        $cupon = $this->cupon(['usos_maximos' => 1]);
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
        $this->assertSame(1, $cupon->fresh()->usos_actuales);

        app(PedidoEstadoService::class)->cambiar(Pedido::firstOrFail(), 'cancelado', 'El cliente desistió', $this->operador);

        $this->assertSame(0, $cupon->fresh()->usos_actuales);
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors(); // vuelve a estar disponible
    }

    public function test_entregar_el_pedido_no_libera_el_uso(): void
    {
        $cupon = $this->cupon();
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();
        $estados = app(PedidoEstadoService::class);
        $pedido  = Pedido::firstOrFail();

        foreach (['confirmado', 'en_camino', 'entregado'] as $estado) {
            $estados->cambiar($pedido->fresh(), $estado, null, $this->operador);
        }

        $this->assertSame(1, $cupon->fresh()->usos_actuales);
    }

    // ---------- Pantallas ----------

    public function test_el_formulario_y_la_ficha_muestran_el_cupon(): void
    {
        $this->actingAs($this->operador)->get(route('pedidos.create'))
            ->assertOk()->assertSee('name="codigo_cupon"', false);

        $this->cupon();
        $this->crearPedido(['codigo_cupon' => 'PROMO10'])->assertSessionHasNoErrors();

        $this->actingAs($this->operador)->get(route('pedidos.show', Pedido::firstOrFail()))
            ->assertOk()->assertSee('cupón PROMO10');
    }

    // ---------- Vista previa (AJAX) ----------

    public function test_la_vista_previa_calcula_sin_contar_el_uso(): void
    {
        $cupon = $this->cupon();

        $this->actingAs($this->operador)
            ->postJson(route('cupones.validar'), ['codigo' => 'promo10', 'subtotal' => 50, 'cliente_id' => $this->cliente->id])
            ->assertOk()
            ->assertJson(['ok' => true, 'codigo' => 'PROMO10', 'descuento' => 5]);

        $this->assertSame(0, $cupon->fresh()->usos_actuales);
    }

    public function test_la_vista_previa_explica_por_que_no_sirve(): void
    {
        $this->cupon(['monto_minimo' => 100]);

        $this->actingAs($this->operador)
            ->postJson(route('cupones.validar'), ['codigo' => 'PROMO10', 'subtotal' => 50])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_la_vista_previa_exige_permiso_de_crear_pedidos(): void
    {
        $this->cupon();
        $repartidor = User::factory()->create(['activo' => true]);
        $repartidor->assignRole('repartidor');

        $this->actingAs($repartidor)
            ->postJson(route('cupones.validar'), ['codigo' => 'PROMO10', 'subtotal' => 50])
            ->assertForbidden();
    }
}
