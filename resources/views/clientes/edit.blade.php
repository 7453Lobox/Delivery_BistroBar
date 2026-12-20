@extends('layouts.app')
@section('title', __('Editar Cliente'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">{{ __('Clientes') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nombre_completo }}</a></li>
        <li class="breadcrumb-item active">{{ __('Editar') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-pencil me-2 text-warning"></i>{{ __('Editar Cliente') }}</h4>
    <a href="{{ route('clientes.show', $cliente) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>

<form method="POST" action="{{ route('clientes.update', $cliente) }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Datos Personales') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Nombre *') }}</label>
                            <input type="text" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" class="form-control @error('nombre') is-invalid @enderror" required>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Apellido') }}</label>
                            <input type="text" name="apellido" value="{{ old('apellido', $cliente->apellido) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Teléfono *') }}</label>
                            <input type="text" name="telefono" value=\"{{ old('telefono', \App\Support\Telefono::mostrar($cliente->telefono, '')) }}\" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Teléfono Alt.') }}</label>
                            <input type="text" name="telefono_alt" value=\"{{ old('telefono_alt', \App\Support\Telefono::mostrar($cliente->telefono_alt, '')) }}\" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Email') }}</label>
                            <input type="email" name="email" value="{{ old('email', $cliente->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Tipo') }}</label>
                            <select name="tipo" class="form-select">
                                @foreach(['regular','frecuente','vip'] as $t)
                                <option value="{{ $t }}" {{ old('tipo', $cliente->tipo) === $t ? 'selected' : '' }}>{{ \App\Support\Valores::texto($t) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Estado') }}</label>
                            <select name="activo" class="form-select">
                                <option value="1" {{ $cliente->activo ? 'selected' : '' }}>{{ __('Activo') }}</option>
                                <option value="0" {{ !$cliente->activo ? 'selected' : '' }}>{{ __('Inactivo') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header">{{ __('Dirección') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Dirección *') }}</label>
                            <textarea name="direccion" rows="2" class="form-control" placeholder="{{ \App\Support\Direccion::ejemplo() }}" required>{{ old('direccion', $cliente->direccion) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Referencia') }}</label>
                            <input type="text" name="referencia" value="{{ old('referencia', $cliente->referencia) }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ \App\Support\Direccion::sector() }}</label>
                            <input type="text" name="distrito" value="{{ old('distrito', $cliente->distrito) }}" class="form-control" placeholder="{{ \App\Support\Direccion::ejemploSector() }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Ciudad') }}</label>
                            <input type="text" name="ciudad" value="{{ old('ciudad', $cliente->ciudad) }}" class="form-control" placeholder="{{ \App\Support\Direccion::ejemploCiudad() }}">
                        </div>
                        @if(\App\Support\Direccion::usaCodigoPostal())
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Código postal') }}</label>
                            <input type="text" name="codigo_postal" value="{{ old('codigo_postal', $cliente->codigo_postal) }}" maxlength="10" class="form-control @error('codigo_postal') is-invalid @enderror">
                            @error('codigo_postal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('Notas') }}</div>
                <div class="card-body">
                    <textarea name="notas" rows="5" class="form-control">{{ old('notas', $cliente->notas) }}</textarea>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <button type="submit" class="btn btn-warning w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Actualizar') }}</button>
                    <a href="{{ route('clientes.show', $cliente) }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
