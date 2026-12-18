<?php

use App\Models\Repartidor;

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
