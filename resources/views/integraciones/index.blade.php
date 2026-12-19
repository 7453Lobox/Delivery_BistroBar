@extends('layouts.app')
@section('title', __('Integraciones (API)'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Integraciones') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-plug me-2 text-primary"></i>{{ __('Integraciones: llaves de API') }}</h4>
</div>

@if(session('llave_nueva'))
<div class="alert alert-warning">
    <div class="fw-semibold mb-2"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Copia la llave ahora: por seguridad no se volverá a mostrar.') }}</div>
    <div class="input-group">
        <input type="text" class="form-control font-monospace" id="llaveNueva" value="{{ session('llave_nueva') }}" readonly>
        <button class="btn btn-dark" type="button" id="btnCopiarLlave"><i class="bi bi-clipboard me-1"></i>{{ __('Copiar') }}</button>
    </div>
    <div class="small mt-2">{{ __('Úsala en la cabecera') }} <code>Authorization: Bearer &lt;{{ __('llave') }}&gt;</code>. {{ __('Guárdala en un gestor de contraseñas, nunca en un correo o chat.') }}</div>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>{{ __('Nueva llave') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('integraciones.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="nombre">{{ __('Nombre de la integración') }}</label>
                        <input type="text" name="nombre" id="nombre" maxlength="60" value="{{ old('nombre') }}" required
                               class="form-control @error('nombre') is-invalid @enderror" placeholder="{{ __('Ej.: Tienda web') }}">
                        @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Qué puede hacer') }}</label>
                        @foreach($abilities as $a)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="abilities[]" value="{{ $a }}" id="ab-{{ $loop->index }}"
                                   {{ in_array($a, old('abilities', [])) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ab-{{ $loop->index }}">{{ \App\Support\AbilitiesApi::descripcion($a) }}</label>
                        </div>
                        @endforeach
                        @error('abilities')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="dias">{{ __('Vence en') }}</label>
                        <select name="dias" id="dias" class="form-select">
                            @foreach($dias as $d)
                                <option value="{{ $d }}" {{ (int) old('dias', 90) === $d ? 'selected' : '' }}>{{ $d === 365 ? __('1 año') : __(':dias días', ['dias' => $d]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-key me-1"></i>{{ __('Crear llave') }}</button>
                </form>
                <p class="small text-muted mt-3 mb-0">{{ __('Solo se guarda una huella (hash) de la llave. Las llaves dejan de funcionar si se desactiva el usuario que las creó.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list me-2"></i>{{ __('Llaves activas') }}</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>{{ __('Integración') }}</th><th>{{ __('Permisos') }}</th><th>{{ __('Creada por') }}</th><th>{{ __('Último uso') }}</th><th>{{ __('Vence') }}</th><th></th></tr></thead>
                    <tbody>
                    @forelse($llaves as $llave)
                        @php $vencida = $llave->expires_at && $llave->expires_at->isPast(); @endphp
                        <tr class="{{ $vencida ? 'text-muted' : '' }}">
                            <td class="fw-semibold">{{ \Illuminate\Support\Str::after($llave->name, \App\Http\Controllers\IntegracionController::PREFIJO) }}</td>
                            <td class="small">
                                @foreach($llave->abilities as $a)<span class="badge bg-light text-dark border me-1">{{ $a }}</span>@endforeach
                            </td>
                            <td class="small">{{ $llave->tokenable?->name ?? '—' }}</td>
                            <td class="small">{{ $llave->last_used_at?->diffForHumans() ?? __('nunca') }}</td>
                            <td class="small">
                                @if($vencida)<span class="badge bg-secondary">{{ __('vencida') }}</span>
                                @else {{ $llave->expires_at?->timezone(config('app.zona_horaria_visual'))->format('d/m/Y') ?? __('sin fecha') }} @endif
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('integraciones.destroy', $llave->id) }}"
                                      data-confirmar="{{ __('¿Revocar esta llave? La integración dejará de funcionar de inmediato.') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Revocar') }}"><i class="bi bi-x-circle"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No hay llaves de integración.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script @nonce>
document.getElementById('btnCopiarLlave')?.addEventListener('click', async (e) => {
    const campo = document.getElementById('llaveNueva');
    try { await navigator.clipboard.writeText(campo.value); } catch (err) { campo.select(); document.execCommand('copy'); }
    e.currentTarget.innerHTML = '<i class="bi bi-check2 me-1"></i>' + @json(__('Copiada'));
});
</script>
@endpush
