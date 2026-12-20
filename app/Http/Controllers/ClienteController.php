<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clientes\GuardarClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ClienteController extends Controller implements HasMiddleware
{
    /**
     * Permiso requerido por acción (F1-09). Ver el listado exige el permiso
     * "ver ..." en las rutas; crear, editar y eliminar exigen el suyo.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:crear clientes', only: ['create', 'store']),
            new Middleware('can:editar clientes', only: ['edit', 'update']),
            new Middleware('can:eliminar clientes', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = Cliente::query();

        if ($request->filled('buscar')) {
            // F1-20: el teléfono va cifrado; se busca por su índice (Cliente::scopeBuscar).
            $query->buscar($request->input('buscar'));
        }
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->filled('estado')) {
            $query->where('activo', $request->estado === 'activo');
        }

        $clientes = $query->withCount('pedidos')->latest()->paginate(20)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(GuardarClienteRequest $request)
    {
        $data = $this->autorizacion($request->validated());

        $cliente = Cliente::create($data);

        return redirect()->route('clientes.show', $cliente)
            ->with('success', __('Cliente :nombre registrado exitosamente.', ['nombre' => $cliente->nombre_completo]));
    }

    public function show(Cliente $cliente)
    {
        $pedidos = $cliente->pedidos()->with(['repartidor', 'items'])->latest()->limit(20)->get();

        return view('clientes.show', compact('cliente', 'pedidos'));
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(GuardarClienteRequest $request, Cliente $cliente)
    {
        $data = $this->autorizacion($request->validated(), $cliente);

        $cliente->update($data);

        return redirect()->route('clientes.show', $cliente)
            ->with('success', __('Cliente actualizado correctamente.'));
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->pedidos()->whereNotIn('estado', ['entregado', 'cancelado'])->exists()) {
            return back()->with('error', __('No se puede eliminar: el cliente tiene pedidos activos.'));
        }
        $cliente->delete();

        return redirect()->route('clientes.index')
            ->with('success', __('Cliente eliminado correctamente.'));
    }

    /**
     * F3-10: la casilla "autoriza el tratamiento de datos" se guarda como fecha y
     * medio (prueba de la autorización). Si no vino en el formulario, no se toca.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function autorizacion(array $data, ?Cliente $cliente = null): array
    {
        if (array_key_exists('autoriza_datos', $data)) {
            if ($data['autoriza_datos']) {
                $data['autoriza_datos_at'] = $cliente->autoriza_datos_at ?? now();
            } else {
                $data['autoriza_datos_at'] = null;
                $data['autoriza_datos_medio'] = null;
            }
        }
        unset($data['autoriza_datos']);

        return $data;
    }
}
