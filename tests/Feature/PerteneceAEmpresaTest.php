<?php

use App\Enums\EstadoEmpresa;
use App\Exceptions\SinEmpresa;
use App\Models\Actividad;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Scopes\EmpresaScope;
use App\Models\User;
use App\Support\EmpresaActual;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

/*
| F2-03: filtro automático por empresa (global scope) y trait PerteneceAEmpresa.
| La empresa A es la inicial (la crea la migración); la B se crea en cada prueba.
*/

beforeEach(function () {
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create(['nombre' => 'Empresa B']);

    $this->operadorA = usuarioConRol('operador');
    $this->operadorB = usuarioConRol('operador');
    $this->operadorB->forceFill(['empresa_id' => $this->b->id])->save();
    $this->adminB = usuarioConRol('admin');
    $this->adminB->forceFill(['empresa_id' => $this->b->id])->save();

    $this->clienteA = EmpresaActual::con($this->a, fn () => Cliente::forceCreate(['nombre' => 'Ana', 'apellido' => 'De A', 'telefono' => '3001111111', 'direccion' => 'Calle A']));
    $this->clienteB = EmpresaActual::con($this->b, fn () => Cliente::forceCreate(['nombre' => 'Beto', 'apellido' => 'De B', 'telefono' => '3002222222', 'direccion' => 'Calle B']));
});

function pedidoEn(Empresa $empresa, Cliente $cliente, User $usuario): Pedido
{
    return EmpresaActual::con($empresa, fn () => Pedido::forceCreate([
        'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $usuario->id,
        'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 20, 'total' => 20,
    ]));
}

// ---------- Crear ----------

it('un registro nuevo queda con la empresa de quien lo crea, no la del formulario', function () {
    $this->actingAs($this->operadorB)->post(route('clientes.store'), [
        'nombre' => 'Carla', 'apellido' => 'Nueva', 'telefono' => '3003333333',
        'direccion' => 'Calle C', 'tipo' => 'regular', 'empresa_id' => $this->a->id,
    ])->assertSessionHasNoErrors();

    $carla = Cliente::withoutGlobalScope(EmpresaScope::class)->where('nombre', 'Carla')->firstOrFail();
    expect($carla->empresa_id)->toBe($this->b->id);
});

it('sin empresa no se puede crear un registro', function () {
    EmpresaActual::porDefecto(null);

    Categoria::forceCreate(['nombre' => 'Huérfana', 'slug' => 'huerfana']);
})->throws(SinEmpresa::class);

it('un registro no se puede pasar a otra empresa', function () {
    $this->clienteA->empresa_id = $this->b->id;
    $this->clienteA->save();
})->throws(SinEmpresa::class);

// ---------- Ver ----------

it('cada empresa solo ve sus registros', function () {
    $nombres = fn (User $u) => $this->actingAs($u)->get(route('clientes.index'))->assertOk();

    $nombres($this->operadorA)->assertSee('Ana')->assertDontSee('Beto');
    $nombres($this->operadorB)->assertSee('Beto')->assertDontSee('Ana');

    EmpresaActual::fijar($this->b);
    expect(Cliente::pluck('nombre')->all())->toBe(['Beto']);
});

it('abrir por URL un registro de otra empresa responde 404', function () {
    $pedidoA = pedidoEn($this->a, $this->clienteA, $this->operadorA);

    $this->actingAs($this->operadorB)->get(route('clientes.show', $this->clienteA))->assertNotFound();
    $this->actingAs($this->operadorB)->get(route('pedidos.show', $pedidoA))->assertNotFound();
    $this->actingAs($this->operadorA)->get(route('pedidos.show', $pedidoA))->assertOk();
});

it('la API tampoco muestra datos de otra empresa', function () {
    $pedidoA = pedidoEn($this->a, $this->clienteA, $this->operadorA);
    pedidoEn($this->b, $this->clienteB, $this->operadorB);

    Sanctum::actingAs($this->operadorB, ['pedidos:leer']);
    $this->getJson('/api/pedidos/'.$pedidoA->ulid)->assertNotFound();
    expect($this->getJson('/api/pedidos')->assertOk()->json('data'))->toHaveCount(1);
});

it('un usuario conectado sin empresa no ve nada', function () {
    $sinEmpresa = usuarioConRol('operador');
    $sinEmpresa->forceFill(['empresa_id' => null])->save();
    EmpresaActual::porDefecto(null);

    $this->actingAs($sinEmpresa);
    expect(Cliente::count())->toBe(0);
});

// ---------- Validaciones ----------

it('no acepta ids de otra empresa en los formularios', function () {
    $this->actingAs($this->operadorB)->post(route('pedidos.store'), [
        'cliente_id' => $this->clienteA->id,
        'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'items' => [],
    ])->assertSessionHasErrors('cliente_id');
});

it('el mismo código de producto sirve en dos empresas', function () {
    foreach ([[$this->a, usuarioConRol('admin')], [$this->b, $this->adminB]] as [$empresa, $usuario]) {
        $categoria = EmpresaActual::con($empresa, fn () => Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']));
        $this->actingAs($usuario)->post(route('productos.store'), [
            'categoria_id' => $categoria->id, 'codigo' => 'P-001', 'nombre' => 'Hamburguesa',
            'precio' => 10, 'stock' => 5, 'unidad' => 'unidad',
        ])->assertSessionHasNoErrors();
    }

    expect(Producto::withoutGlobalScope(EmpresaScope::class)->where('codigo', 'P-001')->count())->toBe(2);
});

it('la configuración y su caché son por empresa', function () {
    EmpresaActual::con($this->a, fn () => Configuracion::establecer('empresa_nombre', 'Negocio A'));
    EmpresaActual::con($this->b, fn () => Configuracion::establecer('empresa_nombre', 'Negocio B'));

    expect(EmpresaActual::con($this->a, fn () => Configuracion::obtener('empresa_nombre')))->toBe('Negocio A')
        ->and(EmpresaActual::con($this->b, fn () => Configuracion::obtener('empresa_nombre')))->toBe('Negocio B');
});

// ---------- Usuarios y llaves ----------

it('el admin solo ve y edita usuarios de su empresa', function () {
    $this->actingAs($this->adminB)->get(route('usuarios.index'))->assertOk()
        ->assertSee($this->operadorB->email)->assertDontSee($this->operadorA->email);

    $this->actingAs($this->adminB)->get(route('usuarios.edit', $this->operadorA))->assertNotFound();
});

it('el usuario creado por un admin queda en su empresa', function () {
    $this->actingAs($this->adminB)->post(route('usuarios.store'), [
        'name' => 'Nuevo B', 'email' => 'nuevo-b@ejemplo.com', 'rol' => 'operador',
        'password' => 'Clave-Segura-2026!', 'password_confirmation' => 'Clave-Segura-2026!',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'nuevo-b@ejemplo.com')->value('empresa_id'))->toBe($this->b->id);
});

it('no se pueden ver ni revocar llaves de API de otra empresa', function () {
    $adminA = usuarioConRol('admin');
    $llaveA = $adminA->createToken('integración: Tienda A', ['catalogo:leer'], now()->addDays(30));

    $this->actingAs($this->adminB)->get(route('integraciones.index'))->assertDontSee('Tienda A');
    $this->actingAs($this->adminB)->delete(route('integraciones.destroy', $llaveA->accessToken->id))->assertNotFound();

    expect(PersonalAccessToken::find($llaveA->accessToken->id))->not->toBeNull();
});

// ---------- Empresa suspendida ----------

it('los usuarios de una empresa suspendida no entran y se les cierra la sesión', function () {
    $this->b->update(['estado' => EstadoEmpresa::Suspendida]);

    $this->post('/login', ['email' => $this->operadorB->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($this->operadorB)->get(route('clientes.index'))->assertRedirect(route('login'));

    Sanctum::actingAs($this->operadorB, ['pedidos:leer']);
    $this->getJson('/api/pedidos')->assertForbidden();
});

// ---------- Bitácora y reset ----------

it('la bitácora guarda la empresa, se filtra por ella y la cadena sigue siendo una', function () {
    $this->actingAs($this->operadorB)->put(route('clientes.update', $this->clienteB), [
        'nombre' => 'Beto', 'apellido' => 'Cambiado', 'telefono' => '3002222222', 'direccion' => 'Calle B', 'tipo' => 'regular',
    ])->assertSessionHasNoErrors();

    $registro = Actividad::withoutGlobalScope(EmpresaScope::class)->where('subject_type', Cliente::class)
        ->where('subject_id', $this->clienteB->id)->where('event', 'updated')->firstOrFail();
    expect($registro->empresa_id)->toBe($this->b->id);

    EmpresaActual::fijar($this->a);
    expect(Actividad::where('id', $registro->id)->exists())->toBeFalse();

    // La huella apunta al registro anterior de toda la plataforma, sea de la empresa que sea.
    $anterior = Actividad::withoutGlobalScope(EmpresaScope::class)->where('id', '<', $registro->id)->latest('id')->first();
    expect($registro->hash_anterior)->toBe($anterior?->hash);
});

it('el reset del sistema solo borra los datos de la empresa actual', function () {
    pedidoEn($this->a, $this->clienteA, $this->operadorA);
    pedidoEn($this->b, $this->clienteB, $this->operadorB);

    $super = usuarioConRol('super-admin');
    $super->forceFill(['empresa_id' => $this->b->id])->save(); // trabaja sobre B

    $this->actingAs($super)->post(route('backups.reset'), ['nivel' => 'operativo', 'confirmacion' => 'RESET'])
        ->assertSessionHas('success');

    $todos = fn (string $modelo) => $modelo::withoutGlobalScope(EmpresaScope::class);
    expect($todos(Pedido::class)->withTrashed()->pluck('empresa_id')->all())->toBe([$this->a->id])
        ->and($todos(Cliente::class)->withTrashed()->pluck('empresa_id')->all())->toBe([$this->a->id]);
});

it('el reset total rehace la configuración solo de la empresa actual', function () {
    EmpresaActual::con($this->a, fn () => Configuracion::establecer('empresa_nombre', 'Negocio A'));
    EmpresaActual::con($this->b, fn () => Configuracion::establecer('empresa_nombre', 'Negocio B'));

    $super = usuarioConRol('super-admin');
    $super->forceFill(['empresa_id' => $this->b->id])->save();

    $this->actingAs($super)->post(route('backups.reset'), ['nivel' => 'total', 'confirmacion' => 'RESET'])
        ->assertSessionHas('success');

    expect(EmpresaActual::con($this->a, fn () => Configuracion::obtener('empresa_nombre')))->toBe('Negocio A')
        ->and(EmpresaActual::con($this->b, fn () => Configuracion::obtener('empresa_nombre')))->toBe('CRM Delivery')
        ->and(EmpresaActual::con($this->b, fn () => Categoria::count()))->toBeGreaterThan(0);
});
