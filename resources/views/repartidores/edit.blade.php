@extends('layouts.app')
@section('title', __('Editar Repartidor'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('repartidores.index') }}">{{ __('Repartidores') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Editar') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-pencil me-2 text-warning"></i>{{ __('Editar Repartidor') }}</h4>
    <a href="{{ route('repartidores.show', $repartidor) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>
<form method="POST" action="{{ route('repartidores.update', $repartidor) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Datos') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">{{ __('Nombre *') }}</label>
                            <input type="text" name="nombre" value="{{ old('nombre', $repartidor->nombre) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">{{ __('Apellido *') }}</label>
                            <input type="text" name="apellido" value="{{ old('apellido', $repartidor->apellido) }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('DNI *') }}</label>
                            <input type="text" name="dni" value="{{ old('dni', $repartidor->dni) }}" class="form-control @error('dni') is-invalid @enderror" required>
                            @error('dni')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('Teléfono *') }}</label>
                            <input type="text" name="telefono" value=\"{{ old('telefono', \App\Support\Telefono::mostrar($repartidor->telefono, '')) }}\" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('Estado') }}</label>
                            <select name="estado" class="form-select">
                                @foreach(['disponible','ocupado','descanso','inactivo'] as $e)
                                <option value="{{ $e }}" {{ old('estado', $repartidor->estado)===$e?'selected':'' }}>{{ \App\Support\Valores::texto($e) }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('Vehículo *') }}</label>
                            <select name="tipo_vehiculo" class="form-select" required>
                                @foreach(['moto','bicicleta','auto','pie'] as $v)
                                <option value="{{ $v }}" {{ old('tipo_vehiculo', $repartidor->tipo_vehiculo)===$v?'selected':'' }}>{{ \App\Support\Valores::texto($v) }}</option>
                                @endforeach
                            </select></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('Placa') }}</label>
                            <input type="text" name="placa" value="{{ old('placa', $repartidor->placa) }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">{{ __('Zona Asignada') }}</label>
                            <input type="text" name="zona_asignada" value="{{ old('zona_asignada', $repartidor->zona_asignada) }}" class="form-control"></div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo" {{ $repartidor->activo ? 'checked' : '' }}>
                                <label class="form-check-label" for="activo">{{ __('Repartidor activo') }}</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            @if($repartidor->foto)
            <div class="card mb-3 text-center"><div class="card-body">
                <img src="{{ $repartidor->foto_url }}" class="rounded-circle" width="80" height="80" alt="">
                <div class="small text-muted mt-2">{{ __('Foto actual') }}</div>
            </div></div>
            @endif
            <div class="card mb-3"><div class="card-header">{{ __('Nueva Foto') }}</div>
                <div class="card-body"><input type="file" name="foto" class="form-control @error('foto') is-invalid @enderror" accept="image/*">
                    @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="card mb-3"><div class="card-header">{{ __('Licencia de Conducción') }}</div>
                <div class="card-body">
                    @if($repartidor->licencia)
                    <a href="{{ $repartidor->licencia_url }}" target="_blank" rel="noopener" class="d-block small mb-2">
                        <i class="bi bi-{{ $repartidor->licenciaEsPdf() ? 'file-earmark-pdf' : 'image' }} me-1"></i>{{ __('Ver licencia actual') }}
                    </a>
                    @endif
                    <input type="file" name="licencia" class="form-control @error('licencia') is-invalid @enderror" accept="image/*,application/pdf">
                    @error('licencia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ $repartidor->licencia ? __('Sube otra solo si quieres reemplazarla.') : __('Foto o PDF. Obligatoria para moto y auto.') }}</div>
                </div>
            </div>
            <div class="card"><div class="card-body">
                <button type="submit" class="btn btn-warning w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Actualizar') }}</button>
                <a href="{{ route('repartidores.show', $repartidor) }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
            </div></div>
        </div>
    </div>
</form>
@endsection
