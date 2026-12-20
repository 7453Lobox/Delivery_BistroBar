@extends('layouts.app')
@section('title', __('Entregas'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Entregas') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-geo-alt me-2 text-primary"></i>{{ __('Gestión de Entregas') }}</h4>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <select name="estado" class="form-select">
                    <option value="">{{ __('Todos los estados') }}</option>
                    @foreach(['asignado','recogido','en_camino','entregado','fallido','devuelto'] as $e)
                    <option value="{{ $e }}" {{ request('estado')===$e?'selected':'' }}>{{ \App\Support\Valores::texto($e) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="repartidor_id" class="form-select">
                    <option value="">{{ __('Todos los repartidores') }}</option>
                    @foreach($repartidores as $rep)
                    <option value="{{ $rep->id }}" {{ request('repartidor_id')==$rep->id?'selected':'' }}>{{ $rep->nombre_completo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="fecha" value="{{ request('fecha', \App\Support\Formato::ahora()->format('Y-m-d')) }}" class="form-control">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
                <a href="{{ route('entregas.index') }}" class="btn btn-outline-secondary ms-1"><i class="bi bi-x"></i></a>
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
                        <th class="ps-3">{{ __('Pedido') }}</th>
                        <th>{{ __('Cliente') }}</th>
                        <th>{{ __('Dirección') }}</th>
                        <th>{{ __('Repartidor') }}</th>
                        <th>{{ __('Asignado') }}</th>
                        <th>{{ __('Est. Entrega') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th class="pe-3">{{ __('Actualizar') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($entregas as $entrega)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('pedidos.show', $entrega->pedido) }}" class="fw-semibold text-decoration-none">{{ $entrega->pedido?->numero }}</a>
                        </td>
                        <td class="small">{{ $entrega->pedido?->cliente?->nombre_completo }}</td>
                        <td class="small">
                            {{ Str::limit($entrega->pedido?->direccion_entrega, 35) }}
                            @if($entrega->pedido?->distrito_entrega)<div class="text-muted">{{ $entrega->pedido->distrito_entrega }}</div>@endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $entrega->repartidor?->foto_url }}" class="avatar-sm" alt="">
                                <span class="small">{{ $entrega->repartidor?->nombre }}</span>
                            </div>
                        </td>
                        <td class="small text-muted">{{ \App\Support\Formato::hora($entrega->fecha_asignacion) }}</td>
                        <td class="small text-muted">{{ \App\Support\Formato::hora($entrega->fecha_entrega_estimada) }}</td>
                        <td><span class="badge bg-{{ $entrega->estado_badge }}">{{ \App\Services\EntregaService::texto($entrega->estado) }}</span></td>
                        <td class="pe-3">
                            @if(!in_array($entrega->estado, ['entregado','fallido','devuelto']))
                            @can('actualizar entregas')
                            <form method="POST" action="{{ route('entregas.actualizar-estado', $entrega) }}">
                                @csrf
                                <div class="d-flex gap-1">
                                    <select name="estado" class="form-select form-select-sm" style="width:130px" required>
                                        <option value="">{{ __('Cambiar…') }}</option>
                                        @foreach(\App\Services\EntregaService::siguientes($entrega) as $e)
                                        <option value="{{ $e }}">{{ \App\Services\EntregaService::texto($e) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check"></i></button>
                                </div>
                            </form>
                            @endcan
                            @else
                            <span class="text-muted small">{{ __('Finalizado') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-geo display-4 d-block mb-2"></i>{{ __('No hay entregas para mostrar') }}
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($entregas->hasPages())
    <div class="card-footer d-flex justify-content-between">
        <small class="text-muted">{{ __(':total entregas', ['total' => $entregas->total()]) }}</small>
        {{ $entregas->links() }}
    </div>
    @endif
</div>
@endsection
