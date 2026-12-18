<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-05: secuencias por empresa (numeración de pedidos y, más adelante,
 * otros documentos). Una fila por empresa y clave con el último número dado;
 * se toma con bloqueo de fila para que dos pedidos simultáneos no repitan.
 *
 * La secuencia de pedidos de cada empresa arranca después del número más
 * alto que ya tenga (la última parte del número: PED-20261218-0015 → 15).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secuencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('clave', 40);
            $table->unsignedBigInteger('ultimo')->default(0);
            $table->timestamps();
            $table->unique(['empresa_id', 'clave']);
        });

        $maximos = [];
        foreach (DB::table('pedidos')->select('empresa_id', 'numero')->orderBy('id')->cursor() as $pedido) {
            $partes = explode('-', (string) $pedido->numero);
            $n = (int) preg_replace('/\D/', '', (string) end($partes));
            $maximos[$pedido->empresa_id] = max($maximos[$pedido->empresa_id] ?? 0, $n);
        }

        // Todas las empresas quedan con su fila (aunque no tengan pedidos todavía).
        foreach (DB::table('empresas')->pluck('id') as $empresa) {
            DB::table('secuencias')->insert([
                'empresa_id' => $empresa, 'clave' => 'pedidos', 'ultimo' => $maximos[$empresa] ?? 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias');
    }
};
