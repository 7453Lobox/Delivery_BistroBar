<?php

use App\Exceptions\SinEmpresa;
use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\Scopes\EmpresaScope;
use App\Support\ArchivosEmpresa;
use App\Support\EmpresaActual;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/*
| F2-06: archivos por empresa. Catálogo en el disco público (carpeta de la
| empresa); fotos de repartidores en el privado, servidas solo a su empresa.
*/

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create();
    $this->adminA = usuarioConRol('admin');
});

function datosRepartidor(array $extra = []): array
{
    // $extra primero: en PHP, con +, gana la clave del arreglo de la izquierda
    return $extra + [
        'nombre' => 'Pedro', 'apellido' => 'Ruiz', 'dni' => (string) random_int(10000000, 99999999),
        'telefono' => '3001112233', 'tipo_vehiculo' => 'bicicleta',
    ];
}

it('la foto del repartidor queda privada en la carpeta de su empresa', function () {
    $this->actingAs($this->adminA)->post(route('repartidores.store'), datosRepartidor([
        'foto' => UploadedFile::fake()->image('foto.jpg', 50, 50),
    ]))->assertSessionHasNoErrors();

    $repartidor = Repartidor::latest('id')->firstOrFail();

    expect($repartidor->foto)->toStartWith("empresas/{$this->a->ulid}/repartidores/")
        ->and($repartidor->foto_url)->toContain('/archivos/repartidores/'.$repartidor->ulid.'/foto');
    Storage::disk('local')->assertExists($repartidor->foto);
    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('la foto solo la ve un usuario conectado de la misma empresa', function () {
    $this->actingAs($this->adminA)->post(route('repartidores.store'), datosRepartidor([
        'foto' => UploadedFile::fake()->image('foto.jpg', 50, 50),
    ]));
    $repartidor = Repartidor::latest('id')->firstOrFail();
    $url = route('archivos.repartidor.foto', $repartidor);

    $this->actingAs(usuarioConRol('operador'))->get($url)->assertOk()
        ->assertHeader('Cache-Control', 'max-age=86400, private');

    $this->actingAs(usuarioConRol('operador', empresa: $this->b))->get($url)->assertNotFound();

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

it('no entrega un archivo que no está en la carpeta de la empresa', function () {
    $ajena = 'empresas/'.$this->b->ulid.'/repartidores/ajena.jpg';
    Storage::disk('local')->put($ajena, 'imagen de la empresa B');

    $repartidor = Repartidor::forceCreate(datosRepartidor(['foto' => $ajena, 'estado' => 'disponible']));

    $this->actingAs(usuarioConRol('operador'))->get(route('archivos.repartidor.foto', $repartidor))->assertNotFound();
});

it('cambiar la foto borra la anterior', function () {
    $this->actingAs($this->adminA)->post(route('repartidores.store'), datosRepartidor([
        'foto' => UploadedFile::fake()->image('vieja.jpg', 50, 50),
    ]));
    $repartidor = Repartidor::latest('id')->firstOrFail();
    $vieja = $repartidor->foto;

    $this->actingAs($this->adminA)->put(route('repartidores.update', $repartidor), datosRepartidor([
        'dni' => $repartidor->dni, 'estado' => 'disponible', 'activo' => 1,
        'foto' => UploadedFile::fake()->image('nueva.jpg', 50, 50),
    ]))->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($vieja);
    Storage::disk('local')->assertExists($repartidor->fresh()->foto);
});

it('la imagen del producto va a la carpeta pública de su empresa y la API da su URL', function () {
    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);

    $this->actingAs($this->adminA)->post(route('productos.store'), [
        'categoria_id' => $categoria->id, 'codigo' => 'P-1', 'nombre' => 'Hamburguesa',
        'precio' => 10, 'stock' => 5, 'unidad' => 'unidad', 'disponible' => 1,
        'imagen' => UploadedFile::fake()->image('hamburguesa.jpg', 50, 50),
    ])->assertSessionHasNoErrors();

    $producto = Producto::latest('id')->firstOrFail();
    expect($producto->imagen)->toStartWith("empresas/{$this->a->ulid}/productos/");
    Storage::disk('public')->assertExists($producto->imagen);

    Sanctum::actingAs($this->adminA, ['catalogo:leer']);
    expect($this->getJson('/api/productos')->assertOk()->json('data.0.imagen'))->toContain($producto->imagen);
});

it('sin empresa no se puede guardar un archivo', function () {
    EmpresaActual::porDefecto(null);

    ArchivosEmpresa::guardar(UploadedFile::fake()->image('x.jpg'), 'productos', 'public');
})->throws(SinEmpresa::class);

it('la migración mueve los archivos viejos a la carpeta de su empresa', function () {
    Storage::disk('public')->put('productos/viejo.jpg', 'producto');
    Storage::disk('public')->put('repartidores/vieja.jpg', 'foto');

    $categoria = Categoria::forceCreate(['nombre' => 'Platos', 'slug' => 'platos']);
    $producto = Producto::forceCreate([
        'categoria_id' => $categoria->id, 'codigo' => 'P-1', 'nombre' => 'X', 'precio' => 1, 'stock' => 1, 'imagen' => 'productos/viejo.jpg',
    ]);
    $conFoto = Repartidor::forceCreate(datosRepartidor(['foto' => 'repartidores/vieja.jpg', 'estado' => 'disponible']));
    $sinArchivo = Repartidor::forceCreate(datosRepartidor(['foto' => 'repartidores/no-existe.jpg', 'estado' => 'disponible']));

    (require database_path('migrations/2026_12_18_230000_mover_archivos_a_carpetas_de_empresa.php'))->up();

    $carpeta = 'empresas/'.$this->a->ulid;
    $todos = fn ($m) => $m::withoutGlobalScope(EmpresaScope::class)->find($m->id);

    expect($todos($producto)->imagen)->toBe("{$carpeta}/productos/viejo.jpg")
        ->and($todos($conFoto)->foto)->toBe("{$carpeta}/repartidores/vieja.jpg")
        ->and($todos($sinArchivo)->foto)->toBeNull();

    Storage::disk('public')->assertExists("{$carpeta}/productos/viejo.jpg");
    Storage::disk('public')->assertMissing('productos/viejo.jpg');
    Storage::disk('public')->assertMissing('repartidores/vieja.jpg');
    expect(Storage::disk('local')->get("{$carpeta}/repartidores/vieja.jpg"))->toBe('foto');

    // Repetirla no cambia nada
    (require database_path('migrations/2026_12_18_230000_mover_archivos_a_carpetas_de_empresa.php'))->up();
    expect(DB::table('productos')->where('id', $producto->id)->value('imagen'))->toBe("{$carpeta}/productos/viejo.jpg");
});
