<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Support\EmpresaActual;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // F2-03: lo que se siembre desde la consola queda en la empresa inicial.
        EmpresaActual::porDefecto(Empresa::query()->orderBy('id')->value('id'));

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
