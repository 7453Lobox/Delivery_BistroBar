<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\AjustesPlataformaRequest;
use App\Models\AjustePlataforma;
use App\Support\Marca;
use Illuminate\Support\Facades\Storage;

/**
 * Nombre y logo de la plataforma (solo super-admin): se ven en la dirección
 * principal (login) y en el panel cuando el super-admin no está dentro de una empresa.
 */
class AjustesController extends Controller
{
    public function index()
    {
        return view('plataforma.ajustes', ['marca' => Marca::plataforma()]);
    }

    public function update(AjustesPlataformaRequest $request)
    {
        $datos = $request->validated();
        $antes = Marca::plataforma();
        $logoAnterior = AjustePlataforma::obtener('logo');

        AjustePlataforma::establecer('nombre', $datos['nombre']);

        $logoNuevo = $logoAnterior;
        if ($request->hasFile('logo')) {
            $logoNuevo = $request->file('logo')->store('plataforma', 'public') ?: $logoAnterior;
        } elseif ($request->boolean('quitar_logo')) {
            $logoNuevo = null;
        }
        if ($logoNuevo !== $logoAnterior) {
            AjustePlataforma::establecer('logo', $logoNuevo);
            if ($logoAnterior) {
                Storage::disk('public')->delete($logoAnterior);
            }
        }

        activity('plataforma')->event('ajustes_plataforma')
            ->withProperties([
                'old' => ['nombre' => $antes['nombre'], 'logo' => $logoAnterior ? 'sí' : 'no'],
                'attributes' => ['nombre' => $datos['nombre'], 'logo' => $logoNuevo ? 'sí' : 'no'],
            ])
            ->log('cambió el nombre o el logo de la plataforma');

        return back()->with('success', __('Ajustes de la plataforma guardados.'));
    }
}
