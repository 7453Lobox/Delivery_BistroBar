<?php

use Illuminate\Support\Facades\DB;

/*
| F1-23: monitoreo de errores (Sentry) y ruta de salud para la alerta de caída.
*/

it('la ruta de salud responde 200 cuando la base de datos responde', function () {
    $this->get('/up')->assertOk();
});

it('la ruta de salud da 500 si la base de datos no responde', function () {
    DB::shouldReceive('select')->with('select 1')->andThrow(new RuntimeException('sin base'));
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/up'))->toThrow(RuntimeException::class, 'sin base');
});

it('Sentry no envía datos personales ni mide rendimiento', function () {
    expect(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.traces_sample_rate'))->toBe(0.0)
        ->and(config('sentry.breadcrumbs.sql_bindings'))->toBeFalse();
});
