<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller implements HasMiddleware
{
    /**
     * Permiso requerido por acción (F1-09). Ver el listado exige el permiso
     * "ver ..." en las rutas; crear, editar y eliminar exigen el suyo.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:crear usuarios', only: ['create', 'store']),
            new Middleware('can:editar usuarios', only: ['edit', 'update']),
            new Middleware('can:eliminar usuarios', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('buscar')) {
            $b = $request->buscar;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$b}%")->orWhere('email', 'like', "%{$b}%"));
        }
        if ($request->filled('rol')) {
            $query->role($request->rol);
        }

        $usuarios = $query->latest()->paginate(20)->withQueryString();
        $roles = Role::all();

        return view('usuarios.index', compact('usuarios', 'roles'));
    }

    public function create()
    {
        $roles = $this->rolesAsignables();

        return view('usuarios.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'telefono' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::defaults()],
            'rol' => 'required|exists:roles,name',
        ]);

        $this->protegerRol($data['rol']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? null,
            'password' => Hash::make($data['password']),
            'activo' => true,
        ]);

        $user->assignRole($data['rol']);

        activity('usuarios')->performedOn($user)->event('rol_cambiado')
            ->withProperties(['attributes' => ['rol' => $data['rol']]])
            ->log('asignó el rol');

        return redirect()->route('usuarios.index')
            ->with('success', "Usuario {$user->name} creado exitosamente.");
    }

    public function edit(User $usuario)
    {
        $roles = $this->rolesAsignables();

        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(Request $request, User $usuario)
    {
        $this->protegerSuperAdmin($usuario);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => "required|email|unique:users,email,{$usuario->id}",
            'telefono' => 'nullable|string|max:20',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'rol' => 'required|exists:roles,name',
            'activo' => 'boolean',
        ]);

        $esUnoMismo = $usuario->id === auth()->id();

        $usuario->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? null,
            // Nadie puede desactivarse a sí mismo
            'activo' => $esUnoMismo ? true : $request->boolean('activo'),
        ]);

        if (! empty($data['password'])) {
            $usuario->update(['password' => Hash::make($data['password'])]);
        }

        // Nadie cambia su propio rol, y solo un super-admin asigna el rol super-admin
        if (! $esUnoMismo) {
            $this->protegerRol($data['rol']);
            $rolAnterior = $usuario->getRoleNames()->first();
            $usuario->syncRoles([$data['rol']]);

            if ($rolAnterior !== $data['rol']) {
                activity('usuarios')->performedOn($usuario)->event('rol_cambiado')
                    ->withProperties(['old' => ['rol' => $rolAnterior], 'attributes' => ['rol' => $data['rol']]])
                    ->log('cambió el rol');
            }
        }

        // Al desactivar, se revocan sus tokens de la API (la sesión web la corta el middleware 'activo').
        if (! $usuario->activo) {
            $usuario->tokens()->delete();
        }

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario)
    {
        $this->protegerSuperAdmin($usuario);

        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }
        $usuario->update(['activo' => false]);
        $usuario->tokens()->delete();

        return redirect()->route('usuarios.index')
            ->with('success', 'Usuario desactivado.');
    }

    /** F1-08: roles que puede asignar quien está conectado (super-admin solo lo da otro super-admin). */
    private function rolesAsignables()
    {
        return Role::orderBy('id')->get()
            ->reject(fn ($rol) => $rol->name === 'super-admin' && ! auth()->user()->hasRole('super-admin'))
            ->values();
    }

    /** Solo un super-admin puede modificar o desactivar a otro super-admin. */
    private function protegerSuperAdmin(User $usuario): void
    {
        abort_if(
            $usuario->hasRole('super-admin') && ! auth()->user()->hasRole('super-admin'),
            403,
            'Solo un super-admin puede modificar a otro super-admin.'
        );
    }

    /** Solo un super-admin puede asignar el rol super-admin. */
    private function protegerRol(string $rol): void
    {
        abort_if(
            $rol === 'super-admin' && ! auth()->user()->hasRole('super-admin'),
            403,
            'Solo un super-admin puede asignar ese rol.'
        );
    }
}
