<?php

namespace App\Http\Controllers;

use App\Http\Requests\Entregas\EstadoEntregaRepartidorRequest;
use App\Http\Requests\Entregas\UbicacionRequest;
use App\Models\Entrega;
use App\Models\Repartidor;
use App\Services\EntregaService;
use App\Services\PedidoEstadoService;
use App\Support\Formato;

class RepartidorPanelController extends Controller
{
    /**
     * Resuelve el repartidor asociado al usuario logueado.
     */
    private function repartidorActual(): Repartidor
    {
        $rep = Repartidor::where('user_id', auth()->id())->first();
        abort_if($rep === null, 403, __('No hay un repartidor vinculado a tu cuenta.'));

        return $rep;
    }

    public function index()
    {
        $rep = $this->repartidorActual();

        $entregas = Entrega::with('pedido.cliente', 'pedido.items')
            ->where('repartidor_id', $rep->id)
            ->whereIn('estado', ['asignado', 'recogido', 'en_camino'])
            ->latest('fecha_asignacion')
            ->get();

        $hoy = Entrega::where('repartidor_id', $rep->id)
            ->whereBetween('fecha_asignacion', Formato::rangoDelDia())
            ->where('estado', 'entregado')
            ->count();

        return view('repartidor_panel.index', compact('rep', 'entregas', 'hoy'));
    }

    public function detalle(Entrega $entrega)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);
        $entrega->load('pedido.cliente', 'pedido.items.producto', 'pedido.pagos');

        return view('repartidor_panel.detalle', compact('entrega', 'rep'));
    }

    public function actualizarEstado(EstadoEntregaRepartidorRequest $request, Entrega $entrega, EntregaService $entregas)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);

        $v = $request->validated();

        // F4-06: mismas reglas que el panel de entregas y la API.
        $entregas->actualizarEstado($entrega, $v['estado'], array_intersect_key($v, array_flip(['observaciones', 'lat', 'lng'])),
            $request->user(), PedidoEstadoService::ORIGEN_REPARTIDOR);

        return back()->with('success', __('Estado actualizado.'));
    }

    public function ubicacion(UbicacionRequest $request)
    {
        $rep = $this->repartidorActual();
        $v = $request->validated();
        $rep->update([
            'lat_actual' => $v['lat'],
            'lng_actual' => $v['lng'],
            'ultima_ubicacion_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }
}
