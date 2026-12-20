@extends('layouts.app')
@section('title', __('Editar Producto'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('productos.index') }}">{{ __('Productos') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Editar') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-pencil me-2 text-warning"></i>{{ __('Editar Producto') }}</h4>
    <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>

<form method="POST" action="{{ route('productos.update', $producto) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Información del Producto') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">{{ __('Código *') }}</label>
                            <input type="text" name="codigo" value="{{ old('codigo', $producto->codigo) }}" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">{{ __('Nombre *') }}</label>
                            <input type="text" name="nombre" value="{{ old('nombre', $producto->nombre) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Categoría *') }}</label>
                            <select name="categoria_id" class="form-select" required>
                                @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}" {{ old('categoria_id', $producto->categoria_id)==$cat->id?'selected':'' }}>{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Unidad') }}</label>
                            <select name="unidad" class="form-select">
                                @foreach(['unidad','porción','litro','kg','docena'] as $u)
                                <option value="{{ $u }}" {{ old('unidad', $producto->unidad)===$u?'selected':'' }}>{{ \App\Support\Valores::texto($u) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Stock') }}</label>
                            <input type="number" name="stock" value="{{ old('stock', $producto->stock) }}" class="form-control" min="0">
                            <input type="hidden" name="stock_original" value="{{ old('stock_original', $producto->stock) }}">
                            <div class="form-text">{{ __('Si lo cambias, queda como ajuste en el kárdex.') }}</div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="controla_stock" value="1" id="controlaStock" {{ old('controla_stock', $producto->controla_stock) ? 'checked' : '' }}>
                                <label class="form-check-label" for="controlaStock">{{ __('Controlar stock') }}</label>
                            </div>
                            <div class="form-text">{{ __('Desmárcalo para productos hechos al momento: no se validan ni se descuentan al vender.') }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Descripción') }}</label>
                            <textarea name="descripcion" rows="3" class="form-control">{{ old('descripcion', $producto->descripcion) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('Precios y Estado') }}</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Precio Base (:moneda) *', ['moneda' => \App\Support\Dinero::simbolo()]) }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="precio" value="{{ old('precio', $producto->precio) }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Precio Delivery (:moneda)', ['moneda' => \App\Support\Dinero::simbolo()]) }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="precio_delivery" value="{{ old('precio_delivery', $producto->precio_delivery) }}" class="form-control">
                    </div>
                    @php($impConf = \App\Support\Impuestos::de())
                    @if($impConf['activo'])
                    {{-- F3-07: tasa propia del producto (vacío = la de la empresa; 0 = exento) --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="impuestoTasa">{{ __('Impuesto propio (%)') }}</label>
                        <input type="number" step="0.01" min="0" max="100" name="impuesto_tasa" id="impuestoTasa" value="{{ old('impuesto_tasa', $producto->impuesto_tasa) }}" class="form-control @error('impuesto_tasa') is-invalid @enderror">
                        @error('impuesto_tasa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('Vacío = :etiqueta de la empresa. 0 = exento.', ['etiqueta' => \App\Support\Impuestos::etiqueta($impConf['nombre'], $impConf['tasa'], $impConf['incluido'])]) }}</div>
                    </div>
                    @endif
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="disponible" value="1" id="disp" {{ old('disponible', $producto->disponible) ? 'checked' : '' }}>
                        <label class="form-check-label" for="disp">{{ __('Disponible para pedidos') }}</label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo" {{ old('activo', $producto->activo) ? 'checked' : '' }}>
                        <label class="form-check-label" for="activo">{{ __('Producto activo') }}</label>
                    </div>
                </div>
            </div>
            @if($producto->imagen)
            <div class="card mt-3">
                <div class="card-header">{{ __('Imagen actual') }}</div>
                <div class="card-body text-center">
                    <img src="{{ $producto->imagen_url }}" style="max-height:120px;border-radius:8px;" alt="">
                </div>
            </div>
            @endif
            <div class="card mt-3">
                <div class="card-header">{{ __('Nueva Imagen') }}</div>
                <div class="card-body">
                    <input type="file" name="imagen" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <button type="submit" class="btn btn-warning w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Actualizar') }}</button>
                    <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
