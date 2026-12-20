<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\DatosDemo;
use App\Support\EmpresaActual;
use App\Support\Secuencia;
use Illuminate\Support\Facades\DB;

/*
| Datos de prueba de una empresa desde el panel del super-admin: cargar y vaciar
| solo esa empresa.
*/

beforeEach(function () {
    sembrarRoles();
    $this->super = usuarioConRol('super-admin');
    $this->empresa = Empresa::create(['nombre' => 'Demo Wok', 'subdominio' => 'demowok', 'pais' => 'CO', 'moneda' => 'COP',
        'zona_horaria' => 'America/Bogota', 'idioma' => 'es-CO', 'plan_id' => Empresa::query()->orderBy('id')->value('plan_id')]);
    $this->otra = Empresa::query()->orderBy('id')->firstOrFail();
    EmpresaActual::con($this->otra, fn () => Cliente::forceCreate(['nombre' => 'Real', 'telefono' => '3001112233', 'direccion' => 'Calle 9']));
});

afterEach(fn () => EmpresaActual::fijar(null));

function contarDe(Empresa $empresa, string $tabla): int
{
    return DB::table($tabla)->where('empresa_id', $empresa->id)->count();
}

it('carga datos de prueba solo en esa empresa, con la moneda del país', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.demo', $this->empresa))->assertSessionHas('success');

    expect(contarDe($this->empresa, 'pedidos'))->toBeGreaterThan(50)
        ->and(contarDe($this->empresa, 'clientes'))->toBe(25)
        ->and(contarDe($this->empresa, 'pagos'))->toBeGreaterThan(30)
        ->and(contarDe($this->otra, 'clientes'))->toBe(1);

    EmpresaActual::con($this->empresa, function () {
        expect(Pedido::query()->first()->moneda)->toBe('COP')
            ->and((float) Producto::query()->first()->precio)->toBeGreaterThan(1000)
            ->and(Cliente::query()->first()->telefono)->toStartWith('+57');
        // La numeración sigue después de los pedidos de prueba
        expect(Secuencia::actual('pedidos'))->toBe(Pedido::query()->count());
    });

    // Una segunda carga no mezcla datos
    $this->actingAs($this->super)->post(route('plataforma.empresas.demo', $this->empresa))->assertSessionHas('error');
});

it('vaciar exige escribir el subdominio y borra solo esa empresa', function () {
    DatosDemo::cargar($this->empresa);

    $this->actingAs($this->super)->delete(route('plataforma.empresas.vaciar', $this->empresa), ['confirmacion' => 'otra'])
        ->assertSessionHasErrors('confirmacion');
    expect(contarDe($this->empresa, 'pedidos'))->toBeGreaterThan(0);

    $this->actingAs($this->super)->delete(route('plataforma.empresas.vaciar', $this->empresa), ['confirmacion' => 'demowok'])
        ->assertSessionHas('success');

    foreach (['pedidos', 'clientes', 'productos', 'categorias', 'pagos', 'entregas', 'repartidores', 'zonas', 'cupones'] as $tabla) {
        expect(contarDe($this->empresa, $tabla))->toBe(0, $tabla);
    }
    expect(DB::table('pedido_items')->count())->toBe(0)
        ->and(contarDe($this->otra, 'clientes'))->toBe(1)
        ->and(Empresa::query()->find($this->empresa->id))->not->toBeNull()
        ->and(Secuencia::actual('pedidos', $this->empresa->id))->toBe(0);

    // Después se puede volver a cargar
    $this->actingAs($this->super)->post(route('plataforma.empresas.demo', $this->empresa))->assertSessionHas('success');
});

it('la ficha muestra la tarjeta y solo el super-admin la usa', function () {
    $this->actingAs($this->super)->get(route('plataforma.empresas.show', $this->empresa))->assertOk()
        ->assertSee(route('plataforma.empresas.demo', $this->empresa), false);

    $this->actingAs(usuarioConRol('admin'))->post(route('plataforma.empresas.demo', $this->empresa))->assertForbidden();
    $this->actingAs(usuarioConRol('admin'))->delete(route('plataforma.empresas.vaciar', $this->otra), ['confirmacion' => $this->otra->subdominio])->assertForbidden();
    expect(contarDe($this->otra, 'clientes'))->toBe(1);
});
