<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoriaResource;
use App\Http\Resources\PedidoResource;
use App\Http\Resources\ProductoResource;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Paginacion;
use Illuminate\Http\Request;

/**
 * Catálogo y pedidos para la app (F1-18): ids públicos ULID, respuestas explícitas
 * (API Resources) y listados paginados con ?por_pagina= (máximo Paginacion::MAXIMO).
 */
class CatalogoApiController extends Controller
{
    public function productos(Request $request)
    {
        $categoria = $request->query('categoria');

        $productos = Producto::with('categoria')
            ->where('activo', true)
            ->where('disponible', true)
            ->when(is_string($categoria) && $categoria !== '',
                fn ($q) => $q->whereHas('categoria', fn ($c) => $c->where('ulid', $categoria)))
            ->whereBuscar(['nombre'], $request->input('buscar'))
            ->orderBy('nombre')
            ->paginate(Paginacion::porPagina($request, 50))
            ->withQueryString();

        return ProductoResource::collection($productos);
    }

    public function categorias()
    {
        // Lista corta y acotada por naturaleza (las categorías del negocio).
        return CategoriaResource::collection(Categoria::activas()->orderBy('orden')->limit(Paginacion::MAXIMO)->get());
    }

    public function pedidos(Request $request)
    {
        $pedidos = Pedido::with('cliente')
            ->when(! $request->user()->hasAnyRole(['admin', 'super-admin']),
                fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest()
            ->paginate(Paginacion::porPagina($request))
            ->withQueryString();

        return PedidoResource::collection($pedidos);
    }

    public function pedido(Pedido $pedido, Request $request)
    {
        if (! $request->user()->hasAnyRole(['admin', 'super-admin']) && $pedido->user_id !== $request->user()->id) {
            return response()->json(['error' => __('No autorizado')], 403);
        }
        $pedido->load(['cliente', 'items', 'repartidor', 'pagos']);

        return new PedidoResource($pedido);
    }
}
