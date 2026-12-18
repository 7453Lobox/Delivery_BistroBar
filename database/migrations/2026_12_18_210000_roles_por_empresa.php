<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-04: roles por empresa (teams de spatie/laravel-permission).
 *
 * - Cada asignación de rol (model_has_roles) guarda su equipo: la empresa del
 *   usuario, o 0 para el super-admin de la plataforma.
 * - Los roles siguen siendo plantillas globales (roles.team_id = NULL): el
 *   "operador" es el mismo en todas las empresas; la columna deja abierta la
 *   puerta a roles propios de una empresa más adelante.
 *
 * En una instalación nueva la migración de permisos ya crea estas columnas
 * (config permission.teams = true): aquí solo se agregan si faltan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('roles', 'team_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unsignedBigInteger('team_id')->nullable()->after('id');
                $table->index('team_id', 'roles_team_foreign_key_index');
                $table->dropUnique('roles_name_guard_name_unique');
                $table->unique(['team_id', 'name', 'guard_name']);
            });
        }

        if (! Schema::hasColumn('model_has_permissions', 'team_id')) {
            Schema::table('model_has_permissions', function (Blueprint $table) {
                $table->unsignedBigInteger('team_id')->default(0);
                $table->index('team_id', 'model_has_permissions_team_foreign_key_index');
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign(['permission_id']);
                }
                $table->dropPrimary();
                $table->primary(['team_id', 'permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasColumn('model_has_roles', 'team_id')) {
            Schema::table('model_has_roles', function (Blueprint $table) {
                $table->unsignedBigInteger('team_id')->default(0);
                $table->index('team_id', 'model_has_roles_team_foreign_key_index');
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign(['role_id']);
                }
                $table->dropPrimary();
                $table->primary(['team_id', 'role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
                }
            });
        }

        // Cada asignación al equipo de su usuario: su empresa, o 0 si no tiene (super-admin).
        foreach (['model_has_roles', 'model_has_permissions'] as $tabla) {
            $filas = DB::table($tabla)->where('model_type', 'App\\Models\\User')->get();
            foreach ($filas as $fila) {
                $empresa = DB::table('users')->where('id', $fila->model_id)->value('empresa_id');
                DB::table($tabla)
                    ->where('model_type', $fila->model_type)
                    ->where('model_id', $fila->model_id)
                    ->where($tabla === 'model_has_roles' ? 'role_id' : 'permission_id', $tabla === 'model_has_roles' ? $fila->role_id : $fila->permission_id)
                    ->update(['team_id' => $empresa ?? 0]);
            }
        }

        $this->olvidarCachePermisos();
    }

    public function down(): void
    {
        Schema::table('model_has_roles', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['role_id']);
            }
            $table->dropPrimary();
            $table->dropIndex('model_has_roles_team_foreign_key_index');
            $table->dropColumn('team_id');
            $table->primary(['role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            }
        });

        Schema::table('model_has_permissions', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign(['permission_id']);
            }
            $table->dropPrimary();
            $table->dropIndex('model_has_permissions_team_foreign_key_index');
            $table->dropColumn('team_id');
            $table->primary(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            }
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique(['team_id', 'name', 'guard_name']);
            $table->dropIndex('roles_team_foreign_key_index');
            $table->dropColumn('team_id');
            $table->unique(['name', 'guard_name']);
        });

        $this->olvidarCachePermisos();
    }

    private function olvidarCachePermisos(): void
    {
        $store = config('permission.cache.store');
        app('cache')->store($store !== 'default' ? $store : null)->forget(config('permission.cache.key'));
    }
};
