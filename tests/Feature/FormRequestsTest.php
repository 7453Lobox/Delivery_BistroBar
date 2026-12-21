<?php

use App\Http\Requests\SolicitudFormulario;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

/*
| F1-14: todos los formularios validan con un FormRequest y los controladores
| solo usan datos validados.
*/

beforeEach(function () {
    sembrarRoles();
    $this->admin = usuarioConRol('admin');
});

// ---------- Reglas generales ----------

it('ningún controlador valida en línea ni usa only()/all() sin validar', function () {
    $malos = [];
    foreach (glob(app_path('Http/Controllers/{,*/}*.php'), GLOB_BRACE) as $archivo) {
        $codigo = file_get_contents($archivo);
        foreach (['->validate(', '->only(', '$request->all()', '->except('] as $patron) {
            if (str_contains($codigo, $patron)) {
                $malos[] = basename($archivo).": {$patron}";
            }
        }
    }

    expect($malos)->toBe([]);
});

it('cada acción que recibe datos (POST/PUT/PATCH) usa un FormRequest', function () {
    // Acciones que no leen datos del formulario: cerrar sesión, verificar la
    // cadena de la bitácora, renovar el plazo de inactividad y salir de la
    // empresa en la que entró el super-admin (F2-13), y crear o cancelar el alta
    // de una empresa (usa lo validado en los pasos anteriores, F2-14), y emitir,
    // reintentar una factura o desactivar una resolución (F3-09: solo el registro de la ruta).
    $sinDatos = ['logout', 'api/logout', 'bitacora/verificar', 'sesion/mantener', 'plataforma/salir',
        'plataforma/empresas/nueva/crear', 'plataforma/empresas/nueva/cancelar',
        'pedidos/{pedido}/factura', 'plataforma/empresas/{empresa}/datos-prueba', 'facturas/{factura}/reintentar', 'configuracion/facturacion/resoluciones/{resolucion}/desactivar',
        // F1-06: reenviar la invitación de un usuario (sin datos).
        'usuarios/{usuario}/invitacion', 'usuarios/{usuario}/desactivar', 'usuarios/{usuario}/restaurar'];

    $faltan = collect(Route::getRoutes())
        ->filter(fn ($r) => array_intersect($r->methods(), ['POST', 'PUT', 'PATCH']) && str_starts_with((string) $r->getActionName(), 'App\\'))
        ->reject(fn ($r) => in_array($r->uri(), $sinDatos, true))
        ->reject(function ($r) {
            [$clase, $metodo] = explode('@', $r->getActionName());

            return collect((new ReflectionMethod($clase, $metodo))->getParameters())
                ->contains(fn ($p) => ($t = $p->getType()) instanceof ReflectionNamedType
                    && ! $t->isBuiltin() && is_subclass_of($t->getName(), SolicitudFormulario::class));
        })
        ->map(fn ($r) => implode('|', $r->methods()).' '.$r->uri().' - '.$r->getActionName())
        ->values()->all();

    expect($faltan)->toBe([]);
});

// ---------- Campos que no deben colarse ----------

it('al crear un pedido se ignoran total, estado y usuario enviados por el formulario', function () {
    $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1', 'tipo' => 'regular']);
    $producto = Producto::forceCreate([
        'categoria_id' => Categoria::create(['nombre' => 'Comida', 'slug' => 'comida', 'activo' => true])->id,
        'codigo' => 'P1', 'nombre' => 'Arepa', 'precio' => 10, 'unidad' => 'und', 'stock' => 50,
        'disponible' => true, 'activo' => true,
    ]);
    $otro = usuarioConRol('operador');

    $this->actingAs($this->admin)->post(route('pedidos.store'), [
        'cliente_id' => $cliente->id, 'direccion_entrega' => 'Calle 1', 'tipo_pago' => 'efectivo',
        'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        // intentos de colar datos
        'total' => 1, 'subtotal' => 1, 'estado' => 'entregado', 'user_id' => $otro->id, 'estado_pago' => 'pagado',
    ])->assertSessionHasNoErrors();

    $pedido = Pedido::latest('id')->first();
    expect((float) $pedido->total)->toBe(20.0)
        ->and($pedido->estado)->toBe('pendiente')
        ->and($pedido->user_id)->toBe($this->admin->id)
        ->and($pedido->estado_pago)->not->toBe('pagado');
});

it('rechaza textos demasiado largos', function () {
    $this->actingAs($this->admin)->post(route('clientes.store'), [
        'nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => str_repeat('x', 501), 'tipo' => 'regular',
    ])->assertSessionHasErrors('direccion');
});

it('un cupón en porcentaje no puede pasar de 100', function () {
    $this->actingAs($this->admin)->post(route('cupones.store'), [
        'codigo' => 'MAS100', 'tipo' => 'porcentaje', 'valor' => 150,
    ])->assertSessionHasErrors('valor');
});

it('el código del cupón solo admite letras, números y guiones', function () {
    $this->actingAs($this->admin)->post(route('cupones.store'), [
        'codigo' => '<b>X</b>', 'tipo' => 'monto', 'valor' => 5,
    ])->assertSessionHasErrors('codigo');
});

it('no acepta imágenes SVG en productos', function () {
    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    $this->actingAs($this->admin)->post(route('productos.store'), [
        'categoria_id' => Categoria::create(['nombre' => 'C', 'slug' => 'c', 'activo' => true])->id,
        'codigo' => 'SVG1', 'nombre' => 'X', 'precio' => 1, 'unidad' => 'und', 'stock' => 0, 'imagen' => $svg,
    ])->assertSessionHasErrors('imagen');
});

it('solo vincula a un repartidor usuarios con rol repartidor y sin otra ficha', function () {
    $base = ['nombre' => 'Luis', 'apellido' => 'Pérez', 'telefono' => '3001234567', 'tipo_vehiculo' => 'bicicleta'];
    $operador = usuarioConRol('operador');

    $this->actingAs($this->admin)->post(route('repartidores.store'), $base + ['dni' => '111', 'user_id' => $operador->id])
        ->assertSessionHasErrors('user_id');

    $rep = usuarioConRol('repartidor');
    $this->actingAs($this->admin)->post(route('repartidores.store'), $base + ['dni' => '222', 'user_id' => $rep->id])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('repartidores.store'), $base + ['dni' => '333', 'user_id' => $rep->id])
        ->assertSessionHasErrors('user_id');

    expect(Repartidor::where('user_id', $rep->id)->count())->toBe(1);
});

it('al crear un repartidor no se puede elegir su estado', function () {
    $this->actingAs($this->admin)->post(route('repartidores.store'), [
        'nombre' => 'Luis', 'apellido' => 'Pérez', 'dni' => '444', 'telefono' => '300', 'tipo_vehiculo' => 'moto', 'estado' => 'ocupado',
    ])->assertSessionHasErrors('estado');
});

it('rechaza coordenadas GPS imposibles', function () {
    $user = usuarioConRol('repartidor');
    Repartidor::forceCreate([
        'nombre' => 'L', 'apellido' => 'P', 'dni' => '555', 'telefono' => '300', 'estado' => 'disponible',
        'activo' => true, 'total_entregas' => 0, 'user_id' => $user->id,
    ]);

    $this->actingAs($user)->postJson(route('repartidor.ubicacion'), ['lat' => 200, 'lng' => 10])
        ->assertJsonValidationErrors('lat');
});

it('la configuración ignora claves que no existen', function () {
    $super = usuarioConRol('super-admin');
    Configuracion::create(['clave' => 'nombre_negocio', 'valor' => 'Antes']);

    $this->actingAs($super)->put(route('configuracion.update'), ['nombre_negocio' => 'Después', 'clave_inventada' => 'x'])
        ->assertSessionHasNoErrors();

    expect(Configuracion::where('clave', 'clave_inventada')->exists())->toBeFalse()
        ->and(Configuracion::where('clave', 'nombre_negocio')->value('valor'))->toBe('Después');
});

it('los filtros de la bitácora se validan', function () {
    $this->actingAs($this->admin)->get(route('bitacora.index', ['desde' => 'no-es-fecha']))
        ->assertSessionHasErrors('desde');
});
