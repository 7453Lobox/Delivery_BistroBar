<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Support\Formato;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function index()
    {
        return view('reportes.index');
    }

    public function ventas(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);
        $rango = [$desde->utc(), $hasta->utc()];

        $pedidos = Pedido::with(['cliente', 'repartidor'])
            ->whereBetween('created_at', $rango)
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->get();

        $resumen = [
            'total_pedidos' => $pedidos->count(),
            'pedidos_entregados' => $pedidos->where('estado', 'entregado')->count(),
            'pedidos_cancelados' => $pedidos->where('estado', 'cancelado')->count(),
            'total_ingresos' => $pedidos->where('estado', 'entregado')->sum('total'),
            'ticket_promedio' => $pedidos->where('estado', 'entregado')->avg('total') ?? 0,
            'total_delivery' => $pedidos->where('estado', 'entregado')->sum('costo_delivery'),
        ];

        // Agrupar por día
        $porDia = $pedidos->where('estado', 'entregado')
            ->groupBy(fn ($p) => Formato::fecha($p->created_at))
            ->map(fn ($g) => ['cantidad' => $g->count(), 'ingresos' => $g->sum('total')]);

        return view('reportes.ventas', compact('pedidos', 'resumen', 'porDia', 'desde', 'hasta'));
    }

    public function repartidores(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);
        $rango = [$desde->utc(), $hasta->utc()];

        $repartidores = Repartidor::withCount(['entregas as entregas_periodo' => function ($q) use ($rango) {
            $q->whereBetween('created_at', $rango)->where('estado', 'entregado');
        }])
            ->with(['entregas' => function ($q) use ($rango) {
                $q->whereBetween('created_at', $rango)->where('estado', 'entregado');
            }])
            ->get()
            ->map(function ($r) {
                $r->tiempo_promedio = $r->entregas->avg('tiempo_minutos');
                $r->calificacion_prom = $r->entregas->whereNotNull('calificacion')->avg('calificacion');

                return $r;
            })
            ->sortByDesc('entregas_periodo');

        return view('reportes.repartidores', compact('repartidores', 'desde', 'hasta'));
    }

    public function clientes(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);
        $rango = [$desde->utc(), $hasta->utc()];

        $clientes = Cliente::withCount(['pedidos as pedidos_periodo' => function ($q) use ($rango) {
            $q->whereBetween('created_at', $rango);
        }])
            ->withSum(['pedidos as gasto_periodo' => function ($q) use ($rango) {
                $q->whereBetween('created_at', $rango)->where('estado', 'entregado');
            }], 'total')
            // whereHas y no having(): HAVING sin GROUP BY no es SQL estándar (SQLite lo rechaza)
            ->whereHas('pedidos', fn ($q) => $q->whereBetween('created_at', $rango))
            ->orderByDesc('gasto_periodo')
            ->get();

        return view('reportes.clientes', compact('clientes', 'desde', 'hasta'));
    }

    /**
     * F3-03: período del reporte en días de la empresa (por defecto, este mes
     * hasta hoy). Devuelve inicio y fin en hora local; para consultar, ->utc().
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function periodo(Request $request): array
    {
        $zona = Formato::zona();
        $desde = $request->filled('desde') ? CarbonImmutable::parse($request->desde, $zona) : Formato::ahora()->startOfMonth();
        $hasta = $request->filled('hasta') ? CarbonImmutable::parse($request->hasta, $zona) : Formato::ahora();

        return [$desde->startOfDay(), $hasta->endOfDay()];
    }
}
