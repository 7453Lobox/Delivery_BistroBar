<?php

namespace App\Http\Controllers;

use App\Http\Requests\Entregas\AsignarEntregaRequest;
use App\Http\Requests\Entregas\EstadoEntregaRequest;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Policies\EntregaPolicy;
use App\Services\EntregaService;
use App\Services\PedidoEstadoService;
use App\Support\Formato;
use Illuminate\Http\Request;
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
            $query->whereBetween('fecha_asignacion', Formato::rangoDelDia($request->fecha));
        }

        $entregas = $query->latest()->paginate(20)->withQueryString();
        $repartidores = Repartidor::activos()->orderBy('nombre')->get();

        return view('entregas.index', compact('entregas', 'repartidores'));
    }

    public function asignar(AsignarEntregaRequest $request, EntregaService $entregas)
    {
        $v = $request->validated();
        $pedido = Pedido::findOrFail($v['pedido_id']);
        $repartidor = Repartidor::findOrFail($v['repartidor_id']);

        // F4-03: solo pedidos confirmados (el stock ya se descontó al confirmar);
        // el pedido sigue en su estado hasta que el repartidor lo recoge.
        $entregas->asignar(
            $pedido,
            $repartidor,
            Formato::desdeCampo($v['fecha_entrega_estimada'] ?? null), // F3-03: hora local de la empresa → UTC
            $v['observaciones'] ?? null,
        );

        return back()->with('success', __('Pedido asignado a :repartidor.', ['repartidor' => $repartidor->nombre_completo]));
    }

    public function actualizarEstado(EstadoEntregaRequest $request, Entrega $entrega, EntregaService $entregas)
    {
        Gate::authorize('update', $entrega);
        $v = $request->validated();

        // F4-06: mismas reglas que el panel del repartidor y la API.
        $entregas->actualizarEstado($entrega, $v['estado'], array_intersect_key($v, ['observaciones' => 1]),
            $request->user(), PedidoEstadoService::ORIGEN_WEB);

        return back()->with('success', __('Entrega marcada como ":estado".', ['estado' => EntregaService::texto($v['estado'])]));
    }
}
