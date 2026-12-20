<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - {{ \App\Support\Marca::actual()['nombre'] }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style @nonce>
        body { background: linear-gradient(135deg, #1a2035 0%, #2a3150 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 100%; max-width: 420px; padding: 2.5rem; }
        .login-logo { text-align: center; margin-bottom: 1.5rem; }
        .login-logo .icon-wrap { width: 72px; height: 72px; background: linear-gradient(135deg, #0d6efd, #0a58ca); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; color: white; margin-bottom: 1rem; box-shadow: 0 8px 20px rgba(13,110,253,0.35); }
        .login-logo h1 { font-size: 1.4rem; font-weight: 700; color: #1a2035; margin-bottom: 4px; }
        .login-logo p { color: #6c757d; font-size: 0.9rem; margin-bottom: 0; }
        .form-control { border-radius: 10px; padding: 0.65rem 1rem; }
        .btn-login { background: linear-gradient(135deg, #0d6efd, #0a58ca); border: none; border-radius: 10px; padding: 0.7rem; font-weight: 600; }
        .footer-text { text-align: center; font-size: 0.8rem; color: #adb5bd; margin-top: 1.5rem; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        @php $marca = \App\Support\Marca::actual(); @endphp
        @if($marca['logo'])
            <img src="{{ $marca['logo'] }}" alt="{{ $marca['nombre'] }}" class="mb-3" style="max-height: 72px; max-width: 200px">
        @else
            <div class="icon-wrap"><i class="bi @yield('icon', 'bi-shield-lock')"></i></div>
        @endif
        <h1>@yield('title')</h1>
        @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
    </div>

    @if(session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    @yield('content')

    <div class="footer-text">
        <a href="{{ route('login') }}" class="text-decoration-none text-muted"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver al inicio de sesión') }}</a>
    </div>
</div>
@stack('scripts')
</body>
</html>
