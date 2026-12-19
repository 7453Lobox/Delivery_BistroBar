{{-- Subir o quitar un logo. Recibe $accion (URL del POST), $logo (URL actual o null) y $nombre. --}}
<form method="POST" action="{{ $accion }}" enctype="multipart/form-data">
    @csrf
    @include('partials.logo-vista', ['logo' => $logo, 'nombre' => $nombre ?? ''])
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-upload me-1"></i>{{ __('Guardar logo') }}</button>
        @if($logo)
        <button type="submit" name="quitar_logo" value="1" class="btn btn-sm btn-outline-danger" data-confirmar="{{ __('¿Quitar el logo?') }}">{{ __('Quitar') }}</button>
        @endif
    </div>
</form>
