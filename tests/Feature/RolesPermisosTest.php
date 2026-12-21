<?php

use App\Models\Repartidor;
use App\Models\User;
use App\Support\Permisos;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
| F1-08: revisión de roles y permisos.
| La matriz vive en App\Support\Permisos y la aplica crm:sincronizar-permisos.
*/

beforeEach(fn () => sembrarRoles());

// ---------- Coherencia de la matriz ----------

it('cada permiso que piden las rutas existe en la matriz', function () {
    $usados = collect(Route::getRoutes())
        ->flatMap(fn ($r) => $r->gatherMiddleware())
        ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'can:'))
        ->map(fn ($m) => explode(',', substr($m, 4))[0])
        ->unique()
        ->reject(fn ($p) => in_array($p, ['update', 'delete', 'view'], true)); // policies

    expect(array_values($usados->diff(array_keys(Permisos::PERMISOS))->all()))->toBe([]);
});

it('cada permiso de las vistas (@can) existe en la matriz', function () {
    $faltan = [];
    foreach (glob(resource_path('views/**/*.blade.php')) + glob(resource_path('views/*/*/*.blade.php')) as $vista) {
        preg_match_all("/@can(?:not)?\\('([^']+)'/", file_get_contents($vista), $m);
        foreach ($m[1] as $permiso) {
            if (! array_key_exists($permiso, Permisos::PERMISOS) && ! in_array($permiso, ['update', 'delete', 'view'], true)) {
                $faltan[] = basename($vista).": {$permiso}";
            }
        }
    }

    expect($faltan)->toBe([]);
});

it('la matriz solo usa permisos definidos', function () {
    foreach (Permisos::ROLES as $rol) {
        expect(array_diff(Permisos::de($rol), array_keys(Permisos::PERMISOS)))->toBe([], "rol {$rol}");
    }
});

it('la base queda igual a la matriz', function () {
    foreach (Permisos::ROLES as $rol) {
        $enBase = Role::findByName($rol)->permissions->pluck('name')->sort()->values()->all();
        expect($enBase)->toBe(collect(Permisos::de($rol))->sort()->values()->all(), "rol {$rol}");
    }
});

it('el super-admin tiene todos los permisos', function () {
    expect(Permisos::de('super-admin'))->toBe(array_keys(Permisos::PERMISOS));
});

it('el repartidor solo maneja entregas', function () {
    expect(Permisos::de('repartidor'))->toBe(['ver entregas', 'actualizar entregas']);
});

it('el operador no borra datos ni ve reportes, usuarios o ajustes', function () {
    $prohibidos = array_filter(array_keys(Permisos::PERMISOS), fn ($p) => str_starts_with($p, 'eliminar')
        || in_array($p, ['ver reportes', 'ver usuarios', 'ver configuracion', 'editar configuracion', 'ver bitacora', 'gestionar cupones', 'cancelar pedidos'], true));

    expect(array_intersect(Permisos::de('operador'), $prohibidos))->toBe([]);
});

// ---------- Comando de sincronización ----------

it('sincronizar es idempotente', function () {
    $this->artisan('crm:sincronizar-permisos')->expectsOutputToContain('ya estaban al día')->assertSuccessful();
});

it('sincronizar corrige permisos cambiados a mano y quita los sobrantes', function () {
    Role::findByName('operador')->givePermissionTo('ver bitacora');
    Role::findByName('admin')->revokePermissionTo('ver usuarios');
    Permission::create(['name' => 'permiso viejo']);

    $this->artisan('crm:sincronizar-permisos')
        ->expectsOutputToContain('operador − ver bitacora')
        ->expectsOutputToContain('admin + ver usuarios')
        ->expectsOutputToContain('permiso eliminado: permiso viejo')
        ->assertSuccessful();

    expect(Role::findByName('operador')->hasPermissionTo('ver bitacora'))->toBeFalse()
        ->and(Role::findByName('admin')->hasPermissionTo('ver usuarios'))->toBeTrue()
        ->and(Permission::where('name', 'permiso viejo')->exists())->toBeFalse();
    $this->assertDatabaseHas('activity_log', ['event' => 'permisos_sincronizados']);
});

it('--mostrar enseña la matriz sin cambiar nada', function () {
    Role::findByName('operador')->givePermissionTo('ver bitacora');

    $this->artisan('crm:sincronizar-permisos', ['--mostrar' => true])
        ->expectsOutputToContain('Ver y exportar la bitácora')
        ->assertSuccessful();

    expect(Role::findByName('operador')->hasPermissionTo('ver bitacora'))->toBeTrue();
});

// ---------- Cupones ----------

it('el operador ya no administra cupones, pero sí los aplica', function () {
    $operador = usuarioConRol('operador');

    $this->actingAs($operador)->post(route('cupones.store'), ['codigo' => 'NUEVO'])->assertForbidden();
    $estado = $this->actingAs($operador)->postJson(route('cupones.validar'), ['codigo' => 'NOEXISTE', 'subtotal' => 10])->status();
    expect($estado)->not->toBe(403);
});

it('el admin administra cupones', function () {
    $this->actingAs(usuarioConRol('admin'))->get(route('cupones.index'))->assertOk();
});

// ---------- Zonas y configuración ----------

it('el admin de la empresa ve y cambia la configuración y las zonas', function () {
    $admin = usuarioConRol('admin');

    $this->actingAs($admin)->get(route('configuracion.index'))->assertOk();
    $this->actingAs($admin)->post(route('zonas.store'), [
        'nombre' => 'Zona Norte', 'costo_delivery' => 5000, 'monto_minimo_pedido' => 0, 'tiempo_estimado_min' => 30, 'activo' => 1,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('zonas', ['nombre' => 'Zona Norte']);
});

it('ver la configuración no basta para crear zonas', function () {
    $user = usuarioConRol('operador');
    $user->givePermissionTo('ver configuracion');

    $this->actingAs($user)->get(route('zonas.index'))->assertOk();
    $this->actingAs($user)->post(route('zonas.store'), ['nombre' => 'X'])->assertForbidden();
});

// ---------- Usuarios ----------

it('el admin crea usuarios pero no ve ni asigna el rol super-admin', function () {
    $admin = usuarioConRol('admin');

    $this->actingAs($admin)->get(route('usuarios.create'))->assertOk()
        ->assertSee('Operador')
        ->assertDontSee('value="super-admin"', false);

    $this->actingAs($admin)->post(route('usuarios.store'), [
        'name' => 'Intruso', 'email' => 'intruso@ejemplo.com', 'rol' => 'super-admin',
        'password' => 'Clave-Segura-2026!', 'password_confirmation' => 'Clave-Segura-2026!',
    ])->assertForbidden();

    expect(User::where('email', 'intruso@ejemplo.com')->exists())->toBeFalse();
});

it('el admin no puede modificar ni desactivar a un super-admin', function () {
    $super = usuarioConRol('super-admin');

    // F2-03: el super-admin no pertenece a la empresa del admin, así que ni lo ve (404).
    $this->actingAs(usuarioConRol('admin'))->post(route('usuarios.desactivar', $super))->assertNotFound();
    $this->actingAs(usuarioConRol('admin'))->delete(route('usuarios.destroy', $super))->assertNotFound();
    expect($super->fresh()->activo)->toBeTruthy();
});

it('el super-admin sí puede asignar el rol super-admin', function () {
    $this->actingAs(usuarioConRol('super-admin'))->get(route('usuarios.create'))
        ->assertSee('value="super-admin"', false);
});

it('muestra el nombre legible del rol', function () {
    expect(usuarioConRol('admin')->nombre_rol)->toBe('Administrador de la empresa')
        ->and(usuarioConRol('super-admin')->nombre_rol)->toBe('Super administrador (plataforma)');
});

// ---------- Panel del repartidor ----------

it('el panel de repartidor exige los permisos de entregas aunque haya ficha', function () {
    // Un usuario con ficha de repartidor pero con un rol sin permisos de entregas
    Role::create(['name' => 'sin-entregas']);
    $user = User::factory()->create(['activo' => true]);
    $user->assignRole('sin-entregas');
    Repartidor::forceCreate([
        'nombre' => 'Ana', 'apellido' => 'Gómez', 'dni' => '87654321', 'telefono' => '3001112233',
        'estado' => 'disponible', 'activo' => true, 'total_entregas' => 0, 'user_id' => $user->id,
    ]);

    $this->actingAs($user)->get(route('repartidor.index'))->assertForbidden();

    $user->syncRoles(['repartidor']);
    $this->actingAs($user->fresh())->get(route('repartidor.index'))->assertOk();
});

// ---------- Copias de seguridad ----------

it('solo el super-admin maneja copias de seguridad', function (string $rol) {
    $this->actingAs(usuarioConRol($rol))->post(route('backups.crear'))->assertForbidden();
})->with(['admin', 'operador', 'repartidor']);
