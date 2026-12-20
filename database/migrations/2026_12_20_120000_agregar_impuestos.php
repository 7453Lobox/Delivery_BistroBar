<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F3-07: impuestos configurables por empresa.
 *  - empresas: si cobra impuesto, su nombre (IVA, INC, IGV), la tasa y si los
 *    precios ya lo incluyen. Apagado por defecto: los totales no cambian.
 *  - productos: tasa propia opcional (NULL = la de la empresa, 0 = exento).
 *  - pedidos e ítems: lo que se aplicó, guardado (si la empresa cambia la tasa,
 *    los pedidos viejos no cambian).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->boolean('impuesto_activo')->default(false);
            $table->string('impuesto_nombre', 20)->nullable();
            $table->decimal('impuesto_tasa', 5, 2)->default(0);
            $table->boolean('precios_con_impuesto')->default(true);
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('impuesto_tasa', 5, 2)->nullable()->after('precio_delivery');
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->decimal('impuesto', 10, 2)->default(0)->after('descuento');
            $table->string('impuesto_nombre', 20)->nullable()->after('impuesto');
            $table->decimal('impuesto_tasa', 5, 2)->nullable()->after('impuesto_nombre');
            $table->boolean('precios_con_impuesto')->nullable()->after('impuesto_tasa');
        });
        Schema::table('pedido_items', function (Blueprint $table) {
            $table->decimal('impuesto_tasa', 5, 2)->nullable()->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('pedido_items', fn (Blueprint $t) => $t->dropColumn('impuesto_tasa'));
        Schema::table('pedidos', fn (Blueprint $t) => $t->dropColumn(['impuesto', 'impuesto_nombre', 'impuesto_tasa', 'precios_con_impuesto']));
        Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('impuesto_tasa'));
        Schema::table('empresas', fn (Blueprint $t) => $t->dropColumn(['impuesto_activo', 'impuesto_nombre', 'impuesto_tasa', 'precios_con_impuesto']));
    }
};
