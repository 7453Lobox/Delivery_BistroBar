<?php

use App\Http\Controllers\IntegracionController;
use App\Mail\CorreoTexto;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Zona;
use App\Support\Modulos;
use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/*
| F2-09: rutas, API, menú y reglas de negocio según los módulos de la empresa.
*/

/** Módulo que debe pedir cada ruta, por nombre (web) o por URI (API). */
const MODULO_DE_RUTA = [
    'inventario.' => 'inventario',
    'pedidos.notificar' => 'notificaciones',
    'reportes.' => 'reportes',
    'repartidores.' => 'repartidores',
    'entregas.' => 'repartidores',
    'repartidor.' => 'repartidores',
    'archivos.repartidor.' => 'repartidores',
    'api/repartidor/' => 'repartidores',
    'pagos.' => 'pagos',
    'cupones.' => 'cupones',
    'zonas.' => 'zonas',
    'integraciones.' => 'integraciones',
    'facturas.' => 'facturacion',
    'facturacion.' => 'facturacion',
];

function moduloEsperado(Ruta $ruta): ?string
{
    foreach (MODULO_DE_RUTA as $prefijo => $modulo) {
        if (str_starts_with((string) $ruta->getName(), $prefijo) || str_starts_with($ruta->uri(), $prefijo)) {
            return $modulo;
        }
    }

    return null;
}

beforeEach(function () {
    sembrarRoles();
    $this->empresa = Empresa::query()->orderBy('id')->firstOrFail();
    $this->admin = usuarioConRol('admin');
});

it('cada ruta de un módulo opcional pide su módulo', function () {
    $faltan = [];
    $revisadas = 0;
    foreach (Route::getRoutes() as $ruta) {
        if (! $modulo = moduloEsperado($ruta)) {
            continue;
        }
        $revisadas++;
        if (! in_array("modulo:{$modulo}", $ruta->gatherMiddleware(), true)) {
            $faltan[] = $ruta->uri()." (falta modulo:{$modulo})";
        }
    }

    expect($faltan)->toBe([])->and($revisadas)->toBeGreaterThan(30);
});

it('sin plan, toda ruta de un módulo opcional responde 403 con el motivo', function () {
    $this->empresa->cambiarPlan(null);
    $fallas = [];

    foreach (Route::getRoutes() as $ruta) {
        $modulo = moduloEsperado($ruta);
        if (! $modulo || str_starts_with($ruta->uri(), 'api/')) {
            continue;
        }
        $metodo = collect($ruta->methods())->reject(fn ($m) => $m === 'HEAD')->first();
        // Un ULID cualquiera: el módulo se revisa antes de buscar el registro
        // (la llave de integración se identifica con un número)
        $url = '/'.preg_replace(['/\{llave\}/', '/\{\w+\??\}/'], ['1', '01aaaaaaaaaaaaaaaaaaaaaaaa'], $ruta->uri());

        $respuesta = $this->actingAs($this->admin)->call($metodo, $url);
        if ($respuesta->getStatusCode() !== 403 || ! str_contains((string) $respuesta->getContent(), Modulos::nombre($modulo))) {
            $fallas[] = "{$metodo} {$ruta->uri()} respondió {$respuesta->getStatusCode()}";
        }
    }

    expect($fallas)->toBe([]);
});

it('la API del repartidor pide el módulo de repartidores', function () {
    $this->empresa->bloquearModulo('repartidores');
    $this->withToken(usuarioConRol('repartidor')->createToken('app', ['*'])->plainTextToken);

    $this->getJson('/api/repartidor/entregas')->assertForbidden()
        ->assertJson(['modulo' => 'repartidores']);
    $this->getJson('/api/me')->assertOk(); // lo básico sigue funcionando
});

it('una llave de integración deja de funcionar sin el módulo; el token de la app no', function () {
    $llave = $this->admin->createToken(IntegracionController::PREFIJO.'Tienda', ['catalogo:leer'])->plainTextToken;
    $app = $this->admin->createToken('app', ['catalogo:leer'])->plainTextToken;

    $this->withToken($llave)->getJson('/api/productos')->assertOk();

    $this->empresa->bloquearModulo('integraciones');
    app('auth')->forgetGuards();
    $this->withToken($llave)->getJson('/api/productos')->assertForbidden()->assertJson(['modulo' => 'integraciones']);
    app('auth')->forgetGuards();
    $this->withToken($app)->getJson('/api/productos')->assertOk();
});

it('el menú oculta lo que la empresa no tiene', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
        ->assertSee(route('cupones.index'))->assertSee(route('inventario.index'))->assertSee(route('repartidores.index'));

    $this->empresa->cambiarPlan(null);

    $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()
        ->assertDontSee(route('cupones.index'))->assertDontSee(route('inventario.index'))
        ->assertDontSee(route('repartidores.index'))->assertDontSee(route('entregas.index'))
        ->assertDontSee(route('pagos.index'))->assertDontSee(route('reportes.index'))
        ->assertDontSee(route('zonas.index'))->assertDontSee(route('integraciones.index'))
        ->assertSee(route('pedidos.index'))->assertSee(route('clientes.index'))->assertSee(route('productos.index'));
});

describe('pedidos sin módulos opcionales', function () {
    beforeEach(function () {
        $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
        $this->producto = Producto::forceCreate(['categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
            'precio' => 20, 'stock' => 1, 'disponible' => true, 'activo' => true]);
        $this->cliente = Cliente::forceCreate(['nombre' => 'Ana', 'email' => 'ana@example.com', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
        Zona::forceCreate(['nombre' => 'Norte', 'costo_delivery' => 5, 'tiempo_estimado_min' => 30, 'monto_minimo_pedido' => 0, 'activo' => true]);
        Cupon::forceCreate(['codigo' => 'PROMO', 'tipo' => 'porcentaje', 'valor' => 10, 'activo' => true]);
        $this->datos = fn (array $extra = []) => $extra + [
            'cliente_id' => $this->cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
            'costo_delivery' => 7, 'items' => [['producto_id' => $this->producto->id, 'cantidad' => 3]],
        ];
    });

    it('con todo activo: zona obligatoria y stock controlado', function () {
        $this->actingAs($this->admin)->post(route('pedidos.store'), ($this->datos)())->assertSessionHasErrors('zona_id');
        $this->actingAs($this->admin)->post(route('pedidos.store'), ($this->datos)(['zona_id' => Zona::first()->id]))
            ->assertSessionHasErrors('items'); // 3 pedidas, 1 en stock
    });

    it('sin zonas el costo de envío se escribe a mano; sin inventario no se controla stock', function () {
        $this->empresa->bloquearModulo('zonas');
        $this->empresa->bloquearModulo('inventario');

        $this->actingAs($this->admin)->post(route('pedidos.store'), ($this->datos)())->assertSessionHasNoErrors();
        $pedido = Pedido::firstOrFail();
        expect((float) $pedido->costo_delivery)->toBe(7.0)->and($pedido->zona_id)->toBeNull();

        $this->actingAs($this->admin)->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'confirmado'])->assertOk();
        expect($this->producto->fresh()->stock)->toBe(1); // no se descontó
    });

    it('sin cupones no se acepta ningún cupón', function () {
        $this->empresa->bloquearModulo('cupones');
        $this->empresa->bloquearModulo('inventario');

        $this->actingAs($this->admin)->post(route('pedidos.store'), ($this->datos)([
            'zona_id' => Zona::first()->id, 'codigo_cupon' => 'PROMO',
        ]))->assertSessionHasErrors('codigo_cupon');

        expect(Pedido::count())->toBe(0)->and(Cupon::first()->usos_actuales)->toBe(0);
        $this->actingAs($this->admin)->get(route('pedidos.create'))->assertOk()->assertDontSee('name="codigo_cupon"', false);
    });

    it('sin notificaciones no se envían correos al cliente', function () {
        Mail::fake();
        $this->empresa->bloquearModulo('notificaciones');
        $this->empresa->bloquearModulo('inventario');
        $this->actingAs($this->admin)->post(route('pedidos.store'), ($this->datos)(['zona_id' => Zona::first()->id]));

        $this->actingAs($this->admin)->postJson(route('pedidos.cambiar-estado', Pedido::firstOrFail()), ['estado' => 'confirmado'])->assertOk();
        Mail::assertNotQueued(CorreoTexto::class);
        $this->actingAs($this->admin)->get(route('pedidos.show', Pedido::first()))->assertDontSee('id="btnWhatsapp"', false);
    });
});
