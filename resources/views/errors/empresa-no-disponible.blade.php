{{-- Dirección de una empresa suspendida o cancelada (IdentificarEmpresaPorHost). --}}
@extends('errors.minimal')

@section('title', 'Empresa no disponible')
@section('code', '403')
@section('message', 'El acceso de '.$empresa->nombre.' no está disponible en este momento. Contacta con soporte.')
