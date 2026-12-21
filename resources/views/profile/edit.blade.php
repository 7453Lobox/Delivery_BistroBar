@extends('layouts.app')
@section('title', __('Mi Perfil'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Mi Perfil') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="row g-3">
    <!-- Datos personales -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>{{ __('Datos Personales') }}</div>
            <div class="card-body">
                @if(session('status') === 'profile-updated')
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-1"></i> {{ __('Perfil actualizado correctamente.') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Nombre') }}</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Email') }}</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Teléfono') }}</label>
                        <input type="text" name="telefono" value="{{ old('telefono', \App\Support\Telefono::mostrar($user->telefono, '')) }}"
                               class="form-control @error('telefono') is-invalid @enderror">
                        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>{{ __('Guardar Cambios') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Cambiar contraseña -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-shield-lock me-2 text-warning"></i>{{ __('Cambiar Contraseña') }}</div>
            <div class="card-body">
                @if(session('status') === 'password-updated')
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-1"></i> {{ __('Contraseña actualizada correctamente.') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                <form method="POST" action="{{ route('profile.destroy') }}">
                    @csrf @method('DELETE')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Contraseña Actual') }}</label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Nueva Contraseña') }}</label>
                        <input type="password" name="new_password"
                               class="form-control @error('new_password') is-invalid @enderror" required>
                        @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Confirmar Contraseña') }}</label>
                        <input type="password" name="new_password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-1"></i>{{ __('Cambiar Contraseña') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Sesiones abiertas (F1-02) -->
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-laptop me-2 text-primary"></i>{{ __('Sesiones abiertas') }}</div>
            <div class="card-body">
                @if(session('status') === 'sessions-closed')
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-1"></i> {{ __('Se cerró la sesión en tus otros dispositivos.') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                <p class="text-muted small mb-3">
                    {{ __('Si dejaste la sesión abierta en otro equipo o crees que alguien más entró con tu cuenta, ciérrala desde aquí.') }}
                    @if(config('auth.inactividad_minutos') > 0)
                        {{ __('Además, la sesión se cierra sola tras :minutos minutos sin actividad.', ['minutos' => config('auth.inactividad_minutos')]) }}
                    @endif
                </p>

                @if($sesiones->isNotEmpty())
                <ul class="list-group mb-3">
                    @foreach($sesiones as $s)
                    <li class="list-group-item d-flex align-items-center gap-3">
                        <i class="bi {{ str_contains($s->dispositivo, 'Android') || str_contains($s->dispositivo, 'iPhone') ? 'bi-phone' : 'bi-display' }} fs-4 text-muted"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $s->dispositivo }}</div>
                            <div class="small text-muted">
                                {{ $s->ip ?? __('IP desconocida') }} ·
                                @if($s->actual)
                                    <span class="text-success fw-semibold">{{ __('Este dispositivo') }}</span>
                                @else
                                    {{ __('activa :hace (:fecha)', ['hace' => $s->ultima->diffForHumans(), 'fecha' => \App\Support\Formato::diaHora($s->ultima)]) }}
                                @endif
                            </div>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @endif

                <form method="POST" action="{{ route('profile.sesiones.cerrar') }}" class="row g-2 align-items-end" style="max-width:640px">
                    @csrf
                    <div class="col-sm-6">
                        <label class="form-label fw-semibold" for="password_sesiones">{{ __('Tu contraseña') }}</label>
                        <input type="password" name="password_sesiones" id="password_sesiones" autocomplete="current-password"
                               class="form-control @error('password_sesiones') is-invalid @enderror" required>
                        @error('password_sesiones')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-box-arrow-right me-1"></i>{{ __('Cerrar sesión en los otros dispositivos') }}
                        </button>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="tambien_app" value="1" id="tambien_app">
                            <label class="form-check-label small" for="tambien_app">{{ __('También cerrar la sesión en la app del repartidor y en las integraciones (tokens de la API)') }}</label>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Doble factor (F1-05) -->
    @php
        $u = $user;
        $exigido = config('auth.exigir_2fa') && $u->hasAnyRole(config('auth.roles_con_2fa'));
        $claveConfirmada = (time() - (int) session('auth.password_confirmed_at', 0)) < (int) config('auth.password_timeout', 900);
        $estado2fa = session('status');
        $mostrarCodigos = in_array($estado2fa, ['two-factor-authentication-confirmed', 'recovery-codes-generated']);
    @endphp
    <div class="col-12">
        <div class="card {{ $exigido && ! $u->two_factor_confirmed_at ? 'border-warning' : '' }}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-phone me-2 text-success"></i>{{ __('Verificación en dos pasos (doble factor)') }}</span>
                @if($u->two_factor_confirmed_at)
                    <span class="badge bg-success">{{ __('Activada') }}</span>
                @elseif($exigido)
                    <span class="badge bg-warning text-dark">{{ __('Obligatoria para tu rol') }}</span>
                @else
                    <span class="badge bg-secondary">{{ __('Desactivada') }}</span>
                @endif
            </div>
            <div class="card-body">
                @if($estado2fa === 'two-factor-authentication-disabled')
                    <div class="alert alert-info small">{{ __('Se desactivó la verificación en dos pasos.') }}</div>
                @endif

                @if(! $u->two_factor_secret)
                    <p class="mb-3">{{ __('Además de tu contraseña, al entrar te pediremos un código de 6 dígitos de una app de autenticación en tu teléfono (Google Authenticator, Microsoft Authenticator o Authy).') }}</p>
                    @if($claveConfirmada)
                        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                            @csrf
                            <button type="submit" class="btn btn-success"><i class="bi bi-shield-check me-1"></i>{{ __('Activar verificación en dos pasos') }}</button>
                        </form>
                    @else
                        <a href="{{ route('profile.confirmar') }}" class="btn btn-success"><i class="bi bi-shield-check me-1"></i>{{ __('Activar verificación en dos pasos') }}</a>
                        <div class="form-text">{{ __('Te pediremos tu contraseña antes de continuar.') }}</div>
                    @endif

                @elseif(! $u->two_factor_confirmed_at)
                    <div class="row g-4 align-items-center">
                        <div class="col-md-auto text-center">
                            <div class="p-2 bg-white border rounded d-inline-block">{!! $u->twoFactorQrCodeSvg() !!}</div>
                        </div>
                        <div class="col-md">
                            <ol class="mb-3">
                                <li>{{ __('Abre tu app de autenticación y escanea el código QR.') }}</li>
                                <li>{{ __('Si no puedes escanearlo, escribe esta clave:') }} <code class="user-select-all">{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($u->two_factor_secret) }}</code></li>
                                <li>{{ __('Escribe el código de 6 dígitos que muestra la app.') }}</li>
                            </ol>
                            <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="d-flex gap-2" style="max-width:360px">
                                @csrf
                                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus
                                       class="form-control text-center {{ $errors->confirmTwoFactorAuthentication->has('code') ? 'is-invalid' : '' }}" placeholder="000000">
                                <button type="submit" class="btn btn-success">{{ __('Confirmar') }}</button>
                            </form>
                            @if($errors->confirmTwoFactorAuthentication->has('code'))
                                <div class="text-danger small mt-1">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</div>
                            @endif
                        </div>
                    </div>

                @else
                    <p class="mb-3">{{ __('Cada vez que inicies sesión te pediremos el código de tu app de autenticación.') }}</p>

                    @if($mostrarCodigos)
                        <div class="alert alert-warning">
                            <strong>{{ __('Guarda estos códigos de recuperación en un lugar seguro.') }}</strong>
                            {{ __('Cada uno sirve una sola vez para entrar si pierdes tu teléfono. No se volverán a mostrar.') }}
                            <div class="row row-cols-2 row-cols-md-4 g-2 mt-2 font-monospace">
                                @foreach($u->recoveryCodes() as $codigo)
                                    <div class="col"><span class="bg-white border rounded px-2 py-1 d-inline-block user-select-all">{{ $codigo }}</span></div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        @if($claveConfirmada)
                            <form method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>{{ __('Generar nuevos códigos de recuperación') }}</button>
                            </form>
                            @unless($exigido)
                                <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger">{{ __('Desactivar') }}</button>
                                </form>
                            @endunless
                        @else
                            <a href="{{ route('profile.confirmar') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>{{ __('Generar nuevos códigos de recuperación') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Entrar con Google (F1-06) -->
    @if(\App\Support\LoginGoogle::activo() || $user->google_id)
    <div class="col-12">
        <div class="card" id="google">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-google me-2 text-danger"></i>{{ __('Entrar con Google') }}</span>
                @if($user->google_id)
                    <span class="badge bg-success">{{ __('Vinculada') }}</span>
                @endif
            </div>
            <div class="card-body">
                @if(session('status') === 'google-desvinculado')
                    <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> {{ __('Se quitó la cuenta de Google.') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                @endif
                @if($user->google_id)
                    <p class="text-muted small mb-3">
                        {{ __('Tu usuario está vinculado a una cuenta de Google desde el :fecha. Solo esa cuenta puede entrar con el botón de Google.', ['fecha' => \App\Support\Formato::fecha($user->google_vinculado_at)]) }}
                    </p>
                    <form method="POST" action="{{ route('profile.google.desvincular') }}" data-confirmar="{{ __('¿Quitar la cuenta de Google? Podrás volver a vincularla entrando con Google.') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg me-1"></i>{{ __('Quitar cuenta de Google') }}</button>
                    </form>
                @else
                    <p class="text-muted small mb-0">
                        {{ __('Puedes entrar con el botón «Entrar con Google» usando una cuenta de Google con tu mismo correo (:correo). La cuenta se vincula la primera vez que la uses.', ['correo' => $user->email]) }}
                    </p>
                @endif
                @if($user->two_factor_confirmed_at)
                    <div class="form-text mt-2">{{ __('Aunque entres con Google, se te pedirá el código del doble factor.') }}</div>
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- Passkeys (F1-07): solo donde funcionan (atadas al dominio principal) -->
    @if(\App\Support\HostEmpresa::passkeysDisponibles())
    <div class="col-12">
        <div class="card" id="passkeys">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-fingerprint me-2 text-dark"></i>{{ __('Passkeys (entrar sin contraseña)') }}</span>
                @if($passkeys->isNotEmpty())
                    <span class="badge bg-success">{{ $passkeys->count() === 1 ? __(':cantidad registrada', ['cantidad' => $passkeys->count()]) : __(':cantidad registradas', ['cantidad' => $passkeys->count()]) }}</span>
                @endif
            </div>
            <div class="card-body">
                @if(session('status') === 'passkey-registered')
                    <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> {{ __('Passkey agregada. Ya puedes usarla para entrar.') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                @elseif(session('status') === 'passkey-deleted')
                    <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-1"></i> {{ __('Passkey eliminada.') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                @endif
                <p class="text-muted small mb-3">
                    {{ __('Entra con la huella, el rostro o el PIN de tu teléfono o computador, sin escribir la contraseña.') }}
                    {{ __('Es más segura que una contraseña: no se puede robar con una página falsa y cuenta como verificación en dos pasos.') }}
                </p>

                @if($passkeys->isNotEmpty())
                <ul class="list-group mb-3">
                    @foreach($passkeys as $pk)
                    <li class="list-group-item d-flex align-items-center gap-3">
                        <i class="bi bi-key fs-4 text-muted"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $pk->name }}</div>
                            <div class="small text-muted">
                                {{ $pk->authenticator ?? __('Passkey') }} ·
                                {{ __('creada :fecha', ['fecha' => \App\Support\Formato::fecha($pk->created_at)]) }} ·
                                {{ $pk->last_used_at ? __('último uso :hace', ['hace' => $pk->last_used_at->diffForHumans()]) : __('sin usar todavía') }}
                            </div>
                        </div>
                        @if($claveConfirmada)
                        <form method="POST" action="{{ route('passkey.destroy', $pk) }}" data-confirmar="{{ __('¿Eliminar la passkey «:nombre»? Ya no podrás entrar con ella.', ['nombre' => $pk->name]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Eliminar') }}"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </li>
                    @endforeach
                </ul>
                @endif

                <div id="passkeyNoSoportado" class="alert alert-secondary small d-none">
                    {{ __('Este navegador no permite passkeys, o el sistema no se abrió desde su dirección oficial con HTTPS.') }}
                </div>
                @if($claveConfirmada)
                    <form id="formPasskey" class="row g-2 align-items-end d-none" style="max-width:640px"
                          data-opciones="{{ route('passkey.registration-options') }}" data-guardar="{{ route('passkey.store') }}">
                        <div class="col-sm-7">
                            <label class="form-label fw-semibold" for="nombrePasskey">{{ __('Nombre del dispositivo') }}</label>
                            <input type="text" id="nombrePasskey" class="form-control" maxlength="60" required
                                   placeholder="{{ __('Ej.: Mi celular, Portátil de la oficina') }}">
                        </div>
                        <div class="col-sm-5">
                            <button type="submit" class="btn btn-dark w-100"><i class="bi bi-plus-lg me-1"></i>{{ __('Agregar passkey') }}</button>
                        </div>
                        <div class="col-12"><div id="errorPasskeyPerfil" class="text-danger small d-none" role="alert"></div></div>
                    </form>
                @else
                    <a href="{{ route('profile.confirmar') }}" class="btn btn-dark"><i class="bi bi-fingerprint me-1"></i>{{ $passkeys->isEmpty() ? __('Agregar una passkey') : __('Administrar passkeys') }}</a>
                    <div class="form-text">{{ __('Te pediremos tu contraseña antes de continuar.') }}</div>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script @nonce src="{{ \App\Support\Recurso::url('js/passkeys.js') }}"></script>
<script @nonce>
(function () {
    const form = document.getElementById('formPasskey');
    if (!document.getElementById('passkeys')) return; // dirección de empresa: sin passkeys
    if (!window.CrmPasskeys || !CrmPasskeys.soportado()) {
        document.getElementById('passkeyNoSoportado').classList.remove('d-none');
        return;
    }
    if (!form) return;
    form.classList.remove('d-none');
    const error = document.getElementById('errorPasskeyPerfil');
    const nombre = document.getElementById('nombrePasskey');
    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const boton = form.querySelector('button');
        error.classList.add('d-none');
        boton.disabled = true;
        try {
            await CrmPasskeys.registrar({ opciones: form.dataset.opciones, guardar: form.dataset.guardar }, nombre.value.trim());
            location.reload();
        } catch (e) {
            error.textContent = CrmPasskeys.mensajeError(e);
            error.classList.remove('d-none');
            boton.disabled = false;
        }
    });
})();
</script>
@endpush
