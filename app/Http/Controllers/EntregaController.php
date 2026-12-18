<?php

namespace App\Http\Controllers;

use App\Services\EntregaService;
use App\Services\PedidoEstadoService;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use Illuminate\Http\Request;
use App\Policies\EntregaPolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;

class EntregaController extends Controller
{
    public function index(Request $request)
    {
        $query = Entrega::with(['pedido.cliente', 'repartidor']);

        // Un repartidor solo ve sus propias entregas (F1-09)
        if (! EntregaPolicy::esPersonal($request->user())) {
            $query->whereHas('repartidor', fn ($q) => $q->where('user_id', $request->user()->id));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('repartidor_id')) {
            $query->where('repartidor_id', $request->repartidor_id);
        }
        if ($request->filled('fecha')) {
            $query->whereDate('fecha_asignacion', $request->fecha);
        }

        $entregas     = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->orderBy('nombre')->get();

        return view('entregas.index', compact('entregas', 'repartidores'));
    }

    public function asignar(Request $request, EntregaService $entregas)
    {
        $request->validate([
            'pedido_id'               => 'required|exists:pedidos,id',
            'repartidor_id'           => 'required|exists:repartidores,id',
            'fecha_entrega_estimada'  => 'nullable|date',
            'observaciones'           => 'nullable|string',
        ]);

        $pedido      = Pedido::findOrFail($request->pedido_id);
        $repartidor  = Repartidor::findOrFail($request->repartidor_id);

        // F4-03: solo pedidos confirmados (el stock ya se descontó al confirmar);
        // el pedido sigue en su estado hasta que el repartidor lo recoge.
        $entregas->asignar(
            $pedido,
            $repartidor,
            $request->filled('fecha_entrega_estimada') ? Carbon::parse($request->fecha_entrega_estimada) : null,
            $request->observaciones,
        );

        return back()->with('success', "Pedido asignado a {$repartidor->nombre_completo}.");
    }

    public function actualizarEstado(Request $request, Entrega $entrega, EntregaService $entregas)
    {
        Gate::authorize('update', $entrega);

        $request->validate([
            'estado'        => 'required|in:recogido,en_camino,entregado,fallido,devuelto',
            'observaciones' => 'nullable|string|max:500',
        ]);

        // F4-06: mismas reglas que el panel del repartidor y la API.
        $entregas->actualizarEstado($entrega, $request->estado, $request->only('observaciones'),
            $request->user(), PedidoEstadoService::ORIGEN_WEB);

        return back()->with('success', 'Entrega marcada como "' . EntregaService::texto($request->estado) . '".');
    }
}
