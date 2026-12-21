<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuarios eliminados: un usuario con historial (pedidos, pagos, bitácora...)
 * se elimina "suave": sale de la lista y no puede entrar, pero sus datos quedan
 * para que el historial siga mostrando quién fue. Sin historial se borra del todo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
