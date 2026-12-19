{{-- Dirección de una empresa suspendida o cancelada (IdentificarEmpresaPorHost). --}}
@extends('errors.minimal')

@section('title', __('Empresa no disponible'))
@section('code', '403')
@section('message', __('El acceso de :empresa no está disponible en este momento. Contacta con soporte.', ['empresa' => $empresa->nombre]))
