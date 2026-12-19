<?php

use App\Enums\EstadoEmpresa;
use App\Models\Categoria;
use App\Models\Configuracion;
use App\Models\Empresa;
use App\Models\Plan;
use App\Models\User;
use App\Support\EmpresaActual;
use App\Support\Secuencia;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

/*
| F2-14: alta de una empresa paso a paso desde el panel del super-admin.
*/

beforeEach(function () {
    sembrarRoles();
    $this->super = usuarioConRol('super-admin');
    $this->profesional = Plan::where('clave', 'profesional')->first();
});

function completarPasos($prueba, array $cambios = []): void
{
    $prueba->actingAs($prueba->super)->post(route('plataforma.empresas.alta.datos'), ($cambios[1] ?? []) + [
        'nombre' => 'Arepas Doña Ana', 'subdominio' => '', 'pais' => 'MX',
    ])->assertSessionHasNoErrors()->assertRedirect(route('plataforma.empresas.alta', 2));

    $prueba->actingAs($prueba->super)->post(route('plataforma.empresas.alta.plan'), ($cambios[2] ?? []) + [
        'moneda' => 'MXN', 'zona_horaria' => 'America/Mexico_City', 'idioma' => 'es-MX',
        'plan_id' => $prueba->profesional->id, 'estado' => 'prueba',
    ])->assertSessionHasNoErrors()->assertRedirect(route('plataforma.empresas.alta', 3));

    $prueba->actingAs($prueba->super)->post(route('plataforma.empresas.alta.admin'), ($cambios[3] ?? []) + [
        'name' => 'Ana Pérez', 'email' => 'Ana@Arepas.mx', 'telefono' => '5512345678',
    ])->assertSessionHasNoErrors()->assertRedirect(route('plataforma.empresas.alta', 4));
}

it('crea la empresa con su plan, configuración, categorías y administrador', function () {
    Notification::fake();
    completarPasos($this);

    $this->actingAs($this->super)->get(route('plataforma.empresas.alta', 4))
        ->assertOk()->assertSee('arepas-dona-ana')->assertSee('Profesional')->assertSee('ana@arepas.mx');

    $respuesta = $this->actingAs($this->super)->post(route('plataforma.empresas.alta.crear'));

    $empresa = Empresa::where('subdominio', 'arepas-dona-ana')->firstOrFail();
    $respuesta->assertRedirect(route('plataforma.empresas.show', $empresa))->assertSessionHas('enlace_admin');

    expect($empresa)
        ->nombre->toBe('Arepas Doña Ana')
        ->pais->toBe('MX')
        ->moneda->toBe('MXN')
        ->estado->toBe(EstadoEmpresa::Prueba)
        ->plan_id->toBe($this->profesional->id)
        ->and(Secuencia::actual('pedidos', $empresa->id))->toBe(0);

    EmpresaActual::con($empresa, function () {
        expect(Configuracion::obtener('empresa_nombre'))->toBe('Arepas Doña Ana')
            ->and(Categoria::count())->toBeGreaterThan(0);
    });

    $admin = User::where('email', 'ana@arepas.mx')->firstOrFail();
    expect($admin->empresa_id)->toBe($empresa->id)
        ->and($admin->activo)->toBeTrue()
        ->and($admin->getRoleNames()->all())->toBe(['admin']);
    Notification::assertSentTo($admin, ResetPassword::class);

    // La sesión del alta se limpia
    $this->actingAs($this->super)->get(route('plataforma.empresas.alta', 4))->assertRedirect(route('plataforma.empresas.alta', 1));
});

it('el país propone la región del paso 2', function () {
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'Tapas Madrid', 'pais' => 'ES']);

    $this->actingAs($this->super)->get(route('plataforma.empresas.alta', 2))
        ->assertOk()->assertSee('value="Europe/Madrid"', false)->assertSee('<option value="EUR" selected', false);
});

it('no deja saltarse pasos', function () {
    $this->actingAs($this->super)->get(route('plataforma.empresas.alta', 3))->assertRedirect(route('plataforma.empresas.alta', 1));
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.crear'))->assertRedirect(route('plataforma.empresas.alta'));

    expect(Empresa::count())->toBe(1);
});

it('valida subdominio, plan y correo', function () {
    Empresa::factory()->create(['subdominio' => 'ocupado']);
    usuarioConRol('admin')->forceFill(['email' => 'ya@existe.com'])->save();

    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'X', 'subdominio' => 'ocupado', 'pais' => 'CO'])
        ->assertSessionHasErrors('subdominio');
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'X', 'subdominio' => 'admin', 'pais' => 'CO'])
        ->assertSessionHasErrors('subdominio');
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'X', 'subdominio' => 'Mal_Nombre', 'pais' => 'CO'])
        ->assertSessionHasErrors('subdominio');

    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'Bien', 'pais' => 'CO'])->assertSessionHasNoErrors();

    $this->profesional->update(['activo' => false]);
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.plan'), [
        'moneda' => 'COP', 'zona_horaria' => 'America/Bogota', 'idioma' => 'es-CO', 'plan_id' => $this->profesional->id, 'estado' => 'suspendida',
    ])->assertSessionHasErrors(['plan_id', 'estado']);

    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.admin'), ['name' => 'Y', 'email' => 'YA@existe.com'])
        ->assertSessionHasErrors('email');
});

it('si el correo se ocupa antes de confirmar, no crea nada y vuelve al paso 3', function () {
    completarPasos($this);
    User::factory()->create(['email' => 'ana@arepas.mx']);

    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.crear'))
        ->assertRedirect(route('plataforma.empresas.alta', 3))->assertSessionHasErrors('admin_email');

    expect(Empresa::where('subdominio', 'arepas-dona-ana')->exists())->toBeFalse();
});

it('cancelar borra lo escrito; solo el super-admin da de alta', function () {
    completarPasos($this);
    $this->actingAs($this->super)->post(route('plataforma.empresas.alta.cancelar'))->assertRedirect(route('plataforma.empresas.index'));
    $this->actingAs($this->super)->get(route('plataforma.empresas.alta', 4))->assertRedirect(route('plataforma.empresas.alta', 1));

    $admin = usuarioConRol('admin');
    $this->actingAs($admin)->get(route('plataforma.empresas.alta'))->assertForbidden();
    $this->actingAs($admin)->post(route('plataforma.empresas.alta.datos'), ['nombre' => 'X', 'pais' => 'CO'])->assertForbidden();
});
