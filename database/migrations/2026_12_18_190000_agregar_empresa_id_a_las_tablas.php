<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-02: cada registro pertenece a una empresa.
 *
 * - Agrega `empresa_id` (llave foránea a empresas) a las tablas del negocio,
 *   a los usuarios y a la bitácora.
 * - Asigna todo lo que ya existe a la empresa inicial (creada en F2-01).
 *   Los super-admin quedan sin empresa: son de la plataforma.
 * - Los códigos únicos pasan a ser únicos por empresa (dos negocios pueden
 *   tener el producto "P001" o el cupón "BIENVENIDA"). El correo de los
 *   usuarios sigue siendo único en toda la plataforma porque es el login.
 *
 * Por ahora la columna admite NULL: F2-03 agrega el trait que la llena sola
 * al crear y, con eso, la vuelve obligatoria en las tablas del negocio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('repartidores', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('entregas', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('zonas', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('cupones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        // La bitácora no se borra en cascada ni bloquea: si la empresa desaparece, el registro queda.
        Schema::table('activity_log', function (Blueprint $table) {
            $table->unsignedBigInteger('empresa_id')->nullable()->after('id')->index();
        });

        $empresa = DB::table('empresas')->orderBy('id')->value('id');

        if ($empresa !== null) {
            foreach (['clientes', 'categorias', 'productos', 'repartidores', 'pedidos', 'entregas', 'pagos',
                'zonas', 'cupones', 'configuraciones', 'movimientos_stock', 'activity_log'] as $tabla) {
                DB::table($tabla)->whereNull('empresa_id')->update(['empresa_id' => $empresa]);
            }

            DB::table('users')
                ->whereNull('empresa_id')
                ->whereNotIn('id', $this->superAdmins())
                ->update(['empresa_id' => $empresa]);
        }

        // Códigos únicos por empresa
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->unique(['empresa_id', 'email']);
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->unique(['empresa_id', 'slug']);
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->unique(['empresa_id', 'codigo']);
        });
        Schema::table('repartidores', function (Blueprint $table) {
            $table->dropUnique(['dni']);
            $table->unique(['empresa_id', 'dni']);
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique(['numero']);
            $table->unique(['empresa_id', 'numero']);
        });
        Schema::table('cupones', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->unique(['empresa_id', 'codigo']);
        });
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropUnique(['clave']);
            $table->unique(['empresa_id', 'clave']);
        });
    }

    public function down(): void
    {
        // Primero la llave foránea: en MySQL el índice único compuesto también le sirve de índice.
        Schema::table('configuraciones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'clave']);
            $table->unique('clave');
            $table->dropColumn('empresa_id');
        });
        Schema::table('cupones', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'codigo']);
            $table->unique('codigo');
            $table->dropColumn('empresa_id');
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'numero']);
            $table->unique('numero');
            $table->dropColumn('empresa_id');
        });
        Schema::table('repartidores', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'dni']);
            $table->unique('dni');
            $table->dropColumn('empresa_id');
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'codigo']);
            $table->unique('codigo');
            $table->dropColumn('empresa_id');
        });
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'slug']);
            $table->unique('slug');
            $table->dropColumn('empresa_id');
        });
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropForeign(['empresa_id']);
            $table->dropUnique(['empresa_id', 'email']);
            $table->unique('email');
            $table->dropColumn('empresa_id');
        });
        Schema::table('activity_log', function (Blueprint $table) {
            $table->dropIndex(['empresa_id']);
            $table->dropColumn('empresa_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('zonas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('entregas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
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
