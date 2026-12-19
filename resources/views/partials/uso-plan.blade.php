{{-- F2-10: uso frente a los límites del plan. Recibe $uso = LimitesPlan::resumen($empresa). --}}
<div class="row g-3">
    @foreach($uso as $limite)
    @continue(! $limite['aplica'] && $limite['limite'] === null)
    @php($color = $limite['porcentaje'] === null ? 'bg-success' : ($limite['porcentaje'] >= 100 ? 'bg-danger' : ($limite['porcentaje'] >= 80 ? 'bg-warning' : 'bg-primary')))
    <div class="col-md-6 col-xl-3">
        <div class="small d-flex justify-content-between">
            <span class="fw-semibold">{{ $limite['nombre'] }}</span>
            <span class="text-muted">{{ $limite['uso'] }} / {{ $limite['limite'] ?? __('sin límite') }}</span>
        </div>
        <div class="progress mt-1" role="progressbar" aria-label="{{ $limite['nombre'] }}" aria-valuenow="{{ $limite['porcentaje'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar {{ $color }}" style="width: {{ $limite['porcentaje'] ?? 100 }}%"></div>
        </div>
        @if($limite['porcentaje'] !== null && $limite['porcentaje'] >= 100)
        <div class="text-danger small mt-1">{{ __('Se llegó al límite del plan.') }}</div>
        @endif
    </div>
    @endforeach
</div>
