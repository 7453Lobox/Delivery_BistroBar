<?php

namespace App\Http\Controllers;

use App\Http\Requests\Configuracion\GuardarDatosFiscalesRequest;
use App\Http\Requests\Configuracion\GuardarResolucionRequest;
use App\Models\ResolucionFacturacion;
use App\Support\EmpresaActual;

/** F3-09: datos fiscales de la empresa y resoluciones de numeración (en Configuración). */
class FacturacionConfigController extends Controller
{
    public function datosFiscales(GuardarDatosFiscalesRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $empresa->update($request->validated());

        return back()->with('success', __('Datos fiscales guardados.'));
    }

    public function guardarResolucion(GuardarResolucionRequest $request)
    {
        ResolucionFacturacion::create($request->validated() + ['activa' => true]);

        return back()->with('success', __('Resolución de facturación agregada.'));
    }

    public function desactivarResolucion(ResolucionFacturacion $resolucion)
    {
        $resolucion->update(['activa' => false]);

        return back()->with('success', __('Resolución desactivada.'));
    }
}
