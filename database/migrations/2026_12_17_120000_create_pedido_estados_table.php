<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historial de cambios de estado del pedido (F4-01).
 * Una fila por cambio: de qué estado a cuál, quién, desde dónde y por qué.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedido_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('estado_anterior', 20)->nullable(); // null = creación del pedido
            $table->string('estado_nuevo', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origen', 20)->default('web'); // web, repartidor, api, sistema
            $table->text('motivo')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pedido_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_estados');
    }
};
