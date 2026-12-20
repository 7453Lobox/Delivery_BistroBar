<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Reporte de ventas') }}</title>
    <style>
        * { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; }
        body { margin: 20px; }
        h1 { font-size: 16px; color: #0d6efd; margin: 0 0 10px; }
        .meta { color:#666; margin-bottom: 15px; }
        table { width:100%; border-collapse: collapse; }
        th { background:#0d6efd; color:#fff; padding:5px; text-align:left; }
        td { padding:5px; border-bottom:1px solid #eee; }
        tfoot td { font-weight:bold; background:#f8f9fa; border-top:2px solid #0d6efd; }
        .text-right { text-align:right; }
    </style>
</head>
<body>
    <h1>{{ $empresa['nombre'] }} - {{ __('Reporte de Ventas') }}</h1>
    <div class="meta">{{ __('Período: :desde al :hasta', ['desde' => \Carbon\Carbon::parse($desde)->format('d/m/Y'), 'hasta' => \Carbon\Carbon::parse($hasta)->format('d/m/Y')]) }} | {{ __('Generado: :fecha', ['fecha' => \App\Support\Formato::fechaHora(now())]) }}</div>

    <table>
        <thead>
            <tr>
                <th>{{ __('N° Pedido') }}</th>
                <th>{{ __('Fecha') }}</th>
                <th>{{ __('Cliente') }}</th>
                <th>{{ __('Pago') }}</th>
                <th class="text-right">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pedidos as $p)
            <tr>
                <td>{{ $p->numero }}</td>
                <td>{{ \App\Support\Formato::fechaHora($p->created_at) }}</td>
                <td>{{ $p->cliente->nombre ?? '—' }}</td>
                <td>{{ \App\Support\Valores::texto($p->tipo_pago) }}</td>
                <td class="text-right">{{ \App\Support\Dinero::formato($p->total, $p->moneda) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4">{{ __('TOTAL (:cantidad pedidos)', ['cantidad' => $totales['pedidos']]) }}</td>
                <td class="text-right">{{ \App\Support\Dinero::formato($totales['monto']) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
