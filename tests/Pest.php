<?php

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
 */
function usuarioConRol(string $rol, bool $con2fa = true): User
{
    $user = User::factory()->create(['activo' => true]);
    if ($con2fa) {
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
    }
    $user->assignRole($rol);

    // F2-03: el super-admin es de la plataforma, no de una empresa.
    if ($rol === 'super-admin') {
        $user->forceFill(['empresa_id' => null])->save();
    }

    return $user;
}
