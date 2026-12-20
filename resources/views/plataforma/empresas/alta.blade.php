@extends('layouts.app')
@section('title', __('Nueva empresa'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">{{ __('Plataforma') }}</li>
        <li class="breadcrumb-item"><a href="{{ route('plataforma.empresas.index') }}">{{ __('Empresas') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Nueva empresa') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="page-title"><i class="bi bi-building-add me-2 text-primary"></i>{{ __('Nueva empresa') }}</h4>
    <form method="POST" action="{{ route('plataforma.empresas.alta.cancelar') }}" data-confirmar="{{ __('¿Cancelar el alta? Se pierde lo escrito.') }}">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg me-1"></i>{{ __('Cancelar') }}</button>
    </form>
</div>

{{-- Pasos --}}
<ol class="list-unstyled d-flex flex-wrap gap-2 mb-4" aria-label="{{ __('Pasos del alta') }}">
    @foreach($pasos as $numero => $nombre)
    <li>
        @if($numero < $paso)
            <a href="{{ route('plataforma.empresas.alta', $numero) }}" class="badge rounded-pill bg-success text-decoration-none fs-6 fw-normal">
                <i class="bi bi-check2"></i> {{ $numero }}. {{ $nombre }}
            </a>
        @else
            <span class="badge rounded-pill fs-6 fw-normal {{ $numero === $paso ? 'bg-primary' : 'bg-light text-secondary border' }}" @if($numero === $paso) aria-current="step" @endif>
                {{ $numero }}. {{ $nombre }}
            </span>
        @endif
    </li>
    @endforeach
</ol>

<div class="card" style="max-width: 46rem">
    <div class="card-body">
    @if($paso === 1)
        <form method="POST" action="{{ route('plataforma.empresas.alta.datos') }}">
            @csrf
            <div class="mb-3">
                <label for="nombre" class="form-label fw-semibold">{{ __('Nombre del negocio') }}</label>
                <input type="text" name="nombre" id="nombre" class="form-control" maxlength="120" required autofocus value="{{ old('nombre', $datos['nombre'] ?? '') }}">
            </div>
            <div class="mb-3">
                <label for="subdominio" class="form-label fw-semibold">{{ __('Subdominio') }}</label>
                <input type="text" name="subdominio" id="subdominio" class="form-control" maxlength="63" value="{{ old('subdominio', $datos['subdominio'] ?? '') }}"
                       placeholder="{{ __('Vacío: se propone desde el nombre') }}" aria-describedby="ayudaSubdominio">
                <div id="ayudaSubdominio" class="form-text">{{ __('Minúsculas, números y guiones. Identifica a la empresa y no se cambia después.') }}</div>
            </div>
            <div class="mb-4">
                <label for="pais" class="form-label fw-semibold">{{ __('País') }}</label>
                <select name="pais" id="pais" class="form-select" aria-describedby="ayudaPais" data-pais-region="{{ \App\Support\Paises::paraFormulario() }}">
                    @foreach($paises as $codigo => $pais)
                    <option value="{{ $codigo }}" @selected(old('pais', $datos['pais'] ?? \App\Support\Paises::POR_DEFECTO) === $codigo)>{{ __($pais['nombre']) }}</option>
                    @endforeach
                </select>
                <div id="ayudaPais" class="form-text">{{ __('Propone la moneda, la zona horaria y el idioma del paso siguiente.') }}</div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Siguiente') }} <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

    @elseif($paso === 2)
        <form method="POST" action="{{ route('plataforma.empresas.alta.plan') }}">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="moneda" class="form-label fw-semibold">{{ __('Moneda') }}</label>
                    <select name="moneda" id="moneda" class="form-select">
                        @foreach(\App\Support\Paises::monedas() as $moneda)
                        <option value="{{ $moneda }}" @selected(old('moneda', $datos['moneda']) === $moneda)>{{ $moneda }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="zona_horaria" class="form-label fw-semibold">{{ __('Zona horaria') }}</label>
                    <input type="text" name="zona_horaria" id="zona_horaria" class="form-control" list="zonasHorarias" required value="{{ old('zona_horaria', $datos['zona_horaria']) }}">
                    <datalist id="zonasHorarias">
                        @foreach($paises as $pais)<option value="{{ $pais['zona_horaria'] }}">@endforeach
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label for="idioma" class="form-label fw-semibold">{{ __('Idioma') }}</label>
                    <select name="idioma" id="idioma" class="form-select">
                        @foreach(\App\Support\Paises::idiomas() as $idioma)
                        <option value="{{ $idioma }}" @selected(old('idioma', $datos['idioma']) === $idioma)>{{ $idioma }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <fieldset class="mb-3">
                <legend class="form-label fw-semibold fs-6">{{ __('Plan') }}</legend>
                @foreach($planes as $plan)
                <div class="form-check border rounded p-2 ps-5 mb-2">
                    <input class="form-check-input" type="radio" name="plan_id" id="plan-{{ $plan->id }}" value="{{ $plan->id }}"
                           @checked((int) old('plan_id', $datos['plan_id'] ?? $planes->first()?->id) === $plan->id)>
                    <label class="form-check-label w-100" for="plan-{{ $plan->id }}">
                        <span class="fw-semibold">{{ $plan->nombre }}</span>
                        <span class="text-muted small d-block">{{ $plan->descripcion }}</span>
                        <span class="text-muted small d-block">
                            {{ __('Usuarios :usuarios · repartidores :repartidores · pedidos/mes :pedidos', ['usuarios' => $plan->max_usuarios ?? '∞', 'repartidores' => $plan->max_repartidores ?? '∞', 'pedidos' => $plan->max_pedidos_mes ?? '∞']) }}
                            · {{ __('módulos:') }} {{ implode(', ', array_map(\App\Support\Modulos::nombre(...), $plan->modulos())) ?: __('solo básicos') }}
                        </span>
                    </label>
                </div>
                @endforeach
            </fieldset>

            <div class="mb-4">
                <label for="estado" class="form-label fw-semibold">{{ __('Empieza') }}</label>
                <select name="estado" id="estado" class="form-select">
                    <option value="prueba" @selected(old('estado', $datos['estado'] ?? 'prueba') === 'prueba')>{{ __('En prueba') }}</option>
                    <option value="activa" @selected(old('estado', $datos['estado'] ?? 'prueba') === 'activa')>{{ __('Activa') }}</option>
                </select>
            </div>
            <a href="{{ route('plataforma.empresas.alta', 1) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Atrás') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('Siguiente') }} <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

    @elseif($paso === 3)
        <form method="POST" action="{{ route('plataforma.empresas.alta.admin') }}">
            @csrf
            <p class="text-muted small">{{ __('El administrador es el dueño o gerente del negocio. Recibirá por correo un enlace para definir su contraseña; al entrar, el sistema le pedirá activar el doble factor.') }}</p>
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">{{ __('Nombre') }}</label>
                <input type="text" name="name" id="name" class="form-control" maxlength="255" required value="{{ old('name', $datos['admin_nombre'] ?? '') }}">
            </div>
            <div class="mb-3">
                <label for="email" class="form-label fw-semibold">{{ __('Correo') }}</label>
                <input type="email" name="email" id="email" class="form-control" maxlength="255" required value="{{ old('email', $datos['admin_email'] ?? '') }}">
            </div>
            <div class="mb-4">
                <label for="telefono" class="form-label fw-semibold">{{ __('Teléfono') }} <span class="text-muted fw-normal">{{ __('(opcional)') }}</span></label>
                <input type="text" name="telefono" id="telefono" class="form-control" maxlength="20" value="{{ old('telefono', $datos['admin_telefono'] ?? '') }}">
            </div>
            <a href="{{ route('plataforma.empresas.alta', 2) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Atrás') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('Siguiente') }} <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

    @else
        @php($plan = $planes->firstWhere('id', (int) $datos['plan_id']) ?? \App\Models\Plan::find($datos['plan_id']))
        <dl class="row mb-4">
            <dt class="col-sm-4">{{ __('Nombre') }}</dt><dd class="col-sm-8">{{ $datos['nombre'] }}</dd>
            <dt class="col-sm-4">{{ __('Subdominio') }}</dt><dd class="col-sm-8">{{ $datos['subdominio'] }}
                @if($patron = \App\Support\HostEmpresa::patron())
                <div class="small text-muted">{{ __('Dirección: :direccion (necesita su registro DNS y el alias en el servidor)', ['direccion' => str_replace('{subdominio}', $datos['subdominio'], $patron)]) }}</div>
                @endif
            </dd>
            <dt class="col-sm-4">{{ __('País') }}</dt><dd class="col-sm-8">{{ $paises[$datos['pais']]['nombre'] ?? $datos['pais'] }}</dd>
            <dt class="col-sm-4">{{ __('Región') }}</dt><dd class="col-sm-8">{{ $datos['moneda'] }} · {{ $datos['zona_horaria'] }} · {{ $datos['idioma'] }}</dd>
            <dt class="col-sm-4">{{ __('Plan') }}</dt><dd class="col-sm-8">{{ $plan?->nombre }} ({{ $datos['estado'] === 'prueba' ? __('en prueba') : __('activa') }})</dd>
            <dt class="col-sm-4">{{ __('Administrador') }}</dt><dd class="col-sm-8">{{ $datos['admin_nombre'] }} &lt;{{ $datos['admin_email'] }}&gt;</dd>
        </dl>
        <form method="POST" action="{{ route('plataforma.empresas.alta.crear') }}">
            @csrf
            <a href="{{ route('plataforma.empresas.alta', 3) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Atrás') }}</a>
            <button type="submit" class="btn btn-success" data-cargando="{{ __('Creando...') }}"><i class="bi bi-check2-circle me-1"></i>{{ __('Crear empresa') }}</button>
        </form>
    @endif
    </div>
</div>
@endsection
