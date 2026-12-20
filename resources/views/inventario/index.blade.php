@extends('layouts.app')
@section('title', __('Inventario'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Inventario') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-boxes me-2 text-primary"></i>{{ __('Control de Inventario') }}</h4>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card text-center"><div class="card-body">
        <i class="bi bi-box-seam text-primary fs-2"></i>
        <div class="text-muted small mt-1">{{ __('Productos') }}</div>
        <h4 class="mb-0">{{ $resumen['total_productos'] }}</h4>
    </div></div></div>
    <div class="col-md-3"><div class="card text-center border-warning"><div class="card-body">
        <i class="bi bi-exclamation-triangle text-warning fs-2"></i>
        <div class="text-muted small mt-1">{{ __('Stock bajo') }}</div>
        <h4 class="mb-0 text-warning">{{ $resumen['stock_bajo'] }}</h4>
    </div></div></div>
    <div class="col-md-3"><div class="card text-center border-danger"><div class="card-body">
        <i class="bi bi-x-circle text-danger fs-2"></i>
        <div class="text-muted small mt-1">{{ __('Agotados') }}</div>
        <h4 class="mb-0 text-danger">{{ $resumen['agotados'] }}</h4>
    </div></div></div>
    <div class="col-md-3"><div class="card text-center border-success"><div class="card-body">
        <i class="bi bi-cash-stack text-success fs-2"></i>
        <div class="text-muted small mt-1">{{ __('Valor inventario') }}</div>
        <h4 class="mb-0 text-success">{{ \App\Support\Dinero::formato($resumen['valor_inventario']) }}</h4>
    </div></div></div>
</div>

<div class="card">
    <div class="card-header">
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="{{ __('Buscar por nombre o código') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <select name="filtro" class="form-select" data-autoenviar>
                    <option value="">{{ __('Todos los productos') }}</option>
                    <option value="bajo" {{ request('filtro')==='bajo'?'selected':'' }}>{{ __('Stock bajo o crítico') }}</option>
                    <option value="agotado" {{ request('filtro')==='agotado'?'selected':'' }}>{{ __('Agotados') }}</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>{{ __('Filtrar') }}</button></div>
            <div class="col-md-2"><a href="{{ route('inventario.index') }}" class="btn btn-outline-secondary w-100">{{ __('Limpiar') }}</a></div>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">{{ __('Código') }}</th>
                    <th>{{ __('Producto') }}</th>
                    <th>{{ __('Categoría') }}</th>
                    <th class="text-center">{{ __('Stock') }}</th>
                    <th class="text-center">{{ __('Mínimo') }}</th>
                    <th class="text-end">{{ __('Precio') }}</th>
                    <th class="text-end pe-3">{{ __('Acciones') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($productos as $p)
                <tr>
                    <td class="ps-3"><code>{{ $p->codigo }}</code></td>
                    <td>{{ $p->nombre }}</td>
                    <td><small class="text-muted">{{ $p->categoria->nombre ?? '—' }}</small></td>
                    <td class="text-center">
                        @php
                            $clase = $p->stock == 0 ? 'danger' : ($p->stock <= $p->stock_minimo ? 'warning' : 'success');
                        @endphp
                        <span class="badge bg-{{ $clase }}">{{ $p->stock }}</span>
                    </td>
                    <td class="text-center text-muted">{{ $p->stock_minimo }}</td>
                    <td class="text-end">{{ \App\Support\Dinero::formato($p->precio) }}</td>
                    <td class="text-end pe-3">
                        <a href="{{ route('inventario.kardex', $p) }}" class="btn btn-sm btn-outline-info" title="{{ __('Kardex') }}"><i class="bi bi-clipboard-data"></i></a>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#m{{$p->id}}" title="{{ __('Ajustar stock') }}"><i class="bi bi-plus-slash-minus"></i></button>
                    </td>
                </tr>

                <!-- Modal ajuste -->
                <div class="modal fade" id="m{{$p->id}}" tabindex="-1">
                    <div class="modal-dialog"><div class="modal-content">
                        <form method="POST" action="{{ route('inventario.ajustar', $p) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">{{ __('Ajustar stock — :producto', ['producto' => $p->nombre]) }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="alert alert-info">{{ __('Stock actual:') }} <strong>{{ $p->stock }}</strong></div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">{{ __('Tipo *') }}</label>
                                        <select name="tipo" class="form-select" required>
                                            <option value="entrada">{{ __('Entrada (compra/reposición)') }}</option>
                                            <option value="ajuste">{{ __('Ajuste manual') }}</option>
                                            <option value="merma">{{ __('Merma / pérdida') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">{{ __('Cantidad *') }}</label>
                                        <input type="number" name="cantidad" class="form-control" required value="1">
                                    </div>
                                    <div class="col-12 form-text mt-0">{{ __('En "Ajuste manual" usa un número negativo para restar (ej. -3).') }}</div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">{{ __('Costo unitario (opcional)') }}</label>
                                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="costo_unitario" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">{{ __('Motivo *') }}</label>
                                        <input type="text" name="motivo" class="form-control" required placeholder="{{ __('Ej: Compra factura 0001') }}">
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Registrar') }}</button>
                            </div>
                        </form>
                    </div></div>
                </div>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $productos->links() }}</div>
</div>
@endsection
