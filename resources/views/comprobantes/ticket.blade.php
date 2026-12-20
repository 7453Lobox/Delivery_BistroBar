<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Ticket :numero', ['numero' => $pedido->numero]) }}</title>
    <style>
        * { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; }
        body { margin: 0; padding: 5px; }
        .center { text-align: center; }
        .right  { text-align: right; }
        .bold   { font-weight: bold; }
        .lg     { font-size: 13px; }
        hr      { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        table   { width: 100%; border-collapse: collapse; }
        th, td  { padding: 2px 0; }
    </style>
</head>
<body>
    <div class="center bold lg">{{ $empresa['nombre'] }}</div>
    @if($empresa['ruc'])<div class="center">{{ __('RUC:') }} {{ $empresa['ruc'] }}</div>@endif
    @if($empresa['direccion'])<div class="center">{{ $empresa['direccion'] }}</div>@endif
    @if($empresa['telefono'])<div class="center">{{ __('Tel:') }} {{ $empresa['telefono'] }}</div>@endif

    <hr>
    <div class="center bold">{{ __('PEDIDO :numero', ['numero' => $pedido->numero]) }}</div>
    <hr>
    <div>{{ __('Fecha:') }} {{ \App\Support\Formato::fechaHora($pedido->created_at) }}</div>
    <div>{{ __('Cliente:') }} {{ $pedido->cliente->nombre }}</div>
    @if($pedido->cliente->telefono)<div>{{ __('Tel:') }} {{ \App\Support\Telefono::mostrar($pedido->cliente->telefono) }}</div>@endif
    <div>{{ __('Direccion:') }} {{ \App\Support\Direccion::linea($pedido->direccion_entrega, $pedido->distrito_entrega, $pedido->ciudad_entrega, $pedido->codigo_postal_entrega) }}</div>
    @if($pedido->repartidor)<div>{{ __('Repartidor:') }} {{ $pedido->repartidor->nombre }}</div>@endif

    <hr>
    <table>
        <tr class="bold">
            <td style="width:10%">{{ __('Cnt') }}</td>
            <td style="width:55%">{{ __('Producto') }}</td>
            <td class="right" style="width:35%">{{ __('Total') }}</td>
        </tr>
        @foreach($pedido->items as $i)
        <tr>
            <td>{{ $i->cantidad }}</td>
            <td>{{ $i->nombre_producto }}</td>
            <td class="right">{{ \App\Support\Dinero::numero($i->subtotal, $pedido->moneda) }}</td>
        </tr>
        @if($i->notas)<tr><td colspan="3" style="font-size:9px; color:#555">  > {{ $i->notas }}</td></tr>@endif
        @endforeach
    </table>

    <hr>
    <table>
        <tr><td>{{ __('Subtotal') }}</td><td class="right">{{ \App\Support\Dinero::formato($pedido->subtotal, $pedido->moneda) }}</td></tr>
        <tr><td>{{ __('Delivery') }}</td><td class="right">{{ \App\Support\Dinero::formato($pedido->costo_delivery, $pedido->moneda) }}</td></tr>
        @if($pedido->descuento > 0)
        <tr><td>{{ __('Descuento') }}</td><td class="right">- {{ \App\Support\Dinero::formato($pedido->descuento, $pedido->moneda) }}</td></tr>
        @endif
        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
        @unless($pedido->precios_con_impuesto)
        <tr><td>{{ \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false) }}</td><td class="right">{{ \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda) }}</td></tr>
        @endunless
        @endif
        <tr class="bold lg"><td>{{ __('TOTAL') }}</td><td class="right">{{ \App\Support\Dinero::formato($pedido->total, $pedido->moneda) }}</td></tr>
        @if($pedido->impuesto > 0 || $pedido->impuesto_nombre)
        @if($pedido->precios_con_impuesto)
        <tr><td colspan="2" class="right">{{ __('Incluye :impuesto: :monto', ['impuesto' => \App\Support\Impuestos::etiqueta($pedido->impuesto_nombre, $pedido->impuesto_tasa, false), 'monto' => \App\Support\Dinero::formato($pedido->impuesto, $pedido->moneda)]) }}</td></tr>
        @endif
        @endif
    </table>

    <hr>
    <div>{{ __('Pago:') }} {{ \App\Support\Valores::texto($pedido->tipo_pago) }} - {{ \App\Support\Valores::texto($pedido->estado_pago) }}</div>
    @if($pedido->notas)<div style="margin-top:4px">{{ __('Notas:') }} {{ $pedido->notas }}</div>@endif

    <hr>
    <div class="center">{{ __('¡Gracias por su compra!') }}</div>
    <div class="center" style="font-size:9px">{{ \App\Support\Formato::fechaHoraSegundos(now()) }}</div>
</body>
</html>
