<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Entregas\EstadoEntregaRepartidorRequest;
use App\Http\Requests\Entregas\UbicacionRequest;
use App\Http\Resources\EntregaResource;
use App\Models\Entrega;
use App\Models\Repartidor;
use App\Services\EntregaService;
use App\Services\PedidoEstadoService;
use App\Support\Paginacion;
use Illuminate\Http\Request;

class RepartidorApiController extends Controller
{
    private function rep(Request $request): Repartidor
    {
        $rep = Repartidor::where('user_id', $request->user()->id)->first();
        abort_if($rep === null, 403, __('Tu usuario no está vinculado a un repartidor.'));

        return $rep;
    }

    public function entregas(Request $request)
    {
        $rep = $this->rep($request);

        // ?estado_in[]=... solo admite estados conocidos; por defecto, las abiertas.
        $pedidos = array_filter((array) $request->input('estado_in', []), 'is_string');
        $estados = array_values(array_intersect($pedidos, array_keys(EntregaService::TEXTOS)))
            ?: EntregaService::ABIERTAS;

        $entregas = Entrega::with('pedido.cliente', 'pedido.items')
            ->where('repartidor_id', $rep->id)
            ->whereIn('estado', $estados)
            ->latest('fecha_asignacion')
            ->paginate(Paginacion::porPagina($request))
            ->withQueryString();

        return EntregaResource::collection($entregas);
    }

    public function actualizarEntrega(EstadoEntregaRepartidorRequest $request, Entrega $entrega, EntregaService $entregas)
    {
        $rep = $this->rep($request);
        abort_unless($entrega->repartidor_id === $rep->id, 403);

        $v = $request->validated();

        // F4-06: mismas reglas que el panel. Un cambio inválido responde 422 y no guarda nada.
        $entrega = $entregas->actualizarEstado($entrega, $v['estado'], array_intersect_key($v, array_flip(['observaciones', 'lat', 'lng'])),
            $request->user(), PedidoEstadoService::ORIGEN_API);

        return response()->json(['ok' => true, 'estado' => $entrega->estado]);
    }

    public function ubicacion(UbicacionRequest $request)
    {
        $rep = $this->rep($request);
        $v = $request->validated();
        $rep->update([
            'lat_actual' => $v['lat'],
            'lng_actual' => $v['lng'],
            'ultima_ubicacion_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }
}
