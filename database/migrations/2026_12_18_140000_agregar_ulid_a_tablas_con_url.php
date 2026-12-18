<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * F1-18: identificador público (ULID) para las tablas que aparecen en URLs y en la API.
 *
 * El id entero sigue siendo la clave interna (llaves foráneas, índices); el ULID es lo
 * único que se ve hacia fuera, así una URL no revela cuántos pedidos o clientes hay ni
 * permite recorrerlos probando /pedidos/1, /pedidos/2...
 */
return new class extends Migration
{
    private const TABLAS = [
        'users', 'clientes', 'productos', 'categorias', 'pedidos',
        'repartidores', 'entregas', 'zonas', 'cupones',
    ];

    public function up(): void
    {
        // Nombres literales (no un bucle) para que el análisis estático (Larastan)
        // sepa que estos modelos tienen la columna ulid.
        Schema::table('users', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('clientes', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('productos', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('categorias', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('pedidos', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('repartidores', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('entregas', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('zonas', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));
        Schema::table('cupones', fn (Blueprint $t) => $t->ulid('ulid')->nullable()->after('id'));

        foreach (self::TABLAS as $tabla) {
            // Rellenar las filas existentes (en lotes, por si hay muchas).
            DB::table($tabla)->whereNull('ulid')->orderBy('id')->select('id')
                ->chunkById(500, function ($filas) use ($tabla) {
                    foreach ($filas as $fila) {
                        DB::table($tabla)->where('id', $fila->id)
                            ->update(['ulid' => Str::lower((string) Str::ulid())]);
                    }
                });

            Schema::table($tabla, function (Blueprint $t) {
                $t->ulid('ulid')->nullable(false)->change();
                $t->unique('ulid');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $t) use ($tabla) {
                $t->dropUnique($tabla.'_ulid_unique');
                $t->dropColumn('ulid');
            });
        }
    }
};
