<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\EntrarEmpresaRequest;
use App\Models\Empresa;
use App\Support\EmpresaActual;

/**
 * F2-13: el super-admin entra a una empresa para darle soporte (ve y trabaja
 * con sus datos con sus propios permisos, no como otro usuario). La entrada y
 * la salida quedan en la bitácora de la empresa, y todo lo que haga dentro
 * queda a su nombre en esa misma bitácora.
 */
class SoporteController extends Controller
{
    public function entrar(EntrarEmpresaRequest $request, Empresa $empresa)
    {
        $anterior = EmpresaActual::elegidaEnSesion();
        if ($anterior !== null && $anterior !== $empresa->id && ($otra = Empresa::find($anterior))) {
            $this->registrarSalida($otra);
        }

        EmpresaActual::elegir($empresa);
        $request->session()->regenerate(); // nueva sesión al cambiar de contexto

        activity('empresas')->performedOn($empresa)->event('soporte_entrada')
            ->withProperties(array_filter(['motivo' => $request->validated('motivo')]))
            ->log('entró a la empresa como soporte de la plataforma');

        return redirect()->route('dashboard')
            ->with('success', __('Entraste a :empresa. Lo que hagas queda en su bitácora a tu nombre.', ['empresa' => $empresa->nombre]));
    }

    public function salir()
    {
        $id = EmpresaActual::elegidaEnSesion();
        if ($id !== null && ($empresa = Empresa::find($id))) {
            $this->registrarSalida($empresa);
        }
        EmpresaActual::elegir(null);

        return redirect()->route('plataforma.empresas.index')->with('success', __('Saliste de la empresa.'));
    }

    private function registrarSalida(Empresa $empresa): void
    {
        activity('empresas')->performedOn($empresa)->event('soporte_salida')
            ->log('salió de la empresa');
    }
}
