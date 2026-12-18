<?php

namespace Tests\Feature;

use App\Exceptions\TransicionInvalida;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use App\Services\EntregaService;
use App\Services\PedidoEstadoService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * F4-06: panel de entregas, panel del repartidor y API cambian la entrega con
 * el mismo servicio y las mismas reglas.
 */
class EntregaEstadoTest extends TestCase
{
    use RefreshDatabase;

    private Producto $producto;

    private User $operador;

    private User $usuarioRepartidor;

    private Repartidor $repartidor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);

        $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->producto = Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
            'precio' => 10, 'stock' => 50, 'disponible' => true, 'activo' => true,
        ]);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');

        $this->usuarioRepartidor = User::factory()->create(['activo' => true]);
        $this->usuarioRepartidor->assignRole('repartidor');
        $this->repartidor = $this->nuevoRepartidor(['user_id' => $this->usuarioRepartidor->id]);
    }

    // ---------- Ayudantes ----------

    private function nuevoRepartidor(array $extra = []): Repartidor
    {
        return Repartidor::forceCreate(array_merge([
            'nombre' => 'Luis', 'apellido' => 'Pérez '.uniqid(), 'dni' => (string) random_int(10000000, 99999999),
            'telefono' => '3009876543', 'estado' => 'disponible', 'activo' => true, 'total_entregas' => 0,
        ], $extra));
    }

    /** Pedido confirmado (stock ya descontado) con una entrega asignada. */
    private function entrega(?Repartidor $repartidor = null): Entrega
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
        $pedido = Pedido::forceCreate([
            'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $this->operador->id,
            'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 20, 'total' => 20,
        ]);
        PedidoItem::forceCreate([
            'pedido_id' => $pedido->id, 'producto_id' => $this->producto->id, 'nombre_producto' => 'Hamburguesa',
            'precio_unitario' => 10, 'cantidad' => 2, 'subtotal' => 20,
        ]);
        app(PedidoEstadoService::class)->cambiar($pedido, 'confirmado', null, $this->operador);

        return app(EntregaService::class)->asignar($pedido->fresh(), $repartidor ?? $this->repartidor, null, null, $this->operador);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['activo' => true]);
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save(); // admin exige 2FA
        $admin->assignRole('admin');

        return $admin;
    }

    private function servicio(): EntregaService
    {
        return app(EntregaService::class);
    }

    // ---------- Reglas del servicio ----------

    public function test_el_recorrido_normal_actualiza_entrega_pedido_y_repartidor(): void
    {
        $entrega = $this->entrega();
        $this->travel(25)->minutes();

        $this->servicio()->actualizarEstado($entrega, 'recogido', [], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_REPARTIDOR);
        $this->assertSame('en_camino', $entrega->pedido->fresh()->estado);
        $this->assertNotNull($entrega->fresh()->fecha_recogida);

        $this->servicio()->actualizarEstado($entrega, 'entregado', ['lat' => 4.65, 'lng' => -74.05], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_REPARTIDOR);

        $entrega->refresh();
        $this->assertSame('entregado', $entrega->estado);
        $this->assertNotNull($entrega->fecha_entrega_real);
        $this->assertSame(25, $entrega->tiempo_minutos);
        $this->assertEquals(4.65, (float) $entrega->lat_entrega);   // antes se perdía
        $this->assertSame('entregado', $entrega->pedido->estado);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);
        $this->assertSame(1, $this->repartidor->fresh()->total_entregas); // antes solo lo sumaba el admin
    }

    public function test_la_entrega_no_retrocede_ni_cambia_al_terminar(): void
    {
        $entrega = $this->entrega();
        $this->servicio()->actualizarEstado($entrega, 'en_camino', [], $this->operador);

        try {
            $this->servicio()->actualizarEstado($entrega, 'recogido', [], $this->operador);
            $this->fail('Se permitió retroceder la entrega');
        } catch (TransicionInvalida $e) {
            $this->assertStringContainsString('no puede pasar', $e->getMessage());
        }

        $this->servicio()->actualizarEstado($entrega, 'entregado', [], $this->operador);
        $this->expectException(TransicionInvalida::class);
        $this->servicio()->actualizarEstado($entrega, 'fallido', [], $this->operador);
    }

    public function test_marcar_dos_veces_entregado_no_cuenta_doble(): void
    {
        $entrega = $this->entrega();
        $this->servicio()->actualizarEstado($entrega, 'entregado', [], $this->operador);

        try {
            $this->servicio()->actualizarEstado($entrega, 'entregado', [], $this->operador);
        } catch (TransicionInvalida) {
        }

        $this->assertSame(1, $this->repartidor->fresh()->total_entregas);
    }

    public function test_fallida_libera_al_repartidor_y_el_pedido_se_puede_reasignar(): void
    {
        $entrega = $this->entrega();

        $this->servicio()->actualizarEstado($entrega, 'fallido', ['observaciones' => 'Se pinchó la llanta'], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_REPARTIDOR);

        $this->assertSame('fallido', $entrega->fresh()->estado);
        $this->assertStringContainsString('Se pinchó la llanta', $entrega->fresh()->observaciones);
        $this->assertSame('confirmado', $entrega->pedido->fresh()->estado);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);

        $otro = $this->nuevoRepartidor();
        $this->servicio()->asignar($entrega->pedido->fresh(), $otro, null, null, $this->operador);
        $this->assertSame('ocupado', $otro->fresh()->estado);
    }

    public function test_el_repartidor_con_otra_entrega_abierta_sigue_ocupado(): void
    {
        $primera = $this->entrega();
        $this->entrega(); // segunda entrega para el mismo repartidor

        $this->servicio()->actualizarEstado($primera, 'entregado', [], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_REPARTIDOR);

        $this->assertSame('ocupado', $this->repartidor->fresh()->estado); // antes quedaba "disponible"
    }

    public function test_el_repartidor_no_puede_marcar_devuelto(): void
    {
        $entrega = $this->entrega();
        $this->servicio()->actualizarEstado($entrega, 'en_camino', [], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_REPARTIDOR);

        $this->expectException(TransicionInvalida::class);
        $this->servicio()->actualizarEstado($entrega, 'devuelto', ['observaciones' => 'No abrió'], $this->usuarioRepartidor, PedidoEstadoService::ORIGEN_API);
    }

    public function test_devuelto_desde_el_panel_pide_motivo_y_devuelve_el_pedido(): void
    {
        $entrega = $this->entrega();
        $this->servicio()->actualizarEstado($entrega, 'en_camino', [], $this->operador);

        try {
            $this->servicio()->actualizarEstado($entrega, 'devuelto', [], $this->operador);
            $this->fail('Se permitió devolver sin motivo');
        } catch (TransicionInvalida $e) {
            $this->assertSame('en_camino', $entrega->fresh()->estado);
        }

        $this->servicio()->actualizarEstado($entrega, 'devuelto', ['observaciones' => 'El cliente no lo recibió'], $this->operador);

        $this->assertSame('devuelto', $entrega->fresh()->estado);
        $pedido = $entrega->pedido->fresh();
        $this->assertSame('devuelto', $pedido->estado);
        $this->assertSame('El cliente no lo recibió', $pedido->historialEstados->last()->motivo);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);
    }

    // ---------- Cuando el pedido termina desde su ficha ----------

    public function test_entregar_el_pedido_desde_la_ficha_cierra_la_entrega_igual(): void
    {
        $entrega = $this->entrega();
        $estados = app(PedidoEstadoService::class);
        $estados->cambiar($entrega->pedido->fresh(), 'en_camino', null, $this->operador);
        $estados->cambiar($entrega->pedido->fresh(), 'entregado', null, $this->operador);

        $entrega->refresh();
        $this->assertSame('entregado', $entrega->estado);
        $this->assertNotNull($entrega->tiempo_minutos);
        $this->assertSame(1, $this->repartidor->fresh()->total_entregas);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);
    }

    public function test_cancelar_el_pedido_cierra_la_entrega_abierta(): void
    {
        $entrega = $this->entrega();

        app(PedidoEstadoService::class)->cambiar($entrega->pedido->fresh(), 'cancelado', 'Cliente desistió', $this->operador);

        $this->assertSame('fallido', $entrega->fresh()->estado); // antes quedaba "asignado" para siempre
        $this->assertStringContainsString('Pedido cancelado', $entrega->fresh()->observaciones);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);
    }

    // ---------- Los tres caminos ----------

    public function test_panel_de_entregas(): void
    {
        $entrega = $this->entrega();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('entregas.actualizar-estado', $entrega), ['estado' => 'en_camino'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('en_camino', $entrega->pedido->fresh()->estado);

        // Un cambio inválido vuelve con el error y no guarda nada
        $this->actingAs($admin)
            ->post(route('entregas.actualizar-estado', $entrega), ['estado' => 'recogido'])
            ->assertSessionHas('error');
        $this->assertSame('en_camino', $entrega->fresh()->estado);

        $this->actingAs($admin)->get(route('entregas.index'))
            ->assertOk()->assertSee('<option value="entregado">Entregado</option>', false);

        // El operador no tiene permiso para cambiar entregas
        $this->actingAs($this->operador)
            ->post(route('entregas.actualizar-estado', $entrega), ['estado' => 'entregado'])
            ->assertForbidden();
    }

    public function test_panel_del_repartidor(): void
    {
        $entrega = $this->entrega();

        $this->actingAs($this->usuarioRepartidor)
            ->post(route('repartidor.actualizar', $entrega), ['estado' => 'entregado', 'lat' => 4.6, 'lng' => -74.1])
            ->assertSessionHas('success');

        $this->assertSame('entregado', $entrega->fresh()->estado);
        $this->assertSame('repartidor', $entrega->pedido->historialEstados->last()->origen);
        $this->assertSame(1, $this->repartidor->fresh()->total_entregas);
    }

    public function test_panel_del_repartidor_no_toca_entregas_ajenas(): void
    {
        $ajena = $this->entrega($this->nuevoRepartidor());

        $this->actingAs($this->usuarioRepartidor)
            ->post(route('repartidor.actualizar', $ajena), ['estado' => 'entregado'])
            ->assertForbidden();
    }

    public function test_api_del_repartidor(): void
    {
        $entrega = $this->entrega();
        Sanctum::actingAs($this->usuarioRepartidor, ['entregas:leer', 'entregas:actualizar', 'ubicacion:enviar']);

        $this->postJson("/api/repartidor/entregas/{$entrega->ulid}/estado", ['estado' => 'recogido'])
            ->assertOk()->assertJson(['ok' => true, 'estado' => 'recogido']);

        $this->postJson("/api/repartidor/entregas/{$entrega->ulid}/estado", ['estado' => 'asignado'])
            ->assertStatus(422);

        $this->postJson("/api/repartidor/entregas/{$entrega->ulid}/estado", ['estado' => 'entregado'])
            ->assertOk();
        $this->assertSame('api', $entrega->pedido->historialEstados->last()->origen);
    }

    public function test_la_ficha_solo_ofrece_estados_validos(): void
    {
        $entrega = $this->entrega();
        $this->servicio()->actualizarEstado($entrega, 'en_camino', [], $this->operador);

        $this->actingAs($this->admin())->get(route('pedidos.show', $entrega->pedido))
            ->assertOk()
            ->assertSee('<option value="entregado">Entregado</option>', false)
            ->assertDontSee('<option value="recogido">', false);
    }
}
