<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPedido;
use App\Exceptions\CuponInvalido;
use App\Exceptions\LimiteDelPlan;
use App\Exceptions\StockInsuficiente;
use App\Http\Requests\Pedidos\ActualizarPedidoRequest;
use App\Http\Requests\Pedidos\CambiarEstadoPedidoRequest;
use App\Http\Requests\Pedidos\CancelarPedidoRequest;
use App\Http\Requests\Pedidos\CrearPedidoRequest;
use App\Models\Actividad;
use App\Models\Cliente;
use App\Models\Entrega;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\Zona;
use App\Services\CuponService;
use App\Services\NotificacionService;
use App\Services\PedidoEstadoService;
use App\Services\StockService;
use App\Support\Dinero;
use App\Support\EmpresaActual;
use App\Support\Formato;
use App\Support\Impuestos;
use App\Support\Modulos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PedidoController extends Controller implements HasMiddleware
{
    /**
     * Permiso requerido por acción (F1-09). Ver el listado exige el permiso
     * "ver ..." en las rutas; crear, editar y eliminar exigen el suyo.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:crear pedidos', only: ['create', 'store']),
        ];
    }

    public function index(Request $request)
    {
        $query = Pedido::with(['cliente', 'repartidor', 'operador']);

        if ($request->filled('buscar')) {
            $b = $request->input('buscar');
            $query->where(function ($q) use ($b) {
                $q->whereBuscar(['numero'], $b)
                    ->orWhereHas('cliente', fn ($c) => $c->buscar($b));
            });
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha')) {
            $query->whereBetween('created_at', Formato::rangoDelDia($request->fecha));
        }
        if ($request->filled('repartidor_id')) {
            $query->where('repartidor_id', $request->repartidor_id);
        }

        $pedidos = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->get();

        return view('pedidos.index', compact('pedidos', 'repartidores'));
    }

    public function create()
    {
        $clientes = Cliente::activos()->orderBy('nombre')->get();
        $productos = Producto::disponibles()->with('categoria')->orderBy('nombre')->get();
        $repartidores = Repartidor::disponibles()->get();
        $zonas = Modulos::activo('zonas') ? Zona::activas()->get() : collect(); // F2-09

        return view('pedidos.create', compact('clientes', 'productos', 'repartidores', 'zonas'));
    }

    public function store(CrearPedidoRequest $request, PedidoEstadoService $estados, CuponService $cupones)
    {
        // F1-14: reglas en CrearPedidoRequest; desde aquí solo se usan datos validados.
        $v = $request->validated();

        // Precios y subtotal siempre desde la base de datos, nunca desde el formulario.
        $subtotal = 0;
        $itemsData = [];
        $cantidades = [];

        foreach ($v['items'] as $item) {
            $producto = Producto::findOrFail($item['producto_id']);

            // F4-02: solo productos a la venta
            if (! $producto->disponible || ! $producto->activo) {
                $mensaje = __('El producto ":producto" no está disponible.', ['producto' => $producto->nombre]);

                return back()->withErrors(['items' => $mensaje])->with('error', $mensaje)->withInput();
            }
            $cantidades[$producto->id] = ($cantidades[$producto->id] ?? 0) + (int) $item['cantidad'];

            $precio = $producto->precio_final;
            $sub = $precio * $item['cantidad'];
            $subtotal += $sub;
            $itemsData[] = [
                'producto_id' => $producto->id,
                'nombre_producto' => $producto->nombre,
                'precio_unitario' => $precio,
                'cantidad' => $item['cantidad'],
                'subtotal' => $sub,
                'impuesto_tasa' => $producto->impuesto_tasa, // F3-07: NULL = la de la empresa
                'notas' => $item['notas'] ?? null,
            ];
        }

        // F4-02: avisar ya si no hay stock. El descuento real (con bloqueo) se hace
        // al confirmar, porque entre crear y confirmar el stock puede cambiar.
        if ($faltantes = StockService::faltantes($cantidades)) {
            $mensaje = StockInsuficiente::para($faltantes)->getMessage();

            return back()->withErrors(['items' => $mensaje])->with('error', $mensaje)->withInput();
        }

        $subtotal = round($subtotal, 2);

        // F4-05: costo de envío y pedido mínimo desde la zona (nunca desde el formulario).
        $zona = ! empty($v['zona_id']) && Modulos::activo('zonas') ? Zona::find($v['zona_id']) : null;
        if ($zona && $subtotal < (float) $zona->monto_minimo_pedido) {
            $mensaje = __('El pedido mínimo para la zona :zona es :minimo (los productos suman :subtotal).', [
                'zona' => $zona->nombre,
                'minimo' => Dinero::formato($zona->monto_minimo_pedido),
                'subtotal' => Dinero::formato($subtotal),
            ]);

            return back()->withErrors(['zona_id' => $mensaje])->with('error', $mensaje)->withInput();
        }
        $costoDelivery = $zona ? round((float) $zona->costo_delivery, 2) : round((float) ($v['costo_delivery'] ?? 0), 2);

        $descuentoManual = round((float) ($v['descuento'] ?? 0), 2);
        $codigoCupon = trim((string) ($v['codigo_cupon'] ?? null));

        DB::beginTransaction();
        try {
            // F4-04: el cupón se valida, se calcula y se cuenta aquí, en la misma
            // transacción que crea el pedido (nunca se confía en el descuento del formulario).
            $cupon = null;
            $descuentoCupon = 0.0;
            if ($codigoCupon !== '') {
                [$cupon, $descuentoCupon] = $cupones->aplicar($codigoCupon, $subtotal, Cliente::find($v['cliente_id']));
            }

            // F0-08: el descuento no puede superar el subtotal (el total nunca queda negativo).
            $descuento = round($descuentoCupon + $descuentoManual, 2);
            if ($descuento > $subtotal) {
                DB::rollBack();
                $mensaje = $cupon
                    ? __('El descuento (cupón + manual) no puede ser mayor que el subtotal de los productos (:subtotal).', ['subtotal' => Dinero::formato($subtotal)])
                    : __('El descuento no puede ser mayor que el subtotal de los productos (:subtotal).', ['subtotal' => Dinero::formato($subtotal)]);

                return back()->withErrors(['descuento' => $mensaje])->with('error', $mensaje)->withInput();
            }
            // F3-07: impuesto de la empresa (incluido en los precios o sumado al total)
            $empresa = EmpresaActual::empresa();
            $conf = Impuestos::de($empresa);
            $calculo = Impuestos::calcular(
                array_map(fn ($i) => ['subtotal' => $i['subtotal'], 'tasa' => $i['impuesto_tasa']], $itemsData),
                $descuento, $costoDelivery, $empresa,
            );
            foreach ($calculo['tasas'] as $n => $tasa) {
                $itemsData[$n]['impuesto_tasa'] = $tasa;
            }
            $total = $calculo['total'];

            $cliente = Cliente::find($v['cliente_id']);
            $pedido = Pedido::create([
                'numero' => Pedido::generarNumero(),
                'cliente_id' => $v['cliente_id'],
                'user_id' => auth()->id(),
                'direccion_entrega' => $v['direccion_entrega'],
                'referencia_entrega' => ($v['referencia_entrega'] ?? null),
                'distrito_entrega' => ($v['distrito_entrega'] ?? null) ?: $zona?->distrito,
                'ciudad_entrega' => ($v['ciudad_entrega'] ?? null) ?: $cliente?->ciudad,
                'codigo_postal_entrega' => ($v['codigo_postal_entrega'] ?? null) ?: $cliente?->codigo_postal,
                'zona_id' => $zona?->id,
                'tipo_pago' => $v['tipo_pago'],
                'estado_pago' => 'pendiente',
                'costo_delivery' => $costoDelivery,
                'descuento' => $descuento,
                'cupon_id' => $cupon?->id,
                'codigo_cupon' => $cupon?->codigo,
                'subtotal' => $subtotal,
                'impuesto' => $calculo['impuesto'],
                'impuesto_nombre' => $conf['activo'] ? $conf['nombre'] : null,
                'impuesto_tasa' => $conf['activo'] ? $conf['tasa'] : null,
                'precios_con_impuesto' => $conf['activo'] ? $conf['incluido'] : null,
                'total' => $total,
                'notas' => ($v['notas'] ?? null),
                'fecha_programada' => Formato::desdeCampo($v['fecha_programada'] ?? null), // F3-03: hora local → UTC
            ]);

            foreach ($itemsData as $item) {
                $item['pedido_id'] = $pedido->id;
                PedidoItem::create($item);
            }

            $estados->registrarCreacion($pedido);

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', __('Pedido :numero creado exitosamente.', ['numero' => $pedido->numero]));
        } catch (CuponInvalido $e) {
            DB::rollBack();

            return back()->withErrors(['codigo_cupon' => $e->getMessage()])->with('error', $e->getMessage())->withInput();
        } catch (LimiteDelPlan $e) {
            DB::rollBack(); // F2-10: se llegó al tope de pedidos del mes

            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            report($e); // F4-08: queda en el log; al usuario no se le muestran detalles internos

            return back()->with('error', __('No se pudo crear el pedido por un error interno. Quedó registrado; intenta de nuevo.'))->withInput();
        }
    }

    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'repartidor', 'operador', 'items.producto', 'entregas.repartidor', 'pagos', 'historialEstados.usuario', 'zona']);
        $repartidores = Repartidor::disponibles()->get();

        // Historial desde la bitácora: el pedido, sus pagos y sus entregas
        $historial = Actividad::with(['causer', 'subject'])
            ->where(function ($q) use ($pedido) {
                $q->where(fn ($w) => $w->where('subject_type', Pedido::class)->where('subject_id', $pedido->id))
                    ->orWhere(fn ($w) => $w->where('subject_type', Pago::class)->whereIn('subject_id', $pedido->pagos->pluck('id')))
                    ->orWhere(fn ($w) => $w->where('subject_type', Entrega::class)->whereIn('subject_id', $pedido->entregas->pluck('id')));
            })
            ->latest('id')->limit(50)->get();

        return view('pedidos.show', compact('pedido', 'repartidores', 'historial'));
    }

    public function edit(Pedido $pedido)
    {
        if (Gate::denies('update', $pedido)) {
            return back()->with('error', __('No tienes permiso para editar este pedido o ya está cerrado.'));
        }
        $clientes = Cliente::activos()->orderBy('nombre')->get();
        $productos = Producto::disponibles()->with('categoria')->get();
        $repartidores = Repartidor::where('activo', true)->get();

        return view('pedidos.edit', compact('pedido', 'clientes', 'productos', 'repartidores'));
    }

    public function update(ActualizarPedidoRequest $request, Pedido $pedido)
    {
        Gate::authorize('update', $pedido);

        // El estado ya no se edita aquí: solo con "Cambiar estado" (F4-01), que
        // valida la transición. El repartidor tampoco: solo con "Asignar repartidor"
        // (F4-03), que crea la entrega y exige un pedido confirmado.
        $datos = $request->validated();
        if (array_key_exists('fecha_programada', $datos)) {
            $datos['fecha_programada'] = Formato::desdeCampo($datos['fecha_programada']); // F3-03: hora local → UTC
        }

        $pedido->update($datos);

        return back()->with('success', __('Pedido actualizado correctamente.'));
    }

    public function cambiarEstado(CambiarEstadoPedidoRequest $request, Pedido $pedido, PedidoEstadoService $estados)
    {
        if (Gate::denies('update', $pedido)) {
            return response()->json(['success' => false, 'message' => __('No tienes permiso para cambiar el estado de este pedido.')], 403);
        }

        $datos = $request->validated();

        // Si la transición no es válida lanza TransicionInvalida → 422 con el motivo.
        $estados->cambiar($pedido, $datos['estado'], $datos['motivo'] ?? null);

        return response()->json(['success' => true, 'estado' => $pedido->estado_texto]);
    }

    public function notificarWhatsapp(Pedido $pedido)
    {
        $datos = app(NotificacionService::class)->whatsappPedido($pedido);

        return response()->json($datos);
    }

    public function destroy(CancelarPedidoRequest $request, Pedido $pedido, PedidoEstadoService $estados)
    {
        if (Gate::denies('delete', $pedido)) {
            return back()->with('error', __('No tienes permiso para cancelar este pedido, o está en camino o ya terminó.'));
        }

        $estados->cambiar($pedido, EstadoPedido::Cancelado, $request->validated('motivo'));

        return redirect()->route('pedidos.index')->with('success', __('Pedido cancelado.'));
    }
}
