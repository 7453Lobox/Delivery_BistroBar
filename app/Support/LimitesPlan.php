<?php

namespace App\Support;

use App\Exceptions\LimiteDelPlan;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\Scopes\EmpresaScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Límites por plan (F2-10): cuántos usuarios, repartidores, pedidos al mes y
 * sucursales puede tener una empresa. El tope sale del plan (columnas max_*);
 * NULL o una empresa sin plan = sin límite.
 *
 * Se aplican en los modelos (User, Repartidor, Pedido), así valen igual desde
 * la web, la API o la consola. Bajar de plan no borra nada: la empresa queda
 * "excedida" y solo no puede agregar más hasta volver al tope.
 */
final class LimitesPlan
{
    /** clave => [nombre, columna del plan, se aplica ya] */
    public const LIMITES = [
        'usuarios' => ['Usuarios activos', 'max_usuarios', true],
        'repartidores' => ['Repartidores activos', 'max_repartidores', true],
        'pedidos_mes' => ['Pedidos este mes', 'max_pedidos_mes', true],
        'sucursales' => ['Sucursales', 'max_sucursales', false], // llegan con las sucursales
    ];

    /** Tope del plan, o null si no hay límite. */
    public static function limite(Empresa $empresa, string $clave): ?int
    {
        $columna = self::LIMITES[$clave][1] ?? throw new \InvalidArgumentException("Límite desconocido: {$clave}");
        $valor = $empresa->plan?->getAttribute($columna);

        return $valor === null ? null : (int) $valor;
    }

    /** Uso actual de la empresa (sin importar la empresa conectada). */
    public static function uso(Empresa $empresa, string $clave): int
    {
        return match ($clave) {
            'usuarios' => User::query()->where('empresa_id', $empresa->id)->where('activo', true)->count(),
            'repartidores' => Repartidor::withoutGlobalScope(EmpresaScope::class)
                ->where('empresa_id', $empresa->id)->where('activo', true)->count(),
            'pedidos_mes' => Pedido::withoutGlobalScope(EmpresaScope::class)
                ->where('empresa_id', $empresa->id)->where('created_at', '>=', self::inicioDelMes($empresa))->count(),
            'sucursales' => 1, // hoy cada empresa es una sola sucursal
            default => throw new \InvalidArgumentException("Límite desconocido: {$clave}"),
        };
    }

    /**
     * ¿Al guardar este registro pasa a contar para el límite? (nuevo y activo,
     * reactivado o movido de empresa). Para usuarios y repartidores.
     */
    public static function empiezaAContar(Model $modelo): bool
    {
        if (! $modelo->getAttribute('empresa_id') || $modelo->getAttribute('activo') === false) {
            return false;
        }

        return ! $modelo->exists
            || ! $modelo->getOriginal('activo')
            || $modelo->isDirty('empresa_id');
    }

    /**
     * Lanza LimiteDelPlan si agregar uno más pasaría el tope.
     * Sin empresa (super-admin, consola sin empresa) no hay límites.
     */
    public static function verificar(string $clave, Empresa|int|null $empresa = null): void
    {
        $empresa = match (true) {
            $empresa instanceof Empresa => $empresa,
            is_int($empresa) => Empresa::with('plan')->find($empresa),
            default => EmpresaActual::empresa(),
        };
        if (! $empresa || ! self::LIMITES[$clave][2]) {
            return;
        }

        $limite = self::limite($empresa, $clave);
        if ($limite === null) {
            return;
        }

        $uso = self::uso($empresa, $clave);
        if ($uso >= $limite) {
            throw new LimiteDelPlan(self::mensaje($empresa, $clave, $limite, $uso), $clave);
        }
    }

    /**
     * Resumen para mostrar: clave => [nombre, uso, límite, porcentaje|null, se aplica].
     *
     * @return array<string, array{nombre: string, uso: int, limite: int|null, porcentaje: int|null, aplica: bool}>
     */
    public static function resumen(Empresa $empresa): array
    {
        $resumen = [];
        foreach (self::LIMITES as $clave => [$nombre, , $aplica]) {
            $limite = self::limite($empresa, $clave);
            $uso = self::uso($empresa, $clave);
            $resumen[$clave] = [
                'nombre' => __($nombre),
                'uso' => $uso,
                'limite' => $limite,
                'porcentaje' => $limite ? (int) min(100, round($uso * 100 / $limite)) : null,
                'aplica' => $aplica,
            ];
        }

        return $resumen;
    }

    /** Primer instante del mes en la zona horaria de la empresa, en UTC (así se guardan las fechas). */
    public static function inicioDelMes(Empresa $empresa): CarbonImmutable
    {
        return CarbonImmutable::now($empresa->zona_horaria ?: config('app.zona_horaria_visual'))
            ->startOfMonth()->utc();
    }

    private static function mensaje(Empresa $empresa, string $clave, int $limite, int $uso): string
    {
        $plan = $empresa->plan->nombre ?? '';

        return match ($clave) {
            'usuarios' => __('Tu plan :plan permite hasta :limite usuarios activos y ya tienes :uso. Desactiva alguno o cambia de plan para agregar más.', compact('plan', 'limite', 'uso')),
            'repartidores' => __('Tu plan :plan permite hasta :limite repartidores activos y ya tienes :uso. Desactiva alguno o cambia de plan para agregar más.', compact('plan', 'limite', 'uso')),
            'pedidos_mes' => __('Tu plan :plan permite hasta :limite pedidos al mes y ya se registraron :uso este mes. Cambia de plan para seguir recibiendo pedidos.', compact('plan', 'limite', 'uso')),
            default => __('Tu plan :plan permite hasta :limite :nombre.', ['plan' => $plan, 'limite' => $limite, 'nombre' => mb_strtolower(__(self::LIMITES[$clave][0]))]),
        };
    }
}
