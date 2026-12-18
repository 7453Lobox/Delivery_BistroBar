<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class RolesPermisoSeeder extends Seeder
{
    public function run(): void
    {
        // F1-08: la matriz de roles y permisos vive en App\Support\Permisos.
        Artisan::call('crm:sincronizar-permisos');

        // Las cuentas de prueba (contraseña "password") solo se crean en local o en pruebas.
        // En producción el super-admin se crea con: php artisan crm:crear-superadmin
        if (! app()->environment(['local', 'testing'])) {
            $this->command->info('Roles y permisos creados. Crea el super-admin con: php artisan crm:crear-superadmin');

            return;
        }

        // Crear usuarios de prueba (solo local)
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@crm.com'],
            [
                'name' => 'Super Administrador',
                'password' => Hash::make('password'),
                'telefono' => '999000001',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
        $adminUser->assignRole('super-admin');

        $adminUser2 = User::firstOrCreate(
            ['email' => 'gerente@crm.com'],
            [
                'name' => 'Gerente General',
                'password' => Hash::make('password'),
                'telefono' => '999000002',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
        $this->deLaEmpresaInicial($adminUser2);
        $adminUser2->assignRole('admin');

        $operadorUser = User::firstOrCreate(
            ['email' => 'operador@crm.com'],
            [
                'name' => 'María Operadora',
                'password' => Hash::make('password'),
                'telefono' => '999000003',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
        $this->deLaEmpresaInicial($operadorUser);
        $operadorUser->assignRole('operador');

        $repartidorUser = User::firstOrCreate(
            ['email' => 'repartidor@crm.com'],
            [
                'name' => 'Juan Repartidor',
                'password' => Hash::make('password'),
                'telefono' => '999000004',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
        $this->deLaEmpresaInicial($repartidorUser);
        $repartidorUser->assignRole('repartidor');

        $this->command->info('Usuarios y roles creados:');
        $this->command->info('  - admin@crm.com / password (super-admin)');
        $this->command->info('  - gerente@crm.com / password (admin)');
        $this->command->info('  - operador@crm.com / password (operador)');
        $this->command->info('  - repartidor@crm.com / password (repartidor)');
    }

    /** F2-03/F2-04: la cuenta de prueba es de la empresa inicial (antes de darle el rol). */
    private function deLaEmpresaInicial(User $usuario): void
    {
        if ($usuario->empresa_id === null) {
            $usuario->forceFill(['empresa_id' => Empresa::query()->orderBy('id')->value('id')])->save();
        }
    }
}
