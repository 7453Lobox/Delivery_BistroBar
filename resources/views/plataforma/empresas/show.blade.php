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
        @if($urlEmpresa = \App\Support\HostEmpresa::url($empresa))
        <a href="{{ $urlEmpresa }}" class="small ms-1" target="_blank" rel="noopener">{{ $urlEmpresa }} <i class="bi bi-box-arrow-up-right"></i></a>
        @endif
        <span class="badge bg-light text-secondary border">{{ $empresa->plan?->nombre ?? 'Sin plan' }}</span>
    </div>
    {{-- F2-13: entrar a la empresa como soporte (queda en su bitácora) --}}
    <form method="POST" action="{{ route('plataforma.empresas.entrar', $empresa) }}" class="d-flex gap-2"
          data-confirmar="¿Entrar a {{ $empresa->nombre }}? Verás sus datos y todo lo que hagas quedará en su bitácora a tu nombre.">
        @csrf
        <input type="text" name="motivo" class="form-control" maxlength="255" placeholder="Motivo (opcional)" aria-label="Motivo para entrar">
        <button type="submit" class="btn btn-primary text-nowrap"><i class="bi bi-box-arrow-in-right me-1"></i>Entrar a la empresa</button>
    </form>
</div>

@if(session('enlace_admin'))
{{-- F2-14: enlace para que el administrador defina su contraseña (se muestra una sola vez) --}}
<div class="alert alert-warning">
    <div class="fw-semibold mb-1"><i class="bi bi-key me-1"></i>Enlace para el administrador (se muestra una sola vez, vence en {{ config('auth.passwords.users.expire') }} minutos)</div>
    <div class="small mb-2">Ya se envió por correo. Si el correo no llega, compártelo por un canal seguro; si vence, el administrador puede pedir otro con "¿Olvidaste tu contraseña?".</div>
    <input type="text" class="form-control form-control-sm" readonly value="{{ session('enlace_admin') }}" aria-label="Enlace para definir la contraseña">
</div>
@endif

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

    {{-- F2-12: módulos de la empresa (plan + ajustes) --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>Módulos</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th class="ps-3">Módulo</th><th>Activo</th><th>Por qué</th><th class="pe-3">Ajuste (queda en la bitácora)</th></tr></thead>
                        <tbody>
                        @php($ajustes = $empresa->ajustesModulos->keyBy('modulo'))
                        @php($enPlan = $empresa->plan?->modulos() ?? [])
                        @foreach(\App\Support\Modulos::claves() as $clave)
                            @php($ajuste = $ajustes->get($clave))
                            @php($basico = \App\Support\Modulos::esBasico($clave))
                            <tr>
                                <td class="ps-3">
                                    <span class="fw-semibold">{{ \App\Support\Modulos::nombre($clave) }}</span>
                                    <div class="small text-muted">{{ \App\Support\Modulos::descripcion($clave) }}</div>
                                </td>
                                <td>
                                    @if($empresa->tieneModulo($clave))
                                        <i class="bi bi-check-circle-fill text-success" aria-label="Sí"></i>
                                    @else
                                        <i class="bi bi-x-circle text-muted" aria-label="No"></i>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($basico)
                                        <span class="badge bg-light text-secondary border">básico</span>
                                    @elseif($ajuste)
                                        <span class="badge bg-{{ $ajuste->activo ? 'info' : 'danger' }}">{{ $ajuste->activo ? 'activado aparte' : 'bloqueado' }}</span>
                                        @if($ajuste->motivo)<div class="text-muted">{{ $ajuste->motivo }}</div>@endif
                                        @if($ajuste->usuario)<div class="text-muted">por {{ $ajuste->usuario->name }}</div>@endif
                                    @else
                                        {{ in_array($clave, $enPlan, true) ? 'del plan' : 'no está en el plan' }}
                                    @endif
                                </td>
                                <td class="pe-3">
                                    @unless($basico)
                                    <form method="POST" action="{{ route('plataforma.empresas.modulos', $empresa) }}" class="d-flex flex-wrap gap-1">
                                        @csrf
                                        <input type="hidden" name="modulo" value="{{ $clave }}">
                                        <input type="text" name="motivo" class="form-control form-control-sm" style="max-width: 14rem" maxlength="255"
                                               placeholder="Motivo" aria-label="Motivo para {{ \App\Support\Modulos::nombre($clave) }}">
                                        @unless($empresa->tieneModulo($clave))
                                        <button type="submit" name="accion" value="activar" class="btn btn-sm btn-outline-success">Activar</button>
                                        @else
                                        <button type="submit" name="accion" value="bloquear" class="btn btn-sm btn-outline-danger"
                                                data-confirmar="¿Bloquear {{ \App\Support\Modulos::nombre($clave) }} para {{ $empresa->nombre }}?">Bloquear</button>
                                        @endunless
                                        @if($ajuste)
                                        <button type="submit" name="accion" value="restablecer" class="btn btn-sm btn-outline-secondary">Según el plan</button>
                                        @endif
                                    </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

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

    {{-- Logo --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-image me-2 text-primary"></i>Logo</div>
            <div class="card-body">
                @include('partials.logo-form', ['accion' => route('plataforma.empresas.logo', $empresa), 'logo' => $empresa->logoUrl(), 'nombre' => $empresa->nombre])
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
