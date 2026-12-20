<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Comprobante :numero', ['numero' => $pedido->numero]) }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color:#222; }
        body { margin: 25px; }
        .row { width: 100%; }
        .col-half { display: inline-block; width: 49%; vertical-align: top; }
        .header { border-bottom: 3px solid #0d6efd; padding-bottom: 10px; margin-bottom: 15px; }
        .title { font-size: 20px; font-weight: bold; color: #0d6efd; }
        .box { border: 1px solid #ddd; padding: 8px 12px; border-radius: 4px; margin-bottom: 10px; }
        .label { color: #666; font-size: 10px; text-transform: uppercase; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background:#0d6efd; color:#fff; padding:6px; text-align:left; }
        table.items td { padding:6px; border-bottom:1px solid #eee; }
        .text-right { text-align: right; }
        .totals { width: 45%; float: right; margin-top: 10px; }
        .totals td { padding: 4px 8px; }
        .totals .total { font-size: 14px; font-weight: bold; background: #0d6efd; color: #fff; }
        .footer { margin-top: 30px; text-align:center; font-size: 9px; color:#888; border-top:1px dashed #ccc; padding-top: 10px; }
        .estado { display: inline-block; padding: 3px 10px; border-radius: 4px; font-weight: bold; font-size: 10px; color:#fff; background:#198754; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width:100%"><tr>
            <td style="width:60%">
                <div class="title">{{ $empresa['nombre'] }}</div>
                @if($empresa['ruc'])<div>{{ __('RUC:') }} {{ $empresa['ruc'] }}</div>@endif
                @if($empresa['direccion'])<div>{{ $empresa['direccion'] }}</div>@endif
                @if($empresa['telefono'])<div>{{ __('Tel:') }} {{ $empresa['telefono'] }} @if($empresa['email']) | {{ $empresa['email'] }}@endif</div>@endif
            </td>
            <td style="width:40%; text-align:right">
                <div style="font-size:14px; font-weight:bold; border:2px solid #0d6efd; padding:8px;">
                    {{ __('COMPROBANTE DE VENTA') }}<br>
                    <span style="color:#0d6efd; font-size:18px">{{ $pedido->numero }}</span>
                </div>
                <div style="margin-top:6px">{{ \App\Support\Formato::fechaHora($pedido->created_at) }}</div>
            </td>
        </tr></table>
    </div>

    <div class="row">
        <div class="col-half">
            <div class="box">
                <div class="label">{{ __('Cliente') }}</div>
                <strong>{{ $pedido->cliente->nombre }}</strong><br>
                @if($pedido->cliente->documento) {{ __('DNI/RUC:') }} {{ $pedido->cliente->documento }}<br>@endif
                @if($pedido->cliente->telefono) {{ __('Tel:') }} {{ \App\Support\Telefono::mostrar($pedido->cliente->telefono) }}<br>@endif
                @if($pedido->cliente->email) {{ $pedido->cliente->email }}@endif
            </div>
        </div>
        <div class="col-half">
            <div class="box">
                <div class="label">{{ __('Entrega') }}</div>
                {{ \App\Support\Direccion::linea($pedido->direccion_entrega, $pedido->distrito_entrega, $pedido->ciudad_entrega, $pedido->codigo_postal_entrega) }}<br>
                @if($pedido->referencia_entrega)<small>{{ __('Ref:') }} {{ $pedido->referencia_entrega }}</small><br>@endif
                @if($pedido->repartidor){{ __('Repartidor:') }} <strong>{{ $pedido->repartidor->nombre }}</strong>@endif
            </div>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width:10%">{{ __('Cant') }}</th>
                <th>{{ __('Producto') }}</th>
                <th style="width:20%" class="text-right">{{ __('P. Unit') }}</th>
                <th style="width:20%" class="text-right">{{ __('Subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pedido->items as $i)
            <tr>
                <td>{{ $i->cantidad }}</td>
                <td>{{ $i->nombre_producto }}@if($i->notas)<br><small style="color:#888">{{ $i->notas }}</small>@endif</td>
                <td class="text-right">{{ \App\Support\Dinero::formato($i->precio_unitario, $pedido->moneda) }}</td>
                <td class="text-right">{{ \App\Support\Dinero::formato($i->subtotal, $pedido->moneda) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('Subtotal:') }}</td><td class="text-right">{{ \App\Support\Dinero::formato($pedido->subtotal, $pedido->moneda) }}</td></tr>
        <tr><td>{{ __('Delivery:') }}</td><td class="text-right">{{ \App\Support\Dinero::formato($pedido->costo_delivery, $pedido->moneda) }}</td></tr>
        @if($pedido->descuento > 0)
        <tr><td>{{ __('Descuento:') }}</td><td class="text-right">- {{ \App\Support\Dinero::formato($pedido->descuento, $pedido->moneda) }}</td></tr>
        @endif
        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
        @unless($pedido->precios_con_impuesto)
        <tr><td>{{ \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false) }}:</td><td class="text-right">{{ \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda) }}</td></tr>
        @endunless
        @endif
        <tr class="total"><td>{{ __('TOTAL:') }}</td><td class="text-right">{{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</td></tr>
        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
        @if($pedido->precios_con_impuesto)
        <tr><td colspan="2" class="text-right" style="font-size:10px;color:#666">{{ __('Incluye :impuesto: :monto', ['impuesto' => \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false), 'monto' => \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda)]) }}</td></tr>
        @endif
        @endif
    </table>

    <div style="clear:both"></div>

    <div class="box" style="margin-top:20px">
        <div class="label">{{ __('Forma de pago') }}</div>
        {{ \App\Support\Valores::texto($pedido->tipo_pago) }}
        <span class="estado" style="background:{{ $pedido->estado_pago === 'pagado' ? '#198754' : '#fd7e14' }}">
            {{ mb_strtoupper(\App\Support\Valores::texto($pedido->estado_pago)) }}
        </span>
        @if($pedido->notas)<div style="margin-top:6px"><small>{{ $pedido->notas }}</small></div>@endif
    </div>

    <div class="footer">
        {{ __('Documento generado el :fecha', ['fecha' => \App\Support\Formato::fechaHora(now())]) }} - {{ $empresa['nombre'] }}
    </div>
</body>
</html>
