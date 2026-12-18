<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

use App\Enums\EstadoPedido;
use App\Exceptions\CuponInvalido;
use App\Exceptions\StockInsuficiente;
use App\Services\CuponService;
use App\Services\PedidoEstadoService;
use App\Services\StockService;
use Illuminate\Validation\Rule;
use App\Models\Pedido;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\PedidoItem;
use App\Models\Zona;
use Illuminate\Http\Request;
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
            $b = $request->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('numero', 'like', "%{$b}%")
                  ->orWhereHas('cliente', fn($c) => $c->where('nombre', 'like', "%{$b}%")->orWhere('telefono', 'like', "%{$b}%"));
            });
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha')) {
            $query->whereDate('created_at', $request->fecha);
        }
        if ($request->filled('repartidor_id')) {
            $query->where('repartidor_id', $request->repartidor_id);
        }

        $pedidos      = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->get();

        return view('pedidos.index', compact('pedidos', 'repartidores'));
    }

    public function create()
    {
        $clientes     = Cliente::activos()->orderBy('nombre')->get();
        $productos    = Producto::disponibles()->with('categoria')->orderBy('nombre')->get();
        $repartidores = Repartidor::disponibles()->get();
        $zonas        = Zona::activas()->get();

        return view('pedidos.create', compact('clientes', 'productos', 'repartidores', 'zonas'));
    }

    public function store(Request $request, PedidoEstadoService $estados, CuponService $cupones)
    {
        $request->validate([
            'cliente_id'        => 'required|exists:clientes,id',
            'direccion_entrega' => 'required|string',
            'tipo_pago'         => 'required|in:efectivo,tarjeta,transferencia,yape,plin',
            // F4-05: con zonas activas el costo sale de la zona; sin zonas se escribe a mano.
            'zona_id'           => [Zona::activas()->exists() ? 'required' : 'nullable', Rule::exists('zonas', 'id')->where('activo', true)],
            'costo_delivery'    => 'nullable|numeric|min:0',
            'descuento'         => 'nullable|numeric|min:0',
            'codigo_cupon'      => 'nullable|string|max:30',
            'items'             => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.cantidad'    => 'required|integer|min:1',
        ]);

        // Precios y subtotal siempre desde la base de datos, nunca desde el formulario.
        $subtotal = 0;
        $itemsData = [];
        $cantidades = [];

        foreach ($request->items as $item) {
            $producto = Producto::findOrFail($item['producto_id']);

            // F4-02: solo productos a la venta
            if (! $producto->disponible || ! $producto->activo) {
                $mensaje = "El producto \"{$producto->nombre}\" no está disponible.";

                return back()->withErrors(['items' => $mensaje])->with('error', $mensaje)->withInput();
            }
            $cantidades[$producto->id] = ($cantidades[$producto->id] ?? 0) + (int) $item['cantidad'];

            $precio   = $producto->precio_final;
            $sub      = $precio * $item['cantidad'];
            $subtotal += $sub;
            $itemsData[] = [
                'producto_id'    => $producto->id,
                'nombre_producto'=> $producto->nombre,
                'precio_unitario'=> $precio,
                'cantidad'       => $item['cantidad'],
                'subtotal'       => $sub,
                'notas'          => $item['notas'] ?? null,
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
        $zona = $request->zona_id ? Zona::find($request->zona_id) : null;
        if ($zona && $subtotal < (float) $zona->monto_minimo_pedido) {
            $mensaje = "El pedido mínimo para la zona {$zona->nombre} es S/ "
                . number_format((float) $zona->monto_minimo_pedido, 2) . ' (los productos suman S/ ' . number_format($subtotal, 2) . ').';

            return back()->withErrors(['zona_id' => $mensaje])->with('error', $mensaje)->withInput();
        }
        $costoDelivery = $zona ? round((float) $zona->costo_delivery, 2) : round((float) ($request->costo_delivery ?? 0), 2);

        $descuentoManual = round((float) ($request->descuento ?? 0), 2);
        $codigoCupon = trim((string) $request->codigo_cupon);

        DB::beginTransaction();
        try {
            // F4-04: el cupón se valida, se calcula y se cuenta aquí, en la misma
            // transacción que crea el pedido (nunca se confía en el descuento del formulario).
            $cupon = null;
            $descuentoCupon = 0.0;
            if ($codigoCupon !== '') {
                [$cupon, $descuentoCupon] = $cupones->aplicar($codigoCupon, $subtotal, Cliente::find($request->cliente_id));
            }

            // F0-08: el descuento no puede superar el subtotal (el total nunca queda negativo).
            $descuento = round($descuentoCupon + $descuentoManual, 2);
            if ($descuento > $subtotal) {
                DB::rollBack();
                $mensaje = 'El descuento' . ($cupon ? ' (cupón + manual)' : '') . ' no puede ser mayor que el subtotal de los productos ('
                    . number_format($subtotal, 2) . ').';

                return back()->withErrors(['descuento' => $mensaje])->with('error', $mensaje)->withInput();
            }
            $total = $subtotal + $costoDelivery - $descuento;

            $pedido = Pedido::create([
                'numero'             => Pedido::generarNumero(),
                'cliente_id'         => $request->cliente_id,
                'user_id'            => auth()->id(),
                'direccion_entrega'  => $request->direccion_entrega,
                'referencia_entrega' => $request->referencia_entrega,
                'distrito_entrega'   => $request->distrito_entrega ?: $zona?->distrito,
                'zona_id'            => $zona?->id,
                'tipo_pago'          => $request->tipo_pago,
                'estado_pago'        => 'pendiente',
                'costo_delivery'     => $costoDelivery,
                'descuento'          => $descuento,
                'cupon_id'           => $cupon?->id,
                'codigo_cupon'       => $cupon?->codigo,
                'subtotal'           => $subtotal,
                'total'              => $total,
                'notas'              => $request->notas,
                'fecha_programada'   => $request->fecha_programada,
            ]);

            foreach ($itemsData as $item) {
                $item['pedido_id'] = $pedido->id;
                PedidoItem::create($item);
            }

            $estados->registrarCreacion($pedido);

            DB::commit();

            return redirect()->route('pedidos.show', $pedido)
                ->with('success', "Pedido {$pedido->numero} creado exitosamente.");
        } catch (CuponInvalido $e) {
            DB::rollBack();

            return back()->withErrors(['codigo_cupon' => $e->getMessage()])->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            report($e); // F4-08: queda en el log; al usuario no se le muestran detalles internos

            return back()->with('error', 'No se pudo crear el pedido por un error interno. Quedó registrado; intenta de nuevo.')->withInput();
        }
    }

    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'repartidor', 'operador', 'items.producto', 'entregas.repartidor', 'pagos', 'historialEstados.usuario', 'zona']);
        $repartidores = Repartidor::disponibles()->get();

        // Historial desde la bitácora: el pedido, sus pagos y sus entregas
        $historial = \App\Models\Actividad::with(['causer', 'subject'])
            ->where(function ($q) use ($pedido) {
                $q->where(fn ($w) => $w->where('subject_type', Pedido::class)->where('subject_id', $pedido->id))
                  ->orWhere(fn ($w) => $w->where('subject_type', \App\Models\Pago::class)->whereIn('subject_id', $pedido->pagos->pluck('id')))
                  ->orWhere(fn ($w) => $w->where('subject_type', \App\Models\Entrega::class)->whereIn('subject_id', $pedido->entregas->pluck('id')));
            })
            ->latest('id')->limit(50)->get();

        return view('pedidos.show', compact('pedido', 'repartidores', 'historial'));
    }

    public function edit(Pedido $pedido)
    {
        if (Gate::denies('update', $pedido)) {
            return back()->with('error', 'No tienes permiso para editar este pedido o ya está cerrado.');
        }
        $clientes     = Cliente::activos()->orderBy('nombre')->get();
        $productos    = Producto::disponibles()->with('categoria')->get();
        $repartidores = Repartidor::where('activo', true)->get();
        return view('pedidos.edit', compact('pedido', 'clientes', 'productos', 'repartidores'));
    }

    public function update(Request $request, Pedido $pedido)
    {
        Gate::authorize('update', $pedido);

        // El estado ya no se edita aquí: solo con "Cambiar estado" (F4-01), que
        // valida la transición. El repartidor tampoco: solo con "Asignar repartidor"
        // (F4-03), que crea la entrega y exige un pedido confirmado.
        $datos = $request->validate([
            'notas'            => 'nullable|string',
            'fecha_programada' => 'nullable|date',
        ]);

        $pedido->update($datos);

        return back()->with('success', 'Pedido actualizado correctamente.');
    }

    public function cambiarEstado(Request $request, Pedido $pedido, PedidoEstadoService $estados)
    {
        if (Gate::denies('update', $pedido)) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cambiar el estado de este pedido.'], 403);
        }

        $datos = $request->validate([
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
            'motivo' => 'nullable|string|max:500',
        ]);

        // Si la transición no es válida lanza TransicionInvalida → 422 con el motivo.
        $estados->cambiar($pedido, $datos['estado'], $datos['motivo'] ?? null);

        return response()->json(['success' => true, 'estado' => $pedido->estado_texto]);
    }

    public function notificarWhatsapp(Pedido $pedido)
    {
        $datos = app(\App\Services\NotificacionService::class)->whatsappPedido($pedido);
        return response()->json($datos);
    }

    public function destroy(Request $request, Pedido $pedido, PedidoEstadoService $estados)
    {
        if (Gate::denies('delete', $pedido)) {
            return back()->with('error', 'No tienes permiso para cancelar este pedido, o está en camino o ya terminó.');
        }

        $request->validate(['motivo' => 'required|string|max:500'], [
            'motivo.required' => 'Indica el motivo de la cancelación.',
        ]);

        $estados->cambiar($pedido, EstadoPedido::Cancelado, $request->motivo);

        return redirect()->route('pedidos.index')->with('success', 'Pedido cancelado.');
    }
}
