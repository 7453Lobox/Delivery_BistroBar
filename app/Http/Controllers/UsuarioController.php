<?php

namespace App\Http\Controllers;

use App\Http\Requests\Usuarios\GuardarUsuarioRequest;
use App\Models\User;
use App\Support\EmpresaActual;
use App\Support\Invitacion;
use App\Support\LimitesPlan;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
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
            new Middleware('can:eliminar usuarios', only: ['destroy', 'desactivar', 'restaurar']),
        ];
    }

    public function index(Request $request)
    {
        // Usuarios eliminados (con historial): solo con el botón "Usuarios eliminados".
        $eliminados = $request->boolean('eliminados');
        $query = User::deEmpresaActual()->with('roles')
            ->when($eliminados, fn ($q) => $q->onlyTrashed());

        if ($request->filled('buscar')) {
            $query->whereBuscar(['name', 'email'], $request->input('buscar'));
        }
        if ($request->filled('rol')) {
            $query->conRol((string) $request->input('rol'));
        }

        $usuarios = $query->latest()->paginate(20)->withQueryString();
        $roles = Role::all();

        $totalEliminados = $eliminados ? $usuarios->total() : User::onlyTrashed()->deEmpresaActual()->count();

        return view('usuarios.index', compact('usuarios', 'roles', 'eliminados', 'totalEliminados'));
    }

    public function create()
    {
        $roles = $this->rolesAsignables();

        return view('usuarios.create', compact('roles'));
    }

    public function store(GuardarUsuarioRequest $request)
    {
        $data = $request->validated();

        $this->protegerRol($data['rol']);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? null,
            // F1-06: sin contraseña, la persona recibe una invitación para crear la suya.
            'password' => Hash::make($data['password'] ?? Invitacion::contrasenaProvisional()),
            'activo' => true,
        ]);
        // F2-03: el usuario nuevo es de la empresa actual; un super-admin es de la plataforma.
        $user->empresa_id = $data['rol'] === 'super-admin' ? null : EmpresaActual::id();
        $user->save();

        $user->assignRole($data['rol']);

        activity('usuarios')->performedOn($user)->event('rol_cambiado')
            ->withProperties(['attributes' => ['rol' => $data['rol']]])
            ->log('asignó el rol');

        if (empty($data['password'])) {
            Invitacion::enviar($user);

            return redirect()->route('usuarios.index')
                ->with('success', __('Usuario :nombre creado. Se envió una invitación a :correo para que cree su contraseña.', ['nombre' => $user->name, 'correo' => $user->email]));
        }

        return redirect()->route('usuarios.index')
            ->with('success', __('Usuario :nombre creado exitosamente.', ['nombre' => $user->name]));
    }

    /** F1-06: reenviar la invitación (enlace nuevo) a quien todavía no ha entrado. */
    public function reenviarInvitacion(User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $this->protegerSuperAdmin($usuario);

        if ($usuario->invitado_at === null) {
            return back()->with('error', __(':nombre ya entró al sistema: no tiene invitación pendiente.', ['nombre' => $usuario->name]));
        }

        Invitacion::enviar($usuario);

        return back()->with('success', __('Se envió una nueva invitación a :correo.', ['correo' => $usuario->email]));
    }

    public function edit(User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $roles = $this->rolesAsignables();

        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(GuardarUsuarioRequest $request, User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $this->protegerSuperAdmin($usuario);

        $data = $request->validated();

        $esUnoMismo = $usuario->id === auth()->id();

        // F2-10: reactivar o pasar a la empresa (un super-admin que deja de serlo) cuenta
        // para el límite. Se revisa antes de tocar nada, para no dejar el cambio a medias.
        $entraALaEmpresa = $data['rol'] !== 'super-admin' && $usuario->empresa_id === null && ! $esUnoMismo;
        if ($request->boolean('activo') && (! $usuario->activo || $entraALaEmpresa)) {
            LimitesPlan::verificar('usuarios');
        }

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

            // F2-04: el super-admin es de la plataforma (equipo 0); los demás, de una empresa.
            // Si cambia de lado, se quitan los roles del equipo viejo antes de moverlo.
            $empresaNueva = $data['rol'] === 'super-admin' ? null : ($usuario->empresa_id ?? EmpresaActual::id());
            if ($empresaNueva !== $usuario->empresa_id) {
                $usuario->syncRoles([]);
                $usuario->forceFill(['empresa_id' => $empresaNueva])->save();
            }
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
            ->with('success', __('Usuario actualizado correctamente.'));
    }

    /** Desactivar: no puede entrar, pero sigue en la lista y se puede reactivar al editarlo. */
    public function desactivar(User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $this->protegerSuperAdmin($usuario);

        if ($usuario->id === auth()->id()) {
            return back()->with('error', __('No puedes desactivar tu propia cuenta.'));
        }
        $usuario->update(['activo' => false]);
        $usuario->tokens()->delete();

        return redirect()->route('usuarios.index')
            ->with('success', __('Usuario :nombre desactivado.', ['nombre' => $usuario->name]));
    }

    /**
     * Eliminar: sin historial (o con la invitación sin aceptar) se borra del todo;
     * con historial sale de la lista y queda en "Usuarios eliminados".
     */
    public function destroy(User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $this->protegerSuperAdmin($usuario);

        if ($usuario->id === auth()->id()) {
            return back()->with('error', __('No puedes eliminar tu propia cuenta.'));
        }

        $nombre = $usuario->name;
        $definitivo = $usuario->eliminar();

        return redirect()->route('usuarios.index')->with('success', $definitivo
            ? __('Usuario :nombre eliminado definitivamente (no tenía historial).', ['nombre' => $nombre])
            : __('Usuario :nombre eliminado. Como tiene historial, sus datos quedan en «Usuarios eliminados» y el historial sigue mostrando su nombre.', ['nombre' => $nombre]));
    }

    /** Devuelve un usuario eliminado a la lista (con el mismo estado que tenía). */
    public function restaurar(User $usuario)
    {
        $this->protegerEmpresa($usuario);
        $this->protegerSuperAdmin($usuario);

        if (! $usuario->trashed()) {
            return redirect()->route('usuarios.index');
        }
        if ($usuario->activo) {
            LimitesPlan::verificar('usuarios', $usuario->empresa_id);
        }
        $usuario->restore();

        return redirect()->route('usuarios.index')
            ->with('success', __('Usuario :nombre restaurado.', ['nombre' => $usuario->name]));
    }

    /** F1-08: roles que puede asignar quien está conectado (super-admin solo lo da otro super-admin). */
    private function rolesAsignables()
    {
        return Role::orderBy('id')->get()
            ->reject(fn ($rol) => $rol->name === 'super-admin' && ! auth()->user()->hasRole('super-admin'))
            ->values();
    }

    /** F2-03: un usuario de otra empresa responde como si no existiera. */
    private function protegerEmpresa(User $usuario): void
    {
        abort_unless($usuario->esDeEmpresaActual(), 404);
    }

    /** Solo un super-admin puede modificar o desactivar a otro super-admin. */
    private function protegerSuperAdmin(User $usuario): void
    {
        abort_if(
            $usuario->hasRole('super-admin') && ! auth()->user()->hasRole('super-admin'),
            403,
            __('Solo un super-admin puede modificar a otro super-admin.')
        );
    }

    /** Solo un super-admin puede asignar el rol super-admin. */
    private function protegerRol(string $rol): void
    {
        abort_if(
            $rol === 'super-admin' && ! auth()->user()->hasRole('super-admin'),
            403,
            __('Solo un super-admin puede asignar ese rol.')
        );
    }
}
