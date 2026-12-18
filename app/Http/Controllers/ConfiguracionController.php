<?php

namespace App\Http\Controllers;

use App\Http\Requests\Configuracion\ActualizarConfiguracionRequest;
use App\Models\Configuracion;
use Illuminate\Support\Facades\Cache;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $configs = Configuracion::all()->groupBy('grupo');

        return view('configuracion.index', compact('configs'));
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

        Cache::flush();

        return back()->with('success', 'Configuración guardada correctamente.');
    }
}
