<?php

use App\Models\Empresa;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| F2-02: empresa_id en las tablas del negocio, los usuarios y la bitácora.
*/

it('todas las tablas del negocio tienen empresa_id', function (string $tabla) {
    expect(Schema::hasColumn($tabla, 'empresa_id'))->toBeTrue();
})->with([
    'clientes', 'categorias', 'productos', 'repartidores', 'pedidos', 'entregas', 'pagos',
    'zonas', 'cupones', 'configuraciones', 'movimientos_stock', 'users', 'activity_log',
]);

function categoriaDe(Empresa $empresa, string $slug): int
{
    return DB::table('categorias')->insertGetId([
        'empresa_id' => $empresa->id, 'ulid' => (string) str()->ulid(), 'nombre' => 'Bebidas',
        'slug' => $slug, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

function cuponDe(Empresa $empresa, string $codigo): int
{
    return DB::table('cupones')->insertGetId([
        'empresa_id' => $empresa->id, 'ulid' => (string) str()->ulid(), 'codigo' => $codigo,
        'descripcion' => 'Bienvenida', 'tipo' => 'porcentaje', 'valor' => 10,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('dos empresas pueden usar el mismo código', function () {
    [$a, $b] = Empresa::factory()->count(2)->create();

    categoriaDe($a, 'bebidas');
    categoriaDe($b, 'bebidas');
    cuponDe($a, 'BIENVENIDA');
    cuponDe($b, 'BIENVENIDA');

    expect(DB::table('categorias')->where('slug', 'bebidas')->count())->toBe(2)
        ->and(DB::table('cupones')->where('codigo', 'BIENVENIDA')->count())->toBe(2);
});

it('una misma empresa no puede repetir un código', function () {
    $a = Empresa::factory()->create();

    cuponDe($a, 'BIENVENIDA');
    cuponDe($a, 'BIENVENIDA');
})->throws(UniqueConstraintViolationException::class);

it('no se puede borrar una empresa que tiene datos', function () {
    $a = Empresa::factory()->create();
    categoriaDe($a, 'bebidas');

    $a->delete();
})->throws(QueryException::class);
