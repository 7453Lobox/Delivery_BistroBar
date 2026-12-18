<?php

use App\Models\Empresa;
use App\Models\User;
use Database\Seeders\RolesPermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest (F4-09)
|--------------------------------------------------------------------------
| Las pruebas de tests/Feature usan la app de Laravel y una base SQLite en
| memoria que se rehace en cada prueba. Las clases PHPUnit que ya existían
| (PedidoEstadoTest, StockTest, ...) siguen funcionando igual bajo Pest.
|
| Ejecutar:  php artisan test     (o  vendor/bin/pest)
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Ayudantes para las pruebas escritas con Pest.
*/

/** Crea los roles y permisos del sistema. */
function sembrarRoles(): void
{
    test()->seed(RolesPermisoSeeder::class);
}

/**
 * Usuario activo con un rol. Admin y super-admin salen con el doble factor
 * ya confirmado (el sistema se lo exige), salvo que se pida lo contrario.
 * Sin empresa indicada, es de la empresa inicial (el super-admin, de ninguna).
 */
function usuarioConRol(string $rol, bool $con2fa = true, ?Empresa $empresa = null): User
{
    $user = User::factory()->create(['activo' => true] + ($empresa ? ['empresa_id' => $empresa->id] : []));
    if ($con2fa) {
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    }
    // F2-03/F2-04: el super-admin es de la plataforma (sin empresa, equipo 0).
    if ($rol === 'super-admin') {
        $user->forceFill(['empresa_id' => null])->save();
    }
    $user->assignRole($rol);

    return $user;
}
