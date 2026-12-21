@extends('layouts.app')
@section('title', __('Usuarios'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Usuarios') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-person-badge me-2 text-primary"></i>{{ __('Gestión de Usuarios') }}</h4>
    @can('crear usuarios')
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Nuevo Usuario') }}</a>
    @endcan
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="{{ __('Nombre o email...') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="rol" class="form-select">
                    <option value="">{{ __('Todos los roles') }}</option>
                    @foreach($roles as $rol)
                    <option value="{{ $rol->name }}" {{ request('rol')===$rol->name?'selected':'' }}>{{ \App\Support\Permisos::nombre($rol->name) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">{{ __('Usuario') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Teléfono') }}</th>
                        <th>{{ __('Rol') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th>{{ __('Registro') }}</th>
                        <th class="text-end pe-3">{{ __('Acciones') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($usuarios as $usuario)
                    <tr>
                        <td class="ps-3">
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $usuario->avatar_url }}" class="avatar-sm" alt="">
                                <span class="fw-semibold">{{ $usuario->name }}</span>
                            </div>
                        </td>
                        <td>{{ $usuario->email }}</td>
                        <td>{{ \App\Support\Telefono::mostrar($usuario->telefono) }}</td>
                        <td>
                            @php $rolColor = ['super-admin'=>'danger','admin'=>'primary','operador'=>'info','repartidor'=>'success'][$usuario->getRoleNames()->first()] ?? 'secondary'; @endphp
                            <span class="badge bg-{{ $rolColor }}">{{ $usuario->nombre_rol }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $usuario->activo ? 'success' : 'secondary' }}">{{ $usuario->activo ? __('Activo') : __('Inactivo') }}</span>
                            @if($usuario->invitado_at)
                                <span class="badge bg-warning text-dark" title="{{ __('Invitado el :fecha', ['fecha' => \App\Support\Formato::fecha($usuario->invitado_at)]) }}">{{ __('Invitación pendiente') }}</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ \App\Support\Formato::fecha($usuario->created_at) }}</td>
                        <td class="text-end pe-3">
                            @can('editar usuarios')
                            <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-sm btn-outline-warning" title="{{ __('Editar') }}"><i class="bi bi-pencil"></i></a>
                            @if($usuario->invitado_at && $usuario->activo)
                            <form method="POST" action="{{ route('usuarios.invitacion', $usuario) }}" class="d-inline" data-confirmar="{{ __('¿Enviar una nueva invitación a :correo? El enlace anterior seguirá sirviendo hasta que venza.', ['correo' => $usuario->email]) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary ms-1" title="{{ __('Reenviar invitación') }}"><i class="bi bi-envelope-arrow-up"></i></button>
                            </form>
                            @endif
                            @endcan
                            @can('eliminar usuarios')
                            @if($usuario->id !== auth()->id())
                            <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}" class="d-inline" data-confirmar="{{ __('¿Desactivar usuario?') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger ms-1"><i class="bi bi-person-dash"></i></button>
                            </form>
                            @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No se encontraron usuarios') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($usuarios->hasPages())
    <div class="card-footer">{{ $usuarios->links() }}</div>
    @endif
</div>
@endsection
