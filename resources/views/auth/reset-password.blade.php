@extends('layouts.guest')
@section('title', __('Nueva contraseña'))
@section('icon', 'bi-key')
@section('subtitle', __('Mínimo 12 caracteres, con letras y números'))

@section('content')
<form method="POST" action="{{ url('/reset-password') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div class="mb-3">
        <label class="form-label fw-semibold">{{ __('Correo electrónico') }}</label>
        <input type="email" name="email" value="{{ old('email', $request->email) }}" required
               class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">{{ __('Nueva contraseña') }}</label>
        <input type="password" name="password" required autocomplete="new-password"
               class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">{{ __('Confirmar contraseña') }}</label>
        <input type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary btn-login w-100">
        <i class="bi bi-check-lg me-2"></i>{{ __('Guardar contraseña') }}
    </button>
</form>
@endsection
