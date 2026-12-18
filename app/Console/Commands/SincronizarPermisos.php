<?php

namespace App\Console\Commands;

use App\Support\Permisos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * F1-08: deja los roles y permisos de la base igual a App\Support\Permisos.
 * Es idempotente; corre en cada despliegue (deploy/actualizar.sh).
 *
 *   php artisan crm:sincronizar-permisos            aplica los cambios
 *   php artisan crm:sincronizar-permisos --mostrar  solo muestra la matriz
 */
class SincronizarPermisos extends Command
{
    protected $signature = 'crm:sincronizar-permisos {--mostrar : Solo muestra la matriz, sin cambiar nada}';

    protected $description = 'Aplica la matriz de roles y permisos (App\Support\Permisos)';

    public function handle(PermissionRegistrar $registro): int
    {
        if ($this->option('mostrar')) {
            $this->mostrar();

            return self::SUCCESS;
        }

        $registro->forgetCachedPermissions();
        $cambios = [];

        DB::transaction(function () use (&$cambios) {
            foreach (array_keys(Permisos::PERMISOS) as $permiso) {
                if (Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web'])->wasRecentlyCreated) {
                    $cambios[] = "permiso nuevo: {$permiso}";
                }
            }

            foreach (Permisos::ROLES as $nombre) {
                $rol = Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
                $antes = $rol->permissions->pluck('name')->all();
                $despues = Permisos::de($nombre);
                $rol->syncPermissions($despues);

                foreach (array_diff($despues, $antes) as $p) {
                    $cambios[] = "{$nombre} + {$p}";
                }
                foreach (array_diff($antes, $despues) as $p) {
                    $cambios[] = "{$nombre} − {$p}";
                }
            }

            // Permisos que ya no existen en la matriz (renombrados o quitados).
            Permission::where('guard_name', 'web')->whereNotIn('name', array_keys(Permisos::PERMISOS))
                ->get()->each(function (Permission $p) use (&$cambios) {
                    $cambios[] = "permiso eliminado: {$p->name}";
                    $p->delete();
                });
        });

        $registro->forgetCachedPermissions();

        if ($cambios) {
            activity('seguridad')->event('permisos_sincronizados')
                ->withProperties(['cambios' => $cambios])
                ->log('se actualizaron los permisos de los roles');
            $this->info('Permisos actualizados:');
            foreach ($cambios as $c) {
                $this->line("  {$c}");
            }
        } else {
            $this->info('Los permisos ya estaban al día.');
        }

        return self::SUCCESS;
    }

    private function mostrar(): void
    {
        $filas = [];
        foreach (Permisos::PERMISOS as $permiso => $descripcion) {
            $fila = [$descripcion];
            foreach (Permisos::ROLES as $rol) {
                $fila[] = in_array($permiso, Permisos::de($rol), true) ? 'sí' : '—';
            }
            $filas[] = $fila;
        }
        $this->table(['Permiso', ...Permisos::ROLES], $filas);
        $this->line('Además, solo el super-admin maneja copias de seguridad y solo él crea o modifica otros super-admin.');
    }
}
