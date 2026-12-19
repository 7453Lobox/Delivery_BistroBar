@extends('layouts.app')
@section('title', $empresa->nombre)

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">Plataforma</li>
        <li class="breadcrumb-item"><a href="{{ route('plataforma.empresas.index') }}">Empresas</a></li>
        <li class="breadcrumb-item active">{{ $empresa->nombre }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="page-title mb-1"><i class="bi bi-building me-2 text-primary"></i>{{ $empresa->nombre }}</h4>
        <span class="badge bg-{{ $empresa->estado->color() }}">{{ $empresa->estado->texto() }}</span>
        <span class="badge bg-light text-secondary border">{{ $empresa->subdominio }}</span>
        <span class="badge bg-light text-secondary border">{{ $empresa->plan?->nombre ?? 'Sin plan' }}</span>
    </div>
    @stack('acciones-empresa')
</div>

<div class="row g-3">
    {{-- Uso del plan --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-speedometer2 me-2 text-primary"></i>Uso del plan</div>
            <div class="card-body">
                @include('partials.uso-plan', ['uso' => $uso])
            </div>
        </div>
    </div>

    {{-- Estado --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-toggle-on me-2 text-warning"></i>Estado</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.estado', $empresa) }}"
                      data-confirmar="¿Cambiar el estado de {{ $empresa->nombre }}? Si la suspendes o cancelas, sus usuarios no podrán entrar.">
                    @csrf
                    <div class="mb-2">
                        <label for="estado" class="form-label fw-semibold">Nuevo estado</label>
                        <select name="estado" id="estado" class="form-select">
                            @foreach($estados as $estado)
                            <option value="{{ $estado->value }}" @selected(old('estado', $empresa->estado->value) === $estado->value)>{{ $estado->texto() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="motivo" class="form-label fw-semibold">Motivo</label>
                        <input type="text" name="motivo" id="motivo" class="form-control" maxlength="255" value="{{ old('motivo') }}"
                               placeholder="Obligatorio para suspender o cancelar (queda en la bitácora)">
                    </div>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-check2 me-1"></i>Cambiar estado</button>
                </form>
                <div class="form-text mt-2">Suspendida o cancelada: sus usuarios quedan fuera en su siguiente acción y la API responde 403. Los datos no se borran.</div>
            </div>
        </div>
    </div>

    {{-- Plan --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-box-seam me-2 text-success"></i>Plan</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.plan', $empresa) }}" data-confirmar="¿Cambiar el plan de {{ $empresa->nombre }}?">
                    @csrf
                    <div class="mb-3">
                        <label for="plan_id" class="form-label fw-semibold">Plan contratado</label>
                        <select name="plan_id" id="plan_id" class="form-select">
                            @foreach($planes as $plan)
                            <option value="{{ $plan->id }}" @selected($empresa->plan_id === $plan->id)>
                                {{ $plan->nombre }} — usuarios {{ $plan->max_usuarios ?? '∞' }}, repartidores {{ $plan->max_repartidores ?? '∞' }}, pedidos/mes {{ $plan->max_pedidos_mes ?? '∞' }}{{ $plan->activo ? '' : ' (no se ofrece)' }}
                            </option>
                            @endforeach
                            <option value="" @selected($empresa->plan_id === null)>Sin plan (solo módulos básicos, sin límites)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i>Cambiar plan</button>
                </form>
                <div class="form-text mt-2">Bajar de plan no borra nada: si la empresa supera los topes, solo no podrá agregar más.</div>
            </div>
        </div>
    </div>

    @stack('tarjetas-empresa')

    {{-- Datos --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pencil-square me-2 text-info"></i>Datos</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.update', $empresa) }}">
                    @csrf @method('PUT')
                    <div class="mb-2">
                        <label for="nombre" class="form-label fw-semibold">Nombre</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="120" required value="{{ old('nombre', $empresa->nombre) }}">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="pais" class="form-label fw-semibold">País</label>
                            <select name="pais" id="pais" class="form-select">
                                @foreach($paises as $codigo => $pais)
                                <option value="{{ $codigo }}" @selected(old('pais', $empresa->pais) === $codigo)>{{ $pais['nombre'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="moneda" class="form-label fw-semibold">Moneda</label>
                            <select name="moneda" id="moneda" class="form-select">
                                @foreach(\App\Support\Paises::monedas() as $moneda)
                                <option value="{{ $moneda }}" @selected(old('moneda', $empresa->moneda) === $moneda)>{{ $moneda }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="zona_horaria" class="form-label fw-semibold">Zona horaria</label>
                            <input type="text" name="zona_horaria" id="zona_horaria" class="form-control" required value="{{ old('zona_horaria', $empresa->zona_horaria) }}">
                        </div>
                        <div class="col-6">
                            <label for="idioma" class="form-label fw-semibold">Idioma</label>
                            <select name="idioma" id="idioma" class="form-select">
                                @foreach(\App\Support\Paises::idiomas() as $idioma)
                                <option value="{{ $idioma }}" @selected(old('idioma', $empresa->idioma) === $idioma)>{{ $idioma }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="small text-muted mb-3">Subdominio: <strong>{{ $empresa->subdominio }}</strong> (no se cambia: lo usan sus enlaces).</div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar datos</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Administradores --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>Administradores</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse($administradores as $admin)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $admin->name }}</div>
                            <div class="small text-muted">{{ $admin->email }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $admin->activo ? 'success' : 'secondary' }}">{{ $admin->activo ? 'Activo' : 'Inactivo' }}</span>
                            @if(! $admin->two_factor_confirmed_at)<div class="small text-warning">sin doble factor</div>@endif
                        </div>
                    </li>
                    @empty
                    <li class="list-group-item text-muted">La empresa no tiene administradores.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Actividad de la plataforma sobre la empresa --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-journal-text me-2 text-secondary"></i>Cambios de la plataforma</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th class="ps-3">Fecha</th><th>Quién</th><th>Qué</th><th>Detalle</th></tr></thead>
                        <tbody>
                        @forelse($actividad as $registro)
                            @php($props = $registro->properties)
                            <tr>
                                <td class="ps-3 small text-nowrap">{{ $registro->created_at->timezone(config('app.zona_horaria_visual'))->format('d/m/Y H:i') }}</td>
                                <td class="small">{{ $registro->causer?->name ?? 'Sistema' }}</td>
                                <td class="small">{{ $registro->description }}</td>
                                <td class="small text-muted">
                                    @if($props->get('modulo')){{ $props->get('modulo') }}@endif
                                    @if($props->get('motivo')) — {{ $props->get('motivo') }}@endif
                                    @if(! $props->get('modulo') && ! $props->get('motivo') && is_array($props->get('attributes')))
                                        {{ collect($props->get('attributes'))->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? $v : json_encode($v)))->implode(', ') }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Sin cambios registrados.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
