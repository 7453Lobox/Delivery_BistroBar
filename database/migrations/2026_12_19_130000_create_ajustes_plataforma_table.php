<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes de la plataforma (no de una empresa): nombre y logo que se ven en
 * la dirección principal y en el panel del super-admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_plataforma', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->text('valor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes_plataforma');
    }
};
