<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\Http\Request;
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
    public function update(Request $request)
    {
        $permitidas = Configuracion::pluck('clave')->all();

        $request->validate(
            collect($permitidas)->mapWithKeys(fn ($clave) => [$clave => 'nullable|string|max:1000'])->all()
        );

        foreach ($request->only($permitidas) as $clave => $valor) {
            Configuracion::establecer($clave, $valor);
        }

        Cache::flush();

        return back()->with('success', 'Configuración guardada correctamente.');
    }
}
