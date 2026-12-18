<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPedido;
use App\Services\PedidoEstadoService;
use Illuminate\Support\Facades\DB;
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

    public function asignar(Request $request, PedidoEstadoService $estados)
    {
        $request->validate([
            'pedido_id'               => 'required|exists:pedidos,id',
            'repartidor_id'           => 'required|exists:repartidores,id',
            'fecha_entrega_estimada'  => 'nullable|date',
            'observaciones'           => 'nullable|string',
        ]);

        $pedido      = Pedido::findOrFail($request->pedido_id);
        $repartidor  = Repartidor::findOrFail($request->repartidor_id);

        DB::transaction(function () use ($request, $pedido, $repartidor, $estados) {
            // El pedido pasa a "en camino" por la máquina de estados (F4-01): un pedido
            // pendiente se rechaza, así no se salta la confirmación ni el descuento de stock.
            // Si ya va en camino (cambio de repartidor), el estado no se toca.
            if ($pedido->estado !== EstadoPedido::EnCamino->value) {
                $estados->cambiar($pedido, EstadoPedido::EnCamino);
            }

            Entrega::create([
                'pedido_id'              => $pedido->id,
                'repartidor_id'          => $repartidor->id,
                'asignado_por'           => auth()->id(),
                'estado'                 => 'asignado',
                'fecha_asignacion'       => now(),
                'fecha_entrega_estimada' => $request->fecha_entrega_estimada ?? Carbon::now()->addMinutes(45),
                'observaciones'          => $request->observaciones,
            ]);

            $pedido->update(['repartidor_id' => $repartidor->id]);
            $repartidor->update(['estado' => 'ocupado']);
        });

        return back()->with('success', "Pedido asignado a {$repartidor->nombre_completo}.");
    }

    public function actualizarEstado(Request $request, Entrega $entrega, PedidoEstadoService $estados)
    {
        Gate::authorize('update', $entrega);

        $request->validate([
            'estado'       => 'required|in:asignado,recogido,en_camino,entregado,fallido,devuelto',
            'observaciones'=> 'nullable|string',
        ]);

        $datos = ['estado' => $request->estado, 'observaciones' => $request->observaciones];

        if ($request->estado === 'recogido') {
            $datos['fecha_recogida'] = now();
        } elseif ($request->estado === 'entregado') {
            $datos['fecha_entrega_real'] = now();
            $minutos = $entrega->fecha_asignacion
                ? $entrega->fecha_asignacion->diffInMinutes(now())
                : null;
            $datos['tiempo_minutos'] = $minutos;
        }

        DB::transaction(function () use ($request, $entrega, $datos, $estados) {
            $entrega->update($datos);

            // El pedido cambia por la máquina de estados (F4-01); si la transición
            // no es válida se deshace también el cambio de la entrega.
            if ($entrega->pedido) {
                $estados->sincronizarDesdeEntrega($entrega->pedido, $request->estado, null, PedidoEstadoService::ORIGEN_WEB);
            }

            if ($request->estado === 'entregado') {
                $entrega->repartidor->update(['estado' => 'disponible']);
                $entrega->repartidor->increment('total_entregas');
            } elseif (in_array($request->estado, ['fallido', 'devuelto'])) {
                $entrega->repartidor->update(['estado' => 'disponible']);
            }
        });

        return back()->with('success', 'Estado de entrega actualizado.');
    }
}
