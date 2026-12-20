<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pagos\RegistrarPagoRequest;
use App\Models\Pago;
use App\Models\Pedido;
use App\Services\PagoService;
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
        $pago = $pagos->registrar(Pedido::findOrFail($datos['pedido_id']), $datos, $request->user());

        $mensaje = __('Pago de S/ :monto registrado.', ['monto' => number_format((float) $pago->monto, 2)]);
        if ((float) $pago->vuelto > 0) {
            $mensaje .= ' '.__('Vuelto: S/ :monto.', ['monto' => number_format((float) $pago->vuelto, 2)]);
        }

        return back()->with('success', $mensaje);
    }
}
