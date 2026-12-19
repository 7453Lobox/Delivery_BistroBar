<?php

use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Plan;
use App\Models\Scopes\EmpresaScope;
use Laravel\Pennant\Feature;

/*
| F2-12: el super-admin activa o bloquea módulos por empresa (con bitácora)
| y ajusta los planes (topes y módulos).
*/

beforeEach(function () {
    sembrarRoles();
    $this->super = usuarioConRol('super-admin');
    $this->empresa = Empresa::factory()->conPlan('basico')->create();
    $this->adminEmpresa = usuarioConRol('admin', empresa: $this->empresa);
});

it('activa aparte un módulo y la empresa lo ve al instante', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.modulos', $this->empresa), [
        'modulo' => 'inventario', 'accion' => 'activar', 'motivo' => 'Prueba de 30 días',
    ])->assertSessionHasNoErrors();

    expect(Feature::for($this->empresa->fresh())->active('inventario'))->toBeTrue();
    $this->actingAs($this->adminEmpresa)->get(route('inventario.index'))->assertOk();

    $registro = Actividad::withoutGlobalScope(EmpresaScope::class)->where('event', 'modulo_activado')->latest('id')->first();
    expect($registro->empresa_id)->toBe($this->empresa->id)
        ->and($registro->properties['motivo'])->toBe('Prueba de 30 días');
});

it('bloquear exige motivo y quita el módulo aunque el plan lo traiga', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.modulos', $this->empresa), ['modulo' => 'pagos', 'accion' => 'bloquear'])
        ->assertSessionHasErrors('motivo');

    $this->actingAs($this->super)->post(route('plataforma.empresas.modulos', $this->empresa), [
        'modulo' => 'pagos', 'accion' => 'bloquear', 'motivo' => 'Falta de pago',
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->adminEmpresa)->get(route('pagos.index'))->assertForbidden();

    $this->actingAs($this->super)->post(route('plataforma.empresas.modulos', $this->empresa), ['modulo' => 'pagos', 'accion' => 'restablecer'])
        ->assertSessionHasNoErrors();
    expect(EmpresaModulo::where('empresa_id', $this->empresa->id)->count())->toBe(0);
    $this->actingAs($this->adminEmpresa)->get(route('pagos.index'))->assertOk();
});

it('los módulos básicos no se tocan', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.modulos', $this->empresa), [
        'modulo' => 'pedidos', 'accion' => 'bloquear', 'motivo' => 'x',
    ])->assertSessionHasErrors('modulo');
});

it('la ficha muestra los módulos con su origen', function () {
    $this->empresa->bloquearModulo('zonas', 'No reparte por zonas');

    $this->actingAs($this->super)->get(route('plataforma.empresas.show', $this->empresa))
        ->assertOk()->assertSee('Módulos')->assertSee('bloqueado')->assertSee('No reparte por zonas')->assertSee('del plan');
});

it('solo el super-admin ajusta módulos y planes', function () {
    $plan = Plan::where('clave', 'basico')->first();

    $this->actingAs($this->adminEmpresa)->post(route('plataforma.empresas.modulos', $this->empresa), [
        'modulo' => 'inventario', 'accion' => 'activar',
    ])->assertForbidden();
    $this->actingAs($this->adminEmpresa)->get(route('plataforma.planes.index'))->assertForbidden();
    $this->actingAs($this->adminEmpresa)->put(route('plataforma.planes.update', $plan), ['nombre' => 'Hack'])->assertForbidden();

    expect($this->empresa->fresh()->tieneModulo('inventario'))->toBeFalse()
        ->and($plan->fresh()->nombre)->toBe('Básico');
});

it('edita los topes y los módulos de un plan', function () {
    $plan = Plan::where('clave', 'basico')->first();

    $this->actingAs($this->super)->get(route('plataforma.planes.index'))->assertOk()->assertSee('Básico')->assertSee('Profesional');

    $this->actingAs($this->super)->put(route('plataforma.planes.update', $plan), [
        'nombre' => 'Básico', 'descripcion' => 'Para empezar', 'activo' => 1,
        'max_usuarios' => 5, 'max_repartidores' => '', 'max_pedidos_mes' => 800, 'max_sucursales' => 1,
        'modulos' => ['pagos', 'zonas', 'repartidores', 'cupones'],
    ])->assertSessionHasNoErrors();

    $plan->refresh();
    expect([$plan->max_usuarios, $plan->max_repartidores, $plan->max_pedidos_mes])->toBe([5, null, 800])
        ->and($plan->modulos())->toBe(['repartidores', 'pagos', 'zonas', 'cupones'])
        ->and($this->empresa->fresh()->tieneModulo('cupones'))->toBeTrue();

    $this->actingAs($this->super)->put(route('plataforma.planes.update', $plan), [
        'nombre' => 'Básico', 'max_usuarios' => 0, 'modulos' => ['pedidos'],
    ])->assertSessionHasErrors(['max_usuarios', 'modulos.0']);
});
