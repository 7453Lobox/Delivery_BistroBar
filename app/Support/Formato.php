<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * F3-03: fechas y números como se leen en el país de la empresa.
 *
 * Las fechas se guardan en UTC. Para mostrarlas se pasan a la zona horaria de
 * la empresa actual (sin empresa, la del panel: APP_ZONA_HORARIA_VISUAL) y se
 * escriben con el formato del país (día/mes/año; hora de 12 o 24 horas).
 *
 * En las vistas: Formato::fecha($pedido->created_at), Formato::fechaHora(...),
 * Formato::hora(...), Formato::numero(1234.5, 2). Los filtros "del día" usan
 * Formato::rangoDelDia('2026-12-19'): inicio y fin de ese día local, en UTC.
 */
final class Formato
{
    public static function zona(): string
    {
        return EmpresaActual::empresa()?->zona_horaria ?: (string) config('app.zona_horaria_visual');
    }

    /** @return array{nombre: string, moneda: string, zona_horaria: string, idioma: string, hora: string, miles: string, decimal: string} */
    private static function pais(): array
    {
        return Paises::datos(EmpresaActual::empresa()->pais ?? Paises::POR_DEFECTO);
    }

    /** La fecha (UTC o con su zona) en la hora local de la empresa. */
    public static function local(DateTimeInterface|string|null $fecha): ?CarbonImmutable
    {
        if ($fecha === null || $fecha === '') {
            return null;
        }

        return CarbonImmutable::parse($fecha)->setTimezone(self::zona());
    }

    /** Ahora, en la hora local de la empresa. */
    public static function ahora(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zona());
    }

    /** 19/12/2026 */
    public static function fecha(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format('d/m/Y') ?? $vacio;
    }

    /** 19/12/2026 03:45 pm (o 15:45 en España) */
    public static function fechaHora(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format('d/m/Y '.self::pais()['hora']) ?? $vacio;
    }

    /** 19/12/2026 03:45:10 pm (bitácora) */
    public static function fechaHoraSegundos(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format('d/m/Y '.self::conSegundos()) ?? $vacio;
    }

    /** 19/12 03:45 pm (listas e historiales del mismo año) */
    public static function diaHora(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format('d/m '.self::pais()['hora']) ?? $vacio;
    }

    /** 19/12 */
    public static function dia(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format('d/m') ?? $vacio;
    }

    /** 03:45 pm (o 15:45) */
    public static function hora(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format(self::pais()['hora']) ?? $vacio;
    }

    /** 03:45:10 pm (o 15:45:10) */
    public static function horaSegundos(DateTimeInterface|string|null $fecha, string $vacio = '—'): string
    {
        return self::local($fecha)?->format(self::conSegundos()) ?? $vacio;
    }

    /** Valor para <input type="datetime-local"> en hora local. */
    public static function campoFechaHora(DateTimeInterface|string|null $fecha): string
    {
        return self::local($fecha)?->format('Y-m-d\TH:i') ?? '';
    }

    /** Valor para <input type="date"> en hora local. */
    public static function campoFecha(DateTimeInterface|string|null $fecha): string
    {
        return self::local($fecha)?->format('Y-m-d') ?? '';
    }

    /**
     * Lo que escribió el usuario (hora local de la empresa) en UTC para
     * guardarlo: "2026-12-19T15:30" en Bogotá → 20:30 UTC.
     */
    public static function desdeCampo(?string $valor): ?CarbonImmutable
    {
        if ($valor === null || trim($valor) === '') {
            return null;
        }

        return CarbonImmutable::parse($valor, self::zona())->utc();
    }

    /**
     * Inicio y fin (en UTC) del día local indicado ('Y-m-d'); sin día, hoy.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function rangoDelDia(?string $dia = null): array
    {
        $local = $dia ? CarbonImmutable::parse($dia, self::zona()) : self::ahora();

        return [$local->startOfDay()->utc(), $local->endOfDay()->utc()];
    }

    /** Inicio del día local en UTC. */
    public static function inicioDelDia(?string $dia = null): CarbonImmutable
    {
        return self::rangoDelDia($dia)[0];
    }

    /** Fin del día local en UTC. */
    public static function finDelDia(?string $dia = null): CarbonImmutable
    {
        return self::rangoDelDia($dia)[1];
    }

    /** 1.234,56 en Colombia y España; 1,234.56 en México y Perú. */
    public static function numero(int|float|string|null $numero, int $decimales = 0): string
    {
        $pais = self::pais();

        return number_format((float) $numero, $decimales, $pais['decimal'], $pais['miles']);
    }

    private static function conSegundos(): string
    {
        return str_replace('i', 'i:s', self::pais()['hora']);
    }
}
