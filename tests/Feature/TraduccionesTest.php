<?php

use App\Models\Empresa;
use App\Support\EmpresaActual;
use App\Support\Idioma;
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

/*
| F3-02: variantes por país.
*/

it('las variantes por país están al día con lang/es.json', function () {
    $base = Traducciones::leer();
    foreach (array_keys(Traducciones::VARIANTES) as $locale) {
        expect(Traducciones::leer($locale.'.json'))->toBe(Traducciones::variante($locale, $base), "lang/{$locale}.json desactualizado: php artisan crm:traducciones");
    }
});

it('las variantes solo traen claves de es.json y conservan los marcadores', function () {
    $base = Traducciones::leer();
    foreach (array_keys(Traducciones::VARIANTES) as $locale) {
        foreach (Traducciones::leer($locale.'.json') as $clave => $texto) {
            expect($base)->toHaveKey($clave);
            preg_match_all('/:([a-z_]+)/', (string) $clave, $enClave);
            preg_match_all('/:([a-z_]+)/', (string) $texto, $enTexto);
            expect(array_diff($enClave[1], $enTexto[1]))->toBe([], "{$locale}: {$clave}");
        }
    }
});

it('cambia palabras completas, con mayúscula inicial y sin tocar marcadores', function () {
    $palabras = ['repartidor' => 'domiciliario', 'repartidores' => 'domiciliarios', 'DNI' => 'Cédula'];

    expect(Traducciones::cambiarPalabras('Nuevo Repartidor', $palabras))->toBe('Nuevo Domiciliario')
        ->and(Traducciones::cambiarPalabras('hasta :repartidores repartidores', $palabras))->toBe('hasta :repartidores domiciliarios')
        ->and(Traducciones::cambiarPalabras('DNI :dni', $palabras))->toBe('Cédula :dni')
        ->and(Traducciones::cambiarPalabras('repartidora', $palabras))->toBe('repartidora');
});

it('la interfaz usa la variante del país de la empresa', function () {
    sembrarRoles();
    $empresa = Empresa::query()->first();
    $admin = usuarioConRol('admin', empresa: $empresa);

    $empresa->update(['idioma' => 'es-ES']);
    $this->actingAs($admin)->get(route('zonas.index'))->assertOk()
        ->assertSee('lang="es-ES"', false)->assertSeeText('Coste');

    $empresa->update(['idioma' => 'es-MX']);
    EmpresaActual::olvidar($empresa->id);
    $this->actingAs($admin)->get(route('zonas.index'))->assertOk()
        ->assertSee('lang="es-MX"', false)->assertSeeText('Costo')->assertDontSeeText('Coste');
});

it('sin variante (es-PE) o sin empresa se usa el español general', function () {
    expect(Idioma::locale('es-PE'))->toBe('es_PE')
        ->and(Idioma::locale(null))->toBe('es');

    Idioma::aplicar('es_PE');
    expect(__('Costo de envío'))->toBe('Costo de envío')
        ->and(__('validation.required', ['attribute' => 'nombre']))->not->toBe('validation.required');
});
