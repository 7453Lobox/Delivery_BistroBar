<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-09: facturación electrónica conectable a un proveedor autorizado (DIAN en Colombia).
 *  - empresas: datos fiscales (NIT, dígito de verificación, razón social, régimen).
 *  - resoluciones_facturacion: rango de numeración autorizado (prefijo, desde, hasta, vigencia).
 *  - clientes: documento para la factura (sin documento = consumidor final).
 *  - facturas: una por pedido, con los datos del momento y la respuesta del proveedor.
 * El módulo "facturacion" entra en el plan Empresarial.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('nit', 20)->nullable();
            $table->string('nit_dv', 1)->nullable();
            $table->string('razon_social', 150)->nullable();
            $table->string('regimen_fiscal', 30)->nullable();
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->string('tipo_documento', 10)->nullable();
            $table->string('numero_documento', 20)->nullable();
        });

        Schema::create('resoluciones_facturacion', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('prefijo', 10)->default('');
            $table->string('numero_resolucion', 30);
            $table->unsignedBigInteger('desde');
            $table->unsignedBigInteger('hasta');
            $table->date('vigente_desde');
            $table->date('vigente_hasta');
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->index(['empresa_id', 'activa']);
        });

        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('pedido_id')->unique()->constrained('pedidos');
            $table->foreignId('resolucion_id')->nullable()->constrained('resoluciones_facturacion')->nullOnDelete();
            $table->string('prefijo', 10)->default('');
            $table->unsignedBigInteger('numero');
            $table->string('numero_completo', 40);
            $table->timestamp('emitida_at')->nullable();
            $table->string('cliente_nombre', 200);
            $table->string('cliente_tipo_documento', 10)->nullable();
            $table->string('cliente_documento', 20)->nullable();
            $table->string('cliente_email', 150)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('costo_envio', 12, 2)->default(0);
            $table->decimal('impuesto', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('moneda', 3);
            $table->string('estado', 20)->default('pendiente')->index();
            $table->string('proveedor', 30);
            $table->string('cufe', 120)->nullable();
            $table->json('respuesta')->nullable();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['empresa_id', 'prefijo', 'numero']);
        });

        $empresarial = DB::table('planes')->where('clave', 'empresarial')->value('id');
        if ($empresarial) {
            DB::table('plan_modulo')->insertOrIgnore(['plan_id' => $empresarial, 'modulo' => 'facturacion']);
        }
    }

    public function down(): void
    {
        DB::table('plan_modulo')->where('modulo', 'facturacion')->delete();
        Schema::dropIfExists('facturas');
        Schema::dropIfExists('resoluciones_facturacion');
        Schema::table('clientes', fn (Blueprint $t) => $t->dropColumn(['tipo_documento', 'numero_documento']));
        Schema::table('empresas', fn (Blueprint $t) => $t->dropColumn(['nit', 'nit_dv', 'razon_social', 'regimen_fiscal']));
    }
};
