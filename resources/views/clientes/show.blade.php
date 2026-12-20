@extends('layouts.app')
@section('title', __('Cliente: :nombre', ['nombre' => $cliente->nombre_completo]))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">{{ __('Clientes') }}</a></li>
        <li class="breadcrumb-item active">{{ $cliente->nombre_completo }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-person me-2 text-primary"></i>{{ $cliente->nombre_completo }}</h4>
    <div>
        @can('editar clientes')
        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-warning"><i class="bi bi-pencil me-1"></i>{{ __('Editar') }}</a>
        @endcan
        @can('crear pedidos')
        <a href="{{ route('pedidos.create', ['cliente' => $cliente->ulid]) }}" class="btn btn-primary ms-2">
            <i class="bi bi-plus-lg me-1"></i>{{ __('Nuevo Pedido') }}
        </a>
        @endcan
    </div>
</div>

<div class="row g-3">
    <!-- Info del cliente -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <img src="{{ \App\Support\Avatar::url($cliente->nombre_completo) }}"
                     class="rounded-circle mb-3" width="80" height="80" alt="">
                <h5 class="fw-bold mb-1">{{ $cliente->nombre_completo }}</h5>
                @php $tipoBadge = ['regular'=>'secondary','frecuente'=>'info','vip'=>'warning'][$cliente->tipo] ?? 'secondary'; @endphp
                <span class="badge bg-{{ $tipoBadge }} mb-3">{{ \App\Support\Valores::texto($cliente->tipo) }}</span>
                <div class="text-start">
                    <div class="mb-2"><i class="bi bi-telephone me-2 text-muted"></i>{{ \App\Support\Telefono::mostrar($cliente->telefono) }}</div>
                    @if($cliente->telefono_alt)<div class="mb-2"><i class="bi bi-telephone-plus me-2 text-muted"></i>{{ \App\Support\Telefono::mostrar($cliente->telefono_alt) }}</div>@endif
                    @if($cliente->email)<div class="mb-2"><i class="bi bi-envelope me-2 text-muted"></i>{{ $cliente->email }}</div>@endif
                    {{-- F3-09: documento para la factura electrónica --}}
                    @if($cliente->numero_documento)<div class="mb-2"><i class="bi bi-person-vcard me-2 text-muted"></i>{{ $cliente->tipo_documento }} {{ $cliente->numero_documento }}</div>@endif
                    <div class="mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i>{{ \App\Support\Direccion::linea($cliente->direccion, $cliente->distrito, $cliente->ciudad, $cliente->codigo_postal) }}</div>
                    @if($cliente->referencia)<div class="mb-2 text-muted small"><i class="bi bi-info-circle me-2"></i>{{ $cliente->referencia }}</div>@endif
                </div>
                {{-- F3-10: autorización para tratar sus datos (Ley 1581) --}}
                <div class="text-start border-top pt-3 mt-2 small">
                    @if($cliente->anonimizado_at)
                        <span class="badge bg-secondary"><i class="bi bi-eraser me-1"></i>{{ __('Datos suprimidos') }}</span>
                    @elseif($cliente->autoriza_datos_at)
                        <span class="badge bg-success"><i class="bi bi-shield-check me-1"></i>{{ __('Autorizó el tratamiento de datos') }}</span>
                        <div class="text-muted mt-1">{{ \App\Support\Formato::fechaHora($cliente->autoriza_datos_at) }} · {{ \App\Support\ProteccionDatos::medio($cliente->autoriza_datos_medio) }}</div>
                    @else
                        <span class="badge bg-warning text-dark"><i class="bi bi-shield-exclamation me-1"></i>{{ __('Sin autorización de datos') }}</span>
                    @endif
                    @if($cliente->acepta_publicidad)
                        <div class="mt-1"><i class="bi bi-megaphone me-1 text-muted"></i>{{ __('Acepta recibir publicidad') }}</div>
                    @endif
                </div>
            </div>
        </div>
        {{-- F3-10: derechos del titular (acceso y supresión) --}}
        @if($cliente->anonimizado_at)
        <div class="alert alert-secondary mt-3 mb-0 small">
            <i class="bi bi-eraser me-1"></i>{{ __('Los datos personales de este cliente fueron suprimidos el :fecha.', ['fecha' => \App\Support\Formato::fechaHora($cliente->anonimizado_at)]) }}
        </div>
        @else
        @can('gestionar datos personales')
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-shield-lock me-2 text-primary"></i>{{ __('Datos personales') }}</div>
            <div class="card-body">
                <p class="small text-muted">{{ __('Si el cliente lo pide, entrégale una copia de sus datos o suprímelos.') }}</p>
                @error('confirmacion')<div class="alert alert-danger small py-2">{{ $message }}</div>@enderror
                <a href="{{ route('clientes.datos.exportar', $cliente) }}" class="btn btn-outline-primary btn-sm w-100">
                    <i class="bi bi-download me-1"></i>{{ __('Exportar sus datos') }}
                </a>
                <button type="button" class="btn btn-outline-danger btn-sm w-100 mt-2" data-bs-toggle="modal" data-bs-target="#modalSuprimirDatos">
                    <i class="bi bi-eraser me-1"></i>{{ __('Suprimir sus datos') }}
                </button>
            </div>
        </div>

        <div class="modal fade" id="modalSuprimirDatos" tabindex="-1" aria-labelledby="modalSuprimirDatosTitulo" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('clientes.datos.suprimir', $cliente) }}" class="modal-content">
                    @csrf @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalSuprimirDatosTitulo"><i class="bi bi-exclamation-triangle text-danger me-2"></i>{{ __('Suprimir sus datos') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Cerrar') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p>{{ __('Se borran nombre, teléfonos, correo, direcciones y notas. Sus pedidos y pagos se conservan sin datos personales. No se puede deshacer.') }}</p>
                        <label class="form-label fw-semibold" for="confirmacionSuprimir">{{ __('Escribe SUPRIMIR para confirmar') }}</label>
                        <input type="text" name="confirmacion" id="confirmacionSuprimir" class="form-control @error('confirmacion') is-invalid @enderror" autocomplete="off" required>
                        @error('confirmacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-eraser me-1"></i>{{ __('Suprimir sus datos') }}</button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
        @endif
        <!-- Estadísticas -->
        <div class="card mt-3">
            <div class="card-header">{{ __('Estadísticas') }}</div>
            <div class="card-body">
                <div class="row text-center g-2">
                    <div class="col-6">
                        <div class="fw-bold fs-4 text-primary">{{ $cliente->total_pedidos }}</div>
                        <small class="text-muted">{{ __('Total Pedidos') }}</small>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold fs-4 text-success">{{ \App\Support\Dinero::formato($cliente->total_gastado) }}</div>
                        <small class="text-muted">{{ __('Total Gastado') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial de pedidos -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history me-2 text-primary"></i>{{ __('Historial de Pedidos') }}
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">{{ __('N° Pedido') }}</th>
                                <th>{{ __('Fecha') }}</th>
                                <th>{{ __('Items') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Estado Pago') }}</th>
                                <th>{{ __('Estado') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($pedidos as $pedido)
                            <tr>
                                <td class="ps-3">
                                    <a href="{{ route('pedidos.show', $pedido) }}" class="fw-semibold text-decoration-none">{{ $pedido->numero }}</a>
                                </td>
                                <td class="small text-muted">{{ \App\Support\Formato::fechaHora($pedido->created_at) }}</td>
                                <td class="small">{{ __(':cantidad producto(s)', ['cantidad' => $pedido->items->count()]) }}</td>
                                <td><strong>{{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</strong></td>
                                <td><span class="badge bg-{{ $pedido->estado_pago === 'pagado' ? 'success' : ($pedido->estado_pago === 'parcial' ? 'warning' : 'danger') }}">
                                    {{ \App\Support\Valores::texto($pedido->estado_pago) }}
                                </span></td>
                                <td><span class="badge bg-{{ $pedido->estado_badge }}">{{ $pedido->estado_texto }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Sin pedidos registrados') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @if($cliente->notas)
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-sticky me-2"></i>{{ __('Notas Internas') }}</div>
            <div class="card-body text-muted">{{ $cliente->notas }}</div>
        </div>
        @endif
    </div>
</div>
@endsection
