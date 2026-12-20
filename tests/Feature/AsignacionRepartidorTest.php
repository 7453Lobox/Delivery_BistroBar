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
 * F4-03: asignar repartidor no se salta la confirmación ni el descuento de stock.
 */
class AsignacionRepartidorTest extends TestCase
{
    use RefreshDatabase;

    private Producto $producto;

    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);

        $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->producto = Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
            'precio' => 10, 'stock' => 10, 'disponible' => true, 'activo' => true,
        ]);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');
    }

    private function pedido(string $estado = 'pendiente', int $cantidad = 2): Pedido
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
        $pedido = Pedido::forceCreate([
            'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $this->operador->id,
            'direccion_entrega' => 'Calle 1', 'estado' => $estado, 'subtotal' => 20, 'total' => 20,
        ]);
        PedidoItem::forceCreate([
            'pedido_id' => $pedido->id, 'producto_id' => $this->producto->id, 'nombre_producto' => 'Hamburguesa',
            'precio_unitario' => 10, 'cantidad' => $cantidad, 'subtotal' => 10 * $cantidad,
        ]);

        return $pedido;
    }

    private function repartidor(array $extra = []): Repartidor
    {
        return Repartidor::forceCreate(array_merge([
            'nombre' => 'Luis', 'apellido' => 'Pérez '.uniqid(), 'dni' => (string) random_int(10000000, 99999999),
            'telefono' => '3009876543', 'estado' => 'disponible', 'activo' => true,
        ], $extra));
    }

    private function asignar(Pedido $pedido, Repartidor $repartidor)
    {
        return $this->actingAs($this->operador)
            ->post(route('entregas.asignar'), ['pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id]);
    }

    public function test_no_se_asigna_repartidor_a_un_pedido_pendiente_ni_se_toca_el_stock(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->asignar($pedido, $this->repartidor())->assertSessionHas('error', __('Confirma el pedido antes de asignar repartidor.'));

        $this->assertSame('pendiente', $pedido->fresh()->estado);
        $this->assertNull($pedido->fresh()->repartidor_id);
        $this->assertSame(10, $this->producto->fresh()->stock);
        $this->assertDatabaseCount('entregas', 0);
    }

    public function test_asignar_un_pedido_confirmado_no_vuelve_a_descontar_stock(): void
    {
        $pedido = $this->pedido('pendiente', cantidad: 3);
        app(PedidoEstadoService::class)->cambiar($pedido, 'confirmado', null, $this->operador);
        $this->assertSame(7, $this->producto->fresh()->stock);

        $rep = $this->repartidor();
        $this->asignar($pedido, $rep)->assertSessionHas('success');

        $pedido->refresh();
        $this->assertSame('confirmado', $pedido->estado);   // no salta a "en camino"
        $this->assertSame($rep->id, $pedido->repartidor_id);
        $this->assertSame(7, $this->producto->fresh()->stock); // descontado una sola vez
        $this->assertSame('ocupado', $rep->fresh()->estado);
        $this->assertDatabaseHas('entregas', ['pedido_id' => $pedido->id, 'repartidor_id' => $rep->id, 'estado' => 'asignado']);
    }

    public function test_no_se_asigna_a_pedidos_terminados(): void
    {
        foreach (['entregado', 'cancelado', 'devuelto'] as $estado) {
            $this->asignar($this->pedido($estado), $this->repartidor())->assertSessionHas('error');
        }
        $this->assertDatabaseCount('entregas', 0);
    }

    public function test_no_se_asigna_un_repartidor_inactivo(): void
    {
        $this->asignar($this->pedido('listo'), $this->repartidor(['activo' => false]))->assertSessionHas('error');
        $this->assertDatabaseCount('entregas', 0);
    }

    public function test_reasignar_cierra_la_entrega_anterior_y_libera_al_repartidor(): void
    {
        $pedido = $this->pedido('listo');
        $primero = $this->repartidor();
        $segundo = $this->repartidor();

        $this->asignar($pedido, $primero)->assertSessionHas('success');
        $this->asignar($pedido, $segundo)->assertSessionHas('success');

        $this->assertSame('disponible', $primero->fresh()->estado);
        $this->assertSame('ocupado', $segundo->fresh()->estado);
        $this->assertSame($segundo->id, $pedido->fresh()->repartidor_id);
        $this->assertSame(1, Entrega::where('pedido_id', $pedido->id)->whereIn('estado', EntregaService::ABIERTAS)->count());
        $this->assertDatabaseHas('entregas', ['repartidor_id' => $primero->id, 'estado' => 'fallido']);
    }

    public function test_reasignar_no_libera_a_un_repartidor_con_otras_entregas(): void
    {
        $primero = $this->repartidor();
        $otro = $this->pedido('listo');
        $pedido = $this->pedido('listo');

        $this->asignar($otro, $primero);
        $this->asignar($pedido, $primero);
        $this->asignar($pedido, $this->repartidor());

        $this->assertSame('ocupado', $primero->fresh()->estado); // sigue con $otro
    }

    public function test_asignar_dos_veces_al_mismo_repartidor_se_rechaza(): void
    {
        $pedido = $this->pedido('listo');
        $rep = $this->repartidor();

        $this->asignar($pedido, $rep);

        $this->expectException(TransicionInvalida::class);
        app(EntregaService::class)->asignar($pedido, $rep, usuario: $this->operador);
    }

    public function test_crear_pedido_ignora_el_repartidor_del_formulario(): void
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);

        $this->actingAs($this->operador)->post(route('pedidos.store'), [
            'cliente_id' => $cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo', 'costo_delivery' => 0,
            'repartidor_id' => $this->repartidor()->id,
            'items' => [['producto_id' => $this->producto->id, 'cantidad' => 1]],
        ])->assertSessionHasNoErrors();

        $this->assertNull(Pedido::firstOrFail()->repartidor_id);
    }

    public function test_editar_pedido_ignora_el_repartidor_del_formulario(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->actingAs($this->operador)->put(route('pedidos.update', $pedido), [
            'notas' => 'Timbre dañado', 'repartidor_id' => $this->repartidor()->id,
        ]);

        $pedido->refresh();
        $this->assertNull($pedido->repartidor_id);
        $this->assertSame('Timbre dañado', $pedido->notas);
    }

    public function test_el_pedido_sale_cuando_el_repartidor_lo_recoge(): void
    {
        $userRep = User::factory()->create(['activo' => true]);
        $userRep->assignRole('repartidor');
        $rep = $this->repartidor(['user_id' => $userRep->id]);
        $pedido = $this->pedido('listo');
        $entrega = app(EntregaService::class)->asignar($pedido, $rep, usuario: $this->operador);

        $this->conTokenRepartidor($userRep)
            ->postJson("/api/repartidor/entregas/{$entrega->ulid}/estado", ['estado' => 'recogido'])
            ->assertOk();

        $this->assertSame('en_camino', $pedido->fresh()->estado);
    }

    public function test_entregar_sin_marcar_en_camino_pasa_por_en_camino(): void
    {
        $userRep = User::factory()->create(['activo' => true]);
        $userRep->assignRole('repartidor');
        $rep = $this->repartidor(['user_id' => $userRep->id]);
        $pedido = $this->pedido('listo');
        $entrega = app(EntregaService::class)->asignar($pedido, $rep, usuario: $this->operador);

        $this->conTokenRepartidor($userRep)
            ->postJson("/api/repartidor/entregas/{$entrega->ulid}/estado", ['estado' => 'entregado'])
            ->assertOk();

        $this->assertSame('entregado', $pedido->fresh()->estado);
        $this->assertSame(
            [['listo', 'en_camino'], ['en_camino', 'entregado']],
            $pedido->historialEstados()->get()->map(fn ($h) => [$h->estado_anterior->value, $h->estado_nuevo->value])->all()
        );
    }

    /** F1-11: la API exige un token con abilities (como el de la app). */
    private function conTokenRepartidor($user): static
    {
        Sanctum::actingAs($user, ['entregas:leer', 'entregas:actualizar', 'ubicacion:enviar']);

        return $this;
    }
}
