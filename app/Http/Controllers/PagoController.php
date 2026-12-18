<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\Pedido;
use App\Services\PagoService;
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
            $query->whereDate('fecha_pago', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_pago', '<=', $request->fecha_hasta);
        }

        $pagos = $query->latest()->paginate(20)->withQueryString();
        $resumen = [
            'total_hoy' => Pago::whereDate('fecha_pago', today())->where('estado', 'completado')->sum('monto'),
            'total_mes' => Pago::whereMonth('fecha_pago', now()->month)->where('estado', 'completado')->sum('monto'),
            'por_metodo' => Pago::where('estado', 'completado')
                ->selectRaw('metodo, SUM(monto) as total, COUNT(*) as cantidad')
                ->groupBy('metodo')
                ->get(),
        ];

        return view('pagos.index', compact('pagos', 'resumen'));
    }

    public function store(Request $request, PagoService $pagos)
    {
        $datos = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'metodo' => 'required|in:efectivo,tarjeta,transferencia,yape,plin,otro',
            'monto' => 'required|numeric|min:0.01|max:99999999',
            'recibido' => 'nullable|numeric|min:0|max:99999999',
            'referencia' => 'nullable|string|max:60',
            'comprobante_tipo' => 'nullable|in:boleta,factura,ninguno',
            'comprobante_numero' => 'nullable|string|max:30',
            'notas' => 'nullable|string|max:500',
        ]);

        // F4-07: en transacción, con control de sobrepago y vuelto calculado en el servidor.
        $pago = $pagos->registrar(Pedido::findOrFail($datos['pedido_id']), $datos, $request->user());

        $mensaje = 'Pago de S/ '.number_format((float) $pago->monto, 2).' registrado.';
        if ((float) $pago->vuelto > 0) {
            $mensaje .= ' Vuelto: S/ '.number_format((float) $pago->vuelto, 2).'.';
        }

        return back()->with('success', $mensaje);
    }
}
