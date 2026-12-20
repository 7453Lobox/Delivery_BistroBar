<?php

namespace App\Http\Controllers;

use App\Http\Requests\Zonas\GuardarZonaRequest;
use App\Models\Zona;

class ZonaController extends Controller
{
    public function index()
    {
        $zonas = Zona::orderBy('distrito')->orderBy('nombre')->get();

        return view('zonas.index', compact('zonas'));
    }

    public function store(GuardarZonaRequest $request)
    {
        $data = $request->validated();
        $data['activo'] = $request->boolean('activo', true);
        $data['monto_minimo_pedido'] = $data['monto_minimo_pedido'] ?? 0; // la columna no admite vacío

        Zona::create($data);

        return back()->with('success', __('Zona creada correctamente.'));
    }

    public function update(GuardarZonaRequest $request, Zona $zona)
    {
        $data = $request->validated();
        $data['activo'] = $request->boolean('activo', false);
        $data['monto_minimo_pedido'] = $data['monto_minimo_pedido'] ?? 0;

        $zona->update($data);

        return back()->with('success', __('Zona actualizada.'));
    }

    public function destroy(Zona $zona)
    {
        if ($zona->pedidos()->exists()) {
            return back()->with('error', __('No se puede eliminar: zona con pedidos asociados.'));
        }
        $zona->delete();

        return back()->with('success', __('Zona eliminada.'));
    }

    /**
     * Endpoint para autocompletar costo al crear pedido.
     */
    public function tarifa(Zona $zona)
    {
        return response()->json([
            'costo_delivery' => (float) $zona->costo_delivery,
            'tiempo_estimado_min' => (int) $zona->tiempo_estimado_min,
            'monto_minimo_pedido' => (float) $zona->monto_minimo_pedido,
            'distrito' => $zona->distrito,
        ]);
    }
}
