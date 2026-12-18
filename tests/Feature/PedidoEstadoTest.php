<?php

namespace Tests\Feature;

use App\Enums\EstadoPedido;
use App\Exceptions\TransicionInvalida;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use App\Services\PedidoEstadoService;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F4-01: máquina de estados del pedido.
 * Escritas con PHPUnit para que Pest (F4-09) las ejecute sin cambios.
 */
class PedidoEstadoTest extends TestCase
{
    use RefreshDatabase;

    private PedidoEstadoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $this->servicio = app(PedidoEstadoService::class);
    }

    // ---------- Ayudantes ----------

    private function usuario(string $rol): User
    {
        $user = User::factory()->create(['activo' => true]);
        $user->assignRole($rol);

        return $user;
    }

    private function pedido(string $estado = 'pendiente', int $stock = 10, int $cantidad = 2): Pedido
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
        $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos-'.uniqid()]);
        $producto = Producto::forceCreate([
            'categoria_id' => $categoria->id, 'codigo' => 'P-'.uniqid(), 'nombre' => 'Hamburguesa',
            'precio' => 10, 'stock' => $stock,
        ]);

        $pedido = Pedido::forceCreate([
            'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $this->usuario('operador')->id,
            'direccion_entrega' => 'Calle 1', 'estado' => $estado,
            'subtotal' => 10 * $cantidad, 'total' => 10 * $cantidad,
        ]);
        PedidoItem::forceCreate([
            'pedido_id' => $pedido->id, 'producto_id' => $producto->id, 'nombre_producto' => 'Hamburguesa',
            'precio_unitario' => 10, 'cantidad' => $cantidad, 'subtotal' => 10 * $cantidad,
        ]);

        return $pedido;
    }

    private function repartidor(?User $user = null): Repartidor
    {
        return Repartidor::forceCreate([
            'user_id' => $user?->id, 'nombre' => 'Luis', 'apellido' => 'Pérez',
            'dni' => (string) random_int(10000000, 99999999), 'telefono' => '3009876543', 'estado' => 'disponible',
        ]);
    }

    // ---------- Reglas del enum ----------

    public static function transicionesValidas(): array
    {
        return [
            ['pendiente', 'confirmado'], ['pendiente', 'cancelado'],
            ['confirmado', 'preparando'], ['confirmado', 'listo'], ['confirmado', 'en_camino'], ['confirmado', 'cancelado'],
            ['preparando', 'listo'], ['preparando', 'en_camino'], ['preparando', 'cancelado'],
            ['listo', 'en_camino'], ['listo', 'cancelado'],
            ['en_camino', 'entregado'], ['en_camino', 'devuelto'],
            ['entregado', 'devuelto'],
        ];
    }

    public function test_solo_existen_las_transiciones_definidas(): void
    {
        $validas = array_map(fn ($t) => implode('>', $t), self::transicionesValidas());

        foreach (EstadoPedido::cases() as $desde) {
            foreach (EstadoPedido::cases() as $hacia) {
                $esperado = in_array("{$desde->value}>{$hacia->value}", $validas, true);
                $this->assertSame($esperado, $desde->puedePasarA($hacia), "{$desde->value} → {$hacia->value}");
            }
        }
    }

    // ---------- Servicio ----------

    #[DataProvider('transicionesValidas')]
    public function test_transicion_valida_cambia_el_estado_y_queda_en_el_historial(string $desde, string $hacia): void
    {
        $admin = $this->usuario('admin');
        $pedido = $this->pedido($desde);

        $this->servicio->cambiar($pedido, $hacia, 'motivo de prueba', $admin);

        $this->assertSame($hacia, $pedido->fresh()->estado);
        $this->assertDatabaseHas('pedido_estados', [
            'pedido_id' => $pedido->id, 'estado_anterior' => $desde, 'estado_nuevo' => $hacia, 'user_id' => $admin->id,
        ]);
    }

    public static function transicionesInvalidas(): array
    {
        return [
            'entregado no vuelve a pendiente' => ['entregado', 'pendiente'],
            'entregado no vuelve a en camino' => ['entregado', 'en_camino'],
            'cancelado es final' => ['cancelado', 'confirmado'],
            'devuelto es final' => ['devuelto', 'entregado'],
            'pendiente no salta a en camino' => ['pendiente', 'en_camino'],
            'pendiente no salta a entregado' => ['pendiente', 'entregado'],
            'no se retrocede' => ['listo', 'preparando'],
            'en camino no se cancela' => ['en_camino', 'cancelado'],
            'mismo estado' => ['confirmado', 'confirmado'],
        ];
    }

    #[DataProvider('transicionesInvalidas')]
    public function test_transicion_invalida_se_rechaza_sin_cambiar_nada(string $desde, string $hacia): void
    {
        $pedido = $this->pedido($desde);

        try {
            $this->servicio->cambiar($pedido, $hacia, 'motivo', $this->usuario('admin'));
            $this->fail("Se permitió {$desde} → {$hacia}");
        } catch (TransicionInvalida) {
            // esperado
        }

        $this->assertSame($desde, $pedido->fresh()->estado);
        $this->assertDatabaseCount('pedido_estados', 0);
    }

    public function test_cancelar_exige_motivo_y_lo_guarda(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->expectException(TransicionInvalida::class);
        try {
            $this->servicio->cambiar($pedido, 'cancelado', '   ', $this->usuario('operador'));
        } finally {
            $this->assertSame('pendiente', $pedido->fresh()->estado);
        }
    }

    public function test_cancelar_con_motivo_lo_guarda_en_el_pedido(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->servicio->cambiar($pedido, 'cancelado', 'El cliente no contesta', $this->usuario('operador'));

        $this->assertSame('El cliente no contesta', $pedido->fresh()->motivo_cancelacion);
    }

    public function test_solo_un_admin_pasa_un_entregado_a_devuelto(): void
    {
        $pedido = $this->pedido('entregado');

        try {
            $this->servicio->cambiar($pedido, 'devuelto', 'Producto en mal estado', $this->usuario('operador'));
            $this->fail('Un operador pudo devolver un pedido entregado');
        } catch (TransicionInvalida) {
        }
        $this->assertSame('entregado', $pedido->fresh()->estado);

        $this->servicio->cambiar($pedido, 'devuelto', 'Producto en mal estado', $this->usuario('admin'));
        $this->assertSame('devuelto', $pedido->fresh()->estado);
    }

    public function test_el_menu_no_ofrece_devuelto_a_un_operador(): void
    {
        $this->assertSame([], EstadoPedido::Entregado->siguientesPara($this->usuario('operador')));
        $this->assertSame([EstadoPedido::Devuelto], EstadoPedido::Entregado->siguientesPara($this->usuario('admin')));
    }

    public function test_entregar_pone_fecha_de_entrega(): void
    {
        $pedido = $this->pedido('en_camino');

        $this->servicio->cambiar($pedido, 'entregado', null, $this->usuario('operador'));

        $this->assertNotNull($pedido->fresh()->fecha_entrega);
    }

    public function test_el_stock_se_descuenta_una_sola_vez_al_confirmar(): void
    {
        $pedido = $this->pedido('pendiente', stock: 10, cantidad: 3);
        $operador = $this->usuario('operador');
        $producto = $pedido->items()->first()->producto;

        foreach (['confirmado', 'preparando', 'listo', 'en_camino', 'entregado'] as $estado) {
            $this->servicio->cambiar($pedido, $estado, null, $operador);
        }

        $this->assertSame(7, (int) $producto->fresh()->stock);
    }

    // ---------- Pantallas y API ----------

    public function test_cambiar_estado_por_web_rechaza_transicion_invalida_con_422(): void
    {
        $pedido = $this->pedido('entregado');

        $this->actingAs($this->usuario('operador'))
            ->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'pendiente'])
            ->assertForbidden(); // pedido cerrado: un operador ni siquiera puede editarlo

        $pedido = $this->pedido('listo');
        $this->actingAs($this->usuario('operador'))
            ->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'pendiente'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame('listo', $pedido->fresh()->estado);
    }

    public function test_cambiar_estado_por_web_acepta_transicion_valida(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->actingAs($this->usuario('operador'))
            ->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'confirmado'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }

    public function test_la_ficha_muestra_solo_las_transiciones_validas_y_el_historial(): void
    {
        $operador = $this->usuario('operador');
        $pedido = $this->pedido('pendiente');
        $this->servicio->cambiar($pedido, 'confirmado', null, $operador);

        $this->actingAs($operador)->get(route('pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Estados del pedido')
            ->assertSee("cambiarEstado('preparando'", false)
            ->assertSee("cambiarEstado('cancelado'", false)
            ->assertDontSee("cambiarEstado('pendiente'", false)
            ->assertDontSee("cambiarEstado('entregado'", false);
    }

    public function test_editar_pedido_ya_no_cambia_el_estado(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->actingAs($this->usuario('operador'))
            ->put(route('pedidos.update', $pedido), ['estado' => 'entregado', 'notas' => 'Sin cebolla']);

        $pedido->refresh();
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertSame('Sin cebolla', $pedido->notas);
    }

    public function test_asignar_repartidor_a_un_pedido_pendiente_se_rechaza(): void
    {
        $pedido = $this->pedido('pendiente');

        $this->actingAs($this->usuario('operador'))
            ->post(route('entregas.asignar'), ['pedido_id' => $pedido->id, 'repartidor_id' => $this->repartidor()->id])
            ->assertSessionHas('error');

        $this->assertSame('pendiente', $pedido->fresh()->estado);
        $this->assertDatabaseCount('entregas', 0);
    }

    public function test_asignar_repartidor_a_un_pedido_listo_no_cambia_su_estado(): void
    {
        // F4-03: el pedido pasa a "en camino" cuando el repartidor lo recoge, no al asignarlo.
        $pedido = $this->pedido('listo');

        $this->actingAs($this->usuario('operador'))
            ->post(route('entregas.asignar'), ['pedido_id' => $pedido->id, 'repartidor_id' => $this->repartidor()->id])
            ->assertSessionHas('success');

        $this->assertSame('listo', $pedido->fresh()->estado);
        $this->assertDatabaseCount('entregas', 1);
    }

    public function test_la_api_del_repartidor_no_entrega_un_pedido_cancelado(): void
    {
        $userRep = $this->usuario('repartidor');
        $rep = $this->repartidor($userRep);
        $pedido = $this->pedido('cancelado');
        $entrega = Entrega::forceCreate([
            'pedido_id' => $pedido->id, 'repartidor_id' => $rep->id, 'asignado_por' => $userRep->id,
            'estado' => 'en_camino', 'fecha_asignacion' => now(),
        ]);

        $this->conTokenRepartidor($userRep)
            ->postJson("/api/repartidor/entregas/{$entrega->id}/estado", ['estado' => 'entregado'])
            ->assertStatus(422);

        $this->assertSame('cancelado', $pedido->fresh()->estado);
        $this->assertSame('en_camino', $entrega->fresh()->estado); // la entrega tampoco cambió
    }

    public function test_la_api_del_repartidor_entrega_un_pedido_en_camino(): void
    {
        $userRep = $this->usuario('repartidor');
        $rep = $this->repartidor($userRep);
        $pedido = $this->pedido('en_camino');
        $entrega = Entrega::forceCreate([
            'pedido_id' => $pedido->id, 'repartidor_id' => $rep->id, 'asignado_por' => $userRep->id,
            'estado' => 'en_camino', 'fecha_asignacion' => now(),
        ]);

        $this->conTokenRepartidor($userRep)
            ->postJson("/api/repartidor/entregas/{$entrega->id}/estado", ['estado' => 'entregado'])
            ->assertOk();

        $this->assertSame('entregado', $pedido->fresh()->estado);
        $this->assertDatabaseHas('pedido_estados', ['pedido_id' => $pedido->id, 'estado_nuevo' => 'entregado', 'origen' => 'api']);
    }

    /** F1-11: la API exige un token con abilities (como el de la app). */
    private function conTokenRepartidor($user): static
    {
        Sanctum::actingAs($user, ['entregas:leer', 'entregas:actualizar', 'ubicacion:enviar']);

        return $this;
    }
}
