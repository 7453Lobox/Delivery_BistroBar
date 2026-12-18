<?php

use App\Enums\EstadoPedido;

/*
| F4-09: reglas de la máquina de estados del pedido (sin base de datos).
*/

it('nunca deja retroceder un pedido', function (EstadoPedido $desde, EstadoPedido $hacia) {
    expect($desde->puedePasarA($hacia))->toBeFalse();
})->with([
    'entregado → pendiente'  => [EstadoPedido::Entregado, EstadoPedido::Pendiente],
    'en camino → preparando' => [EstadoPedido::EnCamino, EstadoPedido::Preparando],
    'listo → confirmado'     => [EstadoPedido::Listo, EstadoPedido::Confirmado],
    'confirmado → pendiente' => [EstadoPedido::Confirmado, EstadoPedido::Pendiente],
]);

it('permite el recorrido normal', function () {
    $recorrido = [
        EstadoPedido::Pendiente, EstadoPedido::Confirmado, EstadoPedido::Preparando,
        EstadoPedido::Listo, EstadoPedido::EnCamino, EstadoPedido::Entregado,
    ];

    foreach (array_slice($recorrido, 0, -1) as $i => $estado) {
        expect($estado->puedePasarA($recorrido[$i + 1]))->toBeTrue();
    }
});

it('trata cancelado y devuelto como estados finales', function (EstadoPedido $final) {
    expect($final->esFinal())->toBeTrue()
        ->and($final->transiciones())->toBeEmpty();
})->with([EstadoPedido::Cancelado, EstadoPedido::Devuelto]);

it('no deja cancelar un pedido que ya salió', function (EstadoPedido $estado) {
    expect($estado->puedePasarA(EstadoPedido::Cancelado))->toBeFalse();
})->with([EstadoPedido::EnCamino, EstadoPedido::Entregado]);

it('pide motivo para cancelar y devolver', function () {
    expect(EstadoPedido::Cancelado->exigeMotivo())->toBeTrue()
        ->and(EstadoPedido::Devuelto->exigeMotivo())->toBeTrue()
        ->and(EstadoPedido::Confirmado->exigeMotivo())->toBeFalse();
});

it('reserva para un admin el paso de entregado a devuelto', function () {
    expect(EstadoPedido::soloAdmin(EstadoPedido::Entregado, EstadoPedido::Devuelto))->toBeTrue()
        ->and(EstadoPedido::soloAdmin(EstadoPedido::EnCamino, EstadoPedido::Devuelto))->toBeFalse();
});
