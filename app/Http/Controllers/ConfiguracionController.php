<?php

namespace App\Http\Controllers;

use App\Http\Requests\Configuracion\ActualizarConfiguracionRequest;
use App\Http\Requests\Configuracion\ActualizarImpuestosRequest;
use App\Http\Requests\Configuracion\ActualizarLogoRequest;
use App\Http\Requests\Configuracion\ActualizarMetodosPagoRequest;
use App\Http\Requests\Configuracion\ActualizarRegionRequest;
use App\Models\Configuracion;
use App\Support\EmpresaActual;
use App\Support\MetodosPago;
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

    /** País y región de la empresa (moneda, zona horaria, idioma). */
    public function region(ActualizarRegionRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $cambioPais = $empresa->pais !== $request->validated()['pais'];
        $empresa->update($request->validated());
        EmpresaActual::olvidar($empresa->id);

        return back()->with('success', $cambioPais
            ? __('País y región guardados. Se ajustaron los métodos de pago y el impuesto sugerido del nuevo país: revísalos abajo.')
            : __('País y región guardados.'));
    }

    /** F3-08: métodos de pago que acepta la empresa (de los de su país). */
    public function metodosPago(ActualizarMetodosPagoRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $elegidos = array_values($request->validated()['metodos_pago']);
        // Todos los del país = NULL: si después se agrega un método al país, queda activo
        $empresa->update(['metodos_pago' => $elegidos == MetodosPago::delPais($empresa->pais) ? null : $elegidos]);

        return back()->with('success', __('Métodos de pago guardados.'));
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
