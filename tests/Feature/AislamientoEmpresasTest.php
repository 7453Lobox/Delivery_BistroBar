<?php

use App\Http\Controllers\IntegracionController;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Empresa;
use App\Models\Entrega;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\ResolucionFacturacion;
use App\Models\Scopes\EmpresaScope;
use App\Models\User;
use App\Models\Zona;
use App\Support\EmpresaActual;
use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\StreamedResponse;

/*
| F2-07: la empresa A nunca ve ni toca datos de la empresa B (web y API).
|
| En vez de probar pantalla por pantalla, se recorren TODAS las rutas
| registradas: una ruta nueva queda cubierta sin escribir otra prueba.
|  - Rutas con un registro en la URL: con el registro de B responden 404.
|  - Pantallas de listado (GET sin parámetros): no muestran nada de B.
| Todo lo de B lleva la palabra SECRETO en el nombre; nada de A la lleva.
*/

const MARCA_B = 'SECRETO';

/**
 * Un juego completo de datos de una empresa (cliente, catálogo, pedido con
 * entrega y pago, cupón, zona, repartidor, movimiento de stock).
 *
 * @return array<string, mixed> registros por nombre de parámetro de ruta
 */
function datosDeEmpresa(Empresa $empresa, string $marca, User $usuario): array
{
    return EmpresaActual::con($empresa, function () use ($marca, $usuario) {
        $cliente = Cliente::forceCreate(['nombre' => "Cliente {$marca}", 'apellido' => $marca, 'email' => strtolower($marca).'@ejemplo.com',
            'telefono' => '300'.random_int(1000000, 9999999), 'direccion' => "Calle {$marca}"]);
        $categoria = Categoria::forceCreate(['nombre' => "Categoria {$marca}", 'slug' => Str::slug("categoria {$marca}")]);
        $producto = Producto::forceCreate(['categoria_id' => $categoria->id, 'codigo' => "COD-{$marca}", 'nombre' => "Producto {$marca}",
            'precio' => 10, 'stock' => 20, 'activo' => true, 'disponible' => true]);
        $zona = Zona::forceCreate(['nombre' => "Zona {$marca}", 'distrito' => "Distrito {$marca}", 'costo_delivery' => 5,
            'tiempo_estimado_min' => 30, 'monto_minimo_pedido' => 0, 'activo' => true]);
        $cupon = Cupon::forceCreate(['codigo' => "CUPON{$marca}", 'descripcion' => "Cupon {$marca}", 'tipo' => 'porcentaje', 'valor' => 10, 'activo' => true]);
        $repartidor = Repartidor::forceCreate(['nombre' => "Repartidor {$marca}", 'apellido' => $marca, 'dni' => (string) random_int(10000000, 99999999),
            'telefono' => '3009990000', 'tipo_vehiculo' => 'bicicleta', 'estado' => 'disponible', 'activo' => true,
            'user_id' => usuarioConRol('repartidor', empresa: Empresa::find(EmpresaActual::id()))->id]);
        $pedido = Pedido::forceCreate(['numero' => "PED-{$marca}", 'cliente_id' => $cliente->id, 'user_id' => $usuario->id,
            'repartidor_id' => $repartidor->id, 'zona_id' => $zona->id, 'direccion_entrega' => "Entrega {$marca}",
            'estado' => 'en_camino', 'subtotal' => 20, 'total' => 25, 'costo_delivery' => 5, 'notas' => "Nota {$marca}"]);
        PedidoItem::forceCreate(['pedido_id' => $pedido->id, 'producto_id' => $producto->id, 'nombre_producto' => "Producto {$marca}",
            'precio_unitario' => 10, 'cantidad' => 2, 'subtotal' => 20]);
        $entrega = Entrega::forceCreate(['pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id, 'asignado_por' => $usuario->id,
            'estado' => 'en_camino', 'fecha_asignacion' => now()]);
        Pago::forceCreate(['pedido_id' => $pedido->id, 'registrado_por' => $usuario->id, 'metodo' => 'efectivo', 'monto' => 25,
            'estado' => 'completado', 'referencia' => "REF-{$marca}"]);
        MovimientoStock::forceCreate(['producto_id' => $producto->id, 'user_id' => $usuario->id, 'tipo' => 'entrada', 'cantidad' => 20,
            'stock_anterior' => 0, 'stock_nuevo' => 20, 'motivo' => "Compra {$marca}"]);

        // F3-09: facturación
        $resolucion = ResolucionFacturacion::forceCreate(['prefijo' => 'R'.substr($marca, 0, 3), 'numero_resolucion' => "RES-{$marca}", 'desde' => 1, 'hasta' => 100,
            'vigente_desde' => now()->subMonth()->toDateString(), 'vigente_hasta' => now()->addYear()->toDateString(), 'activa' => true]);
        $factura = Factura::forceCreate(['pedido_id' => $pedido->id, 'resolucion_id' => $resolucion->id, 'prefijo' => $resolucion->prefijo, 'numero' => 1,
            'numero_completo' => $resolucion->prefijo.'1', 'cliente_nombre' => "Cliente {$marca}", 'total' => 25, 'moneda' => 'COP',
            'estado' => 'error', 'proveedor' => 'simulado']);

        return compact('cliente', 'categoria', 'producto', 'zona', 'cupon', 'repartidor', 'pedido', 'entrega', 'resolucion', 'factura');
    });
}

beforeEach(function () {
    sembrarRoles();
    $this->a = Empresa::query()->orderBy('id')->firstOrFail();
    $this->b = Empresa::factory()->create(['nombre' => 'Empresa B']);

    $this->adminA = usuarioConRol('admin');
    $this->adminB = usuarioConRol('admin', empresa: $this->b);
    $this->adminB->forceFill(['name' => 'Admin '.MARCA_B, 'email' => 'admin-secreto@ejemplo.com'])->save();

    $this->datosA = datosDeEmpresa($this->a, 'VISIBLE', $this->adminA);
    $this->datosB = datosDeEmpresa($this->b, MARCA_B, $this->adminB);
    $this->datosB['usuario'] = $this->adminB;

    // Bitácora de B con algo que la delate
    EmpresaActual::con($this->b, fn () => activity('clientes')->performedOn($this->datosB['cliente'])->log('nota '.MARCA_B));
});

/** Parámetros de la ruta, o null si alguno no es un registro de empresa conocido. */
function parametrosDeB(Ruta $ruta, array $datosB): ?array
{
    $nombres = $ruta->parameterNames();
    if ($nombres === [] || array_diff($nombres, array_keys($datosB)) !== []) {
        return null;
    }

    return collect($nombres)->mapWithKeys(fn ($n) => [$n => $datosB[$n]->getRouteKey()])->all();
}

it('abrir por URL un registro de otra empresa responde 404 (todas las rutas web)', function () {
    $revisadas = [];
    $fallas = [];

    foreach (Route::getRoutes() as $ruta) {
        if (str_starts_with($ruta->uri(), 'api/') || ($parametros = parametrosDeB($ruta, $this->datosB)) === null) {
            continue;
        }
        $metodo = collect($ruta->methods())->reject(fn ($m) => $m === 'HEAD')->first();
        $url = route($ruta->getName(), $parametros);

        $estado = $this->actingAs($this->adminA)->call($metodo, $url)->getStatusCode();
        $revisadas[] = "{$metodo} {$ruta->uri()}";
        if ($estado !== 404) {
            $fallas[] = "{$metodo} {$ruta->uri()} respondió {$estado}";
        }
    }

    expect($fallas)->toBe([])
        ->and(count($revisadas))->toBeGreaterThan(25); // si baja, alguna ruta dejó de revisarse
});

it('la API tampoco deja abrir registros de otra empresa', function () {
    $fallas = [];
    $revisadas = 0;

    foreach (Route::getRoutes() as $ruta) {
        if (! str_starts_with($ruta->uri(), 'api/') || ($parametros = parametrosDeB($ruta, $this->datosB)) === null) {
            continue;
        }
        $metodo = collect($ruta->methods())->reject(fn ($m) => $m === 'HEAD')->first();
        $url = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $parametros[$m[1]], $ruta->uri());
        // El repartidor de A para las rutas del repartidor; el admin para las demás
        $usuario = str_contains($ruta->uri(), 'repartidor/') ? $this->datosA['repartidor']->user : $this->adminA;
        Sanctum::actingAs($usuario, ['*']);

        $estado = $this->json($metodo, $url)->getStatusCode();
        $revisadas++;
        if ($estado !== 404) {
            $fallas[] = "{$metodo} {$ruta->uri()} respondió {$estado}";
        }
    }

    expect($fallas)->toBe([])->and($revisadas)->toBeGreaterThanOrEqual(2);
});

/** Contenido de texto de una respuesta (también si es una descarga en streaming). */
function textoDe($respuesta): string
{
    return $respuesta->baseResponse instanceof StreamedResponse ? (string) $respuesta->streamedContent() : (string) $respuesta->getContent();
}

it('la empresa A no ve los datos de la B en ninguna pantalla de listado', function () {
    $excluidas = '/^(login|logout|register|password\.|two-factor\.|verification\.|passkey|sesion\.|profile\.confirmar|user-)/';
    $vistas = [];
    $fallas = [];

    foreach (Route::getRoutes() as $ruta) {
        $nombre = (string) $ruta->getName();
        if (! in_array('GET', $ruta->methods(), true) || $ruta->parameterNames() !== [] || str_starts_with($ruta->uri(), 'api/')
            || $nombre === '' || preg_match($excluidas, $nombre)) {
            continue;
        }

        $respuesta = $this->actingAs($this->adminA)->get(route($nombre));
        if ($respuesta->getStatusCode() !== 200) {
            continue;
        }
        $vistas[] = $nombre;
        if (str_contains(textoDe($respuesta), MARCA_B)) {
            $fallas[] = $nombre;
        }
    }

    // Exportaciones de texto de la bitácora
    foreach (['csv', 'txt'] as $formato) {
        $respuesta = $this->actingAs($this->adminA)->get(route('bitacora.exportar', ['formato' => $formato]));
        $vistas[] = "bitacora.exportar {$formato}";
        if (str_contains(textoDe($respuesta), MARCA_B)) {
            $fallas[] = "bitacora.exportar {$formato}";
        }
    }

    expect($fallas)->toBe([])
        ->and($vistas)->toContain('clientes.index', 'pedidos.index', 'productos.index', 'repartidores.index', 'entregas.index',
            'pagos.index', 'cupones.index', 'zonas.index', 'categorias.index', 'inventario.index', 'usuarios.index',
            'bitacora.index', 'dashboard', 'reportes.index', 'reportes.ventas', 'reportes.clientes', 'reportes.repartidores');

    // Y sí ve lo suyo (la prueba no pasa por pantallas vacías)
    $this->actingAs($this->adminA)->get(route('clientes.index'))->assertSee('Cliente VISIBLE');
    $this->actingAs($this->adminA)->get(route('pedidos.index'))->assertSee('PED-VISIBLE');
});

it('la empresa A no ve los datos de la B por la API', function () {
    // Token real (no el simulado de Sanctum::actingAs) para que /api/me lea su vencimiento
    $this->withToken($this->adminA->createToken('prueba', ['*'])->plainTextToken);
    foreach (['/api/me', '/api/categorias', '/api/productos', '/api/pedidos'] as $url) {
        expect($this->getJson($url)->assertOk()->getContent())->not->toContain(MARCA_B);
    }
    expect($this->getJson('/api/pedidos')->json('data.0.numero'))->toBe('PED-VISIBLE');

    // El repartidor de A solo ve sus entregas
    $repartidorA = $this->datosA['repartidor']->user;
    app('auth')->forgetGuards();
    Sanctum::actingAs($repartidorA, ['*']);
    $json = $this->getJson('/api/repartidor/entregas')->assertOk();
    expect($json->getContent())->not->toContain(MARCA_B)
        ->and($json->json('data'))->toHaveCount(1);
});

it('un registro nuevo queda con la empresa del usuario que lo crea', function () {
    $formularios = [
        'clientes.store' => [Cliente::class, ['nombre' => 'Nuevo', 'telefono' => '3001231234', 'direccion' => 'Calle 9', 'tipo' => 'regular']],
        'categorias.store' => [Categoria::class, ['nombre' => 'Nueva categoria']],
        'zonas.store' => [Zona::class, ['nombre' => 'Nueva zona', 'costo_delivery' => 3, 'tiempo_estimado_min' => 20]],
        'cupones.store' => [Cupon::class, ['codigo' => 'NUEVO10', 'tipo' => 'porcentaje', 'valor' => 10]],
    ];

    foreach ($formularios as $ruta => [$modelo, $datos]) {
        $this->actingAs($this->adminB)->post(route($ruta), $datos + ['empresa_id' => $this->a->id])->assertSessionHasNoErrors();

        $nuevo = $modelo::withoutGlobalScope(EmpresaScope::class)->latest('id')->firstOrFail();
        expect($nuevo->empresa_id)->toBe($this->b->id, "{$ruta} guardó en otra empresa");
    }
});

it('los roles y permisos son por empresa', function () {
    // El admin de B es admin solo en B: no ve ni edita usuarios de A
    expect($this->adminB->hasRole('admin'))->toBeTrue()
        ->and(DB::table('model_has_roles')->where('model_id', $this->adminB->id)->value('team_id'))->toBe($this->b->id);

    $this->actingAs($this->adminB)->get(route('usuarios.index'))->assertOk()->assertDontSee($this->adminA->email);
    $this->actingAs($this->adminB)->get(route('usuarios.edit', $this->adminA))->assertNotFound();

    // Moverlo de empresa sin reasignar el rol lo deja sin permisos en la nueva
    $this->adminB->forceFill(['empresa_id' => $this->a->id])->save();
    $movido = $this->adminB->fresh();
    expect($movido->hasRole('admin'))->toBeFalse()
        ->and($movido->can('ver clientes'))->toBeFalse();
});

it('ninguna ruta con parámetros queda fuera del recorrido sin una razón', function () {
    // Parámetros que no son registros de una empresa, y por qué no se recorren
    $fueraDelRecorrido = [
        'archivo' => 'backups: solo super-admin (role:super-admin)',
        'empresa' => 'plataforma: solo super-admin (role:super-admin); prueba en PlataformaEmpresasTest',
        'plan' => 'plataforma: los planes son de la plataforma, solo super-admin; prueba en PlataformaModulosTest',
        'paso' => 'alta de empresa: número de paso (1-4), no es un registro',
        'llave' => 'integraciones: prueba propia más abajo',
        'token' => 'reset-password: token de Fortify, no es un registro',
        'passkey' => 'passkeys de Fortify: se buscan entre las del propio usuario',
        'invitado' => 'invitación (F1-06): enlace firmado de un solo uso; en la dirección de otra empresa no sirve (InvitacionUsuarioTest)',
    ];
    $conocidos = array_merge(array_keys($this->datosB), array_keys($fueraDelRecorrido));

    $sinRevisar = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (Ruta $r) => array_diff($r->parameterNames(), $conocidos) !== [])
        ->map(fn (Ruta $r) => $r->uri())->values()->all();

    // Una ruta nueva con otro parámetro: agrégalo a datosDeEmpresa() o explica aquí por qué no va
    expect($sinRevisar)->toBe([]);
});

it('la empresa A no puede revocar las llaves de API de la B', function () {
    $llaveB = $this->adminB->createToken(IntegracionController::PREFIJO.'Tienda B', ['catalogo:leer'])->accessToken;

    $this->actingAs($this->adminA)->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('integraciones.destroy', $llaveB->id))->assertNotFound();
    $this->actingAs($this->adminA)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('integraciones.index'))->assertOk()->assertDontSee('Tienda B');

    expect($llaveB->fresh())->not->toBeNull();
});

it('el disco privado no tiene ruta pública: sus archivos solo salen por ArchivoController', function () {
    expect(config('filesystems.disks.local.serve'))->toBeFalse()
        ->and(Route::has('storage.local'))->toBeFalse();
});
