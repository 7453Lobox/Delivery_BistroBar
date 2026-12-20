<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Services\PagoService;
use App\Support\Dinero;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4-07: pagos en transacción, sin sobrepago, con vuelto calculado en el servidor.
 */
class PagoTest extends TestCase
{
    use RefreshDatabase;

    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesPermisoSeeder::class);
        $this->operador = User::factory()->create(['activo' => true]);
        $this->operador->assignRole('operador');
    }

    private function pedido(float $total = 50.00, string $estado = 'confirmado'): Pedido
    {
        $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);

        return Pedido::forceCreate([
            'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $this->operador->id,
            'direccion_entrega' => 'Calle 1', 'estado' => $estado, 'estado_pago' => 'pendiente',
            'subtotal' => $total, 'total' => $total,
        ]);
    }

    private function pagar(Pedido $pedido, array $datos)
    {
        return $this->actingAs($this->operador)->post(route('pagos.store'), array_merge([
            'pedido_id' => $pedido->id, 'metodo' => 'tarjeta',
        ], $datos));
    }

    public function test_pago_completo_marca_el_pedido_pagado(): void
    {
        $pedido = $this->pedido(50);

        $this->pagar($pedido, ['monto' => 50])->assertSessionHas('success');

        $this->assertSame('pagado', $pedido->fresh()->estado_pago);
        $this->assertSame($this->operador->id, Pago::firstOrFail()->registrado_por);
    }

    public function test_pagos_parciales_hasta_completar(): void
    {
        $pedido = $this->pedido(50);

        $this->pagar($pedido, ['monto' => 20])->assertSessionHas('success');
        $this->assertSame('parcial', $pedido->fresh()->estado_pago);
        $this->assertEquals(30.00, PagoService::saldo($pedido));

        $this->pagar($pedido, ['monto' => 30])->assertSessionHas('success');
        $this->assertSame('pagado', $pedido->fresh()->estado_pago);
    }

    public function test_no_se_acepta_sobrepago(): void
    {
        $pedido = $this->pedido(50);

        $this->pagar($pedido, ['monto' => 60])->assertSessionHas('error');

        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame('pendiente', $pedido->fresh()->estado_pago);
    }

    public function test_el_segundo_pago_no_puede_pasar_del_saldo(): void
    {
        $pedido = $this->pedido(50);
        $this->pagar($pedido, ['monto' => 40]);

        $this->pagar($pedido, ['monto' => 10.01])->assertSessionHas('error');
        $this->assertDatabaseCount('pagos', 1);

        $this->pagar($pedido, ['monto' => 10])->assertSessionHas('success');
    }

    public function test_un_pedido_pagado_no_recibe_mas_pagos(): void
    {
        $pedido = $this->pedido(50);
        $this->pagar($pedido, ['monto' => 50]);

        $this->pagar($pedido, ['monto' => 1])->assertSessionHas('error', 'El pedido ya está pagado por completo.');
        $this->assertDatabaseCount('pagos', 1);
    }

    public function test_los_centavos_no_generan_errores_de_redondeo(): void
    {
        $pedido = $this->pedido(0.30);

        $this->pagar($pedido, ['monto' => 0.10]);
        $this->pagar($pedido, ['monto' => 0.20])->assertSessionHas('success'); // 0.1 + 0.2 != 0.3 en float

        $this->assertSame('pagado', $pedido->fresh()->estado_pago);
    }

    public function test_el_vuelto_lo_calcula_el_servidor(): void
    {
        $pedido = $this->pedido(37.50);

        $this->pagar($pedido, ['metodo' => 'efectivo', 'monto' => 37.50, 'recibido' => 50, 'vuelto' => 999])
            ->assertSessionHas('success');

        $this->assertEquals(12.50, (float) Pago::firstOrFail()->vuelto);
    }

    public function test_recibido_menor_que_el_monto_se_rechaza(): void
    {
        $pedido = $this->pedido(50);

        $this->pagar($pedido, ['metodo' => 'efectivo', 'monto' => 50, 'recibido' => 40])->assertSessionHas('error');

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_sobrepago_en_efectivo_explica_como_registrarlo(): void
    {
        $pedido = $this->pedido(50);

        $this->pagar($pedido, ['metodo' => 'efectivo', 'monto' => 100])->assertSessionHas('error');

        $this->assertStringContainsString('se calcula solo', session('error')); // "vuelto" o "cambio" según el país
    }

    public function test_no_se_cobra_un_pedido_cancelado_ni_devuelto(): void
    {
        foreach (['cancelado', 'devuelto'] as $estado) {
            $pedido = $this->pedido(50, $estado);
            $this->pagar($pedido, ['monto' => 50])->assertSessionHas('error');
        }

        $this->assertDatabaseCount('pagos', 0);
    }

    public function test_sin_permiso_no_se_registra(): void
    {
        $repartidor = User::factory()->create(['activo' => true]);
        $repartidor->assignRole('repartidor');

        $this->actingAs($repartidor)->post(route('pagos.store'), [
            'pedido_id' => $this->pedido()->id, 'metodo' => 'efectivo', 'monto' => 10,
        ])->assertForbidden();
    }

    public function test_la_ficha_muestra_el_saldo_y_limita_el_monto(): void
    {
        $pedido = $this->pedido(50);
        $this->pagar($pedido, ['monto' => 20]);

        $this->actingAs($this->operador)->get(route('pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Falta por pagar: '.Dinero::formato(30, $pedido->fresh()->moneda))
            ->assertSee('max="30"', false);
    }
}
