@extends('layouts.guest')
@section('title', __('Verificación en dos pasos'))
@section('icon', 'bi-phone')
@section('subtitle', __('Escribe el código de tu app de autenticación'))

@section('content')
<form method="POST" action="{{ url('/two-factor-challenge') }}">
    @csrf
    <div class="mb-3" id="bloque-codigo">
        <label class="form-label fw-semibold">{{ __('Código de 6 dígitos') }}</label>
        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus
               class="form-control text-center fs-4 @error('code') is-invalid @enderror" placeholder="000000">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3 d-none" id="bloque-recuperacion">
        <label class="form-label fw-semibold">{{ __('Código de recuperación') }}</label>
        <input type="text" name="recovery_code" autocomplete="off"
               class="form-control @error('recovery_code') is-invalid @enderror" placeholder="xxxxxxxxxx-xxxxxxxxxx">
        @error('recovery_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button type="submit" class="btn btn-primary btn-login w-100">{{ __('Verificar') }}</button>
    <button type="button" class="btn btn-link w-100 mt-2 small" id="alternar">
        {{ __('¿Perdiste el teléfono? Usa un código de recuperación') }}
    </button>
</form>
@endsection

@push('scripts')
<script @nonce>
document.getElementById('alternar').addEventListener('click', function () {
    const codigo = document.getElementById('bloque-codigo');
    const recuperacion = document.getElementById('bloque-recuperacion');
    const usarRecuperacion = recuperacion.classList.contains('d-none');
    codigo.classList.toggle('d-none', usarRecuperacion);
    recuperacion.classList.toggle('d-none', !usarRecuperacion);
    this.textContent = usarRecuperacion ? @json(__('Usar el código de la app')) : @json(__('¿Perdiste el teléfono? Usa un código de recuperación'));
    (usarRecuperacion ? recuperacion : codigo).querySelector('input').focus();
});
</script>
@endpush
