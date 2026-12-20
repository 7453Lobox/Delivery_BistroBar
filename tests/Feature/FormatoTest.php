<?php

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Support\EmpresaActual;
use App\Support\Formato;
use Carbon\CarbonImmutable;

/*
| F3-03: fechas en la zona horaria de la empresa y números con los
| separadores de su país.
*/

function empresaEn(string $pais, string $zona): Empresa
{
    $empresa = Empresa::factory()->create(['pais' => $pais, 'zona_horaria' => $zona]);
    EmpresaActual::fijar($empresa);

    return $empresa;
}

afterEach(fn () => EmpresaActual::fijar(null));

it('muestra la hora UTC guardada en la zona y formato del país', function () {
    $utc = CarbonImmutable::parse('2026-12-20 02:30:00', 'UTC');

    empresaEn('CO', 'America/Bogota');
    expect(Formato::fecha($utc))->toBe('19/12/2026')
        ->and(Formato::fechaHora($utc))->toBe('19/12/2026 09:30 pm')
        ->and(Formato::hora($utc))->toBe('09:30 pm');

    empresaEn('ES', 'Europe/Madrid');
    expect(Formato::fechaHora($utc))->toBe('20/12/2026 03:30')
        ->and(Formato::fechaHoraSegundos($utc))->toBe('20/12/2026 03:30:00');

    expect(Formato::fecha(null))->toBe('—');
});

it('separa miles y decimales según el país', function () {
    empresaEn('CO', 'America/Bogota');
    expect(Formato::numero(1234567.891, 2))->toBe('1.234.567,89');

    empresaEn('MX', 'America/Mexico_City');
    expect(Formato::numero(1234567.891, 2))->toBe('1,234,567.89');
});

it('lo que se escribe en un formulario es hora local y se guarda en UTC', function () {
    empresaEn('CO', 'America/Bogota');

    expect(Formato::desdeCampo('2026-12-19T15:30')->toDateTimeString())->toBe('2026-12-19 20:30:00')
        ->and(Formato::campoFechaHora(CarbonImmutable::parse('2026-12-19 20:30:00', 'UTC')))->toBe('2026-12-19T15:30')
        ->and(Formato::desdeCampo(''))->toBeNull();
});

it('el día de un filtro es el día de la empresa, no el de UTC', function () {
    empresaEn('CO', 'America/Bogota');

    [$inicio, $fin] = Formato::rangoDelDia('2026-12-19');
    expect($inicio->toDateTimeString())->toBe('2026-12-19 05:00:00')
        ->and($fin->toDateTimeString())->toBe('2026-12-20 04:59:59');
});

it('un pedido de las 9 pm en Bogotá cuenta como pedido de hoy', function () {
    $empresa = empresaEn('CO', 'America/Bogota');
    $this->travelTo(CarbonImmutable::parse('2026-12-20 02:30:00', 'UTC')); // 19/12 9:30 pm en Bogotá

    sembrarRoles();
    $usuario = usuarioConRol('operador', empresa: $empresa);
    $cliente = Cliente::forceCreate(['nombre' => 'Ana', 'telefono' => '3001234567', 'direccion' => 'Calle 1']);
    Pedido::forceCreate([
        'numero' => 'PED-'.uniqid(), 'cliente_id' => $cliente->id, 'user_id' => $usuario->id,
        'direccion_entrega' => 'Calle 1', 'estado' => 'pendiente', 'subtotal' => 20, 'total' => 20,
    ]);

    expect(Pedido::hoy()->count())->toBe(1);

    $this->travelTo(CarbonImmutable::parse('2026-12-20 06:00:00', 'UTC')); // 20/12 1 am en Bogotá
    expect(Pedido::hoy()->count())->toBe(0);
});
