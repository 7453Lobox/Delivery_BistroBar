@extends('layouts.app')
@section('title', __('Reporte de Ventas'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('reportes.index') }}">{{ __('Reportes') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Ventas') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>{{ __('Reporte de Ventas') }}</h4>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('Desde') }}</label>
                <input type="date" name="desde" value="{{ $desde->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('Hasta') }}</label>
                <input type="date" name="hasta" value="{{ $hasta->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">{{ __('Estado') }}</label>
                <select name="estado" class="form-select">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach(['pendiente','confirmado','preparando','en_camino','entregado','cancelado'] as $e)
                    <option value="{{ $e }}" {{ request('estado')===$e?'selected':'' }}>{{ \App\Support\Valores::texto($e) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex align-items-end">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>{{ __('Generar') }}</button>
            </div>
        </form>
    </div>
</div>

<!-- KPIs del período -->
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3 text-primary">{{ $resumen['total_pedidos'] }}</div>
            <small class="text-muted">{{ __('Total Pedidos') }}</small>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3 text-success">{{ $resumen['pedidos_entregados'] }}</div>
            <small class="text-muted">{{ __('Entregados') }}</small>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3 text-danger">{{ $resumen['pedidos_cancelados'] }}</div>
            <small class="text-muted">{{ __('Cancelados') }}</small>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3 text-success">{{ \App\Support\Dinero::formato($resumen['total_ingresos']) }}</div>
            <small class="text-muted">{{ __('Ingresos') }}</small>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3 text-info">{{ \App\Support\Dinero::formato($resumen['ticket_promedio']) }}</div>
            <small class="text-muted">{{ __('Ticket Prom.') }}</small>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card text-center"><div class="card-body">
            <div class="fw-bold fs-3">{{ \App\Support\Dinero::formato($resumen['total_delivery']) }}</div>
            <small class="text-muted">{{ __('Ingresos Delivery') }}</small>
        </div></div>
    </div>
</div>

<!-- Tabla detallada -->
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span>{{ __('Detalle de Pedidos — :desde al :hasta', ['desde' => $desde->format('d/m/Y'), 'hasta' => $hasta->format('d/m/Y')]) }}</span>
        <span class="text-muted small">{{ __(':cantidad registros', ['cantidad' => $pedidos->count()]) }}</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height:500px;overflow-y:auto">
            <table class="table table-hover table-sm mb-0">
                <thead class="sticky-top bg-white">
                    <tr>
                        <th class="ps-3">{{ __('N° Pedido') }}</th>
                        <th>{{ __('Cliente') }}</th>
                        <th>{{ __('Repartidor') }}</th>
                        <th>{{ __('Subtotal') }}</th>
                        <th>{{ __('Delivery') }}</th>
                        <th>{{ __('Total') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th>{{ __('Pago') }}</th>
                        <th>{{ __('Fecha') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($pedidos as $p)
                <tr>
                    <td class="ps-3"><a href="{{ route('pedidos.show', $p) }}" class="text-decoration-none">{{ $p->numero }}</a></td>
                    <td class="small">{{ $p->cliente?->nombre_completo }}</td>
                    <td class="small">{{ $p->repartidor?->nombre ?? '—' }}</td>
                    <td class="small">{{ \App\Support\Dinero::formato($p->subtotal, $p->moneda) }}</td>
                    <td class="small">{{ \App\Support\Dinero::formato($p->costo_delivery, $p->moneda) }}</td>
                    <td><strong>{{ \App\Support\Dinero::formato($p->total, $p->moneda) }}</strong></td>
                    <td><span class="badge bg-{{ $p->estado_badge }}">{{ $p->estado_texto }}</span></td>
                    <td><span class="badge bg-{{ $p->estado_pago === 'pagado' ? 'success' : 'warning' }}">{{ \App\Support\Valores::texto($p->estado_pago) }}</span></td>
                    <td class="small text-muted">{{ \App\Support\Formato::diaHora($p->created_at) }}</td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">{{ __('Sin registros en este período') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
