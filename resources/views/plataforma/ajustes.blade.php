@extends('layouts.app')
@section('title', 'Ajustes de la plataforma')

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">Plataforma</li>
        <li class="breadcrumb-item active">Ajustes</li>
    </ol></nav>
@endsection

@section('content')
<h4 class="page-title mb-2"><i class="bi bi-sliders2 me-2 text-primary"></i>Ajustes de la plataforma</h4>
<p class="text-muted small mb-4">
    Nombre y logo de la plataforma: se ven en el login de la dirección principal y en el panel cuando no estás dentro de una empresa.
    Cada empresa tiene los suyos (en su ficha o en su Configuración).
</p>

<div class="card" style="max-width: 40rem">
    <div class="card-body">
        <form method="POST" action="{{ route('plataforma.ajustes.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="mb-3">
                <label for="nombre" class="form-label fw-semibold">Nombre</label>
                <input type="text" name="nombre" id="nombre" class="form-control" maxlength="60" required value="{{ old('nombre', $marca['nombre']) }}">
            </div>
            <div class="mb-3">
                <div class="form-label fw-semibold">Logo</div>
                @include('partials.logo-vista', ['logo' => $marca['logo'], 'nombre' => $marca['nombre']])
                @if($marca['logo'])
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="quitar_logo" value="1" id="quitar_logo">
                    <label class="form-check-label small" for="quitar_logo">Quitar el logo</label>
                </div>
                @endif
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
        </form>
    </div>
</div>
@endsection
