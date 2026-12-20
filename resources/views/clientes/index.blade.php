@extends('layouts.app')
@section('title', __('Clientes'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Clientes') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-people me-2 text-primary"></i>{{ __('Clientes') }}</h4>
    @can('crear clientes')
    <a href="{{ route('clientes.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>{{ __('Nuevo Cliente') }}
    </a>
    @endcan
</div>

<!-- Filtros -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="{{ __('Buscar por nombre, teléfono, email...') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="tipo" class="form-select">
                    <option value="">{{ __('Todos los tipos') }}</option>
                    <option value="regular" {{ request('tipo')=='regular'?'selected':'' }}>{{ __('Regular') }}</option>
                    <option value="frecuente" {{ request('tipo')=='frecuente'?'selected':'' }}>{{ __('Frecuente') }}</option>
                    <option value="vip" {{ request('tipo')=='vip'?'selected':'' }}>{{ __('VIP') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="estado" class="form-select">
                    <option value="">{{ __('Todos') }}</option>
                    <option value="activo" {{ request('estado')=='activo'?'selected':'' }}>{{ __('Activos') }}</option>
                    <option value="inactivo" {{ request('estado')=='inactivo'?'selected':'' }}>{{ __('Inactivos') }}</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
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
                        <th class="ps-3">#</th>
                        <th>{{ __('Cliente') }}</th>
                        <th>{{ __('Contacto') }}</th>
                        <th>{{ \App\Support\Direccion::sector() }}</th>
                        <th>{{ __('Tipo') }}</th>
                        <th>{{ __('Pedidos') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th class="text-end pe-3">{{ __('Acciones') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($clientes as $cliente)
                    <tr>
                        <td class="ps-3 text-muted small">{{ $cliente->id }}</td>
                        <td>
                            <a href="{{ route('clientes.show', $cliente) }}" class="fw-semibold text-decoration-none">
                                {{ $cliente->nombre_completo }}
                            </a>
                            {{-- F3-10: estado de la autorización de datos --}}
                            @if($cliente->anonimizado_at)
                                <span class="badge bg-secondary ms-1">{{ __('Datos suprimidos') }}</span>
                            @elseif($cliente->autoriza_datos_at)
                                <i class="bi bi-shield-check text-success ms-1" title="{{ __('Autorizó el tratamiento de datos') }}"></i>
                            @else
                                <i class="bi bi-shield-exclamation text-warning ms-1" title="{{ __('Sin autorización de datos') }}"></i>
                            @endif
                            @if($cliente->email)<div class="text-muted small">{{ $cliente->email }}</div>@endif
                        </td>
                        <td><i class="bi bi-telephone text-muted me-1"></i>{{ \App\Support\Telefono::mostrar($cliente->telefono) }}</td>
                        <td>{{ $cliente->distrito ?? '—' }}</td>
                        <td>
                            @php $tipoBadge = ['regular'=>'secondary','frecuente'=>'info','vip'=>'warning'][$cliente->tipo] ?? 'secondary'; @endphp
                            <span class="badge bg-{{ $tipoBadge }}">{{ \App\Support\Valores::texto($cliente->tipo) }}</span>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $cliente->pedidos_count }}</span></td>
                        <td>
                            <span class="badge bg-{{ $cliente->activo ? 'success' : 'secondary' }}">
                                {{ $cliente->activo ? __('Activo') : __('Inactivo') }}
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('clientes.show', $cliente) }}" class="btn btn-sm btn-outline-info" title="{{ __('Ver') }}"><i class="bi bi-eye"></i></a>
                            @can('editar clientes')
                            <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-sm btn-outline-warning ms-1" title="{{ __('Editar') }}"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can('eliminar clientes')
                            <form method="POST" action="{{ route('clientes.destroy', $cliente) }}" class="d-inline" data-confirmar="{{ __('¿Eliminar cliente :nombre?', ['nombre' => $cliente->nombre]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger ms-1" title="{{ __('Eliminar') }}"><i class="bi bi-trash"></i></button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-inbox display-5 d-block mb-2"></i>{{ __('No se encontraron clientes') }}
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($clientes->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">{{ __('Mostrando :desde–:hasta de :total', ['desde' => $clientes->firstItem(), 'hasta' => $clientes->lastItem(), 'total' => $clientes->total()]) }}</small>
        {{ $clientes->links() }}
    </div>
    @endif
</div>
@endsection
