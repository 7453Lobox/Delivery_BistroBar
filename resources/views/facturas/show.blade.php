@extends('layouts.app')
@section('title', ($factura->estado === 'simulada' ? __('Orden de compra :numero', ['numero' => $factura->numero_completo]) : __('Factura :numero', ['numero' => $factura->numero_completo])))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('facturas.index') }}">{{ __('Facturas') }}</a></li>
        <li class="breadcrumb-item active">{{ $factura->numero_completo }}</li>
    </ol></nav>
@endsection

@section('content')
@php
    $empresaFactura = \App\Support\EmpresaActual::empresa();
    $regimenes = config('facturacion.regimenes');
    $moneda = $factura->moneda;
@endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title d-inline"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>{{ ($factura->estado === 'simulada' ? __('Orden de compra :numero', ['numero' => $factura->numero_completo]) : __('Factura :numero', ['numero' => $factura->numero_completo])) }}</h4>
        <span class="badge bg-{{ $factura->estadoColor() }} ms-2 fs-6">{{ $factura->estadoTexto() }}</span>
    </div>
    <div class="d-flex gap-2">
        @if($factura->reintentable())
        <form method="POST" action="{{ route('facturas.reintentar', $factura) }}">
            @csrf
            <button type="submit" class="btn btn-warning" data-cargando="{{ __('Enviando...') }}">
                <i class="bi bi-arrow-clockwise me-1"></i>{{ __('Reintentar envío') }}
            </button>
        </form>
        @endif
        @if($factura->pedido)
        <a href="{{ route('pedidos.show', $factura->pedido) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver al pedido') }}</a>
        @else
        <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
        @endif
    </div>
</div>

@if($factura->estado === 'simulada')
<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>{{ __('Orden de compra: no se envió a la DIAN.') }}
</div>
@endif

@if($factura->error)
<div class="alert alert-danger small">
    <i class="bi bi-exclamation-triangle me-1"></i><strong>{{ __('Error:') }}</strong> {{ $factura->error }}
</div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <!-- Productos -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-list-check me-2 text-primary"></i>{{ __('Productos') }}</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr>
                            <th class="ps-3">{{ __('Producto') }}</th>
                            <th class="text-center">{{ __('Cantidad') }}</th>
                            <th class="text-end">{{ __('Precio Unit.') }}</th>
                            <th class="text-end pe-3">{{ __('Subtotal') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach($factura->pedido?->items ?? [] as $item)
                        <tr>
                            <td class="ps-3">{{ $item->nombre_producto }}</td>
                            <td class="text-center">{{ $item->cantidad }}</td>
                            <td class="text-end">{{ \App\Support\Dinero::formato($item->precio_unitario, $moneda) }}</td>
                            <td class="text-end pe-3">{{ \App\Support\Dinero::formato($item->subtotal, $moneda) }}</td>
                        </tr>
                        @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr><td colspan="3" class="text-end ps-3">{{ __('Subtotal:') }}</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($factura->subtotal, $moneda) }}</td></tr>
                            @if($factura->descuento > 0)
                            <tr class="text-danger"><td colspan="3" class="text-end">{{ __('Descuento:') }}</td><td class="text-end pe-3">- {{ \App\Support\Dinero::formato($factura->descuento, $moneda) }}</td></tr>
                            @endif
                            <tr><td colspan="3" class="text-end">{{ __('Envío:') }}</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($factura->costo_envio, $moneda) }}</td></tr>
                            <tr><td colspan="3" class="text-end">{{ __('Impuesto:') }}</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($factura->impuesto, $moneda) }}</td></tr>
                            <tr class="table-primary fw-bold"><td colspan="3" class="text-end fs-5">{{ __('TOTAL:') }}</td><td class="text-end pe-3 fs-5">{{ \App\Support\Dinero::formato($factura->total, $moneda) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Emisor -->
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-building me-2"></i>{{ __('Emisor') }}</div>
                    <div class="card-body small">
                        <div class="fw-bold">{{ $empresaFactura?->razon_social ?: ($empresaFactura?->nombre ?? '—') }}</div>
                        <div><strong>{{ __('NIT:') }}</strong> {{ $empresaFactura?->nit ? $empresaFactura->nit.($empresaFactura->nit_dv !== null && $empresaFactura->nit_dv !== '' ? '-'.$empresaFactura->nit_dv : '') : '—' }}</div>
                        <div><strong>{{ __('Régimen:') }}</strong> {{ $empresaFactura?->regimen_fiscal ? __($regimenes[$empresaFactura->regimen_fiscal] ?? '') : '—' }}</div>
                    </div>
                </div>
            </div>
            <!-- Cliente -->
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-person me-2"></i>{{ __('Cliente') }}</div>
                    <div class="card-body small">
                        <div class="fw-bold">{{ $factura->cliente_nombre }}</div>
                        <div><strong>{{ __('Documento:') }}</strong> {{ $factura->cliente_documento ? trim($factura->cliente_tipo_documento.' '.$factura->cliente_documento) : '—' }}</div>
                        @if($factura->cliente_email)<div><strong>{{ __('Email:') }}</strong> {{ $factura->cliente_email }}</div>@endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Datos de la factura -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>{{ __('Datos de la factura') }}</div>
            <div class="card-body small">
                <div class="mb-1"><strong>{{ __('Número:') }}</strong> {{ $factura->numero_completo }}</div>
                <div class="mb-1"><strong>{{ __('Estado:') }}</strong> <span class="badge bg-{{ $factura->estadoColor() }}">{{ $factura->estadoTexto() }}</span></div>
                <div class="mb-1"><strong>{{ __('Proveedor:') }}</strong> {{ $factura->proveedor }}</div>
                <div class="mb-1"><strong>{{ __('Emitida:') }}</strong> {{ \App\Support\Formato::fechaHora($factura->emitida_at) }}</div>
                <div class="mb-1"><strong>{{ __('Intentos de envío:') }}</strong> {{ (int) $factura->intentos }}</div>
                @if($factura->pedido)
                <div class="mb-1"><strong>{{ __('Pedido:') }}</strong> <a href="{{ route('pedidos.show', $factura->pedido) }}" class="text-decoration-none">{{ $factura->pedido->numero }}</a></div>
                @endif
                @if($factura->cufe)
                <div class="mt-2"><strong>{{ __('CUFE:') }}</strong></div>
                <code class="d-block text-break">{{ $factura->cufe }}</code>
                @endif
            </div>
        </div>

        <!-- Resolución -->
        <div class="card">
            <div class="card-header"><i class="bi bi-file-earmark-text me-2"></i>{{ __('Resolución de numeración') }}</div>
            <div class="card-body small">
                @if($factura->resolucion)
                <div class="mb-1"><strong>{{ __('Resolución:') }}</strong> {{ $factura->resolucion->numero_resolucion }}</div>
                <div class="mb-1"><strong>{{ __('Prefijo:') }}</strong> {{ $factura->resolucion->prefijo !== '' ? $factura->resolucion->prefijo : '—' }}</div>
                <div class="mb-1"><strong>{{ __('Rango:') }}</strong> {{ \App\Support\Formato::numero($factura->resolucion->desde) }} – {{ \App\Support\Formato::numero($factura->resolucion->hasta) }}</div>
                @else
                <span class="text-muted">—</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
