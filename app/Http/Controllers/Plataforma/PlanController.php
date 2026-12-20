<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\GuardarPlanRequest;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

/**
 * F2-12: planes de la plataforma (solo super-admin). Cambiar un plan afecta a
 * todas las empresas que lo tienen; los cambios quedan en la bitácora.
 */
class PlanController extends Controller
{
    public function index()
    {
        $planes = Plan::withCount('empresas')->orderBy('orden')->get();

        return view('plataforma.planes.index', compact('planes'));
    }

    public function update(GuardarPlanRequest $request, Plan $plan)
    {
        $datos = $request->validated();
        $modulos = array_values($datos['modulos'] ?? []);
        unset($datos['modulos']);
        $datos['activo'] = $request->boolean('activo');

        DB::transaction(function () use ($plan, $datos, $modulos) {
            $plan->update($datos);
            $actuales = $plan->modulos();
            sort($actuales);
            $nuevos = $modulos;
            sort($nuevos);
            if ($nuevos !== $actuales) {
                $plan->sincronizarModulos($modulos);
            }
        });

        return back()->with('success', __('Plan :plan guardado.', ['plan' => $plan->nombre]));
    }
}
