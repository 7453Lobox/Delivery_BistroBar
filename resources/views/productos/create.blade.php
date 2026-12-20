@extends('layouts.app')
@section('title', __('Nuevo Producto'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('productos.index') }}">{{ __('Productos') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Nuevo') }}</li>
    </ol></nav>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-plus-circle me-2 text-primary"></i>{{ __('Nuevo Producto') }}</h4>
    <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>

<form method="POST" action="{{ route('productos.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ __('Información del Producto') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">{{ __('Código *') }}</label>
                            <input type="text" name="codigo" value="{{ old('codigo') }}" class="form-control @error('codigo') is-invalid @enderror" required placeholder="CF001">
                            @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">{{ __('Nombre del Producto *') }}</label>
                            <input type="text" name="nombre" value="{{ old('nombre') }}" class="form-control @error('nombre') is-invalid @enderror" required>
                            @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Categoría *') }}</label>
                            <select name="categoria_id" class="form-select @error('categoria_id') is-invalid @enderror" required>
                                <option value="">{{ __('Seleccionar...') }}</option>
                                @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}" {{ old('categoria_id')==$cat->id?'selected':'' }}>{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                            @error('categoria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Unidad') }}</label>
                            <select name="unidad" class="form-select">
                                @foreach(['unidad','porción','litro','kg','docena'] as $u)
                                <option value="{{ $u }}" {{ old('unidad')===  $u?'selected':'' }}>{{ \App\Support\Valores::texto($u) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">{{ __('Stock inicial') }}</label>
                            <input type="number" name="stock" value="{{ old('stock', 100) }}" class="form-control" min="0">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="controla_stock" value="1" id="controlaStock" {{ old('controla_stock', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="controlaStock">{{ __('Controlar stock') }}</label>
                            </div>
                            <div class="form-text">{{ __('Desmárcalo para productos hechos al momento: no se validan ni se descuentan al vender.') }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Descripción') }}</label>
                            <textarea name="descripcion" rows="3" class="form-control" placeholder="{{ __('Describe el producto...') }}">{{ old('descripcion') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">{{ __('Precios') }}</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Precio Base (:moneda) *', ['moneda' => \App\Support\Dinero::simbolo()]) }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="precio" value="{{ old('precio') }}" class="form-control @error('precio') is-invalid @enderror" required>
                        @error('precio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Precio Delivery (:moneda)', ['moneda' => \App\Support\Dinero::simbolo()]) }}</label>
                        <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="precio_delivery" value="{{ old('precio_delivery') }}" class="form-control">
                        <div class="form-text">{{ __('Si se deja vacío, se usa el precio base') }}</div>
                    </div>
                    @php($impConf = \App\Support\Impuestos::de())
                    @if($impConf['activo'])
                    {{-- F3-07: tasa propia del producto (vacío = la de la empresa; 0 = exento) --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="impuestoTasa">{{ __('Impuesto propio (%)') }}</label>
                        <input type="number" step="0.01" min="0" max="100" name="impuesto_tasa" id="impuestoTasa" value="{{ old('impuesto_tasa') }}" class="form-control @error('impuesto_tasa') is-invalid @enderror">
                        @error('impuesto_tasa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('Vacío = :etiqueta de la empresa. 0 = exento.', ['etiqueta' => \App\Support\Impuestos::etiqueta($impConf['nombre'], $impConf['tasa'], $impConf['incluido'])]) }}</div>
                    </div>
                    @endif
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="disponible" value="1" id="disponible" {{ old('disponible', true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="disponible">{{ __('Disponible para pedidos') }}</label>
                    </div>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header">{{ __('Imagen (opcional)') }}</div>
                <div class="card-body">
                    <input type="file" name="imagen" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Guardar Producto') }}</button>
                    <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
