<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F3-10: protección de datos personales (Ley 1581 de 2012 en Colombia).
 *  - clientes: cuándo y cómo autorizó el tratamiento de sus datos, si acepta
 *    publicidad, y cuándo se anonimizaron (derecho de supresión).
 *  - empresas: su política de tratamiento de datos (NULL = el borrador de la plataforma).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->timestamp('autoriza_datos_at')->nullable();
            $table->string('autoriza_datos_medio', 20)->nullable();
            $table->boolean('acepta_publicidad')->default(false);
            $table->timestamp('anonimizado_at')->nullable();
        });
        Schema::table('empresas', function (Blueprint $table) {
            $table->text('politica_datos')->nullable();
            $table->timestamp('politica_datos_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $t) => $t->dropColumn(['autoriza_datos_at', 'autoriza_datos_medio', 'acepta_publicidad', 'anonimizado_at']));
        Schema::table('empresas', fn (Blueprint $t) => $t->dropColumn(['politica_datos', 'politica_datos_at']));
    }
};
