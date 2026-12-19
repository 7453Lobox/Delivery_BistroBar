{{-- Historial del pedido desde la bitácora --}}
@use('App\Support\Bitacora')
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-clock-history me-2"></i>{{ __('Historial del pedido') }}</div>
    <ul class="list-group list-group-flush small">
        @forelse($historial as $a)
            @php [$eventoTxt, $eventoColor] = Bitacora::evento($a->event); $cambios = Bitacora::cambios($a); @endphp
            <li class="list-group-item">
                <div class="d-flex justify-content-between">
                    <span><span class="badge bg-{{ $eventoColor }} me-1">{{ $eventoTxt }}</span>{{ Bitacora::registro($a) }}</span>
                    <span class="text-muted text-nowrap">{{ $a->created_at->timezone(config('app.zona_horaria_visual'))->format('d/m h:i a') }}</span>
                </div>
                <div class="text-muted">{{ $a->causer?->name ?? __('Sistema') }} {{ $a->description }}</div>
                @if($cambios && $a->event !== 'created')
                    <div class="mt-1">
                        @foreach($cambios as [$campo, $antes, $despues])
                            <div><strong>{{ $campo }}:</strong> <span class="text-danger">{{ $antes }}</span> → <span class="text-success">{{ $despues }}</span></div>
                        @endforeach
                    </div>
                @endif
            </li>
        @empty
            <li class="list-group-item text-muted">{{ __('Sin movimientos registrados todavía. El historial empieza a guardarse desde que se activó la bitácora.') }}</li>
        @endforelse
    </ul>
    @can('ver bitacora')
        <div class="card-footer small"><a href="{{ route('bitacora.index', ['buscar' => $pedido->numero]) }}">{{ __('Ver en la bitácora completa') }}</a></div>
    @endcan
</div>
