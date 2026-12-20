@extends('layouts.app')
@section('title', __('Backup y Mantenimiento'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Backup y Mantenimiento') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-shield-lock me-2 text-primary"></i>{{ __('Backup y Mantenimiento') }}</h4>
</div>

{{-- Stats del sistema --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-people text-primary fs-2"></i>
        <div class="text-muted small">{{ __('Clientes') }}</div>
        <h5 class="mb-0">{{ number_format($stats['clientes']) }}</h5>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-grid text-success fs-2"></i>
        <div class="text-muted small">{{ __('Productos') }}</div>
        <h5 class="mb-0">{{ number_format($stats['productos']) }}</h5>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-receipt text-warning fs-2"></i>
        <div class="text-muted small">{{ __('Pedidos') }}</div>
        <h5 class="mb-0">{{ number_format($stats['pedidos']) }}</h5>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-bicycle text-info fs-2"></i>
        <div class="text-muted small">{{ __('Repartidores') }}</div>
        <h5 class="mb-0">{{ number_format($stats['repartidores']) }}</h5>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100"><div class="card-body py-3">
        <i class="bi bi-person-badge text-secondary fs-2"></i>
        <div class="text-muted small">{{ __('Usuarios') }}</div>
        <h5 class="mb-0">{{ number_format($stats['usuarios']) }}</h5>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card text-center h-100 border-primary"><div class="card-body py-3">
        <i class="bi bi-database text-primary fs-2"></i>
        <div class="text-muted small">{{ __('Tamaño BD') }}</div>
        <h5 class="mb-0 text-primary">{{ $stats['tamano_bd'] }}</h5>
    </div></div></div>
</div>

<div class="row g-3">
    {{-- ============== BACKUP ============== --}}
    <div class="col-lg-6">
        <div class="card shadow-sm h-100" style="border-top:4px solid #0d6efd">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-primary-subtle p-3 me-3">
                        <i class="bi bi-cloud-download text-primary fs-2"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">{{ __('Generar Copia de Seguridad') }}</h5>
                        <small class="text-muted">{{ __('Exporta toda la base de datos a un archivo SQL.') }}</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('backups.crear') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Descripción (opcional)') }}</label>
                        <input type="text" name="descripcion" class="form-control" placeholder="{{ __('Ej: Antes de actualizar') }}" maxlength="120">
                    </div>
                    <button type="submit" class="btn btn-primary w-100" data-cargando="{{ __('Generando...') }}">
                        <i class="bi bi-cloud-download me-1"></i>{{ __('Crear Backup Ahora') }}
                    </button>
                </form>

                <hr>
                <h6 class="text-muted mb-2"><i class="bi bi-folder me-1"></i>{{ __('Backups disponibles (:cantidad)', ['cantidad' => $files->count()]) }}</h6>
                @if($files->isEmpty())
                    <div class="text-center text-muted py-3 small">
                        <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                        {{ __('Aún no hay backups generados.') }}
                    </div>
                @else
                    <div class="list-group list-group-flush" style="max-height:280px;overflow-y:auto">
                        @foreach($files as $f)
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <i class="bi bi-file-earmark-code text-secondary me-1"></i>
                                <span class="small fw-semibold">{{ $f['nombre'] }}</span>
                                <div class="text-muted small">{{ \App\Support\Formato::fechaHora($f['fecha']) }} — {{ $f['tamaño'] }}</div>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('backups.descargar', $f['nombre']) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Descargar') }}"><i class="bi bi-download"></i></a>
                                <form method="POST" action="{{ route('backups.eliminar', $f['nombre']) }}" class="d-inline" data-confirmar="{{ __('¿Eliminar este backup?') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="{{ __('Eliminar') }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ============== RESTAURAR ============== --}}
    <div class="col-lg-6">
        <div class="card shadow-sm h-100" style="border-top:4px solid #198754">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-success-subtle p-3 me-3">
                        <i class="bi bi-cloud-upload text-success fs-2"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">{{ __('Restaurar Copia de Seguridad') }}</h5>
                        <small class="text-muted">{{ __('Solo desde la consola del servidor.') }}</small>
                    </div>
                </div>

                <div class="alert alert-warning small mb-3">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    <strong>{{ __('¡Atención!') }}</strong> {{ __('La restauración sobreescribe los datos actuales. Asegúrate de tener un backup reciente antes.') }}
                </div>

                <p class="small mb-2">{{ __('Por seguridad, la restauración ya no se hace desde el navegador. Desde una terminal en la carpeta del proyecto:') }}</p>
                <pre class="bg-light border rounded p-2 small mb-2"><code>php artisan crm:restaurar-backup nombre_del_backup.sql</code></pre>
                <p class="small text-muted mb-0">{{ __('El comando pide confirmación y usa el cliente oficial de MySQL. Los backups están en') }} <code>storage/app/backups</code>.</p>
            </div>
        </div>
    </div>

    {{-- ============== RESET ============== --}}
    <div class="col-12">
        <div class="card shadow-sm" style="border-top:4px solid #dc3545">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="rounded-circle bg-danger-subtle p-3 me-3">
                        <i class="bi bi-arrow-clockwise text-danger fs-2"></i>
                    </div>
                    <div>
                        <h5 class="mb-0">{{ __('Resetear Sistema') }}</h5>
                        <small class="text-muted">{{ __('Limpia datos para empezar de cero o preparar el sistema para una nueva empresa.') }}</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('backups.reset') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="card border h-100 text-center reset-option" data-nivel="transaccional" style="cursor:pointer">
                                <input type="radio" name="nivel" value="transaccional" class="d-none" required>
                                <div class="card-body">
                                    <i class="bi bi-receipt text-warning fs-1"></i>
                                    <h6 class="mt-2">{{ __('Solo Transaccional') }}</h6>
                                    <p class="small text-muted mb-0">
                                        {{ __('Borra:') }} <strong>{{ __('pedidos, pagos, entregas, movimientos de stock') }}</strong>.<br>
                                        <span class="text-success">{{ __('Mantiene clientes, productos, repartidores, configuración.') }}</span>
                                    </p>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <label class="card border h-100 text-center reset-option" data-nivel="operativo" style="cursor:pointer">
                                <input type="radio" name="nivel" value="operativo" class="d-none" required>
                                <div class="card-body">
                                    <i class="bi bi-database-x text-warning fs-1"></i>
                                    <h6 class="mt-2">{{ __('Operativo') }}</h6>
                                    <p class="small text-muted mb-0">
                                        {{ __('Borra:') }} <strong>{{ __('todo lo transaccional + clientes, productos, repartidores y cupones') }}</strong>.<br>
                                        <span class="text-success">{{ __('Mantiene categorías, zonas, configuración y usuarios.') }}</span>
                                    </p>
                                </div>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <label class="card border-danger h-100 text-center reset-option" data-nivel="total" style="cursor:pointer">
                                <input type="radio" name="nivel" value="total" class="d-none" required>
                                <div class="card-body">
                                    <i class="bi bi-fire text-danger fs-1"></i>
                                    <h6 class="mt-2 text-danger">{{ __('Total / Nueva Empresa') }}</h6>
                                    <p class="small text-muted mb-0">
                                        {{ __('Borra:') }} <strong>{{ __('todo excepto usuarios y roles') }}</strong>.<br>
                                        <span class="text-danger">{{ __('Recrea categorías y configuración por defecto. Listo para empresa nueva.') }}</span>
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div class="col-md-9">
                            <label class="form-label small fw-semibold text-danger">
                                {{ __('Para confirmar el reset, escribe:') }} <code>RESET</code>
                            </label>
                            <input type="text" name="confirmacion" class="form-control" placeholder="RESET" required pattern="RESET">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-danger w-100" data-confirmar="{{ __('¿Confirmas el reset? Esta acción NO se puede deshacer.') }}">
                                <i class="bi bi-trash3 me-1"></i>{{ __('Ejecutar Reset') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script @nonce>
// Selección visual del nivel de reset
document.querySelectorAll('.reset-option').forEach(card => {
    card.addEventListener('click', () => {
        document.querySelectorAll('.reset-option').forEach(c => {
            c.classList.remove('border-primary','shadow-sm');
            c.style.background = '';
        });
        card.classList.add('border-primary','shadow-sm');
        card.style.background = '#e7f1ff';
        card.querySelector('input[type=radio]').checked = true;
    });
});

</script>
@endpush
@endsection
