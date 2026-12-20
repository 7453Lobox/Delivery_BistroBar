@extends('layouts.app')
@section('title', __('Bitácora'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Bitácora') }}</li>
    </ol></nav>
@endsection

@section('content')
@use('App\Support\Bitacora')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>{{ __('Bitácora de auditoría') }}</h4>
        <small class="text-muted">{{ __('Quién cambió qué, cuándo y desde dónde. Nadie puede editar ni borrar estos registros.') }}</small>
    </div>
    <div class="d-flex gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>{{ __('Exportar') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('bitacora.exportar', array_merge(request()->query(), ['formato' => 'xlsx'])) }}">
                    <i class="bi bi-file-earmark-excel text-success me-2"></i>{{ __('Excel (.xlsx)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('bitacora.exportar', array_merge(request()->query(), ['formato' => 'pdf'])) }}">
                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>PDF <small class="text-muted">{{ __('(hasta 2.000 registros)') }}</small></a></li>
                <li><a class="dropdown-item" href="{{ route('bitacora.exportar', array_merge(request()->query(), ['formato' => 'txt'])) }}">
                    <i class="bi bi-file-earmark-text me-2"></i>{{ __('Texto (.txt)') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('bitacora.exportar', array_merge(request()->query(), ['formato' => 'csv'])) }}">
                    <i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><span class="dropdown-item-text small text-muted">{{ __('Se exporta lo que muestran los filtros actuales.') }}</span></li>
            </ul>
        </div>
        <form method="POST" action="{{ route('bitacora.verificar') }}">
            @csrf
            <button class="btn btn-outline-primary btn-sm" title="{{ __('Comprueba que ningún registro fue alterado en la base de datos') }}">
                <i class="bi bi-shield-check me-1"></i>{{ __('Verificar integridad') }}
            </button>
        </form>
    </div>
</div>

{{-- Resumen --}}
<div class="row g-2 mb-3">
    @foreach([
        [__('Cambios hoy'), $resumen['cambios_hoy'], 'bi-pencil-square', 'primary', []],
        [__('Usuarios activos hoy'), $resumen['usuarios_hoy'], 'bi-people', 'secondary', []],
        [__('Logins fallidos hoy'), $resumen['fallidos_hoy'], 'bi-x-octagon', $resumen['fallidos_hoy'] ? 'danger' : 'secondary', ['evento' => 'login_fallido', 'desde' => now(config('app.zona_horaria_visual'))->toDateString()]],
        [__('Bloqueos hoy'), $resumen['bloqueos_hoy'], 'bi-lock', $resumen['bloqueos_hoy'] ? 'danger' : 'secondary', ['evento' => 'login_bloqueado', 'desde' => now(config('app.zona_horaria_visual'))->toDateString()]],
        [__('Alertas (7 días)'), $resumen['alertas_7dias'], 'bi-exclamation-triangle', $resumen['alertas_7dias'] ? 'warning' : 'secondary', ['alertas' => 1, 'desde' => now(config('app.zona_horaria_visual'))->subDays(7)->toDateString()]],
    ] as [$titulo, $valor, $icono, $color, $filtro])
    <div class="col-6 col-md">
        <a href="{{ $filtro ? route('bitacora.index', $filtro) : '#' }}" class="text-decoration-none">
            <div class="card h-100 border-{{ $color }}">
                <div class="card-body py-2">
                    <div class="small text-muted"><i class="bi {{ $icono }} me-1 text-{{ $color }}"></i>{{ $titulo }}</div>
                    <div class="fs-4 fw-semibold text-{{ $color === 'secondary' ? 'body' : $color }}">{{ number_format($valor) }}</div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Filtros --}}
<form method="GET" class="card card-body mb-3 py-2">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Usuario') }}</label>
            <select name="usuario" class="form-select form-select-sm">
                <option value="">{{ __('Todos') }}</option>
                @foreach($usuarios as $u)
                    <option value="{{ $u->id }}" @selected(request('usuario') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Módulo') }}</label>
            <select name="modulo" class="form-select form-select-sm">
                <option value="">{{ __('Todos') }}</option>
                @foreach(Bitacora::MODULOS as $clave => $nombre)
                    <option value="{{ $clave }}" @selected(request('modulo') === $clave)>{{ __($nombre) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Evento') }}</label>
            <select name="evento" class="form-select form-select-sm">
                <option value="">{{ __('Todos') }}</option>
                @foreach(Bitacora::EVENTOS as $clave => [$nombre, $c])
                    <option value="{{ $clave }}" @selected(request('evento') === $clave)>{{ __($nombre) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Desde') }}</label>
            <input type="date" name="desde" value="{{ request('desde') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Hasta') }}</label>
            <input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">{{ __('Buscar') }}</label>
            <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="{{ __('Texto, valor o IP') }}">
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>{{ __('Filtrar') }}</button>
            <a href="{{ route('bitacora.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('Limpiar') }}</a>
            @if(request('lote'))
                <span class="badge bg-info-subtle text-info-emphasis align-self-center">{{ __('Mostrando una sola operación') }}</span>
            @endif
        </div>
    </div>
</form>

{{-- Registros --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th style="width:140px">{{ __('Fecha') }}</th>
                    <th>{{ __('Usuario') }}</th>
                    <th>{{ __('Módulo') }}</th>
                    <th>{{ __('Evento') }}</th>
                    <th>{{ __('Registro') }}</th>
                    <th>{{ __('Qué pasó') }}</th>
                    <th>{{ __('Origen') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($registros as $a)
                @php
                    [$eventoTxt, $eventoColor] = Bitacora::evento($a->event);
                    $cambios = Bitacora::cambios($a);
                    $enlace = Bitacora::enlace($a);
                    $totalLote = $a->batch_uuid ? ($lotes[$a->batch_uuid] ?? 1) : 1;
                    $alerta = in_array($a->event, Bitacora::EVENTOS_ALERTA, true);
                @endphp
                <tr class="{{ $alerta ? 'table-warning' : '' }}">
                    <td class="text-nowrap">
                        @php $fecha = $a->created_at->timezone(config('app.zona_horaria_visual')); @endphp
                        {{ $fecha->format('d/m/Y') }}<br>
                        <span class="text-muted">{{ $fecha->format('h:i:s a') }}</span>
                    </td>
                    <td>
                        @if($a->causer)
                            <div class="fw-semibold">{{ $a->causer->name }}</div>
                            <div class="text-muted">{{ $a->causer->getRoleNames()->first() }}</div>
                        @elseif($a->origen === 'consola')
                            <span class="text-muted"><i class="bi bi-gear me-1"></i>{{ __('Sistema') }}</span>
                        @else
                            <span class="text-muted">{{ __('Sin sesión') }}</span>
                        @endif
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ Bitacora::modulo($a->log_name) }}</span></td>
                    <td><span class="badge bg-{{ $eventoColor }}">{{ $eventoTxt }}</span></td>
                    <td>
                        @if($enlace)
                            <a href="{{ $enlace }}">{{ Bitacora::registro($a) }}</a>
                        @else
                            {{ Bitacora::registro($a) }}
                        @endif
                    </td>
                    <td>
                        <div>{{ ucfirst($a->description) }}
                            @if($cambios && $a->event === 'updated')
                                <span class="text-muted">({{ count($cambios) === 1 ? __(':cantidad campo', ['cantidad' => count($cambios)]) : __(':cantidad campos', ['cantidad' => count($cambios)]) }})</span>
                            @endif
                        </div>
                        @if($cambios)
                            <details class="mt-1">
                                <summary class="text-primary" style="cursor:pointer">{{ __('Ver detalle') }}</summary>
                                <table class="table table-sm table-bordered mt-2 mb-1 bg-white">
                                    <thead><tr><th>{{ __('Campo') }}</th><th>{{ __('Antes') }}</th><th>{{ __('Después') }}</th></tr></thead>
                                    <tbody>
                                    @foreach($cambios as [$campo, $antes, $despues])
                                        <tr>
                                            <td class="fw-semibold">{{ $campo }}</td>
                                            <td class="text-danger">{{ $antes }}</td>
                                            <td class="text-success">{{ $despues }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                <div class="text-muted" style="font-size:.75rem">
                                    {{ __('Registro #:id · huella :huella…', ['id' => $a->id, 'huella' => substr((string) $a->hash, 0, 12)]) }}
                                    @if($a->url) · {{ $a->url }} @endif
                                </div>
                            </details>
                        @endif
                        @if($totalLote > 1)
                            <a href="{{ route('bitacora.index', ['lote' => $a->batch_uuid]) }}" class="badge bg-info-subtle text-info-emphasis text-decoration-none mt-1">
                                <i class="bi bi-collection me-1"></i>{{ __('parte de una operación con :cantidad cambios', ['cantidad' => $totalLote]) }}
                            </a>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <div>{{ $a->ip ?? '—' }}</div>
                        <div class="text-muted">{{ Bitacora::dispositivo($a->user_agent) }}</div>
                        <span class="badge bg-light text-muted border">{{ strtoupper($a->origen ?? '') }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No hay registros con estos filtros.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($registros->hasPages())
        <div class="card-footer">{{ $registros->links() }}</div>
    @endif
</div>
@endsection
