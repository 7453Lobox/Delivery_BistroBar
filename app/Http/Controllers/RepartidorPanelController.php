<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Repartidor;
use App\Services\PedidoEstadoService;
use App\Services\EntregaService;
use Illuminate\Http\Request;

class RepartidorPanelController extends Controller
{
    /**
     * Resuelve el repartidor asociado al usuario logueado.
     */
    private function repartidorActual(): Repartidor
    {
        $rep = Repartidor::where('user_id', auth()->id())->first();
        abort_if($rep === null, 403, 'No hay un repartidor vinculado a tu cuenta.');
        return $rep;
    }

    public function index()
    {
        $rep = $this->repartidorActual();

        $entregas = Entrega::with('pedido.cliente','pedido.items')
            ->where('repartidor_id', $rep->id)
            ->whereIn('estado', ['asignado','recogido','en_camino'])
            ->latest('fecha_asignacion')
            ->get();

        $hoy = Entrega::where('repartidor_id', $rep->id)
            ->whereDate('fecha_asignacion', today())
            ->where('estado','entregado')
            ->count();

        return view('repartidor_panel.index', compact('rep', 'entregas', 'hoy'));
    }

    public function detalle(Entrega $entrega)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);
        $entrega->load('pedido.cliente','pedido.items.producto','pedido.pagos');
        return view('repartidor_panel.detalle', compact('entrega', 'rep'));
    }

    public function actualizarEstado(Request $request, Entrega $entrega, EntregaService $entregas)
    {
        $rep = $this->repartidorActual();
        abort_unless($entrega->repartidor_id === $rep->id, 403);

        $request->validate([
            'estado'        => 'required|in:' . implode(',', EntregaService::PARA_REPARTIDOR),
            'lat'           => 'nullable|numeric|between:-90,90',
            'lng'           => 'nullable|numeric|between:-180,180',
            'observaciones' => 'nullable|string|max:300',
        ]);

        // F4-06: mismas reglas que el panel de entregas y la API.
        $entregas->actualizarEstado($entrega, $request->estado, $request->only('observaciones', 'lat', 'lng'),
            $request->user(), PedidoEstadoService::ORIGEN_REPARTIDOR);

        return back()->with('success', 'Estado actualizado.');
    }

    public function ubicacion(Request $request)
    {
        $rep = $this->repartidorActual();
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);
        $rep->update([
            'lat_actual'           => $request->lat,
            'lng_actual'           => $request->lng,
            'ultima_ubicacion_at'  => now(),
        ]);
        return response()->json(['ok' => true]);
    }
}
