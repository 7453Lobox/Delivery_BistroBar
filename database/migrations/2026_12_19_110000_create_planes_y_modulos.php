<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * F2-08: planes y módulos.
 *
 * - planes: los planes que se venden (básico, profesional, empresarial).
 * - plan_modulo: qué módulos opcionales trae cada plan (la clave del módulo
 *   es la de App\Support\Modulos; el catálogo vive en el código).
 * - empresa_modulo: ajustes de una empresa sobre su plan (activar un módulo
 *   extra o bloquear uno del plan), con el motivo y quién lo hizo.
 * - empresas.plan (texto, de F2-01) pasa a ser empresas.plan_id.
 *
 * Las empresas que ya existen quedan en el plan Empresarial: hasta hoy tenían
 * todos los módulos y nada debe dejar de funcionar al actualizar.
 */
return new class extends Migration
{
    /** Planes iniciales (copia fija: la migración no depende del código que cambie después). */
    private const PLANES = [
        'basico' => ['Básico', 'Lo esencial para recibir y entregar pedidos.', 1,
            ['repartidores', 'pagos', 'zonas']],
        'profesional' => ['Profesional', 'Agrega inventario, cupones, reportes y notificaciones.', 2,
            ['repartidores', 'pagos', 'zonas', 'inventario', 'cupones', 'reportes', 'notificaciones']],
        'empresarial' => ['Empresarial', 'Todos los módulos, incluida la API para integraciones.', 3,
            ['repartidores', 'pagos', 'zonas', 'inventario', 'cupones', 'reportes', 'notificaciones', 'integraciones']],
    ];

    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('clave', 30)->unique();
            $table->string('nombre', 60);
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activo')->default(true); // inactivo: no se ofrece a empresas nuevas
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('plan_modulo', function (Blueprint $table) {
            $table->foreignId('plan_id')->constrained('planes')->cascadeOnDelete();
            $table->string('modulo', 40);
            $table->primary(['plan_id', 'modulo']);
        });

        Schema::create('empresa_modulo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('modulo', 40);
            $table->boolean('activo');               // true = activado aparte del plan; false = bloqueado
            $table->string('motivo', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['empresa_id', 'modulo']);
        });

        $ahora = now();
        foreach (self::PLANES as $clave => [$nombre, $descripcion, $orden, $modulos]) {
            $id = DB::table('planes')->insertGetId([
                'ulid' => strtolower((string) Str::ulid()), 'clave' => $clave, 'nombre' => $nombre,
                'descripcion' => $descripcion, 'activo' => true, 'orden' => $orden,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            DB::table('plan_modulo')->insert(array_map(fn ($m) => ['plan_id' => $id, 'modulo' => $m], $modulos));
        }

        Schema::table('empresas', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('estado')->constrained('planes')->restrictOnDelete();
        });
        DB::table('empresas')->update(['plan_id' => DB::table('planes')->where('clave', 'empresarial')->value('id')]);

        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('plan');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('plan', 30)->default('basico')->after('estado');
        });
        foreach (DB::table('planes')->get(['id', 'clave']) as $plan) {
            DB::table('empresas')->where('plan_id', $plan->id)->update(['plan' => $plan->clave]);
        }
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
            $table->dropColumn('plan_id');
        });
        Schema::dropIfExists('empresa_modulo');
        Schema::dropIfExists('plan_modulo');
        Schema::dropIfExists('planes');
    }
};
