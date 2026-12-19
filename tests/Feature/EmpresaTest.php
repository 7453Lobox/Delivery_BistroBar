<?php

use App\Enums\EstadoEmpresa;
use App\Models\Empresa;
use App\Support\Paises;
use App\Support\Subdominio;
use Illuminate\Database\QueryException;

/*
| F2-01: tabla de empresas.
*/

it('la migración deja creada la empresa inicial', function () {
    $empresa = Empresa::query()->orderBy('id')->first();

    expect($empresa)->not->toBeNull()
        ->and($empresa->estado)->toBe(EstadoEmpresa::Activa)
        ->and($empresa->pais)->toBe('CO')
        ->and($empresa->moneda)->toBe('COP')
        ->and($empresa->zona_horaria)->toBe('America/Bogota')
        ->and(Subdominio::esValido($empresa->subdominio))->toBeTrue()
        ->and(strlen($empresa->ulid))->toBe(26);
});

it('crea una empresa con ULID, valores por defecto y datos normalizados', function () {
    $empresa = Empresa::create(['nombre' => 'Bistro Bar', 'subdominio' => ' BistroBar ', 'pais' => 'mx', 'moneda' => 'mxn']);

    expect($empresa->fresh())
        ->subdominio->toBe('bistrobar')
        ->pais->toBe('MX')
        ->moneda->toBe('MXN')
        ->estado->toBe(EstadoEmpresa::Activa)
        ->plan_id->toBeNull() // sin plan: solo módulos básicos (F2-08)
        ->and($empresa->getRouteKey())->toBe($empresa->ulid);
});

it('no permite dos empresas con el mismo subdominio', function () {
    Empresa::factory()->create(['subdominio' => 'repetida']);
    Empresa::factory()->create(['subdominio' => 'repetida']);
})->throws(QueryException::class);

it('solo las empresas activas o en prueba pueden operar', function () {
    $activa = Empresa::factory()->create();
    $prueba = Empresa::factory()->create(['estado' => EstadoEmpresa::Prueba]);
    $suspendida = Empresa::factory()->suspendida()->create();
    $cancelada = Empresa::factory()->create(['estado' => EstadoEmpresa::Cancelada]);

    expect($activa->puedeOperar())->toBeTrue()
        ->and($prueba->puedeOperar())->toBeTrue()
        ->and($suspendida->puedeOperar())->toBeFalse()
        ->and($cancelada->puedeOperar())->toBeFalse();

    $operativas = Empresa::operativas()->pluck('id');
    expect($operativas)->toContain($activa->id, $prueba->id)
        ->not->toContain($suspendida->id)
        ->not->toContain($cancelada->id);
});

it('valida subdominios', function (string $valor, bool $valido) {
    expect(Subdominio::esValido($valor))->toBe($valido);
})->with([
    ['mi-delivery', true],
    ['bistro2', true],
    ['ab', false],                 // muy corto
    ['-inicio', false],
    ['fin-', false],
    ['doble--guion', false],
    ['Mayusculas', false],
    ['con_guion_bajo', false],
    ['con.punto', false],
    ['www', false],               // reservado
    ['admin', false],
    ['api', false],
    [str_repeat('a', 64), false], // más de 63
]);

it('propone un subdominio válido desde el nombre', function () {
    expect(Subdominio::desdeNombre('Bistro Bar Ñapa'))->toBe('bistro-bar-napa')
        ->and(Subdominio::esValido(Subdominio::desdeNombre('Admin')))->toBeTrue()
        ->and(Subdominio::esValido(Subdominio::desdeNombre('X')))->toBeTrue();
});

it('cada país propone moneda, zona horaria e idioma', function () {
    expect(Paises::datos('co'))->toMatchArray(['moneda' => 'COP', 'zona_horaria' => 'America/Bogota'])
        ->and(Paises::datos('MX')['moneda'])->toBe('MXN')
        ->and(Paises::datos('ES')['moneda'])->toBe('EUR')
        ->and(Paises::datos('ZZ')['moneda'])->toBe('COP');

    foreach (Paises::LISTA as $datos) {
        expect(in_array($datos['zona_horaria'], timezone_identifiers_list(), true))->toBeTrue();
    }
});

it('los cambios de una empresa quedan en la bitácora', function () {
    $empresa = Empresa::factory()->create();
    $empresa->update(['estado' => EstadoEmpresa::Suspendida]);

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'empresas',
        'subject_type' => Empresa::class,
        'subject_id' => $empresa->id,
        'event' => 'updated',
    ]);
});
