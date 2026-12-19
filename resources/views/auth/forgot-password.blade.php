@extends('layouts.guest')
@section('title', __('Recuperar contraseña'))
@section('icon', 'bi-key')
@section('subtitle', __('Te enviaremos un enlace a tu correo'))

@section('content')
<form method="POST" action="{{ url('/forgot-password') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label fw-semibold">{{ __('Correo electrónico') }}</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus
               class="form-control @error('email') is-invalid @enderror">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <x-turnstile />
    <button type="submit" class="btn btn-primary btn-login w-100">
        <i class="bi bi-envelope me-2"></i>{{ __('Enviar enlace') }}
    </button>
    <p class="small text-muted mt-3 mb-0">{{ __('El enlace vence en 60 minutos y solo sirve una vez.') }}</p>
</form>
@endsection
