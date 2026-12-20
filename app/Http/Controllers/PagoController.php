<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pagos\RegistrarPagoRequest;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\PagoService;
use App\Support\Dinero;
use App\Support\Formato;
use Illuminate\Http\Request;

class PagoController extends Controller
{
    public function index(Request $request)
    {
        $query = Pago::with(['pedido.cliente', 'registradoPor']);

        if ($request->filled('metodo')) {
            $query->where('metodo', $request->metodo);
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('fecha_desde')) {
            $query->where('fecha_pago', '>=', Formato::inicioDelDia($request->fecha_desde));
        }
        if ($request->filled('fecha_hasta')) {
            $query->where('fecha_pago', '<=', Formato::finDelDia($request->fecha_hasta));
        }

        $pagos = $query->latest()->paginate(20)->withQueryString();
        $resumen = [
            'total_hoy' => Pago::whereBetween('fecha_pago', Formato::rangoDelDia())->where('estado', 'completado')->sum('monto'),
            'total_mes' => Pago::whereBetween('fecha_pago', [Formato::ahora()->startOfMonth()->utc(), Formato::ahora()->endOfMonth()->utc()])->where('estado', 'completado')->sum('monto'),
            'por_metodo' => Pago::where('estado', 'completado')
                ->selectRaw('metodo, SUM(monto) as total, COUNT(*) as cantidad')
                ->groupBy('metodo')
                ->get(),
        ];

        return view('pagos.index', compact('pagos', 'resumen'));
    }

    public function store(RegistrarPagoRequest $request, PagoService $pagos)
    {
        $datos = $request->validated();

        // F4-07: en transacción, con control de sobrepago y vuelto calculado en el servidor.
        $pedido = Pedido::findOrFail($datos['pedido_id']);
        $pago = $pagos->registrar($pedido, $datos, $request->user());

        $mensaje = __('Pago de :monto registrado.', ['monto' => Dinero::formato($pago->monto, $pedido->moneda)]);
        if ((float) $pago->vuelto > 0) {
            $mensaje .= ' '.__('Vuelto: :monto.', ['monto' => Dinero::formato($pago->vuelto, $pedido->moneda)]);
        }

        return back()->with('success', $mensaje);
    }
}
