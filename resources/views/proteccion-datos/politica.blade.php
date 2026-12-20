@extends('layouts.guest')
@section('title', __('Política de tratamiento de datos personales'))
@section('icon', 'bi-shield-lock')
@section('subtitle', $empresa?->nombre ?? config('app.name'))

{{-- F3-10: política pública de la empresa de la dirección visitada (Ley 1581 en Colombia) --}}
@section('content')
@if($esBorrador)
<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Borrador: este texto debe revisarlo un abogado.') }}</div>
@endif
<div class="small text-body border rounded p-3 bg-light" style="white-space: pre-line; max-height: 60vh; overflow-y: auto">{{ $texto }}</div>
@if($empresa?->politica_datos_at && ! $esBorrador)
<div class="text-muted small mt-2">{{ __('Actualizada el :fecha', ['fecha' => \App\Support\Formato::fecha($empresa->politica_datos_at)]) }}</div>
@endif
@endsection
