<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-03: `empresa_id` pasa a ser obligatoria en las tablas del negocio.
 *
 * Desde ahora el trait PerteneceAEmpresa la llena al crear. Lo que se haya
 * creado sin empresa entre F2-02 y esta versión va a la empresa inicial.
 * En usuarios sigue siendo opcional (super-admin = sin empresa) y en la
 * bitácora también (eventos de plataforma).
 *
 * Para cambiar la columna se suelta y se vuelve a poner la llave foránea
 * (MySQL y MariaDB no siempre dejan modificar una columna con llave).
 */
return new class extends Migration
{
    public function up(): void
    {
        $empresa = DB::table('empresas')->orderBy('id')->value('id');

        if ($empresa !== null) {
            foreach (['clientes', 'categorias', 'productos', 'repartidores', 'pedidos', 'entregas', 'pagos', 'zonas', 'cupones', 'configuraciones', 'movimientos_stock'] as $tabla) {
                DB::table($tabla)->whereNull('empresa_id')->update(['empresa_id' => $empresa]);
            }

            DB::table('users')
                ->whereNull('empresa_id')
                ->whereNotIn('id', $this->superAdmins())
                ->update(['empresa_id' => $empresa]);
        }

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('repartidores', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('entregas', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('zonas', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('cupones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('repartidores', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('entregas', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('zonas', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('cupones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
        });
    }

    /** @return list<int> ids de los usuarios con rol super-admin */
    private function superAdmins(): array
    {
        $tabla = config('permission.table_names.model_has_roles', 'model_has_roles');

        return DB::table($tabla)
            ->join('roles', 'roles.id', '=', $tabla.'.role_id')
            ->where('roles.name', 'super-admin')
            ->where($tabla.'.model_type', 'App\\Models\\User')
            ->pluck($tabla.'.model_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
};
