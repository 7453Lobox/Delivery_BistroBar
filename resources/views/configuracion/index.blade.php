@extends('layouts.app')
@section('title', __('Configuración'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Configuración') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-gear me-2 text-primary"></i>{{ __('Configuración del Sistema') }}</h4>
</div>

<form method="POST" action="{{ route('configuracion.update') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <!-- Empresa -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>{{ __('Datos de la Empresa') }}</div>
                <div class="card-body">
                    @foreach($configs->get('empresa', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __(ucfirst(str_replace(['empresa_','_'], ['','  '], $config->clave))) }}</label>
                        <input type="text" name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                        @if($config->descripcion)<div class="form-text">{{ $config->descripcion }}</div>@endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Delivery -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-truck me-2 text-success"></i>{{ __('Configuración de Delivery') }}</div>
                <div class="card-body">
                    @foreach($configs->get('delivery', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __(ucfirst(str_replace(['delivery_','_'], ['','  '], $config->clave))) }}</label>
                        <input type="{{ $config->tipo === 'number' ? 'number' : 'text' }}"
                               step="{{ $config->tipo === 'number' ? '0.50' : null }}"
                               name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><i class="bi bi-sliders me-2 text-info"></i>{{ __('Sistema') }}</div>
                <div class="card-body">
                    @foreach($configs->get('sistema', collect()) as $config)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __(ucfirst(str_replace('_', ' ', $config->clave))) }}</label>
                        <input type="{{ $config->tipo === 'number' ? 'number' : 'text' }}"
                               name="{{ $config->clave }}" value="{{ old($config->clave, $config->valor) }}" class="form-control">
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i>{{ __('Guardar Configuración') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

@if($empresa)
@can('editar configuracion')
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-image me-2 text-primary"></i>{{ __('Logo de la empresa') }}</div>
    <div class="card-body">
        @include('partials.logo-form', ['accion' => route('configuracion.logo'), 'logo' => $empresa->logoUrl(), 'nombre' => $empresa->nombre])
    </div>
</div>
@endcan
@endif

@if($empresa)
{{-- F3-07: impuestos de la empresa --}}
@php([$impSugeridoNombre, $impSugeridoTasa] = \App\Support\Impuestos::sugerido($empresa->pais))
@php($impSugeridoTasaTexto = \App\Support\Formato::numero($impSugeridoTasa, $impSugeridoTasa == floor($impSugeridoTasa) ? 0 : 2))
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-percent me-2 text-primary"></i>{{ __('Impuestos') }}</div>
    <div class="card-body">
        @can('editar configuracion')
        <form method="POST" action="{{ route('configuracion.impuestos') }}">
            @csrf @method('PUT')
            <div class="form-check form-switch mb-3">
                <input type="hidden" name="impuesto_activo" value="0">
                <input type="checkbox" class="form-check-input" name="impuesto_activo" id="impuestoActivo" value="1"
                       @checked(old('impuesto_activo', $empresa->impuesto_activo))>
                <label class="form-check-label fw-semibold" for="impuestoActivo">{{ __('Cobrar impuesto en los pedidos') }}</label>
                @error('impuesto_activo')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="impuestoNombre">{{ __('Nombre del impuesto') }}</label>
                    <input type="text" name="impuesto_nombre" id="impuestoNombre" maxlength="20"
                           value="{{ old('impuesto_nombre', $empresa->impuesto_nombre ?: $impSugeridoNombre) }}"
                           class="form-control @error('impuesto_nombre') is-invalid @enderror">
                    @error('impuesto_nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="impuestoTasa">{{ __('Tasa') }}</label>
                    <div class="input-group has-validation">
                        <input type="number" name="impuesto_tasa" id="impuestoTasa" step="0.01" min="0" max="100"
                               value="{{ old('impuesto_tasa', ($empresa->impuesto_tasa !== null && (float) $empresa->impuesto_tasa > 0) ? (float) $empresa->impuesto_tasa : $impSugeridoTasa) }}"
                               class="form-control @error('impuesto_tasa') is-invalid @enderror">
                        <span class="input-group-text">%</span>
                        @error('impuesto_tasa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="form-check mt-3">
                <input type="hidden" name="precios_con_impuesto" value="0">
                <input type="checkbox" class="form-check-input" name="precios_con_impuesto" id="preciosConImpuesto" value="1"
                       @checked(old('precios_con_impuesto', $empresa->precios_con_impuesto ?? true))>
                <label class="form-check-label" for="preciosConImpuesto">{{ __('Los precios de los productos ya incluyen el impuesto') }}</label>
                @error('precios_con_impuesto')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            <div class="form-text mt-3">
                @if($impSugeridoTasa > 0)
                {{ __('Sugerido para :pais: :nombre :tasa %. Confírmalo con tu contador.', ['pais' => __(\App\Support\Paises::datos((string) $empresa->pais)['nombre']), 'nombre' => $impSugeridoNombre, 'tasa' => $impSugeridoTasaTexto]) }}<br>
                @endif
                {{ __('El costo de envío no lleva impuesto. Los pedidos ya creados no cambian.') }}
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i>{{ __('Guardar impuestos') }}
                </button>
            </div>
        </form>
        @else
        @php($impConf = \App\Support\Impuestos::de($empresa))
        <dl class="row mb-0 small">
            <dt class="col-sm-5">{{ __('Cobrar impuesto en los pedidos') }}</dt>
            <dd class="col-sm-7">{{ $empresa->impuesto_activo ? __('Sí') : __('No') }}</dd>
            @if($empresa->impuesto_activo)
            <dt class="col-sm-5">{{ __('Impuesto') }}</dt>
            <dd class="col-sm-7">{{ \App\Support\Impuestos::etiqueta($impConf['nombre'], $impConf['tasa'], $impConf['incluido']) }}</dd>
            <dt class="col-sm-5">{{ __('Los precios de los productos ya incluyen el impuesto') }}</dt>
            <dd class="col-sm-7">{{ $impConf['incluido'] ? __('Sí') : __('No') }}</dd>
            @endif
        </dl>
        <div class="form-text mt-2">{{ __('El costo de envío no lleva impuesto. Los pedidos ya creados no cambian.') }}</div>
        @endcan
    </div>
</div>
@endif

@if($empresa)
{{-- F3-08: métodos de pago que acepta la empresa (los de su país) --}}
@php($metodosActivos = \App\Support\MetodosPago::activos($empresa))
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-wallet2 me-2 text-primary"></i>{{ __('Métodos de pago') }}</div>
    <div class="card-body">
        @can('editar configuracion')
        <form method="POST" action="{{ route('configuracion.metodos-pago') }}">
            @csrf @method('PUT')
            <div class="row g-2">
                @foreach(\App\Support\MetodosPago::delPais($empresa->pais) as $m)
                <div class="col-6 col-md-4">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="metodos_pago[]" id="metodo_{{ $m }}" value="{{ $m }}"
                               @checked(in_array($m, old('metodos_pago', $metodosActivos), true))>
                        <label class="form-check-label" for="metodo_{{ $m }}">
                            <i class="bi {{ \App\Support\MetodosPago::icono($m) }} me-1"></i>{{ \App\Support\MetodosPago::nombre($m) }}
                        </label>
                    </div>
                </div>
                @endforeach
            </div>
            @error('metodos_pago')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            <div class="form-text mt-3">{{ __('Son los que se pueden elegir al crear un pedido y al registrar un pago. Los pedidos ya creados conservan el suyo.') }}</div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i>{{ __('Guardar métodos de pago') }}
                </button>
            </div>
        </form>
        @else
        <p class="mb-0 small">{{ collect($metodosActivos)->map(fn ($m) => \App\Support\MetodosPago::nombre($m))->implode(', ') }}</p>
        @endcan
    </div>
</div>
@endif

@if($empresa)
{{-- F3-10: política de tratamiento de datos personales (Ley 1581 en Colombia) --}}
<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shield-lock me-2 text-primary"></i>{{ __('Política de tratamiento de datos') }}</span>
        <a href="{{ route('politica-datos') }}" target="_blank" rel="noopener" class="small text-decoration-none">
            <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Ver cómo la ven tus clientes') }}
        </a>
    </div>
    <div class="card-body">
        @can('editar configuracion')
        @if(blank($empresa->politica_datos))
        <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Estás usando el borrador de la plataforma. Debe revisarlo un abogado antes de publicarlo.') }}</div>
        @elseif($empresa->politica_datos_at)
        <div class="form-text mb-2">{{ __('Actualizada el :fecha', ['fecha' => \App\Support\Formato::fechaHora($empresa->politica_datos_at)]) }}</div>
        @endif
        <form method="POST" action="{{ route('configuracion.politica-datos') }}">
            @csrf @method('PUT')
            <textarea name="politica_datos" rows="14" class="form-control @error('politica_datos') is-invalid @enderror">{{ old('politica_datos', $empresa->politica_datos ?? \App\Support\ProteccionDatos::borrador($empresa)) }}</textarea>
            @error('politica_datos')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text mt-2">{{ __('Si borras todo el texto, se vuelve a usar el borrador.') }}</div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i>{{ __('Guardar política') }}
                </button>
            </div>
        </form>
        @else
        <p class="mb-0 small">{{ __('La política está publicada para tus clientes en el enlace de arriba.') }}</p>
        @endcan
    </div>
</div>
@endif

@if($empresa)
{{-- F2-08: plan y módulos de la empresa (los cambia la plataforma, no la empresa) --}}
<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>{{ __('Plan y módulos') }}</span>
        <span class="badge bg-primary">{{ $empresa->plan?->nombre ?? __('Sin plan') }}</span>
    </div>
    <div class="card-body">
        <div class="row g-2">
            @foreach(\App\Support\Modulos::claves() as $clave)
            @php($activo = $empresa->tieneModulo($clave))
            <div class="col-md-6 col-xl-4">
                <div class="d-flex align-items-start gap-2 small">
                    <i class="bi {{ $activo ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-muted' }} mt-1"></i>
                    <div>
                        <span class="fw-semibold {{ $activo ? '' : 'text-muted' }}">{{ \App\Support\Modulos::nombre($clave) }}</span>
                        @if(\App\Support\Modulos::esBasico($clave))<span class="badge bg-light text-secondary border ms-1">{{ __('básico') }}</span>@endif
                        <div class="text-muted">{{ \App\Support\Modulos::descripcion($clave) }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        {{-- F2-10: uso frente a los límites del plan --}}
        <h6 class="fw-semibold mt-4 mb-3">{{ __('Uso del plan') }}</h6>
        @include('partials.uso-plan', ['uso' => \App\Support\LimitesPlan::resumen($empresa)])
        <div class="form-text mt-3">{{ __('Para cambiar de plan o activar un módulo, comunícate con el soporte de la plataforma.') }}</div>
    </div>
</div>
@endif
@endsection
