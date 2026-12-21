@extends('layouts.app')
@section('title', __('Nuevo Usuario'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('usuarios.index') }}">{{ __('Usuarios') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Nuevo') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-person-plus me-2 text-primary"></i>{{ __('Nuevo Usuario') }}</h4>
    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>
<form method="POST" action="{{ route('usuarios.store') }}">
    @csrf
    <div class="row g-3 justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">{{ __('Datos del Usuario') }}</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Nombre completo *') }}</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Email *') }}</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Teléfono') }}</label>
                        <input type="text" name="telefono" value="{{ old('telefono') }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Rol *') }}</label>
                        <select name="rol" class="form-select @error('rol') is-invalid @enderror" required>
                            <option value="">{{ __('Seleccionar rol...') }}</option>
                            @foreach($roles as $rol)
                            <option value="{{ $rol->name }}" {{ old('rol')===$rol->name?'selected':'' }}>{{ \App\Support\Permisos::nombre($rol->name) }}</option>
                            @endforeach
                        </select>
                        @error('rol')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="alert alert-info small">
                        <i class="bi bi-envelope me-1"></i>
                        {{ __('Deja la contraseña vacía y le enviaremos una invitación por correo para que cree la suya (recomendado: nadie más la conoce).') }}
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Contraseña (opcional)') }}</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="12" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">{{ __('Confirmar Contraseña') }}</label>
                        <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Crear Usuario') }}</button>
                    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
