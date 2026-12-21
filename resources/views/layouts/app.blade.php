<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- F3-04: moneda de la empresa para CrmDinero.formato() en public/js/app.js --}}
    <meta name="crm-moneda" content="{{ json_encode(\App\Support\Dinero::paraJs()) }}">
    @php $marca = \App\Support\Marca::actual(); @endphp
    <title>@yield('title', __('Dashboard')) - {{ $marca['nombre'] }}</title>
    <!-- Bootstrap 5 -->
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style @nonce>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #1a2035;
            --sidebar-hover: #2a3150;
            --sidebar-active: #0d6efd;
            --topbar-height: 60px;
        }
        body { background-color: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        /* SIDEBAR */
        #sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            position: fixed;
            /* Alto exacto de la pantalla (no min-height): así el menú tiene su propia
               barra de desplazamiento y se llega a las últimas opciones. */
            top: 0; bottom: 0; left: 0;
            z-index: 1040;
            transition: all 0.3s;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px));
        }
        #sidebar.collapsed { width: 70px; }
        .sidebar-brand {
            padding: 1.2rem 1.2rem;
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar-brand .brand-icon { font-size: 1.8rem; color: #0d6efd; }
        .sidebar-brand .brand-text { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-brand .brand-logo { height: 34px; width: auto; max-width: 110px; object-fit: contain; background: #fff; border-radius: 6px; padding: 2px; flex-shrink: 0; }
        #sidebar.collapsed .brand-logo { max-width: 38px; }
        #sidebar.collapsed .brand-text { display: none; }
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.75);
            padding: 0.65rem 1.2rem;
            border-radius: 0;
            transition: all 0.2s;
            display: flex; align-items: center; gap: 10px;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        .sidebar-nav .nav-link:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }
        .sidebar-nav .nav-link.active {
            background: var(--sidebar-active);
            color: #fff;
            font-weight: 600;
        }
        .sidebar-nav .nav-link i { font-size: 1.1rem; min-width: 22px; }
        #sidebar.collapsed .nav-link span { display: none; }
        .sidebar-section {
            padding: 0.6rem 1.2rem 0.3rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.35);
        }
        #sidebar.collapsed .sidebar-section { opacity: 0; }

        /* TOPBAR */
        #topbar {
            height: var(--topbar-height);
            background: #fff;
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            z-index: 1030;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
            display: flex; align-items: center; padding: 0 1.5rem;
            transition: left 0.3s;
        }
        #topbar.collapsed { left: 70px; }
        .topbar-toggle { background: none; border: none; font-size: 1.4rem; color: #555; cursor: pointer; margin-right: 1rem; }

        /* MAIN CONTENT */
        #main-content {
            margin-left: var(--sidebar-width);
            padding-top: calc(var(--topbar-height) + 1.5rem);
            padding-bottom: 2rem;
            padding-left: 1.5rem;
            padding-right: 1.5rem;
            transition: margin-left 0.3s;
            min-height: 100vh;
        }
        #main-content.collapsed { margin-left: 70px; }

        /* CARDS */
        .card { border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.07); border-radius: 12px; }
        .card-header { background: transparent; border-bottom: 1px solid rgba(0,0,0,0.08); font-weight: 600; }

        /* KPI CARDS */
        .kpi-card { border-radius: 12px; padding: 1.2rem 1.4rem; color: #fff; position: relative; overflow: hidden; }
        .kpi-card .kpi-icon { font-size: 2.5rem; opacity: 0.3; position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); }
        .kpi-card .kpi-value { font-size: 2rem; font-weight: 700; line-height: 1; }
        .kpi-card .kpi-label { font-size: 0.85rem; opacity: 0.85; margin-top: 4px; }

        /* TABLE */
        .table th { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: #888; border-bottom: 2px solid #dee2e6; }
        .table td { vertical-align: middle; font-size: 0.9rem; }
        .table-hover tbody tr:hover { background-color: rgba(13,110,253,0.04); }

        /* BADGES */
        .badge { font-size: 0.75rem; font-weight: 500; padding: 0.35em 0.7em; border-radius: 6px; }

        /* PAGINATION */
        .pagination { gap: 3px; }

        /* ALERTS */
        .alert { border-radius: 10px; border: none; }

        /* FORMS */
        .form-control, .form-select { border-radius: 8px; border-color: #dee2e6; }
        .form-control:focus, .form-select:focus { box-shadow: 0 0 0 3px rgba(13,110,253,0.15); }
        .btn { border-radius: 8px; }
        .btn-sm { border-radius: 6px; }

        /* PAGE TITLE */
        .page-title { font-size: 1.4rem; font-weight: 700; color: #1a2035; margin-bottom: 0; }
        .breadcrumb { font-size: 0.83rem; margin-bottom: 0; }

        /* AVATAR */
        .avatar-sm { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
        .avatar-md { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; }

        /* Celulares: el menú se oculta a la izquierda y el botón lo abre encima del contenido */
        .sidebar-fondo { display: none; }
        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.mobile-open { transform: translateX(0); box-shadow: 0 0 24px rgba(0,0,0,.35); }
            /* El modo "reducido" de escritorio no aplica en el celular: menú siempre completo */
            #sidebar.collapsed { width: var(--sidebar-width); }
            #sidebar.collapsed .brand-text,
            #sidebar.collapsed .nav-link span { display: revert; }
            #sidebar.collapsed .sidebar-section { opacity: 1; }
            #topbar { left: 0 !important; }
            #main-content { margin-left: 0 !important; }
            .sidebar-fondo.activo {
                display: block; position: fixed; inset: 0;
                background: rgba(0,0,0,.45); z-index: 1039;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

<!-- SIDEBAR -->
<nav id="sidebar">
    <div class="sidebar-brand">
        @if($marca['logo'])
            <img src="{{ $marca['logo'] }}" alt="" class="brand-logo">
        @else
            <i class="bi bi-truck brand-icon"></i>
        @endif
        <span class="brand-text">{{ $marca['nombre'] }}</span>
    </div>
    <ul class="nav flex-column sidebar-nav py-2">
        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('repartidores')
        @role('repartidor')
        <li><a href="{{ route('repartidor.index') }}" class="nav-link {{ request()->routeIs('repartidor.*') ? 'active' : '' }}">
            <i class="bi bi-bicycle"></i><span>{{ __('Mis Entregas') }}</span>
        </a></li>
        @endrole
        @endfeature

        <li><a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i><span>{{ __('Dashboard') }}</span>
        </a></li>

        @can('ver pedidos')
        <div class="sidebar-section">{{ __('Operaciones') }}</div>
        <li><a href="{{ route('pedidos.index') }}" class="nav-link {{ request()->routeIs('pedidos.*') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i><span>{{ __('Pedidos') }}</span>
            @php $pendientes = \App\Models\Pedido::where('estado','pendiente')->count(); @endphp
            @if($pendientes > 0) <span class="badge bg-danger ms-auto">{{ $pendientes }}</span> @endif
        </a></li>
        @endcan

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('repartidores')
        @can('ver entregas')
        <li><a href="{{ route('entregas.index') }}" class="nav-link {{ request()->routeIs('entregas.*') ? 'active' : '' }}">
            <i class="bi bi-geo-alt"></i><span>{{ __('Entregas') }}</span>
        </a></li>
        @endcan
        @endfeature

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('pagos')
        @can('ver pagos')
        <li><a href="{{ route('pagos.index') }}" class="nav-link {{ request()->routeIs('pagos.*') ? 'active' : '' }}">
            <i class="bi bi-cash-coin"></i><span>{{ __('Pagos') }}</span>
        </a></li>
        @endcan
        @endfeature

        {{-- F3-09: facturación electrónica --}}
        @feature('facturacion')
        @can('facturar')
        <li><a href="{{ route('facturas.index') }}" class="nav-link {{ request()->routeIs('facturas.*') ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff"></i><span>{{ __('Facturas') }}</span>
        </a></li>
        @endcan
        @endfeature

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('cupones')
        @can('gestionar cupones')
        <li><a href="{{ route('cupones.index') }}" class="nav-link {{ request()->routeIs('cupones.*') ? 'active' : '' }}">
            <i class="bi bi-ticket-perforated"></i><span>{{ __('Cupones') }}</span>
        </a></li>
        @endcan
        @endfeature

        @can('ver clientes')
        <div class="sidebar-section">{{ __('Gestión') }}</div>
        <li><a href="{{ route('clientes.index') }}" class="nav-link {{ request()->routeIs('clientes.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i><span>{{ __('Clientes') }}</span>
        </a></li>
        @endcan

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('repartidores')
        @can('ver repartidores')
        <li><a href="{{ route('repartidores.index') }}" class="nav-link {{ request()->routeIs('repartidores.*') ? 'active' : '' }}">
            <i class="bi bi-bicycle"></i><span>{{ __('Repartidores') }}</span>
        </a></li>
        @endcan
        @endfeature

        @can('ver productos')
        <li><a href="{{ route('productos.index') }}" class="nav-link {{ request()->routeIs('productos.*') ? 'active' : '' }}">
            <i class="bi bi-grid"></i><span>{{ __('Productos') }}</span>
        </a></li>
        <li><a href="{{ route('categorias.index') }}" class="nav-link {{ request()->routeIs('categorias.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i><span>{{ __('Categorías') }}</span>
        </a></li>
        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('inventario')
        <li><a href="{{ route('inventario.index') }}" class="nav-link {{ request()->routeIs('inventario.*') ? 'active' : '' }}">
            <i class="bi bi-boxes"></i><span>{{ __('Inventario') }}</span>
        </a></li>
        @endfeature
        @endcan

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('reportes')
        @can('ver reportes')
        <div class="sidebar-section">{{ __('Análisis') }}</div>
        <li><a href="{{ route('reportes.index') }}" class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-line"></i><span>{{ __('Reportes') }}</span>
        </a></li>
        @endcan
        @endfeature

        @can('ver usuarios')
        <div class="sidebar-section">{{ __('Administración') }}</div>
        <li><a href="{{ route('usuarios.index') }}" class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i><span>{{ __('Usuarios') }}</span>
        </a></li>
        @endcan

        @can('ver bitacora')
        <li><a href="{{ route('bitacora.index') }}" class="nav-link {{ request()->routeIs('bitacora.*') ? 'active' : '' }}">
            <i class="bi bi-journal-text"></i><span>{{ __('Bitácora') }}</span>
        </a></li>
        @endcan

        @can('ver configuracion')
        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('zonas')
        <li><a href="{{ route('zonas.index') }}" class="nav-link {{ request()->routeIs('zonas.*') ? 'active' : '' }}">
            <i class="bi bi-geo-alt"></i><span>{{ __('Zonas Delivery') }}</span>
        </a></li>
        @endfeature
        <li><a href="{{ route('configuracion.index') }}" class="nav-link {{ request()->routeIs('configuracion.*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i><span>{{ __('Configuración') }}</span>
        </a></li>
        @endcan

        {{-- F2-09: solo si la empresa tiene el módulo --}}
        @feature('integraciones')
        @can('gestionar integraciones')
        <li><a href="{{ route('integraciones.index') }}" class="nav-link {{ request()->routeIs('integraciones.*') ? 'active' : '' }}">
            <i class="bi bi-plug"></i><span>{{ __('Integraciones (API)') }}</span>
        </a></li>
        @endcan
        @endfeature

        @role('super-admin')
        <div class="sidebar-section">{{ __('Plataforma') }}</div>
        <li><a href="{{ route('plataforma.empresas.index') }}" class="nav-link {{ request()->routeIs('plataforma.empresas.*') ? 'active' : '' }}">
            <i class="bi bi-buildings"></i><span>{{ __('Empresas') }}</span>
        </a></li>
        <li><a href="{{ route('plataforma.planes.index') }}" class="nav-link {{ request()->routeIs('plataforma.planes.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i><span>{{ __('Planes') }}</span>
        </a></li>
        <li><a href="{{ route('plataforma.ajustes.index') }}" class="nav-link {{ request()->routeIs('plataforma.ajustes.*') ? 'active' : '' }}">
            <i class="bi bi-sliders2"></i><span>{{ __('Ajustes de la plataforma') }}</span>
        </a></li>
        <li><a href="{{ route('backups.index') }}" class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}">
            <i class="bi bi-shield-lock"></i><span>{{ __('Backup / Reset') }}</span>
        </a></li>
        @endrole

    </ul>
</nav>

<div class="sidebar-fondo" id="sidebarFondo"></div>

<!-- TOPBAR -->
<header id="topbar">
    <button type="button" class="topbar-toggle" id="toggleSidebar" aria-label="{{ __('Abrir o cerrar el menú') }}" aria-controls="sidebar" aria-expanded="false">
        <i class="bi bi-list"></i>
    </button>
    <div class="me-auto">
        @yield('breadcrumb')
    </div>
    <div class="d-flex align-items-center gap-3 ms-auto">
        <!-- Notificación pedidos pendientes -->
        @php $pendientes = \App\Models\Pedido::where('estado','pendiente')->count(); @endphp
        @if($pendientes > 0)
        <a href="{{ route('pedidos.index', ['estado' => 'pendiente']) }}" class="btn btn-sm btn-outline-warning position-relative">
            <i class="bi bi-bell"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">{{ $pendientes }}</span>
        </a>
        @endif
        <!-- Usuario -->
        <div class="dropdown">
            <a class="dropdown-toggle d-flex align-items-center gap-2 text-decoration-none text-dark" href="#" data-bs-toggle="dropdown">
                <img src="{{ auth()->user()->avatar_url }}" class="avatar-sm" alt="">
                <span class="d-none d-md-block fw-semibold" style="font-size:0.9rem;">{{ auth()->user()->name }}</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li><h6 class="dropdown-header">{{ auth()->user()->nombre_rol }}</h6></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>{{ __('Mi Perfil') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Cerrar Sesión') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<!-- MAIN -->
<main id="main-content">
    {{-- F2-13: el super-admin está dentro de una empresa como soporte --}}
    @if(auth()->user()->hasRole('super-admin') && ($idSoporte = \App\Support\EmpresaActual::elegidaEnSesion()))
    @php($empresaSoporte = \App\Models\Empresa::find($idSoporte))
    <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
        <span><i class="bi bi-headset me-2"></i>{{ __('Estás dentro de') }} <strong>{{ $empresaSoporte->nombre }}</strong>
            ({{ $empresaSoporte->estado->texto() }}) {{ __('como soporte de la plataforma. Todo queda en su bitácora a tu nombre.') }}</span>
        <form method="POST" action="{{ route('plataforma.salir') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-dark"><i class="bi bi-box-arrow-left me-1"></i>{{ __('Salir de la empresa') }}</button>
        </form>
    </div>
    @endif
    <!-- Flash messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning mb-3" role="alert">
            <i class="bi bi-shield-exclamation me-2"></i>{{ session('warning') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            <i class="bi bi-exclamation-circle me-2"></i>
            <strong>{{ __('Por favor corrige los siguientes errores:') }}</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</main>

<!-- Bootstrap 5 JS -->
<script @nonce src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script @nonce src="{{ \App\Support\Recurso::url('js/app.js') }}"></script>
<script @nonce>
    const sidebar      = document.getElementById('sidebar');
    const topbar       = document.getElementById('topbar');
    const mainContent  = document.getElementById('main-content');
    const toggleBtn    = document.getElementById('toggleSidebar');

    const fondo        = document.getElementById('sidebarFondo');
    const esMovil      = window.matchMedia('(max-width: 768px)');

    // Celular: el botón abre/cierra el menú encima del contenido (clase mobile-open).
    function abrirMovil(abrir) {
        sidebar.classList.toggle('mobile-open', abrir);
        fondo.classList.toggle('activo', abrir);
        toggleBtn.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    }

    // Escritorio: el botón alterna el menú reducido (solo íconos) y se recuerda.
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
        topbar.classList.add('collapsed');
        mainContent.classList.add('collapsed');
    }

    toggleBtn.addEventListener('click', () => {
        if (esMovil.matches) {
            abrirMovil(!sidebar.classList.contains('mobile-open'));
            return;
        }
        sidebar.classList.toggle('collapsed');
        topbar.classList.toggle('collapsed');
        mainContent.classList.toggle('collapsed');
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    });

    // Se cierra al tocar fuera, al elegir una opción, con Esc o al pasar a pantalla grande.
    fondo.addEventListener('click', () => abrirMovil(false));
    sidebar.addEventListener('click', (e) => {
        if (esMovil.matches && e.target.closest('a')) abrirMovil(false);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) abrirMovil(false);
    });
    esMovil.addEventListener('change', () => abrirMovil(false));

    // Los mensajes de "guardado"/error (con botón de cerrar) se cierran solos a los 5 s;
    // los avisos informativos de cada pantalla quedan fijos.
    setTimeout(() => {
        document.querySelectorAll('.alert.alert-dismissible').forEach(el => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert.close();
        });
    }, 5000);
</script>
{{-- F1-02: aviso antes del cierre por inactividad --}}
@auth
@if(config('auth.inactividad_minutos') > 0)
<div class="modal fade" id="modalInactividad" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="tituloInactividad">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloInactividad"><i class="bi bi-hourglass-split me-2 text-warning"></i>{{ __('¿Sigues ahí?') }}</h5>
            </div>
            <div class="modal-body">
                {{ __('Por seguridad, tu sesión se cerrará en') }} <strong id="inactividadCuenta">2:00</strong> {{ __('por falta de actividad.') }}
            </div>
            <div class="modal-footer">
                <form method="POST" action="{{ route('logout') }}" class="me-auto">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">{{ __('Cerrar sesión') }}</button>
                </form>
                <button type="button" class="btn btn-primary" id="btnSeguirConectado">{{ __('Seguir conectado') }}</button>
            </div>
        </div>
    </div>
</div>
<script @nonce>
(function () {
    const LIMITE = {{ (int) config('auth.inactividad_minutos') * 60 }};
    const AVISO  = {{ max(1, (int) config('auth.inactividad_aviso_minutos', 2)) * 60 }};
    const urlEstado = @json(route('sesion.estado'));
    const urlMantener = @json(route('sesion.mantener'));
    const urlLogin = @json(route('login'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const modalEl = document.getElementById('modalInactividad');
    const modal = new bootstrap.Modal(modalEl);
    const cuenta = document.getElementById('inactividadCuenta');
    let temporizador = null, reloj = null, finEn = 0;

    function programar(restante) {
        clearTimeout(temporizador);
        // Se revisa con el servidor un poco antes del aviso: otra pestaña pudo tener actividad.
        temporizador = setTimeout(revisar, Math.max(5, restante - AVISO) * 1000);
    }

    async function revisar() {
        try {
            const r = await fetch(urlEstado, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (r.status === 401 || r.redirected) { location.href = urlLogin; return; }
            const { restante } = await r.json();
            if (restante <= 0) { location.reload(); return; }
            if (restante > AVISO) { ocultar(); programar(restante); return; }
            mostrar(restante);
        } catch (e) {
            programar(60); // sin conexión: se vuelve a intentar en un minuto
        }
    }

    function mostrar(restante) {
        finEn = Date.now() + restante * 1000;
        modal.show();
        clearInterval(reloj);
        reloj = setInterval(() => {
            const s = Math.max(0, Math.round((finEn - Date.now()) / 1000));
            cuenta.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
            if (s <= 0) { clearInterval(reloj); revisar(); }
        }, 500);
        clearTimeout(temporizador);
        temporizador = setTimeout(revisar, Math.max(5, restante - 3) * 1000); // por si otra pestaña siguió
    }

    function ocultar() {
        clearInterval(reloj);
        if (modalEl.classList.contains('show')) modal.hide();
    }

    document.getElementById('btnSeguirConectado').addEventListener('click', async () => {
        try {
            const r = await fetch(urlMantener, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            if (r.status === 401 || r.status === 419) { location.href = urlLogin; return; }
            const { restante } = await r.json();
            ocultar();
            programar(restante);
        } catch (e) {
            location.reload();
        }
    });

    programar(LIMITE);
})();
</script>
@endif
@endauth
@stack('scripts')
</body>
</html>
