<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Datos base: se cargan en cualquier entorno.
        $this->call([
            RolesPermisoSeeder::class,
            ConfiguracionSeeder::class,
            CategoriasSeeder::class,
        ]);

        // Datos de demostración: solo en local o en pruebas, nunca en producción.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([
            ProductosSeeder::class,
            ClientesSeeder::class,
            RepartidoresSeeder::class,
            ZonasSeeder::class,
            CuponesSeeder::class,
            PedidosSeeder::class,
        ]);
    }
}
