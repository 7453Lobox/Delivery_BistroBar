<?php

namespace App\Http\Controllers;

use App\Http\Requests\Repartidores\CambiarEstadoRepartidorRequest;
use App\Http\Requests\Repartidores\GuardarRepartidorRequest;
use App\Models\Repartidor;
use App\Models\User;
use App\Support\ArchivosEmpresa;
use App\Support\LimitesPlan;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RepartidorController extends Controller implements HasMiddleware
{
    /**
     * Permiso requerido por acción (F1-09). Ver el listado exige el permiso
     * "ver ..." en las rutas; crear, editar y eliminar exigen el suyo.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:crear repartidores', only: ['create', 'store']),
            new Middleware('can:editar repartidores', only: ['edit', 'update', 'cambiarEstado']),
            new Middleware('can:eliminar repartidores', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Repartidor::with('user');

        if ($request->filled('buscar')) {
            $query->whereBuscar(['nombre', 'apellido', 'telefono', 'dni'], $request->input('buscar'));
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('tipo_vehiculo')) {
            $query->where('tipo_vehiculo', $request->tipo_vehiculo);
        }

        $repartidores = $query->withCount(['entregas' => fn ($q) => $q->where('estado', 'entregado')])
            ->latest()->paginate(20)->withQueryString();

        return view('repartidores.index', compact('repartidores'));
    }

    public function create()
    {
        $usuarios = User::deEmpresaActual()->conRol('repartidor')->whereDoesntHave('repartidor')->get();

        return view('repartidores.create', compact('usuarios'));
    }

    public function store(GuardarRepartidorRequest $request)
    {
        LimitesPlan::verificar('repartidores'); // F2-10: antes de subir la foto y la licencia
        $data = $request->validated();
        unset($data['foto'], $data['licencia']);

        if ($request->hasFile('foto')) {
            $data['foto'] = ArchivosEmpresa::guardar($request->file('foto'), 'repartidores', ArchivosEmpresa::PRIVADO);
        }
        if ($request->hasFile('licencia')) {
            $data['licencia'] = ArchivosEmpresa::guardar($request->file('licencia'), 'licencias', ArchivosEmpresa::PRIVADO);
        }
        $data['estado'] = 'disponible';
        $data['activo'] = true;

        $repartidor = Repartidor::create($data);

        return redirect()->route('repartidores.show', $repartidor)
            ->with('success', __('Repartidor :nombre registrado.', ['nombre' => $repartidor->nombre_completo]));
    }

    public function show(Repartidor $repartidor)
    {
        $entregas = $repartidor->entregas()->with('pedido.cliente')->latest()->limit(20)->get();
        $estadisticas = [
            'total_entregas' => $repartidor->entregas()->where('estado', 'entregado')->count(),
            'entregas_mes' => $repartidor->entregas()->whereMonth('created_at', now()->month)->where('estado', 'entregado')->count(),
            'calificacion_prom' => $repartidor->entregas()->whereNotNull('calificacion')->avg('calificacion'),
            'tiempo_promedio' => $repartidor->entregas()->whereNotNull('tiempo_minutos')->avg('tiempo_minutos'),
        ];

        return view('repartidores.show', compact('repartidor', 'entregas', 'estadisticas'));
    }

    public function edit(Repartidor $repartidor)
    {
        $usuarios = User::deEmpresaActual()->conRol('repartidor')->get();

        return view('repartidores.edit', compact('repartidor', 'usuarios'));
    }

    public function update(GuardarRepartidorRequest $request, Repartidor $repartidor)
    {
        if (! $repartidor->activo && $request->boolean('activo')) {
            LimitesPlan::verificar('repartidores'); // F2-10: reactivar cuenta como uno más
        }
        $data = $request->validated();
        unset($data['foto'], $data['licencia']);

        if ($request->hasFile('foto')) {
            ArchivosEmpresa::borrar($repartidor->foto, ArchivosEmpresa::PRIVADO);
            $data['foto'] = ArchivosEmpresa::guardar($request->file('foto'), 'repartidores', ArchivosEmpresa::PRIVADO);
        }
        if ($request->hasFile('licencia')) {
            ArchivosEmpresa::borrar($repartidor->licencia, ArchivosEmpresa::PRIVADO);
            $data['licencia'] = ArchivosEmpresa::guardar($request->file('licencia'), 'licencias', ArchivosEmpresa::PRIVADO);
        }
        $data['activo'] = $request->boolean('activo');
        $repartidor->update($data);

        return redirect()->route('repartidores.show', $repartidor)
            ->with('success', __('Repartidor actualizado.'));
    }

    public function destroy(Repartidor $repartidor)
    {
        $repartidor->update(['activo' => false, 'estado' => 'inactivo']);

        return redirect()->route('repartidores.index')
            ->with('success', __('Repartidor desactivado.'));
    }

    public function cambiarEstado(CambiarEstadoRepartidorRequest $request, Repartidor $repartidor)
    {
        $repartidor->update(['estado' => $request->validated('estado')]);

        return response()->json(['success' => true]);
    }
}
