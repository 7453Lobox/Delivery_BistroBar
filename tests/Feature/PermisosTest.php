<?php

/*
| F4-09: quién entra a cada pantalla. Reemplaza la ExampleTest de Laravel
| (esperaba 200 en "/" y aquí "/" lleva al login).
*/

beforeEach(fn () => sembrarRoles());

it('lleva la portada al inicio, y el inicio al login sin sesión', function () {
    $this->get('/')->assertRedirect(route('inicio'));
    $this->get('/inicio')->assertRedirect(route('login'));
});

it('manda al login a quien no ha iniciado sesión', function (string $ruta) {
    $this->get($ruta)->assertRedirect(route('login'));
})->with(['/inicio', '/dashboard', '/pedidos', '/clientes', '/pagos', '/bitacora', '/repartidor']);

it('lleva a cada rol a su pantalla de inicio', function (string $rol, string $destino) {
    $this->actingAs(usuarioConRol($rol))->get('/inicio')->assertRedirect(route($destino));
})->with([
    'admin'      => ['admin', 'dashboard'],
    'operador'   => ['operador', 'dashboard'],
    'repartidor' => ['repartidor', 'repartidor.index'],
]);

it('obliga a admin y super-admin a activar el doble factor', function (string $rol) {
    $this->actingAs(usuarioConRol($rol, con2fa: false))
        ->get(route('pedidos.index'))
        ->assertRedirect(route('profile.edit'));
})->with(['admin', 'super-admin']);

it('no obliga al operador a activar el doble factor', function () {
    $this->actingAs(usuarioConRol('operador', con2fa: false))
        ->get(route('pedidos.index'))
        ->assertOk();
});

/*
| Matriz de acceso: 200 = entra, 403 = prohibido.
*/
dataset('pantallas', [
    //                         ruta                     super  admin  operador  repartidor
    'dashboard'            => ['dashboard',              200,   200,   200,      403],
    'pedidos'              => ['pedidos.index',          200,   200,   200,      403],
    'nuevo pedido'         => ['pedidos.create',         200,   200,   200,      403],
    'clientes'             => ['clientes.index',         200,   200,   200,      403],
    'productos'            => ['productos.index',        200,   200,   200,      403],
    'inventario'           => ['inventario.index',       200,   200,   200,      403],
    'entregas'             => ['entregas.index',         200,   200,   200,      200],
    'pagos'                => ['pagos.index',            200,   200,   200,      403],
    'cupones'              => ['cupones.index',          200,   200,   200,      403],
    'reportes'             => ['reportes.index',         200,   200,   403,      403],
    'usuarios'             => ['usuarios.index',         200,   200,   403,      403],
    'bitácora'             => ['bitacora.index',         200,   200,   403,      403],
    'zonas'                => ['zonas.index',            200,   403,   403,      403],
    'configuración'        => ['configuracion.index',    200,   403,   403,      403],
    'backups'              => ['backups.index',          200,   403,   403,      403],
]);

it('respeta los permisos de cada rol', function (string $ruta, int $super, int $admin, int $operador, int $repartidor) {
    foreach (['super-admin' => $super, 'admin' => $admin, 'operador' => $operador, 'repartidor' => $repartidor] as $rol => $esperado) {
        $estado = $this->actingAs(usuarioConRol($rol))->get(route($ruta))->status();

        expect($estado)->toBe($esperado, "{$rol} en {$ruta}: se esperaba {$esperado} y llegó {$estado}");
    }
})->with('pantallas');

it('no deja a un repartidor sin ficha entrar a su panel', function () {
    $this->actingAs(usuarioConRol('repartidor'))->get(route('repartidor.index'))->assertForbidden();
});

it('bloquea a un usuario desactivado aunque tenga sesión', function () {
    $user = usuarioConRol('operador');
    $user->forceFill(['activo' => false])->save();

    $this->actingAs($user)->get(route('pedidos.index'))->assertRedirect(route('login'));
    $this->assertGuest();
});
