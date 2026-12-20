<?php

namespace App\Http\Controllers;

use App\Http\Requests\Configuracion\ActualizarConfiguracionRequest;
use App\Http\Requests\Configuracion\ActualizarImpuestosRequest;
use App\Http\Requests\Configuracion\ActualizarLogoRequest;
use App\Models\Configuracion;
use App\Support\EmpresaActual;
use Illuminate\Http\UploadedFile;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $configs = Configuracion::all()->groupBy('grupo');
        $empresa = EmpresaActual::empresa(); // plan y módulos (F2-08), solo lectura

        return view('configuracion.index', compact('configs', 'empresa'));
    }

    /** Logo de la empresa (se ve en su login y en el menú). */
    public function logo(ActualizarLogoRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $archivo = $request->boolean('quitar_logo') ? null : $request->file('logo');
        $empresa->cambiarLogo($archivo instanceof UploadedFile ? $archivo : null);

        return back()->with('success', $archivo ? __('Logo actualizado.') : __('Logo quitado.'));
    }

    /** F3-07: impuestos de la empresa (los pedidos ya creados no cambian). */
    public function impuestos(ActualizarImpuestosRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $empresa->update($request->validated());

        return back()->with('success', __('Impuestos guardados. Se aplican a los pedidos nuevos.'));
    }

    /**
     * Solo se guardan claves que ya existen en la tabla de configuración (F1-15):
     * un campo inventado en el formulario no crea configuraciones nuevas.
     */
    public function update(ActualizarConfiguracionRequest $request)
    {
        // Solo las claves que existen y vinieron en el formulario (validadas).
        foreach ($request->validated() as $clave => $valor) {
            Configuracion::establecer($clave, $valor);
        }

        // establecer() ya limpia la caché de cada clave de esta empresa; vaciar toda
        // la caché borraría la de las demás empresas y los contadores de intentos.

        return back()->with('success', __('Configuración guardada correctamente.'));
    }
}
