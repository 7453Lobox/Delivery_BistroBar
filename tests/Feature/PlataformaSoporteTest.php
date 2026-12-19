<?php

use App\Enums\EstadoEmpresa;
use App\Models\Actividad;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Scopes\EmpresaScope;
use App\Support\EmpresaActual;

/*
| F2-13: el super-admin entra a una empresa como soporte, con registro en la
| bitácora. Sin elegir empresa no ve datos de ningún negocio.
*/

beforeEach(function () {
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create(['nombre' => 'Empresa Bravo']);
    EmpresaActual::con($this->a, fn () => Cliente::forceCreate(['nombre' => 'Cliente Alfa', 'telefono' => '3001110000', 'direccion' => 'Calle A']));
    EmpresaActual::con($this->b, fn () => Cliente::forceCreate(['nombre' => 'Cliente Bravo', 'telefono' => '3002220000', 'direccion' => 'Calle B']));

    $this->super = usuarioConRol('super-admin');

    // Como en producción: sin empresa "por defecto" (eso solo existe en pruebas y seeders)
    EmpresaActual::porDefecto(null);
});

function registrosSoporte(string $evento)
{
    return Actividad::withoutGlobalScope(EmpresaScope::class)->where('event', $evento)->orderBy('id')->get();
}

it('sin empresa elegida, las pantallas del negocio llevan al panel de la plataforma', function () {
    $this->actingAs($this->super)->get(route('inicio'))->assertRedirect(route('plataforma.empresas.index'));
    $this->actingAs($this->super)->get(route('dashboard'))->assertRedirect(route('plataforma.empresas.index'));
    $this->actingAs($this->super)->get(route('clientes.index'))->assertRedirect(route('plataforma.empresas.index'));
    $this->actingAs($this->super)->post(route('backups.reset'), ['nivel' => 'transaccional', 'confirmacion' => 'RESET'])
        ->assertRedirect(route('plataforma.empresas.index'));

    // El panel, el perfil y los backups sí abren
    $this->actingAs($this->super)->get(route('plataforma.empresas.index'))->assertOk();
    $this->actingAs($this->super)->get(route('profile.edit'))->assertOk();
});

it('entra a una empresa, ve solo sus datos y queda registrado con motivo', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.entrar', $this->b), ['motivo' => 'Ticket 123'])
        ->assertRedirect(route('dashboard'));

    $this->actingAs($this->super)->get(route('clientes.index'))
        ->assertOk()->assertSee('Cliente Bravo')->assertDontSee('Cliente Alfa')
        ->assertSee('Estás dentro de')->assertSee('Empresa Bravo');

    $entrada = registrosSoporte('soporte_entrada')->last();
    expect($entrada->empresa_id)->toBe($this->b->id)
        ->and($entrada->causer_id)->toBe($this->super->id)
        ->and($entrada->properties['motivo'])->toBe('Ticket 123');
});

it('lo que hace dentro queda en la bitácora de esa empresa a su nombre', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.entrar', $this->b));

    $this->actingAs($this->super)->post(route('clientes.store'), [
        'nombre' => 'Nuevo de soporte', 'telefono' => '3003334444', 'direccion' => 'Calle 9', 'tipo' => 'regular',
    ])->assertSessionHasNoErrors();

    $cliente = Cliente::withoutGlobalScope(EmpresaScope::class)->where('nombre', 'Nuevo de soporte')->firstOrFail();
    $registro = Actividad::withoutGlobalScope(EmpresaScope::class)
        ->where('subject_type', Cliente::class)->where('subject_id', $cliente->id)->firstOrFail();

    expect($cliente->empresa_id)->toBe($this->b->id)
        ->and($registro->empresa_id)->toBe($this->b->id)
        ->and($registro->causer_id)->toBe($this->super->id);
});

it('salir lo registra y vuelve al panel; cambiar de empresa cierra la anterior', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.entrar', $this->b));
    $this->actingAs($this->super)->post(route('plataforma.empresas.entrar', $this->a));

    expect(registrosSoporte('soporte_salida')->pluck('empresa_id')->all())->toBe([$this->b->id]);
    $this->actingAs($this->super)->get(route('clientes.index'))->assertSee('Cliente Alfa')->assertDontSee('Cliente Bravo');

    $this->actingAs($this->super)->post(route('plataforma.salir'))->assertRedirect(route('plataforma.empresas.index'));

    expect(registrosSoporte('soporte_salida')->pluck('empresa_id')->all())->toBe([$this->b->id, $this->a->id]);
    $this->actingAs($this->super)->get(route('dashboard'))->assertRedirect(route('plataforma.empresas.index'));
});

it('puede entrar a una empresa suspendida (soporte)', function () {
    $this->b->cambiarEstado(EstadoEmpresa::Suspendida, 'Falta de pago');

    $this->actingAs($this->super)->post(route('plataforma.empresas.entrar', $this->b));
    $this->actingAs($this->super)->get(route('clientes.index'))->assertOk()->assertSee('Cliente Bravo')->assertSee('Suspendida');
});

it('nadie más que el super-admin puede entrar a otra empresa', function () {
    $adminA = usuarioConRol('admin', empresa: $this->a);

    $this->actingAs($adminA)->post(route('plataforma.empresas.entrar', $this->b))->assertForbidden();
    $this->actingAs($adminA)->withSession([EmpresaActual::SESION => $this->b->id])
        ->get(route('clientes.index'))->assertOk()->assertSee('Cliente Alfa')->assertDontSee('Cliente Bravo');
});
