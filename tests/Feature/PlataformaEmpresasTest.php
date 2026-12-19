<?php

use App\Enums\EstadoEmpresa;
use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\Scopes\EmpresaScope;

/*
| F2-11: panel de empresas del super-admin (lista, ficha, estado, plan y datos).
*/

beforeEach(function () {
    sembrarRoles();
    $this->super = usuarioConRol('super-admin');
    $this->empresa = Empresa::factory()->conPlan('basico')->create(['nombre' => 'Pizzería Norte']);
    $this->adminEmpresa = usuarioConRol('admin', empresa: $this->empresa);
});

it('solo el super-admin entra al panel de empresas', function (string $rol) {
    $usuario = usuarioConRol($rol, empresa: $this->empresa);

    $this->actingAs($usuario)->get(route('plataforma.empresas.index'))->assertForbidden();
    $this->actingAs($usuario)->get(route('plataforma.empresas.show', $this->empresa))->assertForbidden();
    $this->actingAs($usuario)->post(route('plataforma.empresas.estado', $this->empresa), ['estado' => 'suspendida', 'motivo' => 'x'])->assertForbidden();

    expect($this->empresa->fresh()->estado)->toBe(EstadoEmpresa::Activa);
})->with(['admin', 'operador']);

it('lista las empresas con plan, estado y uso, y filtra', function () {
    Empresa::factory()->suspendida()->create(['nombre' => 'Sushi Sur']);

    $this->actingAs($this->super)->get(route('plataforma.empresas.index'))
        ->assertOk()->assertSee('Pizzería Norte')->assertSee('Sushi Sur')->assertSee('1 / 3'); // 1 usuario de 3 (Básico)

    $this->actingAs($this->super)->get(route('plataforma.empresas.index', ['estado' => 'suspendida']))
        ->assertOk()->assertSee('Sushi Sur')->assertDontSee('Pizzería Norte');

    $this->actingAs($this->super)->get(route('plataforma.empresas.index', ['plan' => 'basico', 'buscar' => 'pizz']))
        ->assertOk()->assertSee('Pizzería Norte')->assertDontSee('Sushi Sur');
});

it('la ficha muestra uso, administradores y plan', function () {
    $this->actingAs($this->super)->get(route('plataforma.empresas.show', $this->empresa))
        ->assertOk()->assertSee('Uso del plan')->assertSee($this->adminEmpresa->email)->assertSee('Básico');
});

it('suspender exige motivo, deja bitácora en la empresa y saca a sus usuarios', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.estado', $this->empresa), ['estado' => 'suspendida'])
        ->assertSessionHasErrors('motivo');

    $this->actingAs($this->super)->post(route('plataforma.empresas.estado', $this->empresa), ['estado' => 'suspendida', 'motivo' => 'Falta de pago'])
        ->assertSessionHasNoErrors();

    expect($this->empresa->fresh()->estado)->toBe(EstadoEmpresa::Suspendida);

    $registro = Actividad::withoutGlobalScope(EmpresaScope::class)->where('event', 'estado_cambiado')->latest('id')->first();
    expect($registro->empresa_id)->toBe($this->empresa->id)
        ->and($registro->causer_id)->toBe($this->super->id)
        ->and($registro->properties['motivo'])->toBe('Falta de pago');

    // El admin de la empresa queda fuera
    $this->actingAs($this->adminEmpresa)->get(route('dashboard'))->assertRedirect(route('login'));

    // Reactivar no pide motivo
    $this->actingAs($this->super)->post(route('plataforma.empresas.estado', $this->empresa), ['estado' => 'activa'])
        ->assertSessionHasNoErrors();
    expect($this->empresa->fresh()->estado)->toBe(EstadoEmpresa::Activa);
});

it('cambia el plan y los módulos siguen al plan', function () {
    $profesional = Plan::where('clave', 'profesional')->first();

    $this->actingAs($this->super)->post(route('plataforma.empresas.plan', $this->empresa), ['plan_id' => $profesional->id])
        ->assertSessionHasNoErrors();
    expect($this->empresa->fresh()->plan_id)->toBe($profesional->id)
        ->and($this->empresa->fresh()->tieneModulo('inventario'))->toBeTrue();

    $this->actingAs($this->super)->post(route('plataforma.empresas.plan', $this->empresa), ['plan_id' => ''])
        ->assertSessionHasNoErrors();
    expect($this->empresa->fresh()->plan_id)->toBeNull();

    $this->actingAs($this->super)->post(route('plataforma.empresas.plan', $this->empresa), ['plan_id' => 999])
        ->assertSessionHasErrors('plan_id');
});

it('corrige los datos de la empresa pero no el subdominio', function () {
    $subdominio = $this->empresa->subdominio;

    $this->actingAs($this->super)->put(route('plataforma.empresas.update', $this->empresa), [
        'nombre' => 'Pizzería Norte SAS', 'pais' => 'MX', 'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City',
        'idioma' => 'es-MX', 'subdominio' => 'otro',
    ])->assertSessionHasNoErrors();

    expect($this->empresa->fresh())
        ->nombre->toBe('Pizzería Norte SAS')
        ->pais->toBe('MX')
        ->zona_horaria->toBe('America/Mexico_City')
        ->subdominio->toBe($subdominio);

    $this->actingAs($this->super)->put(route('plataforma.empresas.update', $this->empresa), [
        'nombre' => 'X', 'pais' => 'XX', 'moneda' => 'USD', 'zona_horaria' => 'Marte/Base', 'idioma' => 'en',
    ])->assertSessionHasErrors(['pais', 'moneda', 'zona_horaria', 'idioma']);
});
