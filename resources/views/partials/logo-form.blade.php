{{-- Subir o quitar un logo. Recibe $accion (URL del POST) y $logo (URL actual o null). --}}
<div class="d-flex flex-wrap align-items-center gap-3">
    <div class="border rounded d-flex align-items-center justify-content-center bg-light" style="width: 140px; height: 80px">
        @if($logo)
            <img src="{{ $logo }}" alt="Logo actual" style="max-width: 130px; max-height: 70px; object-fit: contain">
        @else
            <span class="text-muted small">Sin logo</span>
        @endif
    </div>
    <form method="POST" action="{{ $accion }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2">
        @csrf
        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm" style="max-width: 18rem" aria-label="Archivo del logo">
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-upload me-1"></i>Subir logo</button>
        @if($logo)
        <button type="submit" name="quitar_logo" value="1" class="btn btn-sm btn-outline-danger" data-confirmar="¿Quitar el logo?">Quitar</button>
        @endif
    </form>
</div>
<div class="form-text">PNG, JPG o WEBP, hasta 1 MB. Mejor horizontal y con fondo transparente o blanco. Se ve en el login y en el menú.</div>
