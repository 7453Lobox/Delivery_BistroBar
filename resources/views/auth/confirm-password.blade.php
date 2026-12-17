@extends('layouts.guest')
@section('title', 'Confirma tu contraseña')
@section('icon', 'bi-shield-lock')
@section('subtitle', 'Por seguridad, escríbela antes de continuar')

@section('content')
<form method="POST" action="{{ url('/user/confirm-password') }}">
    @csrf
    <div class="mb-3">
        <label class="form-label fw-semibold">Contraseña</label>
        <input type="password" name="password" required autofocus autocomplete="current-password"
               class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary btn-login w-100">Confirmar</button>
</form>
@endsection
