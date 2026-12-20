<?php

use App\Models\Empresa;
use App\Support\EmpresaActual;

/*
| Al elegir el país, la empresa toma su moneda, zona horaria, idioma, métodos de
| pago e impuesto sugerido.
*/

beforeEach(function () {
    sembrarRoles();
    $this->admin = usuarioConRol('admin');
});

afterEach(fn () => EmpresaActual::fijar(null));

it('el admin cambia el país y se ajustan métodos de pago e impuesto sugerido', function () {
    $empresa = Empresa::query()->firstOrFail();
    $empresa->update(['metodos_pago' => ['efectivo', 'nequi']]);

    $this->actingAs($this->admin)->put(route('configuracion.region'), [
        'pais' => 'MX', 'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City', 'idioma' => 'es-MX',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    $empresa->refresh();
    expect($empresa->pais)->toBe('MX')
        ->and($empresa->moneda)->toBe('MXN')
        ->and($empresa->metodos_pago)->toBeNull()
        ->and($empresa->impuesto_nombre)->toBe('IVA')
        ->and((float) $empresa->impuesto_tasa)->toBe(16.0);
});

it('si la empresa ya cobra impuesto, cambiar el país no lo toca', function () {
    $empresa = Empresa::query()->firstOrFail();
    $empresa->update(['impuesto_activo' => true, 'impuesto_nombre' => 'INC', 'impuesto_tasa' => 8]);
    $empresa->update(['pais' => 'ES']);

    expect($empresa->fresh())->impuesto_nombre->toBe('INC');
});

it('el selector de país lleva los datos de cada país para el formulario', function () {
    $this->actingAs($this->admin)->get(route('configuracion.index'))->assertOk()
        ->assertSee('data-pais-region=', false)->assertSee('America\/Mexico_City', false);
});

it('un operador no cambia el país', function () {
    $this->actingAs(usuarioConRol('operador'))->put(route('configuracion.region'), [
        'pais' => 'MX', 'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City', 'idioma' => 'es-MX',
    ])->assertForbidden();
});
