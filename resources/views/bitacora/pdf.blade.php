@use('App\Support\Bitacora')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8">
<title>{{ __('Bitácora de auditoría') }}</title>
<style>
    @page { margin: 18mm 12mm 16mm 12mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #1a2035; }
    h1 { font-size: 14px; margin: 0 0 2px; }
    .meta { color: #6c757d; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1a2035; color: #fff; text-align: left; padding: 4px; font-size: 8px; }
    td { border-bottom: 1px solid #dee2e6; padding: 4px; vertical-align: top; }
    tr.alerta td { background: #fff3cd; }
    .muted { color: #6c757d; }
    .antes { color: #b02a37; }
    .despues { color: #146c43; }
    .badge { display: inline-block; padding: 1px 4px; border-radius: 3px; background: #e9ecef; }
    footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7px; color: #6c757d; }
    .pagina:after { content: counter(page); }
</style>
</head>
<body>
<footer>
    {{ config('app.name') }} · {{ __('Bitácora de auditoría') }} · {{ __('generada el :fecha por :usuario', ['fecha' => \App\Support\Formato::fechaHora($generadoEn), 'usuario' => $generadoPor]) }} · {{ __('página') }} <span class="pagina"></span>
</footer>

<h1>{{ __('Bitácora de auditoría') }}</h1>
<div class="meta">
    {{ __('Generada el :fecha por :usuario', ['fecha' => \App\Support\Formato::fechaHoraSegundos($generadoEn), 'usuario' => $generadoPor]) }}<br>
    {{ __('Filtros: :filtros', ['filtros' => $filtros]) }}<br>
    {{ __('Registros: :cantidad', ['cantidad' => $registros->count()]) }}@if($total > $limite) {{ __('de :total (el PDF incluye hasta :limite; para todos use Excel)', ['total' => $total, 'limite' => $limite]) }}@endif
</div>

<table>
    <thead>
        <tr>
            <th style="width:70px">{{ __('Fecha') }}</th>
            <th style="width:90px">{{ __('Usuario') }}</th>
            <th style="width:60px">{{ __('Módulo') }}</th>
            <th style="width:70px">{{ __('Evento') }}</th>
            <th style="width:120px">{{ __('Registro') }}</th>
            <th>{{ __('Cambios') }}</th>
            <th style="width:95px">{{ __('Origen') }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach($registros as $a)
        @php [$evento] = Bitacora::evento($a->event); $fecha = \App\Support\Formato::local($a->created_at); @endphp
        <tr class="{{ in_array($a->event, Bitacora::EVENTOS_ALERTA, true) ? 'alerta' : '' }}">
            <td>{{ \App\Support\Formato::fecha($fecha) }}<br><span class="muted">{{ \App\Support\Formato::horaSegundos($fecha) }}</span></td>
            <td>{{ $a->causer?->name ?? ($a->origen === 'consola' ? __('Sistema') : __('Sin sesión')) }}<br><span class="muted">{{ $a->causer?->getRoleNames()->first() }}</span></td>
            <td><span class="badge">{{ Bitacora::modulo($a->log_name) }}</span></td>
            <td>{{ $evento }}</td>
            <td>{{ Bitacora::registro($a) }}<br><span class="muted">#{{ $a->id }}</span></td>
            <td>
                {{ ucfirst($a->description) }}
                @foreach(Bitacora::cambios($a) as [$campo, $antes, $despues])
                    <br><strong>{{ $campo }}:</strong>
                    @if($antes !== '')<span class="antes">{{ $antes }}</span> → @endif<span class="despues">{{ $despues }}</span>
                @endforeach
            </td>
            <td>{{ $a->ip ?? '—' }}<br><span class="muted">{{ Bitacora::dispositivo($a->user_agent) }} · {{ strtoupper((string) $a->origen) }}</span></td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
