<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-06: código postal (México y España lo usan) en clientes y en la dirección
 * de entrega del pedido, y ciudad de entrega. La ciudad del cliente ya no
 * tiene "Lima" por defecto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('codigo_postal', 10)->nullable()->after('distrito');
            $table->string('ciudad', 80)->nullable()->default(null)->change();
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('ciudad_entrega', 80)->nullable()->after('distrito_entrega');
            $table->string('codigo_postal_entrega', 10)->nullable()->after('ciudad_entrega');
        });

        // Los pedidos existentes toman la ciudad de su cliente
        DB::table('pedidos')->whereNull('ciudad_entrega')
            ->update(['ciudad_entrega' => DB::raw('(select ciudad from clientes where clientes.id = pedidos.cliente_id)')]);
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['ciudad_entrega', 'codigo_postal_entrega']);
        });
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('codigo_postal');
        });
    }
};
