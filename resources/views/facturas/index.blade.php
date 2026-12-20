@extends('layouts.app')
@section('title', __('Facturas'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Facturas') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>{{ __('Facturas electrónicas') }}</h4>
</div>

{{-- F3-09: mientras no se conecte un proveedor autorizado, las facturas son simuladas --}}
@if(config('facturacion.proveedor') === 'simulado')
<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>{{ __('Proveedor de prueba: las facturas son simuladas y no se envían a la DIAN. El proveedor real se configura cuando lo elija el contador.') }}
</div>
@endif

<!-- Filtros -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <select name="estado" class="form-select">
                    <option value="">{{ __('Todos los estados') }}</option>
                    @foreach(\App\Models\Factura::ESTADOS as $clave => [$texto, $color])
                    <option value="{{ $clave }}" {{ request('estado') === $clave ? 'selected' : '' }}>{{ __($texto) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="buscar" value="{{ is_string(request('buscar')) ? request('buscar') : '' }}" class="form-control" placeholder="{{ __('Número, cliente o documento') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
                <a href="{{ route('facturas.index') }}" class="btn btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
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
                        <th class="ps-3">{{ __('Número') }}</th>
                        <th>{{ __('Fecha') }}</th>
                        <th>{{ __('Pedido') }}</th>
                        <th>{{ __('Cliente') }}</th>
                        <th class="text-end">{{ __('Total') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th class="pe-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($facturas as $f)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $f->numero_completo }}</td>
                        <td class="small text-muted">{{ \App\Support\Formato::fechaHora($f->emitida_at ?? $f->created_at) }}</td>
                        <td>
                            @if($f->pedido)
                            <a href="{{ route('pedidos.show', $f->pedido) }}" class="text-decoration-none">{{ $f->pedido->numero }}</a>
                            @else —
                            @endif
                        </td>
                        <td class="small">
                            {{ $f->cliente_nombre }}
                            @if($f->cliente_documento)<div class="text-muted">{{ $f->cliente_tipo_documento }} {{ $f->cliente_documento }}</div>@endif
                        </td>
                        <td class="text-end fw-semibold">{{ \App\Support\Dinero::formato($f->total, $f->moneda) }}</td>
                        <td><span class="badge bg-{{ $f->estadoColor() }}">{{ $f->estadoTexto() }}</span></td>
                        <td class="pe-3 text-end">
                            <a href="{{ route('facturas.show', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>{{ __('Ver') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-receipt display-4 d-block mb-2"></i>{{ __('No hay facturas') }}
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($facturas->hasPages())
    <div class="card-footer d-flex justify-content-between">
        <small class="text-muted">{{ __(':total registros', ['total' => $facturas->total()]) }}</small>
        {{ $facturas->links() }}
    </div>
    @endif
</div>
@endsection
