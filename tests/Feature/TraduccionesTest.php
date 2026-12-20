<?php

use App\Support\Traducciones;

/*
| F3-01: todos los textos de las vistas están en lang/es.json.
| Si falla: php artisan crm:traducciones
*/

it('lang/es.json es JSON válido', function () {
    expect(Traducciones::leer())->toBeArray()->not->toBeEmpty();
});

it('cada texto de la interfaz (vistas, código y catálogos) está en lang/es.json', function () {
    expect(Traducciones::faltantes())->toBe([]);
});

it('las traducciones conservan los marcadores de su clave', function () {
    $malas = [];
    foreach (Traducciones::leer() as $clave => $texto) {
        preg_match_all('/:([a-z_]+)/', (string) $clave, $enClave);
        preg_match_all('/:([a-z_]+)/', (string) $texto, $enTexto);
        if (array_diff($enClave[1], $enTexto[1]) !== []) {
            $malas[] = $clave;
        }
    }

    expect($malas)->toBe([]);
});

it('las vistas se ven igual en español: la clave sale tal cual', function () {
    app()->setLocale('es');

    expect(__('Pedido :numero creado', ['numero' => 'PED-1']))->toBe('Pedido PED-1 creado');
});
