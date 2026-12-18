<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

use App\Models\Producto;
use App\Models\MovimientoStock;
use App\Services\StockService;
use Illuminate\Http\Request;

class InventarioController extends Controller implements HasMiddleware
{
    /**
     * Permiso requerido por acción (F1-09). Ver el listado exige el permiso
     * "ver ..." en las rutas; crear, editar y eliminar exigen el suyo.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:editar productos', only: ['ajustar']),
        ];
    }

    public function index(Request $request)
    {
        $productos = Producto::with('categoria')
            ->when($request->buscar, fn($q,$b) => $q->where(fn($s) => $s->where('nombre','like',"%$b%")->orWhere('codigo','like',"%$b%")))
            ->when($request->filtro === 'bajo', fn($q) => $q->where('controla_stock', true)->whereColumn('stock', '<=', 'stock_minimo'))
            ->when($request->filtro === 'agotado', fn($q) => $q->where('controla_stock', true)->where('stock', 0))
            ->orderBy('nombre')
            ->paginate(25)
            ->withQueryString();

        $resumen = [
            'total_productos' => Producto::count(),
            'stock_bajo'      => Producto::where('controla_stock', true)->whereColumn('stock', '<=', 'stock_minimo')->where('stock', '>', 0)->count(),
            'agotados'        => Producto::where('controla_stock', true)->where('stock', 0)->count(),
            'valor_inventario'=> Producto::selectRaw('SUM(stock * precio) as total')->value('total') ?? 0,
        ];

        return view('inventario.index', compact('productos', 'resumen'));
    }

    public function kardex(Producto $producto)
    {
        $movimientos = MovimientoStock::with('usuario','pedido')
            ->where('producto_id', $producto->id)
            ->latest()
            ->paginate(30);

        return view('inventario.kardex', compact('producto', 'movimientos'));
    }

    public function ajustar(Request $request, Producto $producto)
    {
        $request->validate([
            'tipo'     => 'required|in:entrada,ajuste,merma',
            'cantidad' => 'required|integer|not_in:0',
            'motivo'   => 'required|string|max:200',
            'costo_unitario' => 'nullable|numeric|min:0',
        ]);

        // F4-02: el ajuste conserva su signo (antes abs() lo volvía siempre positivo).
        // Entrada suma y merma resta. Si el stock quedaría negativo, StockInsuficiente.
        $cantidad = $request->tipo === 'ajuste' ? (int) $request->cantidad : abs((int) $request->cantidad);

        StockService::registrar($producto, $request->tipo, $cantidad, [
            'motivo'         => $request->motivo,
            'costo_unitario' => $request->costo_unitario,
        ]);

        return back()->with('success', 'Stock ajustado correctamente.');
    }
}
