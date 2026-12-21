@extends('layouts.guest')
@section('title', __('Invitación no válida'))
@section('icon', 'bi-envelope-x')

@section('content')
<p class="text-muted">
    {{ __('Este enlace de invitación venció o ya se usó.') }}
    {{ __('Pide al administrador de tu empresa que te envíe una nueva invitación, o recupera tu contraseña si ya la habías creado.') }}
</p>
<a href="{{ route('login') }}" class="btn btn-primary btn-login w-100">{{ __('Ir a iniciar sesión') }}</a>
@if(Route::has('password.request'))
    <a href="{{ route('password.request') }}" class="btn btn-link w-100 mt-2">{{ __('¿Olvidaste tu contraseña?') }}</a>
@endif
@endsection
