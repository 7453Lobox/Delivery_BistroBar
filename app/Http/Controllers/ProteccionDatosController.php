<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clientes\SuprimirDatosRequest;
use App\Http\Requests\Configuracion\GuardarPoliticaDatosRequest;
use App\Models\Cliente;
use App\Support\EmpresaActual;
use App\Support\HostEmpresa;
use App\Support\ProteccionDatos;
use Illuminate\Support\Str;

/**
 * F3-10: protección de datos personales (Ley 1581 de 2012 en Colombia).
 * Política pública, y los derechos de acceso (exportar) y supresión del cliente.
 */
class ProteccionDatosController extends Controller
{
    /** Pública: la política de la empresa de la dirección visitada (o la del usuario). */
    public function politica()
    {
        $empresa = HostEmpresa::actual() ?? EmpresaActual::empresa();

        return view('proteccion-datos.politica', [
            'empresa' => $empresa,
            'texto' => ProteccionDatos::politica($empresa),
            'esBorrador' => blank($empresa?->politica_datos),
        ]);
    }

    public function guardarPolitica(GuardarPoliticaDatosRequest $request)
    {
        $empresa = EmpresaActual::empresa() ?? abort(404);
        $texto = trim((string) ($request->validated()['politica_datos'] ?? ''));
        $empresa->update(['politica_datos' => $texto === '' ? null : $texto, 'politica_datos_at' => now()]);

        return back()->with('success', __('Política de tratamiento de datos guardada.'));
    }

    /** Derecho de acceso: todos los datos del cliente en un archivo JSON. */
    public function exportar(Cliente $cliente)
    {
        abort_if($cliente->anonimizado_at !== null, 404);

        activity('clientes')->event('datos_exportados')->performedOn($cliente)
            ->log('exportó los datos personales del cliente (derecho de acceso)');

        $nombre = 'datos-'.Str::slug($cliente->nombre_completo ?: 'cliente').'-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(
            fn () => print (json_encode(ProteccionDatos::exportar($cliente), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            $nombre,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    /** Derecho de supresión: borra sus datos personales; los pedidos quedan sin ellos. */
    public function suprimir(SuprimirDatosRequest $request, Cliente $cliente)
    {
        abort_if($cliente->anonimizado_at !== null, 404);
        $request->validated();

        ProteccionDatos::suprimir($cliente);

        return redirect()->route('clientes.index')
            ->with('success', __('Se suprimieron los datos personales del cliente. Sus pedidos se conservan sin datos personales.'));
    }
}
