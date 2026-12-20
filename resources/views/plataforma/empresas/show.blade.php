@extends('layouts.app')
@section('title', $empresa->nombre)

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">{{ __('Plataforma') }}</li>
        <li class="breadcrumb-item"><a href="{{ route('plataforma.empresas.index') }}">{{ __('Empresas') }}</a></li>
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
        <span class="badge bg-light text-secondary border">{{ $empresa->plan?->nombre ?? __('Sin plan') }}</span>
    </div>
    {{-- F2-13: entrar a la empresa como soporte (queda en su bitácora) --}}
    <form method="POST" action="{{ route('plataforma.empresas.entrar', $empresa) }}" class="d-flex gap-2"
          data-confirmar="{{ __('¿Entrar a :empresa? Verás sus datos y todo lo que hagas quedará en su bitácora a tu nombre.', ['empresa' => $empresa->nombre]) }}">
        @csrf
        <input type="text" name="motivo" class="form-control" maxlength="255" placeholder="{{ __('Motivo (opcional)') }}" aria-label="{{ __('Motivo para entrar') }}">
        <button type="submit" class="btn btn-primary text-nowrap"><i class="bi bi-box-arrow-in-right me-1"></i>{{ __('Entrar a la empresa') }}</button>
    </form>
</div>

@if(session('enlace_admin'))
{{-- F2-14: enlace para que el administrador defina su contraseña (se muestra una sola vez) --}}
<div class="alert alert-warning">
    <div class="fw-semibold mb-1"><i class="bi bi-key me-1"></i>{{ __('Enlace para el administrador (se muestra una sola vez, vence en :minutos minutos)', ['minutos' => config('auth.passwords.users.expire')]) }}</div>
    <div class="small mb-2">{{ __('Ya se envió por correo. Si el correo no llega, compártelo por un canal seguro; si vence, el administrador puede pedir otro con "¿Olvidaste tu contraseña?".') }}</div>
    <input type="text" class="form-control form-control-sm" readonly value="{{ session('enlace_admin') }}" aria-label="{{ __('Enlace para definir la contraseña') }}">
</div>
@endif

<div class="row g-3">
    {{-- Uso del plan --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-speedometer2 me-2 text-primary"></i>{{ __('Uso del plan') }}</div>
            <div class="card-body">
                @include('partials.uso-plan', ['uso' => $uso])
            </div>
        </div>
    </div>

    {{-- Estado --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-toggle-on me-2 text-warning"></i>{{ __('Estado') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.estado', $empresa) }}"
                      data-confirmar="{{ __('¿Cambiar el estado de :empresa? Si la suspendes o cancelas, sus usuarios no podrán entrar.', ['empresa' => $empresa->nombre]) }}">
                    @csrf
                    <div class="mb-2">
                        <label for="estado" class="form-label fw-semibold">{{ __('Nuevo estado') }}</label>
                        <select name="estado" id="estado" class="form-select">
                            @foreach($estados as $estado)
                            <option value="{{ $estado->value }}" @selected(old('estado', $empresa->estado->value) === $estado->value)>{{ $estado->texto() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="motivo" class="form-label fw-semibold">{{ __('Motivo') }}</label>
                        <input type="text" name="motivo" id="motivo" class="form-control" maxlength="255" value="{{ old('motivo') }}"
                               placeholder="{{ __('Obligatorio para suspender o cancelar (queda en la bitácora)') }}">
                    </div>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-check2 me-1"></i>{{ __('Cambiar estado') }}</button>
                </form>
                <div class="form-text mt-2">{{ __('Suspendida o cancelada: sus usuarios quedan fuera en su siguiente acción y la API responde 403. Los datos no se borran.') }}</div>
            </div>
        </div>
    </div>

    {{-- Plan --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-box-seam me-2 text-success"></i>{{ __('Plan') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.plan', $empresa) }}" data-confirmar="{{ __('¿Cambiar el plan de :empresa?', ['empresa' => $empresa->nombre]) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="plan_id" class="form-label fw-semibold">{{ __('Plan contratado') }}</label>
                        <select name="plan_id" id="plan_id" class="form-select">
                            @foreach($planes as $plan)
                            <option value="{{ $plan->id }}" @selected($empresa->plan_id === $plan->id)>
                                {{ __(':plan — usuarios :usuarios, repartidores :repartidores, pedidos/mes :pedidos', ['plan' => $plan->nombre, 'usuarios' => $plan->max_usuarios ?? '∞', 'repartidores' => $plan->max_repartidores ?? '∞', 'pedidos' => $plan->max_pedidos_mes ?? '∞']) }}{{ $plan->activo ? '' : ' '.__('(no se ofrece)') }}
                            </option>
                            @endforeach
                            <option value="" @selected($empresa->plan_id === null)>{{ __('Sin plan (solo módulos básicos, sin límites)') }}</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i>{{ __('Cambiar plan') }}</button>
                </form>
                <div class="form-text mt-2">{{ __('Bajar de plan no borra nada: si la empresa supera los topes, solo no podrá agregar más.') }}</div>
            </div>
        </div>
    </div>

    {{-- F2-12: módulos de la empresa (plan + ajustes) --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>{{ __('Módulos') }}</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th class="ps-3">{{ __('Módulo') }}</th><th>{{ __('Activo') }}</th><th>{{ __('Por qué') }}</th><th class="pe-3">{{ __('Ajuste (queda en la bitácora)') }}</th></tr></thead>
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
                                        <i class="bi bi-check-circle-fill text-success" aria-label="{{ __('Sí') }}"></i>
                                    @else
                                        <i class="bi bi-x-circle text-muted" aria-label="{{ __('No') }}"></i>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($basico)
                                        <span class="badge bg-light text-secondary border">{{ __('básico') }}</span>
                                    @elseif($ajuste)
                                        <span class="badge bg-{{ $ajuste->activo ? 'info' : 'danger' }}">{{ $ajuste->activo ? __('activado aparte') : __('bloqueado') }}</span>
                                        @if($ajuste->motivo)<div class="text-muted">{{ $ajuste->motivo }}</div>@endif
                                        @if($ajuste->usuario)<div class="text-muted">{{ __('por :nombre', ['nombre' => $ajuste->usuario->name]) }}</div>@endif
                                    @else
                                        {{ in_array($clave, $enPlan, true) ? __('del plan') : __('no está en el plan') }}
                                    @endif
                                </td>
                                <td class="pe-3">
                                    @unless($basico)
                                    <form method="POST" action="{{ route('plataforma.empresas.modulos', $empresa) }}" class="d-flex flex-wrap gap-1">
                                        @csrf
                                        <input type="hidden" name="modulo" value="{{ $clave }}">
                                        <input type="text" name="motivo" class="form-control form-control-sm" style="max-width: 14rem" maxlength="255"
                                               placeholder="{{ __('Motivo') }}" aria-label="{{ __('Motivo para :modulo', ['modulo' => \App\Support\Modulos::nombre($clave)]) }}">
                                        @unless($empresa->tieneModulo($clave))
                                        <button type="submit" name="accion" value="activar" class="btn btn-sm btn-outline-success">{{ __('Activar') }}</button>
                                        @else
                                        <button type="submit" name="accion" value="bloquear" class="btn btn-sm btn-outline-danger"
                                                data-confirmar="{{ __('¿Bloquear :modulo para :empresa?', ['modulo' => \App\Support\Modulos::nombre($clave), 'empresa' => $empresa->nombre]) }}">{{ __('Bloquear') }}</button>
                                        @endunless
                                        @if($ajuste)
                                        <button type="submit" name="accion" value="restablecer" class="btn btn-sm btn-outline-secondary">{{ __('Según el plan') }}</button>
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
            <div class="card-header"><i class="bi bi-pencil-square me-2 text-info"></i>{{ __('Datos') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('plataforma.empresas.update', $empresa) }}">
                    @csrf @method('PUT')
                    <div class="mb-2">
                        <label for="nombre" class="form-label fw-semibold">{{ __('Nombre') }}</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="120" required value="{{ old('nombre', $empresa->nombre) }}">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="pais" class="form-label fw-semibold">{{ __('País') }}</label>
                            <select name="pais" id="pais" class="form-select" data-pais-region="{{ \App\Support\Paises::paraFormulario() }}">
                                @foreach($paises as $codigo => $pais)
                                <option value="{{ $codigo }}" @selected(old('pais', $empresa->pais) === $codigo)>{{ __($pais['nombre']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="moneda" class="form-label fw-semibold">{{ __('Moneda') }}</label>
                            <select name="moneda" id="moneda" class="form-select">
                                @foreach(\App\Support\Paises::monedas() as $moneda)
                                <option value="{{ $moneda }}" @selected(old('moneda', $empresa->moneda) === $moneda)>{{ $moneda }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="zona_horaria" class="form-label fw-semibold">{{ __('Zona horaria') }}</label>
                            <input type="text" name="zona_horaria" id="zona_horaria" class="form-control" required value="{{ old('zona_horaria', $empresa->zona_horaria) }}">
                        </div>
                        <div class="col-6">
                            <label for="idioma" class="form-label fw-semibold">{{ __('Idioma') }}</label>
                            <select name="idioma" id="idioma" class="form-select">
                                @foreach(\App\Support\Paises::idiomas() as $idioma)
                                <option value="{{ $idioma }}" @selected(old('idioma', $empresa->idioma) === $idioma)>{{ $idioma }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="small text-muted mb-3">{{ __('Subdominio:') }} <strong>{{ $empresa->subdominio }}</strong> {{ __('(no se cambia: lo usan sus enlaces).') }}</div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ __('Guardar datos') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Logo --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-image me-2 text-primary"></i>{{ __('Logo') }}</div>
            <div class="card-body">
                @include('partials.logo-form', ['accion' => route('plataforma.empresas.logo', $empresa), 'logo' => $empresa->logoUrl(), 'nombre' => $empresa->nombre])
            </div>
        </div>
    </div>

    {{-- Administradores --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-badge me-2 text-primary"></i>{{ __('Administradores') }}</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @forelse($administradores as $admin)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $admin->name }}</div>
                            <div class="small text-muted">{{ $admin->email }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $admin->activo ? 'success' : 'secondary' }}">{{ $admin->activo ? __('Activo') : __('Inactivo') }}</span>
                            @if(! $admin->two_factor_confirmed_at)<div class="small text-warning">{{ __('sin doble factor') }}</div>@endif
                        </div>
                    </li>
                    @empty
                    <li class="list-group-item text-muted">{{ __('La empresa no tiene administradores.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Datos de prueba: para mostrar la empresa a un cliente y vaciarla antes de entregarla --}}
    <div class="col-12">
        <div class="card border-warning">
            <div class="card-header"><i class="bi bi-database-gear me-2 text-warning"></i>{{ __('Datos de prueba') }}</div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    {{ __('Carga clientes, productos, repartidores y pedidos de los últimos 30 días para mostrar cómo se ven el tablero, los reportes y el flujo de pedidos. Antes de entregar la empresa, bórralos: se vacía solo esta empresa.') }}
                </p>
                <div class="d-flex flex-wrap gap-3 small mb-3">
                    @foreach($datos as $tabla => $cantidad)
                    <span class="badge bg-light text-dark border">{{ __(ucfirst($tabla)) }}: {{ \App\Support\Formato::numero($cantidad, 0) }}</span>
                    @endforeach
                </div>
                <div class="row g-3">
                    <div class="col-md-5">
                        @if($vacia)
                        <form method="POST" action="{{ route('plataforma.empresas.demo', $empresa) }}" data-confirmar="{{ __('¿Cargar datos de prueba en :empresa?', ['empresa' => $empresa->nombre]) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-magic me-1"></i>{{ __('Cargar datos de prueba') }}</button>
                        </form>
                        @else
                        <div class="small text-muted"><i class="bi bi-info-circle me-1"></i>{{ __('La empresa ya tiene datos. Para cargar los de prueba, primero bórralos.') }}</div>
                        @endif
                    </div>
                    <div class="col-md-7">
                        @unless($vacia)
                        <form method="POST" action="{{ route('plataforma.empresas.vaciar', $empresa) }}" data-confirmar="{{ __('Se borrarán TODOS los clientes, productos, pedidos, pagos, entregas, repartidores, zonas, cupones y facturas de :empresa. No se puede deshacer. ¿Continuar?', ['empresa' => $empresa->nombre]) }}">
                            @csrf @method('DELETE')
                            <label for="confirmacion" class="form-label small">{{ __('Para borrar, escribe el subdominio de la empresa: :sub', ['sub' => $empresa->subdominio]) }}</label>
                            <div class="input-group">
                                <input type="text" name="confirmacion" id="confirmacion" class="form-control @error('confirmacion') is-invalid @enderror" autocomplete="off" required>
                                <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>{{ __('Borrar datos de la empresa') }}</button>
                                @error('confirmacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text">{{ __('Se conservan la empresa, sus usuarios, su configuración y la bitácora.') }}</div>
                        </form>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Actividad de la plataforma sobre la empresa --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-journal-text me-2 text-secondary"></i>{{ __('Cambios de la plataforma') }}</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th class="ps-3">{{ __('Fecha') }}</th><th>{{ __('Quién') }}</th><th>{{ __('Qué') }}</th><th>{{ __('Detalle') }}</th></tr></thead>
                        <tbody>
                        @forelse($actividad as $registro)
                            @php($props = $registro->properties)
                            <tr>
                                <td class="ps-3 small text-nowrap">{{ \App\Support\Formato::fechaHora($registro->created_at) }}</td>
                                <td class="small">{{ $registro->causer?->name ?? __('Sistema') }}</td>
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
                            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('Sin cambios registrados.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
