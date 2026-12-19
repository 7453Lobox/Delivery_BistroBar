<?php

use App\Models\AjustePlataforma;
use App\Models\Empresa;
use App\Support\ArchivosEmpresa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Logo de cada empresa (lo sube su admin o el super-admin) y nombre y logo de
| la plataforma (dirección principal).
*/

beforeEach(function () {
    sembrarRoles();
    Storage::fake('public');
    $this->empresa = Empresa::factory()->create(['nombre' => 'Happy Wok', 'subdominio' => 'happywok']);
    $this->admin = usuarioConRol('admin', empresa: $this->empresa);
});

it('el admin sube el logo de su empresa y se ve en el menú y en su login', function () {
    config(['app.patron_empresas' => 'crm-{subdominio}.xatrix.co']);

    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['logo' => UploadedFile::fake()->image('logo.png', 300, 100)])
        ->assertSessionHasNoErrors();

    $empresa = $this->empresa->fresh();
    expect($empresa->logo)->toStartWith('empresas/'.$empresa->ulid.'/logo/');
    Storage::disk('public')->assertExists($empresa->logo);

    $this->actingAs($this->admin)->get(route('configuracion.index'))->assertOk()->assertSee($empresa->logoUrl(), false);

    // En la dirección de la empresa el logo se pide a esa misma dirección (CSP img-src 'self')
    auth()->logout();
    $this->get('http://crm-happywok.xatrix.co/login')->assertOk()
        ->assertSee('src="http://crm-happywok.xatrix.co/storage/'.$empresa->logo.'"', false);
});

it('cambiar el logo borra el anterior y se puede quitar', function () {
    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['logo' => UploadedFile::fake()->image('a.png')]);
    $primero = $this->empresa->fresh()->logo;

    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['logo' => UploadedFile::fake()->image('b.webp')]);
    $segundo = $this->empresa->fresh()->logo;
    expect($segundo)->not->toBe($primero);
    Storage::disk('public')->assertMissing($primero);

    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['quitar_logo' => 1])->assertSessionHasNoErrors();
    expect($this->empresa->fresh()->logo)->toBeNull();
    Storage::disk('public')->assertMissing($segundo);
});

it('rechaza SVG, archivos grandes y la falta de archivo', function () {
    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['logo' => $svg])->assertSessionHasErrors('logo');
    $this->actingAs($this->admin)->post(route('configuracion.logo'), ['logo' => UploadedFile::fake()->image('g.png')->size(3000)])->assertSessionHasErrors('logo');
    $this->actingAs($this->admin)->post(route('configuracion.logo'), [])->assertSessionHasErrors('logo');

    expect($this->empresa->fresh()->logo)->toBeNull();
});

it('el formulario del logo trae la vista previa (login y menú)', function () {
    $this->actingAs($this->admin)->get(route('configuracion.index'))
        ->assertOk()->assertSee('data-vista-previa', false)->assertSee('Vista previa en el login')->assertSee('Vista previa en el menú');
});

it('el operador no cambia el logo', function () {
    $operador = usuarioConRol('operador', empresa: $this->empresa);

    $this->actingAs($operador)->post(route('configuracion.logo'), ['logo' => UploadedFile::fake()->image('a.png')])->assertForbidden();
});

it('el super-admin sube el logo de una empresa desde su ficha', function () {
    $this->actingAs(usuarioConRol('super-admin'))->post(route('plataforma.empresas.logo', $this->empresa), [
        'logo' => UploadedFile::fake()->image('a.jpg'),
    ])->assertSessionHasNoErrors();

    expect($this->empresa->fresh()->logo)->toStartWith('empresas/'.$this->empresa->ulid.'/logo/');
    $this->actingAs($this->admin)->post(route('plataforma.empresas.logo', $this->empresa), ['quitar_logo' => 1])->assertForbidden();
});

it('el super-admin cambia el nombre y el logo de la plataforma', function () {
    $super = usuarioConRol('super-admin');

    $this->actingAs($super)->get(route('plataforma.ajustes.index'))->assertOk()->assertSee('CRM Delivery');
    $this->actingAs($super)->put(route('plataforma.ajustes.update'), [
        'nombre' => 'DeliApp', 'logo' => UploadedFile::fake()->image('plataforma.png'),
    ])->assertSessionHasNoErrors();

    $logo = AjustePlataforma::obtener('logo');
    Storage::disk('public')->assertExists($logo);

    auth()->logout();
    $this->get('/login')->assertOk()->assertSee('DeliApp')->assertSee(ArchivosEmpresa::urlPublica($logo), false);

    $this->actingAs($super)->put(route('plataforma.ajustes.update'), ['nombre' => 'DeliApp', 'quitar_logo' => 1]);
    expect(AjustePlataforma::obtener('logo'))->toBeNull();
    Storage::disk('public')->assertMissing($logo);
});

it('solo el super-admin cambia los ajustes de la plataforma', function () {
    $this->actingAs($this->admin)->get(route('plataforma.ajustes.index'))->assertForbidden();
    $this->actingAs($this->admin)->put(route('plataforma.ajustes.update'), ['nombre' => 'Otro'])->assertForbidden();

    expect(AjustePlataforma::obtener('nombre'))->toBeNull();
});
