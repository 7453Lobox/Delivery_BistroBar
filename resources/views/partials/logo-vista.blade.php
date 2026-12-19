{{--
    Campo del logo con vista previa (sin JS en línea: public/js/app.js, data-vista-previa).
    Recibe $logo (URL actual o null). Muestra cómo queda en el login (fondo claro)
    y en el menú lateral (fondo oscuro) antes de guardar.
--}}
@php $idVista = 'vista-logo-'.\Illuminate\Support\Str::random(6); @endphp
<div id="{{ $idVista }}" class="d-flex flex-wrap gap-3 mb-2">
    <div class="text-center">
        <div class="border rounded d-flex align-items-center justify-content-center bg-white" style="width: 200px; height: 96px">
            <img data-vista-img src="{{ $logo }}" alt="{{ __('Vista previa en el login') }}" class="{{ $logo ? '' : 'd-none' }}" style="max-width: 190px; max-height: 72px; object-fit: contain">
            <span data-vista-vacio class="text-muted small {{ $logo ? 'd-none' : '' }}">{{ __('Sin logo') }}</span>
        </div>
        <div class="small text-muted mt-1">{{ __('Login') }}</div>
    </div>
    <div class="text-center">
        <div class="rounded d-flex align-items-center gap-2 px-3" style="width: 220px; height: 96px; background: #1a2035">
            <img data-vista-img src="{{ $logo }}" alt="{{ __('Vista previa en el menú') }}" class="{{ $logo ? '' : 'd-none' }}" style="height: 34px; width: auto; max-width: 110px; object-fit: contain; background: #fff; border-radius: 6px; padding: 2px">
            <i data-vista-vacio class="bi bi-truck {{ $logo ? 'd-none' : '' }}" style="font-size: 1.8rem; color: #0d6efd"></i>
            <span class="text-white fw-bold small text-truncate">{{ $nombre ?? '' }}</span>
        </div>
        <div class="small text-muted mt-1">{{ __('Menú') }}</div>
    </div>
</div>
<input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm" style="max-width: 22rem"
       aria-label="{{ __('Archivo del logo') }}" data-vista-previa="#{{ $idVista }}" data-tamano-maximo="1048576">
<div data-vista-aviso class="text-danger small mt-1 d-none" role="alert"></div>
<div class="form-text">{{ __('PNG, JPG o WEBP, hasta 1 MB. Mejor horizontal y con fondo transparente o blanco. La vista previa no se guarda hasta que pulses el botón.') }}</div>
