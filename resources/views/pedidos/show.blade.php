@extends('layouts.app')
@section('title', __('Pedido :numero', ['numero' => $pedido->numero]))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">{{ __('Pedidos') }}</a></li>
        <li class="breadcrumb-item active">{{ $pedido->numero }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="page-title d-inline">{{ $pedido->numero }}</h4>
        <span class="badge bg-{{ $pedido->estado_badge }} ms-2 fs-6">{{ $pedido->estado_texto }}</span>
    </div>
    <div class="d-flex gap-2">
        <!-- Cambiar estado: solo las transiciones válidas para este usuario (F4-01) -->
        @php $siguientes = $pedido->estado_enum?->siguientesPara(auth()->user()) ?? []; @endphp
        @if($siguientes)
        @can('update', $pedido)
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-arrow-repeat me-1"></i>{{ __('Cambiar Estado') }}
            </button>
            <ul class="dropdown-menu">
                @foreach($siguientes as $est)
                <li>
                    <button type="button" class="dropdown-item" data-estado="{{ $est->value }}" data-texto="{{ $est->texto() }}" data-exige-motivo="{{ $est->exigeMotivo() ? '1' : '0' }}">
                        <span class="badge bg-{{ $est->color() }} me-2">●</span>{{ $est->accion() }}
                    </button>
                </li>
                @endforeach
            </ul>
        </div>
        @endcan
        @endif
        <div class="dropdown">
            <button class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-printer me-1"></i>{{ __('Imprimir') }}
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" target="_blank" href="{{ route('pedidos.ticket', $pedido) }}"><i class="bi bi-receipt me-2"></i>{{ __('Ticket 80mm') }}</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('pedidos.comprobante', $pedido) }}"><i class="bi bi-file-earmark-pdf me-2"></i>{{ __('Comprobante A4') }}</a></li>
            </ul>
        </div>
        @if($pedido->cliente && $pedido->cliente->telefono && \App\Support\Modulos::activo('notificaciones'))
        <button type="button" class="btn btn-success" id="btnWhatsapp" title="{{ __('Avisar al cliente por WhatsApp') }}">
            <i class="bi bi-whatsapp me-1"></i>{{ __('Notificar') }}
        </button>
        @endif
        <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
    </div>
</div>

<div class="row g-3">
    <!-- Info del pedido -->
    <div class="col-lg-8">
        <!-- Items -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-list-check me-2 text-primary"></i>{{ __('Productos del Pedido') }}</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr>
                        <th class="ps-3">{{ __('Producto') }}</th>
                        <th class="text-center">{{ __('Cantidad') }}</th>
                        <th class="text-end">{{ __('Precio Unit.') }}</th>
                        <th class="text-end pe-3">{{ __('Subtotal') }}</th>
                    </tr></thead>
                    <tbody>
                    @foreach($pedido->items as $item)
                    <tr>
                        <td class="ps-3">{{ $item->nombre_producto }}
                            @if($item->notas)<div class="text-muted small">{{ $item->notas }}</div>@endif
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">x{{ $item->cantidad }}</span></td>
                        <td class="text-end">{{ \App\Support\Dinero::formato($item->precio_unitario, $pedido->moneda) }}</td>
                        <td class="text-end pe-3 fw-semibold">{{ \App\Support\Dinero::formato($item->subtotal, $pedido->moneda) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr><td colspan="3" class="text-end ps-3">{{ __('Subtotal:') }}</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($pedido->subtotal, $pedido->moneda) }}</td></tr>
                        <tr><td colspan="3" class="text-end">{{ __('Delivery:') }}</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($pedido->costo_delivery, $pedido->moneda) }}</td></tr>
                        @if($pedido->descuento > 0)
                        <tr class="text-danger"><td colspan="3" class="text-end">{{ $pedido->codigo_cupon ? __('Descuento (cupón :codigo):', ['codigo' => $pedido->codigo_cupon]) : __('Descuento:') }}</td><td class="text-end pe-3">- {{ \App\Support\Dinero::formato($pedido->descuento, $pedido->moneda) }}</td></tr>
                        @endif
                        {{-- F3-07: impuesto guardado en el pedido (sumado al total o incluido en los precios) --}}
                        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
                        @unless($pedido->precios_con_impuesto)
                        <tr><td colspan="3" class="text-end">{{ \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false) }}:</td><td class="text-end pe-3">{{ \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda) }}</td></tr>
                        @endunless
                        @endif
                        <tr class="table-primary"><td colspan="3" class="text-end fs-5">{{ __('TOTAL:') }}</td><td class="text-end pe-3 fs-5">{{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</td></tr>
                        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
                        @if($pedido->precios_con_impuesto)
                        <tr class="fw-normal"><td colspan="4" class="text-end pe-3 small text-muted">{{ __('Incluye :impuesto: :monto', ['impuesto' => \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false), 'monto' => \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda)]) }}</td></tr>
                        @endif
                        @endif
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Repartidor / Asignar entrega (F2-09: solo con el módulo de repartidores) -->
        @feature('repartidores')
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bicycle me-2 text-primary"></i>{{ __('Asignación de Entrega') }}</span>
                @php
                    // Se asigna repartidor si el pedido puede salir o ya va en camino (F4-01)
                    $puedeAsignar = $pedido->estado === 'en_camino'
                        || ($pedido->estado_enum?->puedePasarA(\App\Enums\EstadoPedido::EnCamino) ?? false);
                @endphp
                @if($puedeAsignar)
                @can('asignar entregas')
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#formAsignar">
                    <i class="bi bi-person-plus me-1"></i>{{ __('Asignar Repartidor') }}
                </button>
                @endcan
                @elseif($pedido->estado === 'pendiente')
                <span class="small text-muted">{{ __('Confirma el pedido para poder asignar repartidor.') }}</span>
                @endif
            </div>
            @if($puedeAsignar)
            <div class="collapse {{ !$pedido->repartidor ? 'show' : '' }}" id="formAsignar">
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('entregas.asignar') }}">
                        @csrf
                        <input type="hidden" name="pedido_id" value="{{ $pedido->id }}">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <select name="repartidor_id" class="form-select" required>
                                    <option value="">{{ __('Seleccionar repartidor...') }}</option>
                                    @foreach($repartidores as $rep)
                                    <option value="{{ $rep->id }}" {{ $pedido->repartidor_id === $rep->id ? 'selected' : '' }}>
                                        {{ $rep->nombre_completo }} — {{ $rep->zona_asignada }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="datetime-local" name="fecha_entrega_estimada" class="form-control"
                                    value="{{ \App\Support\Formato::ahora()->addMinutes(45)->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-geo-alt me-1"></i>{{ __('Asignar') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @endif
            @if($pedido->repartidor)
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <img src="{{ $pedido->repartidor->foto_url }}" class="avatar-md" alt="">
                    <div>
                        <div class="fw-bold">{{ $pedido->repartidor->nombre_completo }}</div>
                        <div class="text-muted small"><i class="{{ $pedido->repartidor->vehiculo_icono }} me-1"></i>{{ \App\Support\Valores::texto($pedido->repartidor->tipo_vehiculo) }}</div>
                        <div class="text-muted small"><i class="bi bi-telephone me-1"></i>{{ \App\Support\Telefono::mostrar($pedido->repartidor->telefono) }}</div>
                    </div>
                    <div class="ms-auto text-end">
                        <span class="badge bg-{{ $pedido->repartidor->estado === 'disponible' ? 'success' : 'warning' }}">{{ \App\Support\Valores::texto($pedido->repartidor->estado) }}</span>
                        <div class="text-muted small mt-1">⭐ {{ $pedido->repartidor->calificacion }}</div>
                    </div>
                </div>
            </div>
            @endif
        </div>
        @endfeature

        <!-- Historial de entregas -->
        @if($pedido->entregas->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-geo me-2 text-primary"></i>{{ __('Historial de Entrega') }}</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th class="ps-3">{{ __('Estado') }}</th><th>{{ __('Repartidor') }}</th><th>{{ __('Asignado') }}</th><th>{{ __('Entregado') }}</th><th>{{ __('Tiempo') }}</th><th class="pe-3">{{ __('Acción') }}</th></tr></thead>
                    <tbody>
                    @foreach($pedido->entregas as $entrega)
                    <tr>
                        <td class="ps-3"><span class="badge bg-{{ $entrega->estado_badge }}">{{ \App\Services\EntregaService::texto($entrega->estado) }}</span></td>
                        <td>{{ $entrega->repartidor?->nombre }}</td>
                        <td class="small text-muted">{{ \App\Support\Formato::hora($entrega->fecha_asignacion) }}</td>
                        <td class="small text-muted">{{ \App\Support\Formato::hora($entrega->fecha_entrega_real) }}</td>
                        <td class="small">{{ $entrega->tiempo_minutos ? __(':minutos min', ['minutos' => $entrega->tiempo_minutos]) : '—' }}</td>
                        <td class="pe-3">
                            @if(!in_array($entrega->estado, ['entregado','fallido','devuelto']) && \App\Support\Modulos::activo('repartidores'))
                            @can('actualizar entregas')
                            <form method="POST" action="{{ route('entregas.actualizar-estado', $entrega) }}" class="d-inline">
                                @csrf
                                {{-- F4-06: solo los estados válidos; "Devuelto" se marca con el botón del pedido (pide motivo) --}}
                                <select name="estado" class="form-select form-select-sm d-inline w-auto" data-autoenviar="con-valor">
                                    <option value="">{{ __('Cambiar…') }}</option>
                                    @foreach(\App\Services\EntregaService::siguientes($entrega) as $e)
                                    <option value="{{ $e }}">{{ \App\Services\EntregaService::texto($e) }}</option>
                                    @endforeach
                                </select>
                            </form>
                            @endcan
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <!-- Columna derecha -->
    <div class="col-lg-4">
        <!-- Info cliente -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person me-2"></i>{{ __('Cliente') }}</div>
            <div class="card-body">
                @if($pedido->cliente)
                <div class="fw-bold">{{ $pedido->cliente->nombre_completo }}</div>
                <div class="text-muted small mb-1"><i class="bi bi-telephone me-1"></i>{{ \App\Support\Telefono::mostrar($pedido->cliente->telefono) }}</div>
                <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i>{{ \App\Support\Direccion::linea($pedido->direccion_entrega, $pedido->distrito_entrega, $pedido->ciudad_entrega, $pedido->codigo_postal_entrega) }}</div>
                @if($pedido->zona)<div class="text-muted small"><i class="bi bi-geo me-1"></i>{{ __('Zona: :zona', ['zona' => $pedido->zona->nombre]) }}</div>@endif
                @if($pedido->referencia_entrega)<div class="text-info small mt-1"><i class="bi bi-info-circle me-1"></i>{{ $pedido->referencia_entrega }}</div>@endif
                <a href="{{ route('clientes.show', $pedido->cliente) }}" class="btn btn-sm btn-outline-info mt-2">{{ __('Ver cliente') }}</a>
                @endif
            </div>
        </div>

        <!-- Pago -->
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-cash me-2"></i>{{ __('Pago') }}</span>
                <span class="badge bg-{{ $pedido->estado_pago === 'pagado' ? 'success' : ($pedido->estado_pago === 'parcial' ? 'warning' : 'danger') }}">
                    {{ \App\Support\Valores::texto($pedido->estado_pago) }}
                </span>
            </div>
            <div class="card-body">
                <div class="mb-2 small"><strong>{{ __('Método:') }}</strong> {{ \App\Support\Valores::texto($pedido->tipo_pago) }}</div>
                <div class="mb-2 small"><strong>{{ __('Total:') }}</strong> {{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</div>
                @php
                    // F4-07: lo que falta por pagar; el servidor no acepta más que esto.
                    $saldoPago = \App\Services\PagoService::saldo($pedido);
                    $sinCobro  = in_array($pedido->estado, ['cancelado', 'devuelto'], true);
                @endphp
                @foreach($pedido->pagos as $pago)
                <div class="small {{ $pago->estado === 'completado' ? 'text-success' : 'text-muted' }}">
                    <i class="bi {{ $pago->metodo_icono }} me-1"></i>{{ \App\Support\Dinero::formato($pago->monto, $pedido->moneda) }} · {{ \App\Support\Valores::texto($pago->metodo) }}
                    @if($pago->vuelto > 0)<span class="text-muted">{{ __('(vuelto :monto)', ['monto' => \App\Support\Dinero::formato($pago->vuelto, $pedido->moneda)]) }}</span>@endif
                    — {{ \App\Support\Formato::diaHora($pago->fecha_pago) }}
                    @if($pago->estado !== 'completado')<span class="badge bg-secondary">{{ $pago->estado }}</span>@endif
                </div>
                @endforeach
                @if($pedido->pagos->isNotEmpty() && $saldoPago > 0)
                <div class="mt-1 small fw-semibold text-danger">{{ __('Falta por pagar: :monto', ['monto' => \App\Support\Dinero::formato($saldoPago, $pedido->moneda)]) }}</div>
                @endif
                @if($saldoPago > 0 && ! $sinCobro && \App\Support\Modulos::activo('pagos'))
                @can('registrar pagos')
                <button class="btn btn-sm btn-success mt-2 w-100" data-bs-toggle="collapse" data-bs-target="#formPago">
                    <i class="bi bi-plus me-1"></i>{{ __('Registrar Pago') }}
                </button>
                <div class="collapse mt-2 {{ $errors->has('monto') || session('error') ? 'show' : '' }}" id="formPago">
                    <form method="POST" action="{{ route('pagos.store') }}">
                        @csrf
                        <input type="hidden" name="pedido_id" value="{{ $pedido->id }}">
                        <label class="form-label small mb-1" for="pagoMetodo">{{ __('Método') }}</label>
                        <select name="metodo" id="pagoMetodo" class="form-select form-select-sm mb-2">
                            @foreach(\App\Support\MetodosPago::paraPagos($pedido->tipo_pago) as $m)
                            <option value="{{ $m }}" {{ old('metodo', $pedido->tipo_pago) === $m ? 'selected' : '' }}>{{ \App\Support\MetodosPago::nombre($m) }}</option>
                            @endforeach
                        </select>
                        <label class="form-label small mb-1" for="pagoMonto">{{ __('Monto (máx. :monto)', ['monto' => \App\Support\Dinero::formato($saldoPago, $pedido->moneda)]) }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso($pedido->moneda) }}" min="0.01" max="{{ $saldoPago }}" name="monto" id="pagoMonto"
                            value="{{ old('monto', number_format($saldoPago, 2, '.', '')) }}"
                            class="form-control form-control-sm mb-2 @error('monto') is-invalid @enderror" required>
                        <div id="grupoRecibido">
                            <label class="form-label small mb-1" for="pagoRecibido">{{ __('Recibido en efectivo (opcional)') }}</label>
                            <input type="number" step="{{ \App\Support\Dinero::paso($pedido->moneda) }}" min="0" name="recibido" id="pagoRecibido" value="{{ old('recibido') }}"
                                class="form-control form-control-sm mb-1" placeholder="{{ __('Para calcular el vuelto') }}">
                            <div class="small text-muted mb-2" id="pagoVuelto"></div>
                        </div>
                        <input type="text" name="referencia" value="{{ old('referencia') }}" maxlength="60"
                            class="form-control form-control-sm mb-2" placeholder="{{ __('Referencia / N° de operación (opcional)') }}">
                        <button type="submit" class="btn btn-success btn-sm w-100">{{ __('Confirmar Pago') }}</button>
                    </form>
                </div>
                @endcan
                @elseif($saldoPago > 0 && $sinCobro && $pedido->pagos->isNotEmpty())
                <div class="small text-muted mt-2">{{ __('Pedido :estado: no se registran más pagos.', ['estado' => $pedido->estado]) }}</div>
                @endif
            </div>
        </div>

        {{-- F3-09: factura electrónica del pedido --}}
        @feature('facturacion')
        @can('facturar')
        @php
            $facturaPedido = \App\Models\Factura::query()->where('pedido_id', $pedido->id)->first();
        @endphp
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt-cutoff me-2"></i>{{ __('Factura electrónica') }}</span>
                @if($facturaPedido)
                <span class="badge bg-{{ $facturaPedido->estadoColor() }}">{{ $facturaPedido->estadoTexto() }}</span>
                @endif
            </div>
            <div class="card-body">
                @if($facturaPedido)
                <div class="mb-2 small"><strong>{{ __('Número:') }}</strong> {{ $facturaPedido->numero_completo }}</div>
                <a href="{{ route('facturas.show', $facturaPedido) }}" class="btn btn-sm btn-outline-primary w-100">
                    <i class="bi bi-eye me-1"></i>{{ $facturaPedido->estado === 'simulada' ? __('Ver orden de compra') : __('Ver factura') }}
                </a>
                @elseif($pedido->estado !== 'cancelado')
                <form method="POST" action="{{ route('facturas.emitir', $pedido) }}" data-confirmar="{{ config('facturacion.proveedor') === 'simulado' ? __('¿Generar la orden de compra de este pedido?') : __('¿Emitir la factura electrónica de este pedido?') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="bi bi-receipt me-1"></i>{{ config('facturacion.proveedor') === 'simulado' ? __('Generar orden de compra') : __('Emitir factura electrónica') }}
                    </button>
                </form>
                @else
                <div class="small text-muted">{{ __('Pedido cancelado: no se factura.') }}</div>
                @endif
                @if(config('facturacion.proveedor') === 'simulado')
                <div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>{{ __('Se genera una orden de compra (sin envío a la DIAN).') }}</div>
                @endif
            </div>
        </div>
        @endcan
        @endfeature

        <!-- Info adicional -->
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>{{ __('Información') }}</div>
            <div class="card-body small">
                <div class="mb-1"><strong>{{ __('Creado:') }}</strong> {{ \App\Support\Formato::fechaHora($pedido->created_at) }}</div>
                <div class="mb-1"><strong>{{ __('Operador:') }}</strong> {{ $pedido->operador?->name }}</div>
                @if($pedido->fecha_programada)<div class="mb-1"><strong>{{ __('Programado:') }}</strong> {{ \App\Support\Formato::diaHora($pedido->fecha_programada) }}</div>@endif
                @if($pedido->fecha_entrega)<div class="mb-1"><strong>{{ __('Entregado:') }}</strong> {{ \App\Support\Formato::fechaHora($pedido->fecha_entrega) }}</div>@endif
                @if($pedido->notas)<div class="mt-2 p-2 bg-light rounded"><small><strong>{{ __('Notas:') }}</strong> {{ $pedido->notas }}</small></div>@endif
                @if($pedido->motivo_cancelacion)<div class="mt-2 p-2 bg-danger-subtle rounded"><small><strong>{{ __('Cancelación:') }}</strong> {{ $pedido->motivo_cancelacion }}</small></div>@endif
            </div>
        </div>

        <!-- Cambios de estado (F4-01) -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-signpost-split me-2"></i>{{ __('Estados del pedido') }}</div>
            <ul class="list-group list-group-flush small">
                @forelse($pedido->historialEstados as $h)
                <li class="list-group-item">
                    <div class="d-flex justify-content-between">
                        <span>
                            @if($h->estado_anterior)
                                <span class="badge bg-{{ $h->estado_anterior->color() }}">{{ $h->estado_anterior->texto() }}</span> →
                            @endif
                            <span class="badge bg-{{ $h->estado_nuevo->color() }}">{{ $h->estado_nuevo->texto() }}</span>
                        </span>
                        <span class="text-muted text-nowrap">{{ \App\Support\Formato::diaHora($h->created_at) }}</span>
                    </div>
                    <div class="text-muted">{{ $h->usuario?->name ?? __('Sistema') }} · {{ $h->origen_texto }}</div>
                    @if($h->motivo)<div class="mt-1"><strong>{{ __('Motivo:') }}</strong> {{ $h->motivo }}</div>@endif
                </li>
                @empty
                <li class="list-group-item text-muted">{{ __('Sin cambios de estado registrados. El historial empieza con los cambios hechos desde esta versión.') }}</li>
                @endforelse
            </ul>
        </div>

        @include('pedidos._historial')
    </div>
</div>

@push('scripts')
<script @nonce>
// F4-07: vuelto (solo informativo; el servidor lo vuelve a calcular)
(function () {
    const metodo = document.getElementById('pagoMetodo');
    if (!metodo) return;
    const monto = document.getElementById('pagoMonto');
    const recibido = document.getElementById('pagoRecibido');
    const grupo = document.getElementById('grupoRecibido');
    const vuelto = document.getElementById('pagoVuelto');
    function refrescar() {
        grupo.style.display = metodo.value === 'efectivo' ? '' : 'none';
        const m = parseFloat(monto.value) || 0, r = parseFloat(recibido.value);
        if (metodo.value !== 'efectivo' || isNaN(r)) { vuelto.textContent = ''; return; }
        vuelto.textContent = r >= m ? @json(__('Vuelto: :monto')).replace(':monto', CrmDinero.formato(r - m)) : @json(__('Lo recibido es menos que el monto.'));
        vuelto.className = 'small mb-2 ' + (r >= m ? 'text-muted' : 'text-danger');
    }
    [metodo, monto, recibido].forEach(el => el.addEventListener('input', refrescar));
    metodo.addEventListener('change', refrescar);
    refrescar();
})();
// F1-17: eventos enlazados aquí (la CSP estricta bloquea onclick en el HTML).
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-estado]');
    if (btn) cambiarEstado(btn.dataset.estado, btn.dataset.texto, btn.dataset.exigeMotivo === '1');
});
document.getElementById('btnWhatsapp')?.addEventListener('click', notificarWhatsapp);
function cambiarEstado(estado, texto, exigeMotivo) {
    const pregunta = exigeMotivo
        ? CrmDialogo.pedir(@json(__('Motivo para dejar el pedido como ":estado":')).replace(':estado', texto), {requerido: true, boton: @json(__('Cambiar estado'))})
        : CrmDialogo.confirmar(@json(__('¿Cambiar el estado a ":estado"?')).replace(':estado', texto));
    pregunta.then(function (respuesta) {
        if (respuesta === null || respuesta === false) return;
        enviarEstado(estado, exigeMotivo ? respuesta : null);
    });
}
function enviarEstado(estado, motivo) {
    fetch('{{ route("pedidos.cambiar-estado", $pedido) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({estado: estado, motivo: motivo})
    })
    .then(r => r.json().then(d => ({ok: r.ok, d: d})))
    .then(({ok, d}) => {
        if (ok && d.success) { location.reload(); return; }
        CrmDialogo.avisar(d.message || @json(__('No se pudo cambiar el estado.')));
    })
    .catch(() => CrmDialogo.avisar(@json(__('No se pudo conectar con el servidor.'))));
}
function notificarWhatsapp() {
    fetch('{{ route("pedidos.notificar", $pedido) }}', {headers: {'Accept':'application/json'}})
    .then(r => r.json()).then(d => {
        if (d.whatsapp) {
            window.open(d.whatsapp, '_blank');
        } else {
            CrmDialogo.avisar(@json(__('No se pudo construir el enlace de WhatsApp.')));
        }
    });
}
</script>
@endpush
@endsection
