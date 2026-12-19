<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-10: límites por plan. NULL = sin límite.
 *
 * - max_usuarios: usuarios activos de la empresa (todos los roles).
 * - max_repartidores: repartidores activos.
 * - max_pedidos_mes: pedidos creados en el mes calendario (zona horaria de la empresa).
 * - max_sucursales: se guarda desde ya; se aplica cuando existan las sucursales.
 *
 * El plan Empresarial queda sin límites: las empresas que ya existen están en él
 * y nada debe dejar de funcionar al actualizar.
 */
return new class extends Migration
{
    /** clave => [usuarios, repartidores, pedidos al mes, sucursales] */
    private const LIMITES = [
        'basico' => [3, 3, 500, 1],
        'profesional' => [10, 15, 3000, 3],
        'empresarial' => [null, null, null, null],
    ];

    public function up(): void
    {
        Schema::table('planes', function (Blueprint $table) {
            $table->unsignedInteger('max_usuarios')->nullable()->after('orden');
            $table->unsignedInteger('max_repartidores')->nullable()->after('max_usuarios');
            $table->unsignedInteger('max_pedidos_mes')->nullable()->after('max_repartidores');
            $table->unsignedInteger('max_sucursales')->nullable()->after('max_pedidos_mes');
        });

        foreach (self::LIMITES as $clave => [$usuarios, $repartidores, $pedidos, $sucursales]) {
            DB::table('planes')->where('clave', $clave)->update([
                'max_usuarios' => $usuarios,
                'max_repartidores' => $repartidores,
                'max_pedidos_mes' => $pedidos,
                'max_sucursales' => $sucursales,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('planes', function (Blueprint $table) {
            $table->dropColumn(['max_usuarios', 'max_repartidores', 'max_pedidos_mes', 'max_sucursales']);
        });
    }
};
