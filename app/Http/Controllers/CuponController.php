<?php

namespace App\Http\Controllers;

use App\Exceptions\CuponInvalido;
use App\Http\Requests\Cupones\GuardarCuponRequest;
use App\Http\Requests\Cupones\ValidarCuponRequest;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Services\CuponService;
use App\Support\Dinero;

class CuponController extends Controller
{
    public function index()
    {
        $cupones = Cupon::orderByDesc('activo')->orderBy('valido_hasta')->paginate(20);

        return view('cupones.index', compact('cupones'));
    }

    public function store(GuardarCuponRequest $request)
    {
        $data = $this->normalizar($request);
        Cupon::create($data);

        return back()->with('success', __('Cupón creado.'));
    }

    public function update(GuardarCuponRequest $request, Cupon $cupon)
    {
        $data = $this->normalizar($request);
        $cupon->update($data);

        return back()->with('success', __('Cupón actualizado.'));
    }

    public function destroy(Cupon $cupon)
    {
        if ($cupon->pedidos()->exists()) {
            $cupon->update(['activo' => false]);

            return back()->with('success', __('Cupón desactivado (tiene pedidos asociados).'));
        }
        $cupon->delete();

        return back()->with('success', __('Cupón eliminado.'));
    }

    /**
     * Vista previa del cupón (AJAX) mientras se arma el pedido. No cuenta el uso:
     * el descuento real se calcula y se cuenta al guardar el pedido (F4-04).
     */
    public function validar_codigo(ValidarCuponRequest $request, CuponService $cupones)
    {

        try {
            [$cupon, $descuento] = $cupones->previsualizar(
                $request->codigo,
                (float) $request->subtotal,
                $request->cliente_id ? Cliente::find($request->cliente_id) : null
            );
        } catch (CuponInvalido $e) {
            return response()->json(['ok' => false, 'mensaje' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'codigo' => $cupon->codigo,
            'descuento' => $descuento,
            'mensaje' => __('Descuento del cupón: :monto', ['monto' => Dinero::formato($descuento)]),
        ]);
    }

    private function normalizar(GuardarCuponRequest $request): array
    {
        $data = $request->validated();
        $data['codigo'] = strtoupper($data['codigo']);
        $data['solo_primer_pedido'] = $request->boolean('solo_primer_pedido');
        $data['activo'] = $request->boolean('activo', true);

        return $data;
    }
}
