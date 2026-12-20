@extends('layouts.app')
@section('title', __('Editar Pedido :numero', ['numero' => $pedido->numero]))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">{{ __('Pedidos') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pedidos.show', $pedido) }}">{{ $pedido->numero }}</a></li>
        <li class="breadcrumb-item active">{{ __('Editar') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-pencil me-2 text-warning"></i>{{ __('Editar Pedido :numero', ['numero' => $pedido->numero]) }}</h4>
    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>

<form method="POST" action="{{ route('pedidos.update', $pedido) }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Datos del Pedido') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Cliente') }}</label>
                            <input type="text" class="form-control" value="{{ $pedido->cliente->nombre }}" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Estado del pedido') }}</label>
                            <div><span class="badge bg-{{ $pedido->estado_badge }} fs-6">{{ $pedido->estado_texto }}</span></div>
                            <div class="form-text">{{ __('El estado se cambia con el botón "Cambiar Estado" de la ficha del pedido.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Repartidor') }}</label>
                            <input type="text" class="form-control" value="{{ $pedido->repartidor?->nombre_completo ?? __('Sin asignar') }}" disabled>
                            <div class="form-text">{{ __('Se asigna con "Asignar Repartidor" en la ficha del pedido.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Fecha programada') }}</label>
                            <input type="datetime-local" name="fecha_programada" value="{{ old('fecha_programada', \App\Support\Formato::campoFechaHora($pedido->fecha_programada)) }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Notas / observaciones') }}</label>
                            <textarea name="notas" rows="3" class="form-control">{{ old('notas', $pedido->notas) }}</textarea>
                        </div>
                        @if($pedido->motivo_cancelacion)
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Motivo de cancelación') }}</label>
                            <div class="p-2 bg-danger-subtle rounded small">{{ $pedido->motivo_cancelacion }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('Resumen') }}</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td>{{ __('Subtotal') }}</td><td class="text-end">{{ \App\Support\Dinero::formato($pedido->subtotal, $pedido->moneda) }}</td></tr>
                        <tr><td>{{ __('Delivery') }}</td><td class="text-end">{{ \App\Support\Dinero::formato($pedido->costo_delivery, $pedido->moneda) }}</td></tr>
                        <tr><td>{{ __('Descuento') }}</td><td class="text-end">- {{ \App\Support\Dinero::formato($pedido->descuento, $pedido->moneda) }}</td></tr>
                        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
                        @unless($pedido->precios_con_impuesto)
                        <tr><td>{{ \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false) }}</td><td class="text-end">{{ \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda) }}</td></tr>
                        @endunless
                        @endif
                        <tr class="fw-bold border-top"><td>{{ __('Total') }}</td><td class="text-end">{{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</td></tr>
                        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
                        @if($pedido->precios_con_impuesto)
                        <tr><td colspan="2" class="text-end small text-muted">{{ __('Incluye :impuesto: :monto', ['impuesto' => \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false), 'monto' => \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda)]) }}</td></tr>
                        @endif
                        @endif
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Guardar cambios') }}</button>
                    <a href="{{ route('pedidos.show', $pedido) }}" class="btn btn-outline-secondary">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
