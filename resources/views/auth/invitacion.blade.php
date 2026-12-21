@extends('layouts.guest')
@section('title', __('Crea tu contraseña'))
@section('icon', 'bi-person-check')
@section('subtitle', __('Mínimo 12 caracteres, con letras y números'))

@section('content')
<p class="text-muted small">
    {{ __('Hola, :nombre. Tu usuario es :correo.', ['nombre' => $usuario->name, 'correo' => $usuario->email]) }}
</p>
<form method="POST" action="{{ request()->fullUrl() }}">
    @csrf
    <div class="mb-3">
        <label class="form-label fw-semibold" for="password">{{ __('Contraseña') }}</label>
        <input type="password" name="password" id="password" required autocomplete="new-password" autofocus
               class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold" for="password_confirmation">{{ __('Confirmar contraseña') }}</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary btn-login w-100">
        <i class="bi bi-check-lg me-2"></i>{{ __('Guardar contraseña') }}
    </button>
</form>
@if($conGoogle)
    <div class="d-flex align-items-center my-3 text-muted small">
        <hr class="flex-grow-1"><span class="px-2">{{ __('o') }}</span><hr class="flex-grow-1">
    </div>
    <a href="{{ route('google.redirigir') }}" class="btn btn-outline-secondary w-100">
        <i class="bi bi-google me-2"></i>{{ __('Entrar con Google') }}
    </a>
    <div class="form-text text-center">{{ __('Solo si tu cuenta de Google usa el correo :correo.', ['correo' => $usuario->email]) }}</div>
@endif
@endsection
