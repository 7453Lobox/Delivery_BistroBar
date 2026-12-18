<?php

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/*
| F2-04: roles por empresa (teams de spatie). El equipo de un usuario es su
| empresa, o 0 si es super-admin de la plataforma.
*/

beforeEach(function () {
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create(['nombre' => 'Empresa B']);
});

function equipoDeLaAsignacion(User $usuario): ?int
{
    $equipo = DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $usuario->id)->value('team_id');

    return $equipo === null ? null : (int) $equipo;
}

it('cada asignación de rol queda en el equipo de la empresa del usuario', function () {
    $operadorB = usuarioConRol('operador', empresa: $this->b);
    $super = usuarioConRol('super-admin');

    expect(equipoDeLaAsignacion($operadorB))->toBe($this->b->id)
        ->and(equipoDeLaAsignacion($super))->toBe(0)
        ->and($operadorB->hasRole('operador'))->toBeTrue()
        ->and($super->hasRole('super-admin'))->toBeTrue();
});

it('los roles son plantillas globales, no se copian por empresa', function () {
    Artisan::call('crm:sincronizar-permisos');

    expect(Role::whereNotNull('team_id')->count())->toBe(0)
        ->and(Role::where('name', 'admin')->count())->toBe(1);
});

it('un rol dado en otra empresa no sirve', function () {
    $operadorB = usuarioConRol('operador', empresa: $this->b);

    // Alguien mete a mano un rol "admin" del usuario, pero en el equipo de la empresa A
    DB::table('model_has_roles')->insert([
        'role_id' => Role::where('name', 'admin')->value('id'),
        'model_type' => User::class, 'model_id' => $operadorB->id, 'team_id' => $this->a->id,
    ]);

    $operadorB = $operadorB->fresh();
    expect($operadorB->hasRole('admin'))->toBeFalse()
        ->and($operadorB->can('crear usuarios'))->toBeFalse()
        ->and(User::conRol('admin')->whereKey($operadorB->id)->exists())->toBeFalse();

    $this->actingAs($operadorB)->get(route('usuarios.index'))->assertForbidden();
});

it('quien mira no cambia los roles que se ven de otro usuario', function () {
    $operador = usuarioConRol('operador');            // empresa A
    $otroSuper = usuarioConRol('super-admin');        // plataforma

    // El super-admin (equipo 0) ve el rol del operador (equipo A) y el del otro super-admin
    $this->actingAs(usuarioConRol('super-admin'))->get(route('usuarios.index'))->assertOk()
        ->assertSee($operador->email)->assertSee('bg-info">Operador</span>', false)
        ->assertSee('bg-danger">Super administrador (plataforma)</span>', false);

    // Y el admin de la empresa A, el del operador
    $this->actingAs(usuarioConRol('admin'))->get(route('usuarios.index'))->assertOk()
        ->assertSee($operador->email)->assertSee('bg-info">Operador</span>', false);

    expect(User::with('roles')->find($operador->id)->getRoleNames()->all())->toBe(['operador'])
        ->and(User::with('roles')->find($otroSuper->id)->getRoleNames()->all())->toBe(['super-admin']);
});

it('el filtro por rol del listado de usuarios funciona', function () {
    $operador = usuarioConRol('operador');
    $repartidor = usuarioConRol('repartidor');

    $this->actingAs(usuarioConRol('admin'))->get(route('usuarios.index', ['rol' => 'repartidor']))->assertOk()
        ->assertSee($repartidor->email)->assertDontSee($operador->email);
});

it('pasar a un usuario a super-admin lo saca de la empresa, y volver lo devuelve', function () {
    $super = usuarioConRol('super-admin');
    $operador = usuarioConRol('operador');
    $datos = fn (string $rol) => ['name' => $operador->name, 'email' => $operador->email, 'rol' => $rol, 'activo' => 1];

    $this->actingAs($super)->put(route('usuarios.update', $operador), $datos('super-admin'))->assertSessionHasNoErrors();
    $operador = $operador->fresh();
    expect($operador->empresa_id)->toBeNull()
        ->and(equipoDeLaAsignacion($operador))->toBe(0)
        ->and($operador->hasRole('super-admin'))->toBeTrue();

    $this->actingAs($super)->put(route('usuarios.update', $operador), $datos('operador'))->assertSessionHasNoErrors();
    $operador = $operador->fresh();
    expect($operador->empresa_id)->toBe($this->a->id)
        ->and(equipoDeLaAsignacion($operador))->toBe($this->a->id)
        ->and($operador->getRoleNames()->all())->toBe(['operador']);
});

it('solo se vincula a un repartidor un usuario repartidor de la misma empresa', function () {
    $repartidorB = usuarioConRol('repartidor', empresa: $this->b);
    $admin = usuarioConRol('admin');

    $this->actingAs($admin)->get(route('repartidores.create'))->assertOk()->assertDontSee($repartidorB->email);

    $this->actingAs($admin)->post(route('repartidores.store'), [
        'user_id' => $repartidorB->id, 'nombre' => 'Pedro', 'apellido' => 'B', 'dni' => '99887766',
        'telefono' => '3009998877', 'tipo_vehiculo' => 'moto',
    ])->assertSessionHasErrors('user_id');
});

it('los permisos directos también son del equipo del usuario', function () {
    $operador = usuarioConRol('operador');
    $operador->givePermissionTo('ver configuracion');

    expect(DB::table('model_has_permissions')->where('model_id', $operador->id)->value('team_id'))->toBe($this->a->id)
        ->and($operador->fresh()->can('ver configuracion'))->toBeTrue();
});
