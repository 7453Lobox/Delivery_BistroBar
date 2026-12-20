<?php

namespace App\Support;

use App\Exceptions\LimiteDelPlan;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Empresa;
use App\Models\Entrega;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use App\Models\Zona;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Datos de prueba de UNA empresa (panel del super-admin): sirven para mostrar a un
 * cliente cómo se ven el tablero, los reportes y el flujo de pedidos, y se borran
 * antes de entregarle la empresa.
 *
 * - cargar(): solo en una empresa sin datos del negocio (así nunca se mezclan con
 *   datos reales). Usa el país de la empresa: moneda, teléfonos, ciudades y pagos.
 * - vaciar(): borra TODOS los datos del negocio de la empresa (clientes, productos,
 *   pedidos, pagos, entregas, repartidores, zonas, cupones, facturas...). Conserva
 *   la empresa, sus usuarios, su configuración y la bitácora (que es inalterable).
 */
class DatosDemo
{
    /** Tablas con empresa_id, en orden de borrado (las hijas primero). */
    private const TABLAS = [
        'facturas', 'resoluciones_facturacion', 'pagos', 'entregas', 'movimientos_stock',
        'pedidos', 'cupones', 'zonas', 'repartidores', 'productos', 'categorias', 'clientes',
    ];

    /** Ciudad y sectores de ejemplo por país. */
    private const LUGARES = [
        'CO' => ['Bogotá', ['Chapinero', 'Usaquén', 'Teusaquillo', 'Suba', 'Kennedy', 'Fontibón'], '+57300'],
        'MX' => ['Ciudad de México', ['Roma Norte', 'Condesa', 'Polanco', 'Coyoacán', 'Del Valle', 'Narvarte'], '+5255'],
        'ES' => ['Madrid', ['Chamberí', 'Salamanca', 'Retiro', 'Malasaña', 'Chamartín', 'Arganzuela'], '+346'],
        'PE' => ['Lima', ['Miraflores', 'San Isidro', 'Surco', 'Barranco', 'San Borja', 'La Molina'], '+519'],
    ];

    /** Precio base (en euros aprox.) multiplicado por moneda y redondeado. */
    private const FACTOR = ['COP' => [4000, 500], 'MXN' => [20, 5], 'PEN' => [4, 0.5], 'EUR' => [1, 0.5], 'USD' => [1, 0.5]];

    private const NOMBRES = ['Ana', 'Carlos', 'Lucía', 'Jorge', 'María', 'Andrés', 'Sofía', 'Diego', 'Valentina', 'Mateo',
        'Camila', 'Santiago', 'Isabella', 'Sebastián', 'Daniela', 'Felipe', 'Paula', 'Nicolás', 'Laura', 'Tomás'];

    private const APELLIDOS = ['García', 'Rodríguez', 'Martínez', 'López', 'Gómez', 'Díaz', 'Torres', 'Ramírez', 'Vargas', 'Castro'];

    /** Categoría => [ícono, color, [[nombre, precio base], ...]] */
    private const CATALOGO = [
        'Hamburguesas' => ['bi-egg-fried', '#e67e22', [['Hamburguesa clásica', 6], ['Hamburguesa doble', 8.5], ['Hamburguesa de pollo', 6.5]]],
        'Pizzas' => ['bi-pie-chart', '#c0392b', [['Pizza margarita', 9], ['Pizza hawaiana', 10], ['Pizza pepperoni', 10.5]]],
        'Wok' => ['bi-fire', '#d35400', [['Arroz chino', 7], ['Tallarín saltado', 7.5], ['Pollo agridulce', 8]]],
        'Bebidas' => ['bi-cup-straw', '#2980b9', [['Gaseosa personal', 1.5], ['Limonada natural', 2], ['Jugo de mango', 2.5]]],
        'Postres' => ['bi-cake2', '#8e44ad', [['Brownie', 3], ['Helado', 2.5], ['Cheesecake', 4]]],
    ];

    /** ¿La empresa no tiene datos del negocio? (condición para cargar los de prueba) */
    public static function vacia(Empresa $empresa): bool
    {
        foreach (['pedidos', 'clientes', 'productos'] as $tabla) {
            if (DB::table($tabla)->where('empresa_id', $empresa->id)->exists()) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, int> tabla => registros de la empresa */
    public static function conteo(Empresa $empresa): array
    {
        $conteo = [];
        foreach (['pedidos', 'clientes', 'productos', 'repartidores', 'pagos', 'facturas'] as $tabla) {
            $conteo[$tabla] = DB::table($tabla)->where('empresa_id', $empresa->id)->count();
        }

        return $conteo;
    }

    /** @return array<string, int> lo creado */
    public static function cargar(Empresa $empresa, int $dias = 30): array
    {
        if (! self::vacia($empresa)) {
            throw new \DomainException(__('La empresa ya tiene datos: bórralos antes de cargar los de prueba.'));
        }

        $creado = EmpresaActual::con($empresa, fn () => activity()->withoutLogs(
            fn () => DB::transaction(fn () => self::generar($empresa->fresh() ?? $empresa, $dias))
        ));

        activity('plataforma')->performedOn($empresa)->event('datos_demo_cargados')
            ->withProperties(['creado' => $creado])
            ->log('Datos de prueba cargados en la empresa');

        return $creado;
    }

    /** @return array<string, int> lo borrado, por tabla */
    public static function vaciar(Empresa $empresa): array
    {
        $borrado = DB::transaction(function () use ($empresa) {
            $pedidos = DB::table('pedidos')->where('empresa_id', $empresa->id)->pluck('id');
            $borrado = [];
            foreach ($pedidos->chunk(500) as $ids) {
                DB::table('pedido_estados')->whereIn('pedido_id', $ids)->delete();
                DB::table('pedido_items')->whereIn('pedido_id', $ids)->delete();
            }
            foreach (self::TABLAS as $tabla) {
                $borrado[$tabla] = DB::table($tabla)->where('empresa_id', $empresa->id)->delete();
            }
            // La numeración de pedidos vuelve a empezar; las de facturas se van con sus resoluciones.
            DB::table('secuencias')->where('empresa_id', $empresa->id)->where('clave', 'pedidos')->update(['ultimo' => 0]);
            DB::table('secuencias')->where('empresa_id', $empresa->id)->where('clave', 'like', 'factura-%')->delete();

            return $borrado;
        });

        // Fotos de productos y repartidores de la empresa (el logo se conserva).
        foreach ([ArchivosEmpresa::PUBLICO => 'productos', ArchivosEmpresa::PRIVADO => 'repartidores'] as $disco => $tipo) {
            Storage::disk($disco)->deleteDirectory("empresas/{$empresa->ulid}/{$tipo}");
        }

        activity('plataforma')->performedOn($empresa)->event('datos_empresa_vaciados')
            ->withProperties(['borrado' => array_filter($borrado)])
            ->log('Datos del negocio de la empresa borrados');

        return $borrado;
    }

    /** @return array<string, int> */
    private static function generar(Empresa $empresa, int $dias): array
    {
        mt_srand(crc32($empresa->ulid)); // mismos datos para la misma empresa
        [$ciudad, $sectores, $prefijo] = self::LUGARES[$empresa->pais] ?? self::LUGARES['CO'];
        [$factor, $redondeo] = self::FACTOR[$empresa->moneda] ?? [1, 0.5];
        $precio = fn (float $base) => max($redondeo, round($base * $factor / $redondeo) * $redondeo);
        // Quien "registra" los pedidos: un usuario de la empresa o, si aún no tiene, quien carga los datos.
        $operador = User::query()->where('empresa_id', $empresa->id)->orderBy('id')->first()
            ?? auth()->user() ?? User::query()->whereNull('empresa_id')->orderBy('id')->first();
        if (! $operador instanceof User) {
            throw new \DomainException(__('Se necesita al menos un usuario para registrar los pedidos de prueba.'));
        }

        // Catálogo
        $productos = collect();
        $orden = 0;
        foreach (self::CATALOGO as $nombreCategoria => [$icono, $color, $items]) {
            $categoria = Categoria::forceCreate(['nombre' => __($nombreCategoria), 'slug' => str($nombreCategoria)->slug(),
                'icono' => $icono, 'color' => $color, 'activo' => true, 'orden' => ++$orden]);
            foreach ($items as $i => [$nombre, $base]) {
                $productos->push(Producto::forceCreate([
                    'categoria_id' => $categoria->id, 'codigo' => strtoupper(substr($nombreCategoria, 0, 3)).'-'.($i + 1),
                    'nombre' => __($nombre), 'precio' => $precio($base), 'stock' => 0, 'controla_stock' => false,
                    'disponible' => true, 'activo' => true,
                ]));
            }
        }

        // Zonas
        $zonas = collect($sectores)->take(4)->values()->map(fn ($sector, $i) => Zona::forceCreate([
            'nombre' => $sector, 'distrito' => $sector, 'costo_delivery' => $precio(1.5 + $i * 0.5),
            'tiempo_estimado_min' => 25 + $i * 10, 'monto_minimo_pedido' => $precio(5), 'activo' => true,
        ]));

        // Clientes
        $clientes = collect();
        for ($i = 0; $i < 25; $i++) {
            $nombre = self::NOMBRES[$i % count(self::NOMBRES)];
            $apellido = self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
            $clientes->push(Cliente::forceCreate([
                'nombre' => $nombre, 'apellido' => $apellido,
                'email' => str($nombre.'.'.$apellido)->ascii()->lower()."{$i}@ejemplo.com",
                'telefono' => $prefijo.str_pad((string) (1000000 + $i * 7919), 7, '0', STR_PAD_LEFT),
                'direccion' => __('Calle :n # :m', ['n' => mt_rand(1, 120), 'm' => mt_rand(1, 99)]),
                'ciudad' => $ciudad, 'distrito' => $sectores[mt_rand(0, count($sectores) - 1)],
                'tipo' => ['regular', 'regular', 'frecuente', 'vip'][mt_rand(0, 3)], 'activo' => true,
            ]));
        }

        // Repartidores (hasta donde deje el plan)
        $repartidores = collect();
        foreach (['Carlos', 'Jorge', 'Miguel', 'Luis'] as $i => $nombre) {
            try {
                $repartidores->push(Repartidor::forceCreate([
                    'nombre' => $nombre, 'apellido' => self::APELLIDOS[$i], 'dni' => (string) (80000000 + $i),
                    'telefono' => $prefijo.(5000000 + $i), 'tipo_vehiculo' => $i === 2 ? 'bicicleta' : 'moto',
                    'estado' => 'disponible', 'calificacion' => 4.5 + $i / 10, 'activo' => true,
                ]));
            } catch (LimiteDelPlan) {
                break;
            }
        }

        Cupon::forceCreate(['codigo' => 'BIENVENIDA', 'descripcion' => __('10% en el primer pedido'), 'tipo' => 'porcentaje',
            'valor' => 10, 'monto_minimo' => 0, 'solo_primer_pedido' => true, 'activo' => true]);

        // Pedidos de los últimos días (más los fines de semana)
        $metodos = MetodosPago::activos($empresa);
        $hoy = CarbonImmutable::now();
        $pedidos = 0;
        for ($d = $dias - 1; $d >= 0; $d--) {
            $dia = $hoy->subDays($d);
            $cantidad = $dia->isWeekend() ? mt_rand(4, 7) : mt_rand(2, 5);
            for ($k = 0; $k < $cantidad; $k++) {
                $creado = $dia->setTime(mt_rand(11, 21), mt_rand(0, 59));
                if ($creado->isFuture()) {
                    $creado = $hoy->subMinutes(mt_rand(5, 90));
                }
                $estado = $d > 1 ? (mt_rand(1, 12) === 1 ? 'cancelado' : 'entregado')
                    : ['pendiente', 'confirmado', 'preparando', 'listo', 'en_camino', 'entregado'][mt_rand(0, 5)];
                try {
                    self::pedido($empresa, $creado, $estado, $clientes->random(), $zonas->random(), $productos,
                        $repartidores, $metodos[mt_rand(0, count($metodos) - 1)], $operador);
                    $pedidos++;
                } catch (LimiteDelPlan) {
                    break 2;
                }
            }
        }

        return ['productos' => $productos->count(), 'clientes' => $clientes->count(), 'zonas' => $zonas->count(),
            'repartidores' => $repartidores->count(), 'pedidos' => $pedidos];
    }

    private static function pedido(Empresa $empresa, CarbonImmutable $creado, string $estado, Cliente $cliente, Zona $zona,
        Collection $productos, Collection $repartidores, string $metodo, User $operador): void
    {
        $items = [];
        $subtotal = 0.0;
        foreach ($productos->random(mt_rand(1, 3)) as $producto) {
            $cantidad = mt_rand(1, 3);
            $items[] = ['producto_id' => $producto->id, 'nombre_producto' => $producto->nombre,
                'precio_unitario' => $producto->precio, 'cantidad' => $cantidad, 'subtotal' => $producto->precio * $cantidad];
            $subtotal += $producto->precio * $cantidad;
        }
        $envio = (float) $zona->costo_delivery;
        $entregado = $estado === 'entregado';
        $repartidor = in_array($estado, ['en_camino', 'entregado'], true) && $repartidores->isNotEmpty() ? $repartidores->random() : null;
        $fechaEntrega = $entregado ? $creado->addMinutes(mt_rand(20, 60)) : null;

        $pedido = Pedido::forceCreate([
            'cliente_id' => $cliente->id, 'user_id' => $operador->id, 'repartidor_id' => $repartidor?->id, 'zona_id' => $zona->id,
            'direccion_entrega' => $cliente->direccion, 'distrito_entrega' => $cliente->distrito, 'ciudad_entrega' => $cliente->ciudad,
            'estado' => $estado, 'tipo_pago' => $metodo, 'estado_pago' => $entregado ? 'pagado' : 'pendiente',
            'subtotal' => $subtotal, 'costo_delivery' => $envio, 'descuento' => 0, 'total' => $subtotal + $envio,
            'impuesto' => 0, 'precios_con_impuesto' => (bool) $empresa->precios_con_impuesto,
            'motivo_cancelacion' => $estado === 'cancelado' ? __('El cliente canceló') : null,
            'fecha_entrega' => $fechaEntrega, 'created_at' => $creado, 'updated_at' => $fechaEntrega ?? $creado,
        ]);
        foreach ($items as $item) {
            PedidoItem::forceCreate($item + ['pedido_id' => $pedido->id, 'created_at' => $creado, 'updated_at' => $creado]);
        }
        if ($entregado) {
            Pago::forceCreate(['pedido_id' => $pedido->id, 'registrado_por' => $operador->id, 'metodo' => $metodo,
                'monto' => $pedido->total, 'estado' => 'completado', 'fecha_pago' => $fechaEntrega,
                'created_at' => $fechaEntrega, 'updated_at' => $fechaEntrega]);
        }
        if ($repartidor) {
            Entrega::forceCreate(['pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id, 'asignado_por' => $operador->id,
                'estado' => $entregado ? 'entregado' : 'en_camino', 'fecha_asignacion' => $creado,
                'fecha_recogida' => $creado->addMinutes(10), 'fecha_entrega_estimada' => $creado->addMinutes(45),
                'fecha_entrega_real' => $fechaEntrega, 'tiempo_minutos' => $entregado ? (int) $creado->diffInMinutes($fechaEntrega) : null,
                'calificacion' => $entregado ? mt_rand(38, 50) / 10 : null, 'created_at' => $creado, 'updated_at' => $fechaEntrega ?? $creado]);
        }
    }
}
