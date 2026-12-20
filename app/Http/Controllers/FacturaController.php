<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Pedido;
use App\Services\FacturacionService;
use App\Support\Paginacion;
use Illuminate\Http\Request;

/** F3-09: facturas electrónicas de los pedidos. */
class FacturaController extends Controller
{
    public function index(Request $request)
    {
        $estado = $request->query('estado');
        $buscar = trim((string) $request->query('buscar'));

        $facturas = Factura::query()->with('pedido')
            ->when(is_string($estado) && isset(Factura::ESTADOS[$estado]), fn ($q) => $q->where('estado', $estado))
            ->when($buscar !== '', fn ($q) => $q->whereBuscar(['numero_completo', 'cliente_nombre', 'cliente_documento'], $buscar))
            ->latest('id')
            ->paginate(Paginacion::porPagina($request))->withQueryString();

        return view('facturas.index', compact('facturas'));
    }

    public function show(Factura $factura)
    {
        $factura->load('pedido.items', 'resolucion');

        return view('facturas.show', compact('factura'));
    }

    public function emitir(Pedido $pedido, FacturacionService $facturacion)
    {
        $factura = $facturacion->emitir($pedido);

        return redirect()->route('facturas.show', $factura)->with(...$this->aviso($factura));
    }

    public function reintentar(Factura $factura, FacturacionService $facturacion)
    {
        $factura = $facturacion->enviar($factura);

        return back()->with(...$this->aviso($factura));
    }

    /** @return array{0: string, 1: string} */
    private function aviso(Factura $factura): array
    {
        return match ($factura->estado) {
            'emitida' => ['success', __('Factura :numero emitida.', ['numero' => $factura->numero_completo])],
            'simulada' => ['success', __('Factura :numero simulada (proveedor de prueba: no tiene validez fiscal).', ['numero' => $factura->numero_completo])],
            'rechazada' => ['error', __('El proveedor rechazó la factura :numero: :motivo', ['numero' => $factura->numero_completo, 'motivo' => $factura->error])],
            default => ['error', __('No se pudo enviar la factura :numero. Puedes reintentar.', ['numero' => $factura->numero_completo])],
        };
    }
}
