@extends('layouts.app')
@section('title', __('Producto: :producto', ['producto' => $producto->nombre]))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('productos.index') }}">{{ __('Productos') }}</a></li>
        <li class="breadcrumb-item active">{{ $producto->nombre }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-box-seam me-2 text-primary"></i>{{ $producto->nombre }}</h4>
    <div class="d-flex gap-2">
        @can('editar productos')
        <a href="{{ route('productos.edit', $producto) }}" class="btn btn-warning"><i class="bi bi-pencil me-1"></i>{{ __('Editar') }}</a>
        @endcan
        <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body">
                @if($producto->imagen)
                    <img src="{{ $producto->imagen_url }}" class="img-fluid rounded mb-2" style="max-height:260px">
                @else
                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height:260px">
                        <i class="bi bi-image text-muted" style="font-size:5rem"></i>
                    </div>
                @endif
                <h5 class="mt-3 mb-1">{{ $producto->nombre }}</h5>
                <span class="badge bg-{{ $producto->disponible ? 'success' : 'secondary' }}">
                    {{ $producto->disponible ? __('Disponible') : __('No disponible') }}
                </span>
                @if(!$producto->activo)<span class="badge bg-danger">{{ __('Inactivo') }}</span>@endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>{{ __('Información del Producto') }}</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">{{ __('Código') }}</th><td><code>{{ $producto->codigo }}</code></td></tr>
                    <tr><th>{{ __('Categoría') }}</th><td>{{ $producto->categoria->nombre ?? '—' }}</td></tr>
                    <tr><th>{{ __('Precio base') }}</th><td class="text-success fw-bold">{{ \App\Support\Dinero::formato($producto->precio) }}</td></tr>
                    <tr><th>{{ __('Precio delivery') }}</th><td>{{ \App\Support\Dinero::formato($producto->precio_delivery ?? $producto->precio) }}</td></tr>
                    <tr><th>{{ __('Unidad') }}</th><td>{{ \App\Support\Valores::texto($producto->unidad) }}</td></tr>
                    <tr><th>{{ __('Stock actual') }}</th>
                        <td>
                            <span class="badge bg-{{ $producto->stock > 10 ? 'success' : ($producto->stock > 0 ? 'warning' : 'danger') }}">
                                {{ $producto->stock }} {{ $producto->unidad }}
                            </span>
                        </td>
                    </tr>
                    <tr><th>{{ __('Total vendido') }}</th><td>{{ __(':cantidad unidades', ['cantidad' => $totalVendido]) }}</td></tr>
                    <tr><th>{{ __('Descripción') }}</th><td>{{ $producto->descripcion ?? '—' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>{{ __('Últimas ventas') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>{{ __('Pedido') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Fecha') }}</th><th class="text-center">{{ __('Cant.') }}</th><th class="text-end">{{ __('Subtotal') }}</th></tr>
                    </thead>
                    <tbody>
                        @forelse($ventasRecientes as $v)
                        <tr>
                            <td><a href="{{ route('pedidos.show', $v->pedido) }}">{{ $v->pedido->numero }}</a></td>
                            <td>{{ $v->pedido->cliente->nombre ?? '—' }}</td>
                            <td>{{ \App\Support\Formato::fechaHora($v->created_at) }}</td>
                            <td class="text-center">{{ $v->cantidad }}</td>
                            <td class="text-end">{{ \App\Support\Dinero::formato($v->subtotal, $v->pedido?->moneda) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">{{ __('Sin ventas registradas') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
