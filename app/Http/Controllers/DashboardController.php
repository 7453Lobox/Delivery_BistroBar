<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Support\Formato;
use App\Support\Modulos;

class DashboardController extends Controller
{
    public function index()
    {
        // F3-03: "hoy" y "este mes" son días de la empresa, no de UTC
        $hoy = Formato::rangoDelDia();
        $ahora = Formato::ahora();
        $mes = [$ahora->startOfMonth()->utc(), $ahora->endOfMonth()->utc()];

        // KPIs principales
        $kpis = [
            'pedidos_hoy' => Pedido::whereBetween('created_at', $hoy)->count(),
            'pedidos_pendientes' => Pedido::whereIn('estado', ['pendiente', 'confirmado', 'preparando'])->count(),
            'en_camino' => Pedido::where('estado', 'en_camino')->count(),
            'entregados_hoy' => Pedido::whereBetween('created_at', $hoy)->where('estado', 'entregado')->count(),
            'ingresos_hoy' => Pago::whereBetween('created_at', $hoy)->where('estado', 'completado')->sum('monto'),
            'ingresos_mes' => Pago::whereBetween('created_at', $mes)->where('estado', 'completado')->sum('monto'),
            'clientes_total' => Cliente::activos()->count(),
            'repartidores_disp' => Repartidor::disponibles()->count(),
        ];

        // Pedidos últimos 7 días (para gráfica)
        $pedidos7dias = [];
        $labels7dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = $ahora->subDays($i);
            $labels7dias[] = $fecha->format('d/m');
            $pedidos7dias[] = Pedido::whereBetween('created_at', Formato::rangoDelDia($fecha->toDateString()))->count();
        }

        // Ingresos últimos 7 días
        $ingresos7dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = $ahora->subDays($i);
            $ingresos7dias[] = Pago::whereBetween('created_at', Formato::rangoDelDia($fecha->toDateString()))->where('estado', 'completado')->sum('monto');
        }

        // Distribución de estados de pedidos
        $estadosPedidos = Pedido::selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->toArray();

        // Últimos pedidos
        $ultimosPedidos = Pedido::with(['cliente', 'repartidor'])
            ->latest()
            ->limit(8)
            ->get();

        // Top repartidores del mes
        $topRepartidores = Repartidor::withCount(['entregas' => function ($q) use ($mes) {
            $q->whereBetween('created_at', $mes)->where('estado', 'entregado');
        }])
            ->orderByDesc('entregas_count')
            ->limit(5)
            ->get();

        // Productos con stock bajo / agotados (módulo inventario; F2-09: sin él, nada)
        $stockBajo = ! Modulos::activo('inventario') ? collect() : Producto::with('categoria')
            ->whereColumn('stock', '<=', 'stock_minimo')
            ->where('controla_stock', true) // F4-02: los hechos al momento no avisan
            ->where('activo', true)
            ->orderBy('stock')
            ->limit(8)
            ->get();

        return view('dashboard.index', compact(
            'kpis', 'labels7dias', 'pedidos7dias', 'ingresos7dias',
            'estadosPedidos', 'ultimosPedidos', 'topRepartidores', 'stockBajo'
        ));
    }
}
