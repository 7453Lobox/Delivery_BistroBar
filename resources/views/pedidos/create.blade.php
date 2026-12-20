@extends('layouts.app')
@section('title', __('Nuevo Pedido'))

@section('breadcrumb')
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">{{ __('Pedidos') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Nuevo Pedido') }}</li>
    </ol></nav>
@endsection

@push('styles')
<style @nonce>
.producto-item { cursor: pointer; transition: all 0.2s; }
.producto-item:hover { background: #f0f5ff; border-color: #0d6efd !important; }
.item-row { animation: fadeIn 0.3s; }
@keyframes fadeIn { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title"><i class="bi bi-plus-circle me-2 text-primary"></i>{{ __('Nuevo Pedido') }}</h4>
    <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('Volver') }}</a>
</div>

<form method="POST" action="{{ route('pedidos.store') }}" id="pedidoForm">
    @csrf
    <div class="row g-3">
        <!-- Columna izquierda -->
        <div class="col-lg-8">
            <!-- Cliente -->
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-person me-2 text-primary"></i>{{ __('Datos del Cliente') }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">{{ __('Cliente *') }}</label>
                            <select name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror" id="selectCliente" required>
                                <option value="">{{ __('Seleccionar cliente...') }}</option>
                                @foreach($clientes as $c)
                                <option value="{{ $c->id }}"
                                    data-dir="{{ $c->direccion }}"
                                    data-dist="{{ $c->distrito }}"
                                    data-ciudad="{{ $c->ciudad }}"
                                    data-cp="{{ $c->codigo_postal }}"
                                    data-tel="{{ \App\Support\Telefono::mostrar($c->telefono) }}"
                                    {{ request('cliente')===$c->ulid || old('cliente_id')==$c->id?'selected':'' }}>
                                    {{ $c->nombre_completo }} — {{ \App\Support\Telefono::mostrar($c->telefono) }}
                                </option>
                                @endforeach
                            </select>
                            @error('cliente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        {{-- F4-03: el repartidor se asigna desde la ficha, después de confirmar el pedido --}}
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Dirección de Entrega *') }}</label>
                            <input type="text" name="direccion_entrega" id="dirEntrega" value="{{ old('direccion_entrega') }}"
                                class="form-control @error('direccion_entrega') is-invalid @enderror" placeholder="{{ \App\Support\Direccion::ejemplo() }}" required>
                            @error('direccion_entrega')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Referencia') }}</label>
                            <input type="text" name="referencia_entrega" value="{{ old('referencia_entrega') }}" class="form-control" placeholder="{{ __('Frente al parque...') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ \App\Support\Direccion::sector() }}</label>
                            <input type="text" name="distrito_entrega" id="distEntrega" value="{{ old('distrito_entrega') }}" class="form-control" placeholder="{{ \App\Support\Direccion::ejemploSector() }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Ciudad') }}</label>
                            <input type="text" name="ciudad_entrega" id="ciudadEntrega" value="{{ old('ciudad_entrega') }}" maxlength="80" class="form-control @error('ciudad_entrega') is-invalid @enderror" placeholder="{{ \App\Support\Direccion::ejemploCiudad() }}">
                            @error('ciudad_entrega')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @if(\App\Support\Direccion::usaCodigoPostal())
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">{{ __('Código postal') }}</label>
                            <input type="text" name="codigo_postal_entrega" id="cpEntrega" value="{{ old('codigo_postal_entrega') }}" maxlength="10" class="form-control @error('codigo_postal_entrega') is-invalid @enderror">
                            @error('codigo_postal_entrega')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        @endif
                        {{-- F4-05: la zona fija el costo de envío y el pedido mínimo (el servidor los vuelve a tomar de la zona) --}}
                        @if($zonas->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label fw-semibold">{{ __('Zona de entrega *') }}</label>
                            <select name="zona_id" id="selectZona" class="form-select @error('zona_id') is-invalid @enderror" required>
                                <option value="" data-costo="0" data-minimo="0">{{ __('Seleccionar zona...') }}</option>
                                @foreach($zonas as $z)
                                <option value="{{ $z->id }}"
                                    data-costo="{{ (float) $z->costo_delivery }}"
                                    data-minimo="{{ (float) $z->monto_minimo_pedido }}"
                                    data-distrito="{{ mb_strtolower(trim((string) $z->distrito)) }}"
                                    data-tiempo="{{ $z->tiempo_estimado_min }}"
                                    {{ old('zona_id')==$z->id?'selected':'' }}>
                                    {{ $z->nombre }}{{ $z->distrito ? ' — '.$z->distrito : '' }} · {{ __('envío :monto', ['monto' => \App\Support\Dinero::formato($z->costo_delivery)]) }}{{ $z->monto_minimo_pedido > 0 ? ' · '.__('mínimo :monto', ['monto' => \App\Support\Dinero::formato($z->monto_minimo_pedido)]) : '' }}
                                </option>
                                @endforeach
                            </select>
                            @error('zona_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text" id="zonaInfo"></div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Productos -->
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-grid me-2 text-primary"></i>{{ __('Agregar Productos') }}</div>
                <div class="card-body">
                    <!-- Búsqueda de productos -->
                    <input type="text" id="buscarProducto" class="form-control mb-3" placeholder="🔍 {{ __('Buscar producto por nombre o código...') }}">
                    <div class="row g-2 mb-3" id="listaProductos">
                        @foreach($productos as $p)
                        <div class="col-md-6 producto-card" data-nombre="{{ strtolower($p->nombre) }}" data-codigo="{{ strtolower($p->codigo) }}">
                            <div class="producto-item border rounded-3 p-2" data-id="{{ $p->id }}" data-titulo="{{ $p->nombre }}" data-precio="{{ $p->precio_final }}" data-tasa="{{ $p->impuesto_tasa }}">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-semibold small">{{ $p->nombre }}</span>
                                    <span class="text-primary fw-bold">{{ \App\Support\Dinero::formato($p->precio_final) }}</span>
                                </div>
                                <div class="text-muted" style="font-size:0.75rem;">
                                    <code>{{ $p->codigo }}</code> · {{ $p->categoria?->nombre }}
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Items del pedido -->
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <span><i class="bi bi-list-check me-2 text-primary"></i>{{ __('Items del Pedido') }}</span>
                    <span class="badge bg-primary" id="contadorItems">{{ __(':cantidad items', ['cantidad' => 0]) }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr>
                                <th class="ps-3">{{ __('Producto') }}</th>
                                <th>{{ __('Precio Unit.') }}</th>
                                <th width="100">{{ __('Cantidad') }}</th>
                                <th>{{ __('Subtotal') }}</th>
                                <th></th>
                            </tr></thead>
                            <tbody id="itemsContainer">
                                <tr id="emptyRow"><td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-cart-x d-block fs-3 mb-2"></i>{{ __('Agrega productos al pedido') }}
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna derecha -->
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-receipt me-2 text-primary"></i>{{ __('Resumen del Pedido') }}</div>
                @php($impConf = \App\Support\Impuestos::de())
                {{-- F3-07: configuración del impuesto para la vista previa (el servidor recalcula) --}}
                <div class="card-body" id="resumenPedido"
                     data-impuesto-activo="{{ $impConf['activo'] ? '1' : '0' }}"
                     data-impuesto-tasa="{{ $impConf['tasa'] }}"
                     data-impuesto-incluido="{{ $impConf['incluido'] ? '1' : '0' }}">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">{{ __('Subtotal:') }}</span>
                        <strong id="resumenSubtotal">{{ \App\Support\Dinero::formato(0) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">{{ __('Delivery:') }}</span>
                        <div class="d-flex align-items-center gap-2">
                            <span>{{ \App\Support\Dinero::simbolo() }}</span>
                            <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="costo_delivery" id="costoDelivery" value="{{ old('costo_delivery', $zonas->isNotEmpty() ? 0 : 5) }}"
                                class="form-control form-control-sm text-end" style="width:80px" min="0"
                                @if($zonas->isNotEmpty()) readonly title="{{ __('Lo fija la zona de entrega') }}" @endif>
                        </div>
                    </div>
                    {{-- F4-04: el cupón se valida y se cuenta en el servidor al guardar; aquí solo se ve una vista previa --}}
                    {{-- F2-09: solo con el módulo de cupones --}}
                    @feature('cupones')
                    <div class="mb-2">
                        <label class="text-muted small mb-1" for="codigoCupon">{{ __('Cupón:') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="codigo_cupon" id="codigoCupon" value="{{ old('codigo_cupon') }}" maxlength="30"
                                class="form-control text-uppercase @error('codigo_cupon') is-invalid @enderror" placeholder="{{ __('Código') }}" autocomplete="off">
                            <button type="button" class="btn btn-outline-primary" id="btnCupon">{{ __('Aplicar') }}</button>
                            @error('codigo_cupon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="small mt-1" id="cuponMensaje"></div>
                    </div>
                    <div class="d-flex justify-content-between mb-2 text-success" id="filaCupon" style="display:none !important">
                        <span>{{ __('Desc. cupón:') }}</span>
                        <strong id="resumenCupon">- {{ \App\Support\Dinero::formato(0) }}</strong>
                    </div>
                    @endfeature
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">{{ __('Descuento manual:') }}</span>
                        <div class="d-flex align-items-center gap-2">
                            <span>{{ \App\Support\Dinero::simbolo() }}</span>
                            <input type="number" step="{{ \App\Support\Dinero::paso() }}" name="descuento" id="descuento" value="{{ old('descuento', 0) }}"
                                class="form-control form-control-sm text-end" style="width:80px" min="0">
                        </div>
                    </div>
                    @if($impConf['activo'])
                    <div class="d-flex justify-content-between mb-2" id="filaImpuesto">
                        <span class="text-muted">{{ \App\Support\Impuestos::etiqueta($impConf['nombre'], $impConf['tasa'], $impConf['incluido']) }}:</span>
                        <strong id="resumenImpuesto">{{ \App\Support\Dinero::formato(0) }}</strong>
                    </div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-bold fs-5">{{ __('TOTAL:') }}</span>
                        <strong class="fs-5 text-primary" id="resumenTotal">{{ \App\Support\Dinero::formato(0) }}</strong>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-credit-card me-2 text-primary"></i>{{ __('Pago y Entrega') }}</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Método de Pago *') }}</label>
                        <select name="tipo_pago" class="form-select" required>
                            {{-- F3-08: los métodos del país que la empresa acepta --}}
                            @foreach(\App\Support\MetodosPago::activos() as $val)
                            <option value="{{ $val }}" {{ old('tipo_pago')===$val?'selected':'' }}>{{ \App\Support\MetodosPago::nombre($val) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('Fecha Programada (opcional)') }}</label>
                        <input type="datetime-local" name="fecha_programada" value="{{ old('fecha_programada') }}" class="form-control">
                    </div>
                    <div>
                        <label class="form-label fw-semibold">{{ __('Notas del Pedido') }}</label>
                        <textarea name="notas" rows="3" class="form-control" placeholder="{{ __('Instrucciones especiales...') }}">{{ old('notas') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="bi bi-check-circle me-2"></i>{{ __('Crear Pedido') }}
                    </button>
                    <a href="{{ route('pedidos.index') }}" class="btn btn-outline-secondary w-100 mt-2">{{ __('Cancelar') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script @nonce>
let items = {};
let itemIndex = 0;

// Auto-completar dirección al seleccionar cliente
document.getElementById('selectCliente').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if(opt.value) {
        document.getElementById('dirEntrega').value  = opt.dataset.dir || '';
        document.getElementById('distEntrega').value = opt.dataset.dist || '';
        const ciudadEntrega = document.getElementById('ciudadEntrega');
        if (ciudadEntrega !== null) ciudadEntrega.value = opt.dataset.ciudad || '';
        const cpEntrega = document.getElementById('cpEntrega');
        if (cpEntrega !== null) cpEntrega.value = opt.dataset.cp || '';
    }
});

// Buscar producto
document.getElementById('buscarProducto').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.producto-card').forEach(card => {
        const match = card.dataset.nombre.includes(q) || card.dataset.codigo.includes(q);
        card.style.display = match || !q ? '' : 'none';
    });
});

// F1-17: eventos enlazados aquí (la CSP estricta bloquea onclick/onchange en el HTML).
document.getElementById('listaProductos').addEventListener('click', function (e) {
    const item = e.target.closest('.producto-item');
    if (item) agregarProducto(parseInt(item.dataset.id, 10), item.dataset.titulo, parseFloat(item.dataset.precio), item.dataset.tasa === '' ? null : parseFloat(item.dataset.tasa));
});
document.getElementById('itemsContainer').addEventListener('change', function (e) {
    if (e.target.classList.contains('js-cantidad')) cambiarCantidad(e.target.dataset.id, e.target.value);
});
document.getElementById('itemsContainer').addEventListener('click', function (e) {
    const btn = e.target.closest('.js-quitar');
    if (btn) quitarItem(btn.dataset.id);
});
document.getElementById('btnCupon')?.addEventListener('click', () => aplicarCupon());

function agregarProducto(id, nombre, precio, tasa = null) {
    if(items[id]) {
        items[id].cantidad++;
        document.getElementById('qty_' + id).value = items[id].cantidad;
    } else {
        items[id] = { nombre, precio, cantidad: 1, tasa };
        itemIndex++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.id = 'row_' + id;
        tr.innerHTML = `
            <td class="ps-3">
                <div class="fw-semibold small js-nombre"></div>
                <input type="hidden" name="items[${id}][producto_id]" value="${id}">
                <input type="hidden" name="items[${id}][precio]" value="${precio}">
                <input type="hidden" name="items[${id}][notas]" value="">
            </td>
            <td>${CrmDinero.formato(precio)}</td>
            <td>
                <input type="number" name="items[${id}][cantidad]" id="qty_${id}" value="1" min="1"
                    class="form-control form-control-sm js-cantidad" data-id="${id}" style="width:65px">
            </td>
            <td id="sub_${id}">${CrmDinero.formato(precio)}</td>
            <td>
                <button type="button" class="btn btn-sm btn-outline-danger js-quitar" data-id="${id}">
                    <i class="bi bi-x"></i>
                </button>
            </td>
        `;
        // El nombre va como texto, nunca como HTML (evita XSS con nombres de producto).
        tr.querySelector('.js-nombre').textContent = nombre;
        document.getElementById('emptyRow').style.display = 'none';
        document.getElementById('itemsContainer').appendChild(tr);
    }
    actualizarTotales();
}

function cambiarCantidad(id, qty) {
    items[id].cantidad = parseInt(qty) || 1;
    const sub = items[id].precio * items[id].cantidad;
    document.getElementById('sub_' + id).textContent = CrmDinero.formato(sub);
    actualizarTotales();
}

function quitarItem(id) {
    delete items[id];
    document.getElementById('row_' + id).remove();
    if(Object.keys(items).length === 0) {
        document.getElementById('emptyRow').style.display = '';
    }
    actualizarTotales();
}

function calcularSubtotal() {
    let subtotal = 0;
    for(const id in items) subtotal += items[id].precio * items[id].cantidad;
    return subtotal;
}

// F4-04: vista previa del cupón. El servidor lo vuelve a validar y lo cuenta al guardar.
let cuponDescuento = 0;
let cuponTimer = null;

function mostrarCupon(descuento, mensaje, ok) {
    cuponDescuento = descuento;
    const msg = document.getElementById('cuponMensaje');
    msg.textContent = mensaje || '';
    msg.className = 'small mt-1 ' + (ok ? 'text-success' : 'text-danger');
    const fila = document.getElementById('filaCupon');
    fila.style.setProperty('display', descuento > 0 ? 'flex' : 'none', 'important');
    document.getElementById('resumenCupon').textContent = '- ' + CrmDinero.formato(descuento);
}

async function aplicarCupon() {
    const codigo = document.getElementById('codigoCupon').value.trim();
    if (!codigo) { mostrarCupon(0, '', true); actualizarTotales(false); return; }
    try {
        const resp = await fetch(@json(route('cupones.validar')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                codigo: codigo,
                subtotal: calcularSubtotal().toFixed(2),
                cliente_id: document.getElementById('selectCliente').value || null,
            }),
        });
        const data = await resp.json();
        if (data.ok) {
            mostrarCupon(parseFloat(data.descuento) || 0, data.mensaje, true);
        } else {
            mostrarCupon(0, data.mensaje || data.message || @json(__('No se pudo validar el cupón.')), false);
        }
    } catch (e) {
        mostrarCupon(0, @json(__('No se pudo validar el cupón ahora; se revisará al guardar.')), false);
    }
    actualizarTotales(false);
}

function recalcularCupon() {
    if (!document.getElementById('codigoCupon')?.value.trim()) return;
    clearTimeout(cuponTimer);
    cuponTimer = setTimeout(aplicarCupon, 400);
}

// F3-07: vista previa del impuesto (mismas reglas que App\Support\Impuestos::calcular).
// El descuento se reparte entre los productos según su valor; el envío no lleva impuesto.
const impuestoConf = (function () {
    const d = document.getElementById('resumenPedido').dataset;
    return { activo: d.impuestoActivo === '1', tasa: parseFloat(d.impuestoTasa) || 0, incluido: d.impuestoIncluido === '1' };
})();

function calcularImpuesto(subtotal, descuentoTotal) {
    if (!impuestoConf.activo || subtotal <= 0) return 0;
    const proporcion = Math.max(0, 1 - descuentoTotal / subtotal);
    let impuesto = 0;
    for (const id in items) {
        const tasa = items[id].tasa === null || isNaN(items[id].tasa) ? impuestoConf.tasa : items[id].tasa;
        const neto = items[id].precio * items[id].cantidad * proporcion;
        impuesto += impuestoConf.incluido ? neto * tasa / (100 + tasa) : neto * tasa / 100;
    }
    const factor = Math.pow(10, CrmDinero.config().decimales ?? 2);
    return Math.round(impuesto * factor) / factor;
}

function actualizarTotales(revisarCupon = true) {
    const subtotal = calcularSubtotal();
    if (revisarCupon) recalcularCupon();
    const delivery  = parseFloat(document.getElementById('costoDelivery').value) || 0;
    const descuento = parseFloat(document.getElementById('descuento').value) || 0;
    const impuesto = calcularImpuesto(subtotal, descuento + cuponDescuento);
    const total = subtotal + delivery - descuento - cuponDescuento + (impuestoConf.incluido ? 0 : impuesto);
    const count = Object.keys(items).length;
    revisarMinimoZona(subtotal);

    document.getElementById('resumenSubtotal').textContent = CrmDinero.formato(subtotal);
    const celdaImpuesto = document.getElementById('resumenImpuesto');
    if (celdaImpuesto) celdaImpuesto.textContent = CrmDinero.formato(impuesto);
    document.getElementById('resumenTotal').textContent    = CrmDinero.formato(total);
    document.getElementById('contadorItems').textContent   = (count !== 1 ? @json(__(':cantidad items')) : @json(__(':cantidad item'))).replace(':cantidad', count);
}

document.getElementById('costoDelivery').addEventListener('input', () => actualizarTotales(false));
document.getElementById('descuento').addEventListener('input', () => actualizarTotales(false));
document.getElementById('selectCliente').addEventListener('change', recalcularCupon);
document.getElementById('codigoCupon')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); aplicarCupon(); }
});
document.getElementById('codigoCupon')?.addEventListener('input', () => {
    if (!document.getElementById('codigoCupon').value.trim()) { mostrarCupon(0, '', true); actualizarTotales(false); }
});
if (document.getElementById('codigoCupon')?.value.trim()) recalcularCupon();

// F4-05: zona de entrega → costo de envío y pedido mínimo
const selectZona = document.getElementById('selectZona');

function zonaElegida() {
    return selectZona ? selectZona.options[selectZona.selectedIndex] : null;
}

function aplicarZona() {
    const opt = zonaElegida();
    if (!opt) return;
    document.getElementById('costoDelivery').value = (parseFloat(opt.dataset.costo) || 0).toFixed(CrmDinero.config().decimales);
    actualizarTotales(false);
}

function revisarMinimoZona(subtotal) {
    const opt = zonaElegida();
    const info = document.getElementById('zonaInfo');
    if (!opt || !info) return;
    if (!opt.value) { info.textContent = ''; info.className = 'form-text'; return; }
    const minimo = parseFloat(opt.dataset.minimo) || 0;
    let texto = @json(__('Entrega estimada: :minutos min.')).replace(':minutos', opt.dataset.tiempo);
    if (minimo > 0 && subtotal < minimo) {
        texto += ' ' + @json(__('Faltan :faltan para el pedido mínimo (:minimo).'))
            .replace(':faltan', CrmDinero.formato(minimo - subtotal))
            .replace(':minimo', CrmDinero.formato(minimo));
        info.className = 'form-text text-danger';
    } else {
        info.className = 'form-text';
    }
    info.textContent = texto;
}

if (selectZona) {
    selectZona.addEventListener('change', aplicarZona);
    // Al elegir cliente, propone la zona de su distrito (si hay una sola que coincide).
    document.getElementById('selectCliente').addEventListener('change', function () {
        const dist = (this.options[this.selectedIndex]?.dataset.dist || '').trim().toLowerCase();
        if (!dist) return;
        const coinciden = [...selectZona.options].filter(o => o.value && o.dataset.distrito === dist);
        if (coinciden.length === 1) { selectZona.value = coinciden[0].value; aplicarZona(); }
    });
    aplicarZona();
}
</script>
@endpush
