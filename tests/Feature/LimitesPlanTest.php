<?php

use App\Exceptions\LimiteDelPlan;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use App\Support\EmpresaActual;
use App\Support\LimitesPlan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
| F2-10: límites por plan (usuarios, repartidores, pedidos al mes).
*/

beforeEach(function () {
    sembrarRoles();

    // Plan pequeño para llegar rápido a los topes; con los módulos que usan las pantallas.
    $this->plan = Plan::create([
        'clave' => 'mini', 'nombre' => 'Mini', 'orden' => 9,
        'max_usuarios' => 2, 'max_repartidores' => 1, 'max_pedidos_mes' => 1, 'max_sucursales' => 1,
    ]);
    $this->plan->sincronizarModulos(['repartidores']);
    $this->empresa = Empresa::factory()->create(['plan_id' => $this->plan->id]);
    $this->admin = usuarioConRol('admin', empresa: $this->empresa); // 1 de 2 usuarios
});

function datosUsuario(string $correo): array
{
    return [
        'name' => 'Nuevo', 'email' => $correo, 'rol' => 'operador',
        'password' => 'Clave-Segura-2026!', 'password_confirmation' => 'Clave-Segura-2026!',
    ];
}

function datosRepartidorLimite(array $extra = []): array
{
    return $extra + [
        'nombre' => 'Ana', 'apellido' => 'Gómez', 'dni' => (string) random_int(10000000, 99999999),
        'telefono' => '3004445566', 'tipo_vehiculo' => 'bicicleta',
    ];
}

it('los planes iniciales traen sus límites y Empresarial no tiene', function () {
    $basico = Plan::where('clave', 'basico')->first();
    $empresarial = Plan::where('clave', 'empresarial')->first();

    expect([$basico->max_usuarios, $basico->max_repartidores, $basico->max_pedidos_mes, $basico->max_sucursales])->toBe([3, 3, 500, 1])
        ->and([$empresarial->max_usuarios, $empresarial->max_repartidores, $empresarial->max_pedidos_mes])->toBe([null, null, null]);
});

it('no deja crear más usuarios activos que los del plan', function () {
    $this->actingAs($this->admin)->post(route('usuarios.store'), datosUsuario('dos@ejemplo.com'))->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->post(route('usuarios.store'), datosUsuario('tres@ejemplo.com'))
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'hasta 2 usuarios activos'));

    expect(User::where('email', 'tres@ejemplo.com')->exists())->toBeFalse();
});

it('un usuario inactivo no cuenta, pero reactivarlo sí', function () {
    $operador = usuarioConRol('operador', empresa: $this->empresa); // 2 de 2
    $operador->update(['activo' => false]);                         // 1 de 2

    $this->actingAs($this->admin)->post(route('usuarios.store'), datosUsuario('otro@ejemplo.com'))->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->put(route('usuarios.update', $operador), [
        'name' => $operador->name, 'email' => $operador->email, 'rol' => 'operador', 'activo' => 1,
    ])->assertSessionHas('error');

    expect($operador->fresh()->activo)->toBeFalse()
        ->and($operador->fresh()->getRoleNames()->all())->toBe(['operador']);
});

it('no deja registrar más repartidores activos que los del plan, y no sube archivos', function () {
    Storage::fake('local');
    $this->actingAs($this->admin)->post(route('repartidores.store'), datosRepartidorLimite())->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->post(route('repartidores.store'), datosRepartidorLimite([
        'foto' => UploadedFile::fake()->image('foto.jpg'),
    ]))->assertSessionHas('error', fn ($m) => str_contains($m, __('Tu plan :plan permite hasta :limite repartidores activos y ya tienes :uso. Desactiva alguno o cambia de plan para agregar más.', ['plan' => $this->empresa->plan->nombre, 'limite' => 1, 'uso' => 1])));

    expect(Repartidor::withoutGlobalScopes()->where('empresa_id', $this->empresa->id)->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles())->toBe([]);

    // Al desactivar el primero, se libera el cupo
    $primero = EmpresaActual::con($this->empresa, fn () => Repartidor::firstOrFail());
    $this->actingAs($this->admin)->delete(route('repartidores.destroy', $primero));
    $this->actingAs($this->admin)->post(route('repartidores.store'), datosRepartidorLimite())->assertSessionHasNoErrors();
});

it('limita los pedidos del mes; los de meses anteriores no cuentan', function () {
    [$cliente, $producto] = EmpresaActual::con($this->empresa, function () {
        $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);

        return [
            Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']),
            Producto::forceCreate([
                'categoria_id' => $categoria->id, 'codigo' => 'HAM', 'nombre' => 'Hamburguesa',
                'precio' => 20, 'stock' => 10, 'disponible' => true, 'activo' => true,
            ]),
        ];
    });
    $pedir = fn () => $this->actingAs($this->admin)->post(route('pedidos.store'), [
        'cliente_id' => $cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
    ]);

    $pedir()->assertSessionHasNoErrors()->assertSessionMissing('error');
    $pedir()->assertSessionHas('error', fn ($m) => str_contains($m, 'hasta 1 pedidos al mes'));
    expect(Pedido::withoutGlobalScopes()->where('empresa_id', $this->empresa->id)->count())->toBe(1);

    // El pedido pasa al mes anterior: vuelve a haber cupo
    DB::table('pedidos')->where('empresa_id', $this->empresa->id)->update(['created_at' => now()->subMonthNoOverflow()->startOfMonth()]);
    $pedir()->assertSessionMissing('error');
    expect(Pedido::withoutGlobalScopes()->where('empresa_id', $this->empresa->id)->count())->toBe(2);
});

it('el límite se aplica en el modelo, sin importar desde dónde se cree', function () {
    usuarioConRol('operador', empresa: $this->empresa); // 2 de 2

    expect(fn () => User::factory()->create(['empresa_id' => $this->empresa->id]))->toThrow(LimiteDelPlan::class);
});

it('Empresarial, sin plan y el super-admin no tienen límites', function () {
    $sinPlan = Empresa::factory()->sinPlan()->create();
    User::factory()->count(5)->create(['empresa_id' => $sinPlan->id]);
    User::factory()->count(5)->create(['empresa_id' => Empresa::factory()->create()->id]);
    usuarioConRol('super-admin');
    usuarioConRol('super-admin');

    expect(LimitesPlan::uso($sinPlan, 'usuarios'))->toBe(5);
});

it('bajar de plan no borra nada: la empresa queda excedida y el resumen lo muestra', function () {
    $empresa = Empresa::factory()->create(); // Empresarial
    User::factory()->count(5)->create(['empresa_id' => $empresa->id]);

    $empresa->cambiarPlan(Plan::where('clave', 'basico')->first());
    $resumen = LimitesPlan::resumen($empresa);

    expect($resumen['usuarios'])->toMatchArray(['uso' => 5, 'limite' => 3, 'porcentaje' => 100])
        ->and(fn () => User::factory()->create(['empresa_id' => $empresa->id]))->toThrow(LimiteDelPlan::class);
});

it('configuración muestra el uso del plan', function () {
    $this->actingAs($this->admin)->get(route('configuracion.index'))
        ->assertOk()->assertSee('Uso del plan')->assertSee('Usuarios activos')->assertSee('1 / 2');
});
