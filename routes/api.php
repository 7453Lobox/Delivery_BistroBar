<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CatalogoApiController;
use App\Http\Controllers\Api\RepartidorApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API - CRM Delivery
|--------------------------------------------------------------------------
| Cabecera: Authorization: Bearer <token>
|
| Seguridad (F1-10..F1-13):
| - Límite general "api" (60/min por usuario) para todas las rutas; login
|   con el limitador "login"; GPS con "gps".
| - Cada ruta pide una ability del token (abilities:...) Y el permiso del
|   usuario (can:...). Las abilities de cada token: App\Support\AbilitiesApi.
| - Los tokens de la app vencen (API_TOKEN_DIAS); las llaves de integración
|   se crean en /integraciones con su propio vencimiento.
|
| Módulos (F2-09): las rutas del repartidor piden el módulo "repartidores"; una
| llave de integración solo funciona si la empresa tiene "integraciones".
|
| Formato (F1-18):
| - Todo "id" es un ULID (26 caracteres), también en las URLs:
|   /api/pedidos/{id}, /api/repartidor/entregas/{id}/estado. El id numérico
|   interno nunca se publica.
| - Los listados vienen paginados ({data, links, meta}); ?page=N y
|   ?por_pagina=N con un máximo de 100 (App\Support\Paginacion).
*/

Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'activo', 'exigir2fa', 'llave.integracion'])->group(function () {
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Catálogo
    Route::middleware(['abilities:catalogo:leer', 'can:ver productos'])->group(function () {
        Route::get('/categorias', [CatalogoApiController::class, 'categorias']);
        Route::get('/productos', [CatalogoApiController::class, 'productos']);
    });

    // Pedidos
    Route::middleware(['abilities:pedidos:leer', 'can:ver pedidos'])->group(function () {
        Route::get('/pedidos', [CatalogoApiController::class, 'pedidos']);
        Route::get('/pedidos/{pedido}', [CatalogoApiController::class, 'pedido']);
    });

    // Repartidor
    Route::middleware('modulo:repartidores')->group(function () {
        Route::get('/repartidor/entregas', [RepartidorApiController::class, 'entregas'])
            ->middleware(['abilities:entregas:leer', 'can:ver entregas']);
        Route::post('/repartidor/entregas/{entrega}/estado', [RepartidorApiController::class, 'actualizarEntrega'])
            ->middleware(['abilities:entregas:actualizar', 'can:actualizar entregas']);
        Route::post('/repartidor/ubicacion', [RepartidorApiController::class, 'ubicacion'])
            ->middleware(['abilities:ubicacion:enviar', 'can:actualizar entregas', 'throttle:gps']);
    });
});
