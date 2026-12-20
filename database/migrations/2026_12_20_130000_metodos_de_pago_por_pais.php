<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F3-08: métodos de pago por país. Las columnas eran enum con los métodos de Perú
 * (yape, plin); pasan a texto para aceptar Bre-B, Nequi, SPEI, Bizum... (la lista
 * válida está en App\Support\MetodosPago). Cada empresa elige los que acepta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('tipo_pago', 20)->default('efectivo')->change();
        });
        Schema::table('pagos', function (Blueprint $table) {
            $table->string('metodo', 20)->default('efectivo')->change();
        });
        Schema::table('empresas', function (Blueprint $table) {
            $table->json('metodos_pago')->nullable(); // NULL = todos los de su país
        });
    }

    public function down(): void
    {
        Schema::table('empresas', fn (Blueprint $t) => $t->dropColumn('metodos_pago'));
    }
};
