@extends('layouts.app')
@section('title', __('Planes'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">{{ __('Plataforma') }}</li>
        <li class="breadcrumb-item active">{{ __('Planes') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="page-title"><i class="bi bi-box-seam me-2 text-primary"></i>{{ __('Planes') }}</h4>
</div>
<p class="text-muted small mb-4">
    {{ __('Un cambio aquí afecta a todas las empresas del plan. Topes vacíos = sin límite. Los módulos básicos (:modulos) van siempre incluidos.', ['modulos' => implode(', ', array_map(\App\Support\Modulos::nombre(...), \App\Support\Modulos::basicos()))]) }}
</p>

<div class="row g-3">
@foreach($planes as $plan)
    @php($modulosPlan = old('plan_ulid') === $plan->ulid ? (array) old('modulos', []) : $plan->modulos())
    <div class="col-xl-4 col-lg-6">
        <form method="POST" action="{{ route('plataforma.planes.update', $plan) }}" class="card h-100"
              data-confirmar="{{ __('¿Guardar el plan :plan? Afecta a :cantidad empresa(s).', ['plan' => $plan->nombre, 'cantidad' => $plan->empresas_count]) }}">
            @csrf @method('PUT')
            <input type="hidden" name="plan_ulid" value="{{ $plan->ulid }}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ $plan->nombre }} <span class="text-muted small">({{ $plan->clave }})</span></span>
                <span class="badge bg-light text-secondary border">{{ __(':cantidad empresa(s)', ['cantidad' => $plan->empresas_count]) }}</span>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label fw-semibold" for="nombre-{{ $plan->ulid }}">{{ __('Nombre') }}</label>
                    <input type="text" name="nombre" id="nombre-{{ $plan->ulid }}" class="form-control" maxlength="60" required value="{{ $plan->nombre }}">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold" for="descripcion-{{ $plan->ulid }}">{{ __('Descripción') }}</label>
                    <input type="text" name="descripcion" id="descripcion-{{ $plan->ulid }}" class="form-control" maxlength="255" value="{{ $plan->descripcion }}">
                </div>
                <div class="row g-2 mb-3">
                    @foreach(\App\Support\LimitesPlan::LIMITES as $clave => [$nombre, $columna, $aplica])
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="{{ $columna }}-{{ $plan->ulid }}">{{ $nombre === 'Pedidos este mes' ? __('Pedidos al mes') : $nombre }}</label>
                        <input type="number" min="1" name="{{ $columna }}" id="{{ $columna }}-{{ $plan->ulid }}" class="form-control form-control-sm"
                               value="{{ $plan->{$columna} }}" placeholder="{{ __('sin límite') }}">
                        @unless($aplica)<div class="form-text">{{ __('Aún no se aplica.') }}</div>@endunless
                    </div>
                    @endforeach
                </div>
                <div class="fw-semibold small mb-1">{{ __('Módulos opcionales') }}</div>
                @foreach(\App\Support\Modulos::opcionales() as $modulo)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="modulos[]" value="{{ $modulo }}" id="{{ $modulo }}-{{ $plan->ulid }}"
                           @checked(in_array($modulo, $modulosPlan, true))>
                    <label class="form-check-label small" for="{{ $modulo }}-{{ $plan->ulid }}">{{ \App\Support\Modulos::nombre($modulo) }}</label>
                </div>
                @endforeach
                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo-{{ $plan->ulid }}" @checked($plan->activo)>
                    <label class="form-check-label small" for="activo-{{ $plan->ulid }}">{{ __('Se ofrece a empresas nuevas') }}</label>
                </div>
            </div>
            <div class="card-footer bg-white text-end">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>{{ __('Guardar') }}</button>
            </div>
        </form>
    </div>
@endforeach
</div>
@endsection
