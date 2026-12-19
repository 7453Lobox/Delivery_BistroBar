@extends('layouts.app')
@section('title', __('Empresas'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">{{ __('Plataforma') }}</li>
        <li class="breadcrumb-item active">{{ __('Empresas') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-buildings me-2 text-primary"></i>{{ __('Empresas de la plataforma') }}</h4>
    <a href="{{ route('plataforma.empresas.alta') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Nueva empresa') }}</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body py-3">
        <div class="text-muted small">{{ __('Empresas') }}</div><div class="fs-4 fw-bold">{{ $totales['empresas'] }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-3">
        <div class="text-muted small">{{ __('Operando (activas o en prueba)') }}</div><div class="fs-4 fw-bold text-success">{{ $totales['operativas'] }}</div>
    </div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body py-3">
        <div class="text-muted small">{{ __('Suspendidas') }}</div><div class="fs-4 fw-bold text-warning">{{ $totales['suspendidas'] }}</div>
    </div></div></div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" value="{{ is_string(request('buscar')) ? request('buscar') : '' }}" class="form-control" placeholder="{{ __('Nombre o subdominio...') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="estado" class="form-select" aria-label="{{ __('Estado') }}">
                    <option value="">{{ __('Todos los estados') }}</option>
                    @foreach($estados as $estado)
                    <option value="{{ $estado->value }}" @selected(request('estado') === $estado->value)>{{ $estado->texto() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="plan" class="form-select" aria-label="{{ __('Plan') }}">
                    <option value="">{{ __('Todos los planes') }}</option>
                    @foreach($planes as $plan)
                    <option value="{{ $plan->clave }}" @selected(request('plan') === $plan->clave)>{{ $plan->nombre }}</option>
                    @endforeach
                    <option value="ninguno" @selected(request('plan') === 'ninguno')>{{ __('Sin plan') }}</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
                <a href="{{ route('plataforma.empresas.index') }}" class="btn btn-outline-secondary ms-1" aria-label="{{ __('Quitar filtros') }}"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3">{{ __('Empresa') }}</th>
                        <th>{{ __('País') }}</th>
                        <th>{{ __('Plan') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th class="text-end">{{ __('Usuarios') }}</th>
                        <th class="text-end">{{ __('Pedidos del mes') }}</th>
                        <th>{{ __('Alta') }}</th>
                        <th class="text-end pe-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($empresas as $empresa)
                    @php($topeUsuarios = $empresa->plan?->max_usuarios)
                    @php($topePedidos = $empresa->plan?->max_pedidos_mes)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('plataforma.empresas.show', $empresa) }}" class="fw-semibold text-decoration-none">{{ $empresa->nombre }}</a>
                            <div class="small text-muted">{{ $empresa->subdominio }}</div>
                        </td>
                        <td>{{ $empresa->nombrePais() }}</td>
                        <td>{{ $empresa->plan?->nombre ?? __('Sin plan') }}</td>
                        <td><span class="badge bg-{{ $empresa->estado->color() }}">{{ $empresa->estado->texto() }}</span></td>
                        <td class="text-end {{ $topeUsuarios && $empresa->usuarios_activos >= $topeUsuarios ? 'text-danger fw-semibold' : '' }}">
                            {{ $empresa->usuarios_activos }}{{ $topeUsuarios ? ' / '.$topeUsuarios : '' }}
                        </td>
                        <td class="text-end {{ $topePedidos && $pedidosMes[$empresa->id] >= $topePedidos ? 'text-danger fw-semibold' : '' }}">
                            {{ $pedidosMes[$empresa->id] }}{{ $topePedidos ? ' / '.$topePedidos : '' }}
                        </td>
                        <td class="small text-muted">{{ $empresa->created_at?->timezone(config('app.zona_horaria_visual'))->format('d/m/Y') }}</td>
                        <td class="text-end pe-3">
                            <a href="{{ route('plataforma.empresas.show', $empresa) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Ver ficha') }}"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No hay empresas con esos filtros.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($empresas->hasPages())
    <div class="card-footer bg-white">{{ $empresas->links() }}</div>
    @endif
</div>
@endsection
