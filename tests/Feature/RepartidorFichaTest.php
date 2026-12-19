<?php

use App\Models\Empresa;
use App\Models\Repartidor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Regresión: la ruta resource('repartidores') quedaba con el parámetro
| {repartidore} y el controlador recibía una ficha vacía: ver, editar y
| desactivar un repartidor no hacían nada. Ahora el parámetro es {repartidor}.
*/

beforeEach(function () {
    sembrarRoles();
    $this->admin = usuarioConRol('admin');
    $this->repartidor = Repartidor::forceCreate([
        'nombre' => 'Pedro', 'apellido' => 'Ruiz', 'dni' => '12345678', 'telefono' => '3001112233',
        'tipo_vehiculo' => 'moto', 'estado' => 'disponible', 'activo' => true,
    ]);
});

it('la ficha muestra al repartidor', function () {
    $this->actingAs($this->admin)->get(route('repartidores.show', $this->repartidor))->assertOk()->assertSee('Pedro Ruiz');
    $this->actingAs($this->admin)->get(route('repartidores.edit', $this->repartidor))->assertOk()->assertSee('12345678');
});

it('editar un repartidor guarda los cambios', function () {
    $this->actingAs($this->admin)->put(route('repartidores.update', $this->repartidor), [
        'nombre' => 'Pedro José', 'apellido' => 'Ruiz', 'dni' => '12345678', 'telefono' => '3001112233',
        'tipo_vehiculo' => 'bicicleta', 'estado' => 'descanso', 'activo' => 1,
    ])->assertSessionHasNoErrors();

    expect($this->repartidor->fresh())
        ->nombre->toBe('Pedro José')
        ->tipo_vehiculo->toBe('bicicleta')
        ->estado->toBe('descanso');
});

it('desactivar un repartidor lo marca inactivo', function () {
    $this->actingAs($this->admin)->delete(route('repartidores.destroy', $this->repartidor));

    expect($this->repartidor->fresh())->activo->toBeFalse()->estado->toBe('inactivo');
});

// ---------- Licencia de conducción ----------

function nuevoRepartidor(array $extra = []): array
{
    // $extra primero: en PHP, con +, gana la clave del arreglo de la izquierda
    return $extra + [
        'nombre' => 'Ana', 'apellido' => 'Gómez', 'dni' => (string) random_int(10000000, 99999999),
        'telefono' => '3004445566', 'tipo_vehiculo' => 'moto',
    ];
}

it('pide la licencia para moto y auto, no para bicicleta ni a pie', function (string $vehiculo, bool $exigida) {
    Storage::fake('local');

    $respuesta = $this->actingAs($this->admin)->post(route('repartidores.store'), nuevoRepartidor(['tipo_vehiculo' => $vehiculo]));

    $exigida ? $respuesta->assertSessionHasErrors('licencia') : $respuesta->assertSessionHasNoErrors();
})->with([['moto', true], ['auto', true], ['bicicleta', false], ['pie', false]]);

it('guarda la licencia privada y solo la abre quien puede ver repartidores de la empresa', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)->post(route('repartidores.store'), nuevoRepartidor([
        'licencia' => UploadedFile::fake()->create('licencia.pdf', 100, 'application/pdf'),
    ]))->assertSessionHasNoErrors();

    $nuevo = Repartidor::latest('id')->firstOrFail();
    $empresa = Empresa::query()->orderBy('id')->firstOrFail();

    expect($nuevo->licencia)->toStartWith("empresas/{$empresa->ulid}/licencias/")->toEndWith('.pdf')
        ->and($nuevo->licenciaEsPdf())->toBeTrue();
    Storage::disk('local')->assertExists($nuevo->licencia);

    $this->actingAs($this->admin)->get(route('repartidores.show', $nuevo))->assertSee('Ver licencia de conducción');
    $this->actingAs($this->admin)->get($nuevo->licencia_url)->assertOk()
        ->assertHeader('Content-Disposition', 'inline; filename='.basename($nuevo->licencia));

    // Un repartidor no tiene "ver repartidores"; otra empresa ni siquiera ve la ficha
    $this->actingAs(usuarioConRol('repartidor'))->get($nuevo->licencia_url)->assertForbidden();
    $otra = Empresa::factory()->create();
    $this->actingAs(usuarioConRol('admin', empresa: $otra))->get($nuevo->licencia_url)->assertNotFound();
});

it('al editar no vuelve a pedir la licencia si ya tiene una, y la reemplaza si se sube otra', function () {
    Storage::fake('local');
    $this->actingAs($this->admin)->post(route('repartidores.store'), nuevoRepartidor([
        'dni' => '55555555', 'licencia' => UploadedFile::fake()->image('vieja.jpg', 40, 40),
    ]));
    $nuevo = Repartidor::latest('id')->firstOrFail();
    $vieja = $nuevo->licencia;
    $datos = nuevoRepartidor(['dni' => '55555555', 'estado' => 'disponible', 'activo' => 1]);

    $this->actingAs($this->admin)->put(route('repartidores.update', $nuevo), $datos)->assertSessionHasNoErrors();
    expect($nuevo->fresh()->licencia)->toBe($vieja);

    $this->actingAs($this->admin)->put(route('repartidores.update', $nuevo), $datos + [
        'licencia' => UploadedFile::fake()->image('nueva.jpg', 40, 40),
    ])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($vieja);
    Storage::disk('local')->assertExists($nuevo->fresh()->licencia);
});

it('un repartidor en moto sin licencia la debe subir al editarlo', function () {
    $this->repartidor->update(['tipo_vehiculo' => 'moto']);

    $this->actingAs($this->admin)->put(route('repartidores.update', $this->repartidor), [
        'nombre' => 'Pedro', 'apellido' => 'Ruiz', 'dni' => '12345678', 'telefono' => '3001112233',
        'tipo_vehiculo' => 'moto', 'estado' => 'disponible', 'activo' => 1,
    ])->assertSessionHasErrors('licencia');

    $this->actingAs($this->admin)->get(route('repartidores.show', $this->repartidor))->assertSee('Falta la licencia de conducción');
});
