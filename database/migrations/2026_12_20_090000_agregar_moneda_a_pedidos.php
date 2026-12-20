<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-04: cada pedido guarda la moneda (ISO 4217) en que se cobró, así sus
 * montos se siguen leyendo bien aunque la empresa cambie de moneda después.
 * Los pedidos existentes toman la moneda de su empresa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->char('moneda', 3)->nullable()->after('total');
        });

        foreach (DB::table('empresas')->get(['id', 'moneda']) as $empresa) {
            DB::table('pedidos')->where('empresa_id', $empresa->id)->update(['moneda' => $empresa->moneda]);
        }
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('moneda');
        });
    }
};
