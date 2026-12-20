<?php

use Laravel\Sanctum\Sanctum;

/*
| Un filtro manipulado en la URL (?buscar[]=x) no debe dar error 500.
*/

it('los listados aceptan filtros manipulados como lista sin dar 500', function (string $ruta) {
    sembrarRoles();
    $admin = usuarioConRol('admin');

    $this->actingAs($admin)
        ->get(route($ruta).'?buscar[]=x&estado[]=y&tipo[a]=b&fecha[]=1&desde[]=1&hasta[]=1&usuario[]=1&modulo[]=1&evento[]=1&repartidor_id[]=1&categoria_id[]=1&disponible[]=1&filtro[]=1&metodo[]=1&fecha_desde[]=1&fecha_hasta[]=1&lote[]=1&page[]=2')
        ->assertOk();
})->with(['clientes.index', 'pedidos.index', 'productos.index', 'repartidores.index', 'entregas.index', 'pagos.index', 'inventario.index', 'bitacora.index', 'cupones.index', 'zonas.index', 'categorias.index', 'usuarios.index']);

it('la API también ignora filtros en lista', function () {
    sembrarRoles();
    Sanctum::actingAs(usuarioConRol('admin'), ['*']);

    $this->getJson('/api/pedidos?estado[]=x&page[]=2&por_pagina[]=5')->assertOk();
});
