<?php

use App\Facturacion\ProveedorFacturacion;
use App\Facturacion\ResultadoFacturacion;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\ResolucionFacturacion;
use App\Services\FacturacionService;
use App\Support\EmpresaActual;

/*
| F3-09: facturación electrónica con proveedor intercambiable (simulado por ahora).
*/

beforeEach(function () {
    sembrarRoles();
    $this->empresa = Empresa::query()->firstOrFail();
    $this->empresa->activarModulo('facturacion');
    $this->empresa->update(['nit' => '900123456', 'nit_dv' => '7', 'razon_social' => 'Happy Wok SAS', 'regimen_fiscal' => 'responsable_iva']);
    EmpresaActual::olvidar($this->empresa->id);
    $this->admin = usuarioConRol('admin');

    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $this->producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
        'precio' => 20000, 'stock' => 10, 'disponible' => true, 'activo' => true,
    ]);
    $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    $this->resolucion = ResolucionFacturacion::create([
        'prefijo' => 'FE', 'numero_resolucion' => '18764000001', 'desde' => 100, 'hasta' => 101,
        'vigente_desde' => now()->subMonth()->toDateString(), 'vigente_hasta' => now()->addYear()->toDateString(), 'activa' => true,
    ]);
});

afterEach(fn () => EmpresaActual::fijar(null));

function pedidoParaFacturar($test): Pedido
{
    $test->actingAs($test->admin)->post(route('pedidos.store'), [
        'cliente_id' => $test->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'costo_delivery' => 0, 'items' => [['producto_id' => $test->producto->id, 'cantidad' => 1]],
    ])->assertSessionHasNoErrors();

    return Pedido::query()->latest('id')->firstOrFail();
}

it('emite la factura simulada con el número de la resolución', function () {
    $pedido = pedidoParaFacturar($this);

    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertRedirect()->assertSessionHas('success');

    $factura = Factura::query()->firstOrFail();
    expect($factura->numero_completo)->toBe('FE100')
        ->and($factura->estado)->toBe('simulada')
        ->and($factura->cufe)->toHaveLength(96)
        ->and((float) $factura->total)->toBe(20000.0)
        ->and($factura->cliente_documento)->toBe('222222222222') // consumidor final
        ->and($factura->cliente_nombre)->toBe(__('Consumidor final'));

    // No se factura dos veces
    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertSessionHas('error');
    expect(Factura::query()->count())->toBe(1);
});

it('usa el documento del cliente si lo tiene y se agota el rango', function () {
    $this->cliente->update(['tipo_documento' => 'CC', 'numero_documento' => '1020304050']);
    $p1 = pedidoParaFacturar($this);
    $p2 = pedidoParaFacturar($this);
    $p3 = pedidoParaFacturar($this);

    $this->actingAs($this->admin)->post(route('facturas.emitir', $p1));
    $this->actingAs($this->admin)->post(route('facturas.emitir', $p2));
    $this->actingAs($this->admin)->post(route('facturas.emitir', $p3))->assertSessionHas('error');

    expect(Factura::query()->orderBy('numero')->pluck('numero')->all())->toBe([100, 101])
        ->and(Factura::query()->first()->cliente_documento)->toBe('1020304050');
});

it('pide los datos fiscales y una resolución vigente', function () {
    $pedido = pedidoParaFacturar($this);

    $this->empresa->update(['nit' => null]);
    EmpresaActual::olvidar($this->empresa->id);
    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertSessionHas('error');

    $this->empresa->update(['nit' => '900123456']);
    $this->resolucion->update(['vigente_hasta' => now()->subDay()->toDateString(), 'vigente_desde' => now()->subYear()->toDateString()]);
    EmpresaActual::olvidar($this->empresa->id);
    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertSessionHas('error');

    expect(Factura::query()->count())->toBe(0);
});

it('si el proveedor falla, la factura queda en error con su número y se puede reintentar', function () {
    $pedido = pedidoParaFacturar($this);
    $falla = true;
    app()->bind(ProveedorFacturacion::class, function () use (&$falla) {
        return new class($falla) implements ProveedorFacturacion
        {
            public function __construct(private bool &$falla) {}

            public function clave(): string
            {
                return 'prueba';
            }

            public function esReal(): bool
            {
                return true;
            }

            public function emitir(Factura $factura): ResultadoFacturacion
            {
                if ($this->falla) {
                    throw new RuntimeException('Proveedor caído');
                }

                return new ResultadoFacturacion(true, 'CUFE-REAL');
            }
        };
    });

    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertSessionHas('error');
    $factura = Factura::query()->firstOrFail();
    expect($factura->estado)->toBe('error')->and($factura->numero)->toBe(100)->and($factura->error)->toContain('Proveedor caído');

    $falla = false;
    $this->actingAs($this->admin)->post(route('facturas.reintentar', $factura))->assertSessionHas('success');
    expect($factura->fresh())->estado->toBe('emitida')->cufe->toBe('CUFE-REAL')->intentos->toBe(2);

    // Emitida: ya no se reintenta
    $this->actingAs($this->admin)->post(route('facturas.reintentar', $factura))->assertSessionHas('error');
});

it('el admin guarda datos fiscales y resoluciones', function () {
    $this->actingAs($this->admin)->put(route('facturacion.datos-fiscales'), [
        'nit' => '900.555.444', 'nit_dv' => '1', 'razon_social' => 'Otra SAS', 'regimen_fiscal' => 'simple',
    ])->assertSessionHasNoErrors();
    expect(Empresa::query()->first())->nit->toBe('900555444')->razon_social->toBe('Otra SAS');

    $this->actingAs($this->admin)->post(route('facturacion.resoluciones.store'), [
        'prefijo' => 'se', 'numero_resolucion' => '1876', 'desde' => 1, 'hasta' => 5000,
        'vigente_desde' => '2026-01-01', 'vigente_hasta' => '2027-12-31',
    ])->assertSessionHasNoErrors();
    $nueva = ResolucionFacturacion::query()->latest('id')->firstOrFail();
    expect($nueva->prefijo)->toBe('SE')->and(FacturacionService::disponibles($nueva))->toBe(5000);

    $this->actingAs($this->admin)->post(route('facturacion.resoluciones.store'), [
        'numero_resolucion' => '1', 'desde' => 10, 'hasta' => 5, 'vigente_desde' => '2027-01-01', 'vigente_hasta' => '2026-01-01',
    ])->assertSessionHasErrors(['hasta', 'vigente_hasta']);

    $this->actingAs($this->admin)->patch(route('facturacion.resoluciones.desactivar', $nueva))->assertSessionHas('success');
    expect($nueva->fresh()->activa)->toBeFalse();
});

it('sin el módulo no se factura, y el operador no factura', function () {
    $pedido = pedidoParaFacturar($this);
    $this->actingAs(usuarioConRol('operador'))->post(route('facturas.emitir', $pedido))->assertForbidden();

    $this->empresa->bloquearModulo('facturacion');
    EmpresaActual::olvidar($this->empresa->id);
    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido))->assertForbidden();
});

it('las pantallas de facturación se ven', function () {
    $pedido = pedidoParaFacturar($this);
    $this->actingAs($this->admin)->post(route('facturas.emitir', $pedido));
    $factura = Factura::query()->firstOrFail();

    $this->actingAs($this->admin)->get(route('facturas.index'))->assertOk()->assertSeeText('FE100');
    $this->actingAs($this->admin)->get(route('facturas.show', $factura))->assertOk()->assertSeeText('Happy Wok SAS')->assertSee($factura->cufe);
    $this->actingAs($this->admin)->get(route('pedidos.show', $pedido))->assertOk()->assertSee(route('facturas.show', $factura), false);
    $this->actingAs($this->admin)->get(route('configuracion.index'))->assertOk()->assertSee('name="numero_resolucion"', false)->assertSeeText('18764000001');
    $this->actingAs($this->admin)->get(route('clientes.create'))->assertOk()->assertSee('name="numero_documento"', false);
});
