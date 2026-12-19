<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Licencia de conducción del repartidor: ruta del archivo (imagen o PDF) en
 * el disco privado de la empresa (F2-06). Obligatoria para moto y auto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repartidores', function (Blueprint $table) {
            $table->string('licencia')->nullable()->after('foto');
        });
    }

    public function down(): void
    {
        Schema::table('repartidores', function (Blueprint $table) {
            $table->dropColumn('licencia');
        });
    }
};
