@extends('layouts.app')
@section('title', 'Mi Perfil')

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Mi Perfil</li>
    </ol></nav>
@endsection

@section('content')
<div class="row g-3">
    <!-- Datos personales -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>Datos Personales</div>
            <div class="card-body">
                @if(session('status') === 'profile-updated')
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-1"></i> Perfil actualizado correctamente.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" name="telefono" value="{{ old('telefono', $user->telefono) }}"
                               class="form-control @error('telefono') is-invalid @enderror">
                        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i>Guardar Cambios
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Cambiar contraseña -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-shield-lock me-2 text-warning"></i>Cambiar Contraseña</div>
            <div class="card-body">
                @if(session('status') === 'password-updated')
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-1"></i> Contraseña actualizada correctamente.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                <form method="POST" action="{{ route('profile.destroy') }}">
                    @csrf @method('DELETE')
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Contraseña Actual</label>
                        <input type="password" name="password"
                               class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nueva Contraseña</label>
                        <input type="password" name="new_password"
                               class="form-control @error('new_password') is-invalid @enderror" required>
                        @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Confirmar Contraseña</label>
                        <input type="password" name="new_password_confirmation" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-1"></i>Cambiar Contraseña
                    </button>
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
                <span><i class="bi bi-phone me-2 text-success"></i>Verificación en dos pasos (doble factor)</span>
                @if($u->two_factor_confirmed_at)
                    <span class="badge bg-success">Activada</span>
                @elseif($exigido)
                    <span class="badge bg-warning text-dark">Obligatoria para tu rol</span>
                @else
                    <span class="badge bg-secondary">Desactivada</span>
                @endif
            </div>
            <div class="card-body">
                @if($estado2fa === 'two-factor-authentication-disabled')
                    <div class="alert alert-info small">Se desactivó la verificación en dos pasos.</div>
                @endif

                @if(! $u->two_factor_secret)
                    <p class="mb-3">Además de tu contraseña, al entrar te pediremos un código de 6 dígitos de una app de autenticación en tu teléfono (Google Authenticator, Microsoft Authenticator o Authy).</p>
                    @if($claveConfirmada)
                        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                            @csrf
                            <button type="submit" class="btn btn-success"><i class="bi bi-shield-check me-1"></i>Activar verificación en dos pasos</button>
                        </form>
                    @else
                        <a href="{{ route('profile.confirmar') }}" class="btn btn-success"><i class="bi bi-shield-check me-1"></i>Activar verificación en dos pasos</a>
                        <div class="form-text">Te pediremos tu contraseña antes de continuar.</div>
                    @endif

                @elseif(! $u->two_factor_confirmed_at)
                    <div class="row g-4 align-items-center">
                        <div class="col-md-auto text-center">
                            <div class="p-2 bg-white border rounded d-inline-block">{!! $u->twoFactorQrCodeSvg() !!}</div>
                        </div>
                        <div class="col-md">
                            <ol class="mb-3">
                                <li>Abre tu app de autenticación y escanea el código QR.</li>
                                <li>Si no puedes escanearlo, escribe esta clave: <code class="user-select-all">{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($u->two_factor_secret) }}</code></li>
                                <li>Escribe el código de 6 dígitos que muestra la app.</li>
                            </ol>
                            <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="d-flex gap-2" style="max-width:360px">
                                @csrf
                                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus
                                       class="form-control text-center {{ $errors->confirmTwoFactorAuthentication->has('code') ? 'is-invalid' : '' }}" placeholder="000000">
                                <button type="submit" class="btn btn-success">Confirmar</button>
                            </form>
                            @if($errors->confirmTwoFactorAuthentication->has('code'))
                                <div class="text-danger small mt-1">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</div>
                            @endif
                        </div>
                    </div>

                @else
                    <p class="mb-3">Cada vez que inicies sesión te pediremos el código de tu app de autenticación.</p>

                    @if($mostrarCodigos)
                        <div class="alert alert-warning">
                            <strong>Guarda estos códigos de recuperación en un lugar seguro.</strong>
                            Cada uno sirve una sola vez para entrar si pierdes tu teléfono. No se volverán a mostrar.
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
                                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Generar nuevos códigos de recuperación</button>
                            </form>
                            @unless($exigido)
                                <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger">Desactivar</button>
                                </form>
                            @endunless
                        @else
                            <a href="{{ route('profile.confirmar') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Generar nuevos códigos de recuperación</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
