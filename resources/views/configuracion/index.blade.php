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
{{-- País y región: al elegir el país se proponen su moneda, zona horaria e idioma --}}
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-globe-americas me-2 text-primary"></i>{{ __('País y región') }}</div>
    <div class="card-body">
        @can('editar configuracion')
        <form method="POST" action="{{ route('configuracion.region') }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="regionPais">{{ __('País') }}</label>
                    <select name="pais" id="regionPais" class="form-select @error('pais') is-invalid @enderror" data-pais-region="{{ \App\Support\Paises::paraFormulario() }}">
                        @foreach(\App\Support\Paises::LISTA as $codigo => $datosPais)
                        <option value="{{ $codigo }}" @selected(old('pais', $empresa->pais) === $codigo)>{{ __($datosPais['nombre']) }}</option>
                        @endforeach
                    </select>
                    @error('pais')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="regionMoneda">{{ __('Moneda') }}</label>
                    <select name="moneda" id="regionMoneda" class="form-select @error('moneda') is-invalid @enderror">
                        @foreach(\App\Support\Paises::monedas() as $moneda)
                        <option value="{{ $moneda }}" @selected(old('moneda', $empresa->moneda) === $moneda)>{{ $moneda }}</option>
                        @endforeach
                    </select>
                    @error('moneda')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="regionZona">{{ __('Zona horaria') }}</label>
                    <select name="zona_horaria" id="regionZona" class="form-select @error('zona_horaria') is-invalid @enderror">
                        @foreach(collect(\App\Support\Paises::LISTA)->pluck('zona_horaria')->push($empresa->zona_horaria)->unique() as $zona)
                        <option value="{{ $zona }}" @selected(old('zona_horaria', $empresa->zona_horaria) === $zona)>{{ $zona }}</option>
                        @endforeach
                    </select>
                    @error('zona_horaria')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="regionIdioma">{{ __('Idioma') }}</label>
                    <select name="idioma" id="regionIdioma" class="form-select @error('idioma') is-invalid @enderror">
                        @foreach(\App\Support\Paises::idiomas() as $idioma)
                        <option value="{{ $idioma }}" @selected(old('idioma', $empresa->idioma) === $idioma)>{{ $idioma }}</option>
                        @endforeach
                    </select>
                    @error('idioma')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="alert alert-info small mt-3 mb-0 d-none" data-pais-aviso>
                {{ __('Se propusieron la moneda, la zona horaria y el idioma del país. Al guardar también se ajustan los métodos de pago y el impuesto sugerido.') }}
            </div>
            <div class="form-text mt-2">{{ __('Los pedidos ya creados conservan su moneda.') }}</div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>{{ __('Guardar país y región') }}</button>
            </div>
        </form>
        @else
        <p class="mb-0 small">{{ __(\App\Support\Paises::datos((string) $empresa->pais)['nombre']) }} · {{ $empresa->moneda }} · {{ $empresa->zona_horaria }} · {{ $empresa->idioma }}</p>
        @endcan
    </div>
</div>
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
@feature('facturacion')
{{-- F3-09: datos fiscales y resoluciones de numeración para la factura electrónica --}}
@php($proveedorFactura = (string) config('facturacion.proveedor'))
@php($resolucionesFactura = \App\Models\ResolucionFacturacion::query()->latest('id')->get())
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>{{ __('Facturación electrónica') }}</div>
    <div class="card-body">
        <div class="form-text mb-3">
            {{ __('La resolución de numeración la da la DIAN (en el portal de facturación electrónica). Proveedor actual: :proveedor.', ['proveedor' => $proveedorFactura]) }}
            @if($proveedorFactura === 'simulado')
            <br>{{ __('Mientras no se conecte un proveedor autorizado, se generan órdenes de compra (no se envían a la DIAN).') }}
            @endif
        </div>

        <h6 class="fw-semibold mb-3">{{ __('Datos fiscales') }}</h6>
        @can('editar configuracion')
        <form method="POST" action="{{ route('facturacion.datos-fiscales') }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="facturaNit">{{ __('NIT') }}</label>
                    <div class="input-group has-validation">
                        <input type="text" name="nit" id="facturaNit" maxlength="20" value="{{ old('nit', $empresa->nit) }}"
                               class="form-control @error('nit') is-invalid @enderror">
                        <span class="input-group-text">-</span>
                        <input type="text" name="nit_dv" id="facturaNitDv" maxlength="1" inputmode="numeric" value="{{ old('nit_dv', $empresa->nit_dv) }}"
                               class="form-control flex-grow-0 w-auto @error('nit_dv') is-invalid @enderror" size="2" title="{{ __('Dígito de verificación') }}" aria-label="{{ __('Dígito de verificación') }}">
                        @error('nit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @error('nit_dv')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text">{{ __('Número y dígito de verificación (DV).') }}</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="facturaRazonSocial">{{ __('Razón social') }}</label>
                    <input type="text" name="razon_social" id="facturaRazonSocial" maxlength="150" value="{{ old('razon_social', $empresa->razon_social) }}"
                           class="form-control @error('razon_social') is-invalid @enderror">
                    @error('razon_social')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="facturaRegimen">{{ __('Régimen') }}</label>
                    <select name="regimen_fiscal" id="facturaRegimen" class="form-select @error('regimen_fiscal') is-invalid @enderror">
                        <option value="">—</option>
                        @foreach(config('facturacion.regimenes') as $clave => $texto)
                        <option value="{{ $clave }}" @selected(old('regimen_fiscal', $empresa->regimen_fiscal) === $clave)>{{ __($texto) }}</option>
                        @endforeach
                    </select>
                    @error('regimen_fiscal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-lg me-1"></i>{{ __('Guardar datos fiscales') }}
                </button>
            </div>
        </form>
        @else
        <dl class="row mb-0 small">
            <dt class="col-sm-4">{{ __('NIT') }}</dt>
            <dd class="col-sm-8">{{ $empresa->nit ? $empresa->nit.($empresa->nit_dv !== null && $empresa->nit_dv !== '' ? '-'.$empresa->nit_dv : '') : '—' }}</dd>
            <dt class="col-sm-4">{{ __('Razón social') }}</dt>
            <dd class="col-sm-8">{{ $empresa->razon_social ?: '—' }}</dd>
            <dt class="col-sm-4">{{ __('Régimen') }}</dt>
            <dd class="col-sm-8">{{ $empresa->regimen_fiscal ? __(config('facturacion.regimenes')[$empresa->regimen_fiscal] ?? $empresa->regimen_fiscal) : '—' }}</dd>
        </dl>
        @endcan

        <h6 class="fw-semibold mt-4 mb-3">{{ __('Resoluciones de numeración') }}</h6>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Resolución') }}</th>
                        <th>{{ __('Prefijo') }}</th>
                        <th>{{ __('Rango') }}</th>
                        <th>{{ __('Vigencia') }}</th>
                        <th class="text-end">{{ __('Disponibles') }}</th>
                        <th>{{ __('Estado') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($resolucionesFactura as $r)
                    <tr>
                        <td>{{ $r->numero_resolucion }}</td>
                        <td>{{ $r->prefijo !== '' ? $r->prefijo : '—' }}</td>
                        <td class="text-nowrap">{{ \App\Support\Formato::numero($r->desde) }} – {{ \App\Support\Formato::numero($r->hasta) }}</td>
                        {{-- Columnas date: se muestran tal cual (sin cambiar de zona horaria) --}}
                        <td class="text-nowrap small">{{ $r->vigente_desde->format('d/m/Y') }} – {{ $r->vigente_hasta->format('d/m/Y') }}</td>
                        <td class="text-end">{{ \App\Support\Formato::numero(\App\Services\FacturacionService::disponibles($r)) }}</td>
                        <td>
                            @if(! $r->activa)
                            <span class="badge bg-secondary">{{ __('Inactiva') }}</span>
                            @elseif($r->vigente())
                            <span class="badge bg-success">{{ __('Vigente') }}</span>
                            @else
                            <span class="badge bg-warning text-dark">{{ __('Vencida') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($r->activa)
                            @can('editar configuracion')
                            <form method="POST" action="{{ route('facturacion.resoluciones.desactivar', $r) }}" class="d-inline"
                                  data-confirmar="{{ __('¿Desactivar la resolución :numero? Ya no se usará para numerar facturas.', ['numero' => $r->numero_resolucion]) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Desactivar') }}</button>
                            </form>
                            @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">{{ __('No hay resoluciones registradas. Sin una resolución vigente no se pueden emitir facturas.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @can('editar configuracion')
        <h6 class="fw-semibold mt-4 mb-3">{{ __('Agregar resolución') }}</h6>
        <form method="POST" action="{{ route('facturacion.resoluciones.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label fw-semibold" for="resPrefijo">{{ __('Prefijo') }}</label>
                    <input type="text" name="prefijo" id="resPrefijo" maxlength="10" value="{{ old('prefijo') }}"
                           class="form-control @error('prefijo') is-invalid @enderror" placeholder="{{ __('Ej: FE') }}">
                    @error('prefijo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="resNumero">{{ __('Número de resolución') }}</label>
                    <input type="text" name="numero_resolucion" id="resNumero" maxlength="30" value="{{ old('numero_resolucion') }}"
                           class="form-control @error('numero_resolucion') is-invalid @enderror">
                    @error('numero_resolucion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="resDesde">{{ __('Desde') }}</label>
                    <input type="number" name="desde" id="resDesde" min="1" step="1" value="{{ old('desde') }}"
                           class="form-control @error('desde') is-invalid @enderror">
                    @error('desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="resHasta">{{ __('Hasta') }}</label>
                    <input type="number" name="hasta" id="resHasta" min="1" step="1" value="{{ old('hasta') }}"
                           class="form-control @error('hasta') is-invalid @enderror">
                    @error('hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="resVigenteDesde">{{ __('Vigente desde') }}</label>
                    <input type="date" name="vigente_desde" id="resVigenteDesde" value="{{ old('vigente_desde') }}"
                           class="form-control @error('vigente_desde') is-invalid @enderror">
                    @error('vigente_desde')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold" for="resVigenteHasta">{{ __('Vigente hasta') }}</label>
                    <input type="date" name="vigente_hasta" id="resVigenteHasta" value="{{ old('vigente_hasta') }}"
                           class="form-control @error('vigente_hasta') is-invalid @enderror">
                    @error('vigente_hasta')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-outline-primary px-4">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Agregar resolución') }}
                </button>
            </div>
        </form>
        @endcan
    </div>
</div>
@endfeature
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
