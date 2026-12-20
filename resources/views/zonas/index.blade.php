@extends('layouts.app')
@section('title', __('Zonas de Delivery'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Zonas') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-geo-alt me-2 text-primary"></i>{{ __('Zonas de Delivery y Tarifas') }}</h4>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">{{ \App\Support\Direccion::sector().' / '.__('Zona') }}</th>
                            <th>{{ __('Costo') }}</th>
                            <th>{{ __('Tiempo') }}</th>
                            <th>{{ __('Mínimo') }}</th>
                            <th>{{ __('Estado') }}</th>
                            <th class="text-end pe-3">{{ __('Acciones') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($zonas as $z)
                        <tr>
                            <td class="ps-3">
                                <strong>{{ $z->nombre }}</strong>
                                @if($z->distrito)<div class="text-muted small">{{ $z->distrito }}</div>@endif
                            </td>
                            <td><span class="badge bg-success">{{ \App\Support\Dinero::formato($z->costo_delivery) }}</span></td>
                            <td>{{ __(':minutos min', ['minutos' => $z->tiempo_estimado_min]) }}</td>
                            <td>{{ \App\Support\Dinero::formato($z->monto_minimo_pedido) }}</td>
                            <td><span class="badge bg-{{ $z->activo ? 'success' : 'secondary' }}">{{ $z->activo ? __('Activa') : __('Inactiva') }}</span></td>
                            <td class="text-end pe-3">
                                <button class="btn btn-sm btn-outline-warning" data-zona="{{ $z->toJson() }}"><i class="bi bi-pencil"></i></button>
                                <form method="POST" action="{{ route('zonas.destroy', $z) }}" class="d-inline" data-confirmar="{{ __('¿Eliminar zona?') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger ms-1"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Aún no has creado zonas. Empieza por agregar las áreas de tu cobertura.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header" id="formHeader"><i class="bi bi-plus-circle me-2 text-primary"></i>{{ __('Nueva Zona') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('zonas.store') }}" id="zonaForm">
                    @csrf
                    <input type="hidden" name="_method" id="zMethod" value="POST">
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">{{ __('Nombre de la zona') }} *</label>
                        <input type="text" name="nombre" id="zNombre" class="form-control" placeholder="{{ __('Ej.: Centro') }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">{{ \App\Support\Direccion::sector() }}</label>
                        <input type="text" name="distrito" id="zDistrito" class="form-control" placeholder="{{ \App\Support\Direccion::ejemploSector() }}">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">{{ __('Costo') }} ({{ \App\Support\Dinero::simbolo() }}) *</label>
                            <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="costo_delivery" id="zCosto" class="form-control" required value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">{{ __('Tiempo (min)') }} *</label>
                            <input type="number" name="tiempo_estimado_min" id="zTiempo" class="form-control" required value="30">
                        </div>
                    </div>
                    <div class="mb-2 mt-2">
                        <label class="form-label fw-semibold small">{{ __('Monto mínimo de pedido') }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="monto_minimo_pedido" id="zMinimo" class="form-control" value="0">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small">{{ __('Descripción / referencia') }}</label>
                        <textarea name="descripcion" id="zDesc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="activo" value="1" id="zActivo" checked>
                        <label class="form-check-label" for="zActivo">{{ __('Activa') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="zBtnGuardar"><i class="bi bi-plus-lg me-1"></i>{{ __('Crear Zona') }}</button>
                    <button type="button" class="btn btn-outline-secondary w-100 mt-2 d-none" id="zBtnCancelar">{{ __('Cancelar edición') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script @nonce>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-zona]');
    if (btn) editarZona(JSON.parse(btn.dataset.zona));
});
document.getElementById('zBtnCancelar').addEventListener('click', cancelarZona);
function editarZona(z) {
    const f = document.getElementById('zonaForm');
    f.action = '/zonas/' + z.ulid;
    document.getElementById('zMethod').value = 'PUT';
    document.getElementById('zNombre').value   = z.nombre;
    document.getElementById('zDistrito').value = z.distrito || '';
    document.getElementById('zCosto').value    = z.costo_delivery;
    document.getElementById('zTiempo').value   = z.tiempo_estimado_min;
    document.getElementById('zMinimo').value   = z.monto_minimo_pedido;
    document.getElementById('zDesc').value     = z.descripcion || '';
    document.getElementById('zActivo').checked = z.activo == 1;
    document.getElementById('formHeader').innerHTML = '<i class="bi bi-pencil me-2 text-warning"></i>' + @json(__('Editar Zona'));
    document.getElementById('zBtnGuardar').innerHTML = '<i class="bi bi-check-lg me-1"></i>' + @json(__('Actualizar'));
    document.getElementById('zBtnGuardar').className = 'btn btn-warning w-100';
    document.getElementById('zBtnCancelar').classList.remove('d-none');
    f.scrollIntoView({behavior:'smooth'});
}
function cancelarZona() {
    const f = document.getElementById('zonaForm');
    f.reset();
    f.action = '{{ route("zonas.store") }}';
    document.getElementById('zMethod').value = 'POST';
    document.getElementById('formHeader').innerHTML = '<i class="bi bi-plus-circle me-2 text-primary"></i>' + @json(__('Nueva Zona'));
    document.getElementById('zBtnGuardar').innerHTML = '<i class="bi bi-plus-lg me-1"></i>' + @json(__('Crear Zona'));
    document.getElementById('zBtnGuardar').className = 'btn btn-primary w-100';
    document.getElementById('zBtnCancelar').classList.add('d-none');
}
</script>
@endpush
@endsection
