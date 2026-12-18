<?php

namespace App\Http\Controllers;

use App\Http\Requests\Repartidores\CambiarEstadoRepartidorRequest;
use App\Http\Requests\Repartidores\GuardarRepartidorRequest;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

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
            $b = $request->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('nombre', 'like', "%{$b}%")
                    ->orWhere('apellido', 'like', "%{$b}%")
                    ->orWhere('telefono', 'like', "%{$b}%")
                    ->orWhere('dni', 'like', "%{$b}%");
            });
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
        $usuarios = User::role('repartidor')->whereDoesntHave('repartidor')->get();

        return view('repartidores.create', compact('usuarios'));
    }

    public function store(GuardarRepartidorRequest $request)
    {
        $data = $request->validated();
        unset($data['foto']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('repartidores', 'public');
        }
        $data['estado'] = 'disponible';
        $data['activo'] = true;

        $repartidor = Repartidor::create($data);

        return redirect()->route('repartidores.show', $repartidor)
            ->with('success', "Repartidor {$repartidor->nombre_completo} registrado.");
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
        $usuarios = User::role('repartidor')->get();

        return view('repartidores.edit', compact('repartidor', 'usuarios'));
    }

    public function update(GuardarRepartidorRequest $request, Repartidor $repartidor)
    {
        $data = $request->validated();
        unset($data['foto']);

        if ($request->hasFile('foto')) {
            if ($repartidor->foto) {
                Storage::disk('public')->delete($repartidor->foto);
            }
            $data['foto'] = $request->file('foto')->store('repartidores', 'public');
        }
        $data['activo'] = $request->boolean('activo');
        $repartidor->update($data);

        return redirect()->route('repartidores.show', $repartidor)
            ->with('success', 'Repartidor actualizado.');
    }

    public function destroy(Repartidor $repartidor)
    {
        $repartidor->update(['activo' => false, 'estado' => 'inactivo']);

        return redirect()->route('repartidores.index')
            ->with('success', 'Repartidor desactivado.');
    }

    public function cambiarEstado(CambiarEstadoRepartidorRequest $request, Repartidor $repartidor)
    {
        $repartidor->update(['estado' => $request->validated('estado')]);

        return response()->json(['success' => true]);
    }
}
