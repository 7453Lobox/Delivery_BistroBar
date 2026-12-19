<?php

use App\Models\Actividad;
use App\Models\Empresa;
use App\Models\EmpresaModulo;
use App\Models\Plan;
use App\Support\EmpresaActual;
use App\Support\Modulos;
use Laravel\Pennant\Feature;

/*
| F2-08: catálogo de módulos, planes y ajustes por empresa, consultados con Pennant.
*/

beforeEach(function () {
    sembrarRoles();
});

it('crea los tres planes y la empresa inicial queda en Empresarial con todos los módulos', function () {
    expect(Plan::orderBy('orden')->pluck('clave')->all())->toBe(['basico', 'profesional', 'empresarial']);

    $inicial = Empresa::query()->orderBy('id')->firstOrFail();
    expect($inicial->plan->clave)->toBe('empresarial')
        ->and($inicial->modulosActivos())->toBe(Modulos::claves());
});

it('cada plan trae los básicos más sus módulos opcionales', function () {
    $basico = Empresa::factory()->conPlan('basico')->create();
    $profesional = Empresa::factory()->conPlan('profesional')->create();

    expect($basico->modulosActivos())->toBe([...Modulos::basicos(), 'repartidores', 'pagos', 'zonas'])
        ->and($basico->tieneModulo('inventario'))->toBeFalse()
        ->and($profesional->tieneModulo('inventario'))->toBeTrue()
        ->and($profesional->tieneModulo('integraciones'))->toBeFalse();
});

it('sin plan solo quedan los módulos básicos', function () {
    expect(Empresa::factory()->sinPlan()->create()->modulosActivos())->toBe(Modulos::basicos());
});

it('Pennant responde por la empresa actual y por cualquier otra', function () {
    $basico = Empresa::factory()->conPlan('basico')->create();
    $usuario = usuarioConRol('admin', empresa: $basico);

    $this->actingAs($usuario);
    expect(Feature::active('pedidos'))->toBeTrue()
        ->and(Feature::active('inventario'))->toBeFalse()
        ->and(Feature::for(Empresa::query()->orderBy('id')->first())->active('inventario'))->toBeTrue();
});

it('sin empresa (invitado) Pennant solo da los básicos', function () {
    EmpresaActual::porDefecto(null);

    expect(Feature::active('pedidos'))->toBeTrue()
        ->and(Feature::active('pagos'))->toBeFalse();
});

it('activar y bloquear módulos por empresa, con bitácora', function () {
    $empresa = Empresa::factory()->conPlan('basico')->create();

    $empresa->activarModulo('inventario', 'prueba de 30 días');
    $empresa->bloquearModulo('pagos', 'falta de pago');

    expect(Feature::for($empresa)->active('inventario'))->toBeTrue()
        ->and(Feature::for($empresa)->active('pagos'))->toBeFalse()
        ->and(EmpresaModulo::where('empresa_id', $empresa->id)->count())->toBe(2);

    $empresa->restablecerModulo('pagos');
    $empresa->restablecerModulo('inventario');
    expect(Feature::for($empresa)->active('pagos'))->toBeTrue()
        ->and(Feature::for($empresa)->active('inventario'))->toBeFalse();

    $eventos = Actividad::withoutGlobalScopes()->where('subject_type', $empresa->getMorphClass())
        ->where('subject_id', $empresa->id)->orderBy('id')->pluck('event')->all();
    expect($eventos)->toContain('modulo_activado', 'modulo_bloqueado', 'modulo_restablecido');
});

it('los módulos básicos no se bloquean y uno inventado no existe', function () {
    $empresa = Empresa::factory()->create();

    expect(fn () => $empresa->bloquearModulo('pedidos'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $empresa->activarModulo('teletransporte'))->toThrow(InvalidArgumentException::class)
        ->and($empresa->tieneModulo('pedidos'))->toBeTrue();
});

it('cambiar el plan de la empresa o los módulos de un plan se nota de inmediato', function () {
    $empresa = Empresa::factory()->conPlan('basico')->create();
    expect(Feature::for($empresa)->active('reportes'))->toBeFalse();

    $empresa->cambiarPlan(Plan::where('clave', 'profesional')->firstOrFail());
    expect(Feature::for($empresa)->active('reportes'))->toBeTrue();

    $profesional = Plan::where('clave', 'profesional')->firstOrFail();
    $profesional->sincronizarModulos(['repartidores', 'pagos']);
    expect(Feature::for($empresa->fresh())->active('reportes'))->toBeFalse()
        ->and(Feature::for($empresa->fresh())->active('pagos'))->toBeTrue();

    expect(fn () => $profesional->sincronizarModulos(['pedidos']))->toThrow(InvalidArgumentException::class);
});

it('el ajuste de una empresa no toca a las demás del mismo plan', function () {
    [$a, $b] = Empresa::factory()->conPlan('basico')->count(2)->create();

    $a->bloquearModulo('zonas');

    expect(Feature::for($a)->active('zonas'))->toBeFalse()
        ->and(Feature::for($b)->active('zonas'))->toBeTrue();
});

it('configuración muestra el plan y los módulos de la empresa', function () {
    $empresa = Empresa::factory()->conPlan('basico')->create();
    $empresa->activarModulo('cupones');

    $this->actingAs(usuarioConRol('admin', empresa: $empresa))->get(route('configuracion.index'))
        ->assertOk()->assertSee('Plan y módulos')->assertSee('Básico')->assertSee('Cupones');
});

it('el comando crm:modulos lista y ajusta', function () {
    $empresa = Empresa::factory()->conPlan('basico')->create();

    $this->artisan('crm:modulos')->assertSuccessful();
    $this->artisan('crm:modulos', ['empresa' => $empresa->subdominio, '--activar' => 'reportes', '--motivo' => 'demo'])->assertSuccessful();
    $this->artisan('crm:modulos', ['empresa' => $empresa->subdominio, '--bloquear' => 'pedidos'])->assertFailed();
    $this->artisan('crm:modulos', ['empresa' => $empresa->subdominio, '--plan' => 'empresarial'])->assertSuccessful();

    $empresa->refresh();
    expect($empresa->plan->clave)->toBe('empresarial')
        ->and($empresa->ajustesModulos()->where('modulo', 'reportes')->value('motivo'))->toBe('demo');
});
