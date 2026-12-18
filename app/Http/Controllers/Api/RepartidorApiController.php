<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entrega;
use App\Models\Repartidor;
use App\Services\PedidoEstadoService;
use App\Services\EntregaService;
use Illuminate\Http\Request;

class RepartidorApiController extends Controller
{
    private function rep(Request $request): Repartidor
    {
        $rep = Repartidor::where('user_id', $request->user()->id)->first();
        abort_if($rep === null, 403, 'Tu usuario no está vinculado a un repartidor.');
        return $rep;
    }

    public function entregas(Request $request)
    {
        $rep = $this->rep($request);
        $items = Entrega::with('pedido.cliente','pedido.items')
            ->where('repartidor_id', $rep->id)
            ->whereIn('estado', $request->input('estado_in', ['asignado','recogido','en_camino']))
            ->latest('fecha_asignacion')
            ->get()
            ->map(fn($e) => [
                'id'        => $e->id,
                'estado'    => $e->estado,
                'asignada'  => $e->fecha_asignacion?->toIso8601String(),
                'pedido'    => [
                    'numero'    => $e->pedido->numero,
                    'total'     => $e->pedido->total,
                    'tipo_pago' => $e->pedido->tipo_pago,
                    'direccion' => $e->pedido->direccion_entrega,
                    'referencia'=> $e->pedido->referencia_entrega,
                    'cliente'   => [
                        'nombre'   => $e->pedido->cliente->nombre,
                        'telefono' => $e->pedido->cliente->telefono,
                    ],
                    'items'     => $e->pedido->items->map(fn($i) => [
                        'cantidad' => $i->cantidad,
                        'producto' => $i->nombre_producto,
                        'subtotal' => $i->subtotal,
                        'notas'    => $i->notas,
                    ]),
                ],
            ]);
        return response()->json(['data' => $items]);
    }

    public function actualizarEntrega(Request $request, Entrega $entrega, EntregaService $entregas)
    {
        $rep = $this->rep($request);
        abort_unless($entrega->repartidor_id === $rep->id, 403);

        $request->validate([
            'estado'        => 'required|in:' . implode(',', EntregaService::PARA_REPARTIDOR),
            'lat'           => 'nullable|numeric|between:-90,90',
            'lng'           => 'nullable|numeric|between:-180,180',
            'observaciones' => 'nullable|string|max:300',
        ]);

        // F4-06: mismas reglas que el panel. Un cambio inválido responde 422 y no guarda nada.
        $entrega = $entregas->actualizarEstado($entrega, $request->estado, $request->only('observaciones', 'lat', 'lng'),
            $request->user(), PedidoEstadoService::ORIGEN_API);

        return response()->json(['ok' => true, 'estado' => $entrega->estado]);
    }

    public function ubicacion(Request $request)
    {
        $rep = $this->rep($request);
        $request->validate(['lat' => 'required|numeric', 'lng' => 'required|numeric']);
        $rep->update([
            'lat_actual'          => $request->lat,
            'lng_actual'          => $request->lng,
            'ultima_ubicacion_at' => now(),
        ]);
        return response()->json(['ok' => true]);
    }
}
