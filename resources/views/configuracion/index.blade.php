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
