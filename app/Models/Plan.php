<?php

namespace App\Models;

use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Modulos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/**
 * Plan que contrata una empresa (F2-08). Sus módulos opcionales están en
 * plan_modulo; los básicos (App\Support\Modulos) los trae siempre.
 * Límites (F2-10) en las columnas max_*: NULL = sin límite (ver App\Support\LimitesPlan).
 *
 * @property string $clave
 * @property string $nombre
 * @property string|null $descripcion
 * @property bool $activo
 * @property int $orden
 * @property int|null $max_usuarios
 * @property int|null $max_repartidores
 * @property int|null $max_pedidos_mes
 * @property int|null $max_sucursales
 */
class Plan extends Model
{
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'empresas';

    protected $table = 'planes';

    protected $fillable = [
        'clave', 'nombre', 'descripcion', 'activo', 'orden',
        'max_usuarios', 'max_repartidores', 'max_pedidos_mes', 'max_sucursales',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean', 'orden' => 'integer',
            'max_usuarios' => 'integer', 'max_repartidores' => 'integer',
            'max_pedidos_mes' => 'integer', 'max_sucursales' => 'integer',
        ];
    }

    /** @return HasMany<Empresa, $this> */
    public function empresas(): HasMany
    {
        return $this->hasMany(Empresa::class);
    }

    /** @param Builder<Plan> $query */
    public function scopeActivos(Builder $query): void
    {
        $query->where('activo', true)->orderBy('orden');
    }

    /**
     * Módulos opcionales del plan (solo los que existen en el catálogo).
     *
     * @return list<string>
     */
    public function modulos(): array
    {
        $guardados = DB::table('plan_modulo')->where('plan_id', $this->id)->pluck('modulo')->all();

        return array_values(array_intersect(Modulos::opcionales(), $guardados));
    }

    /**
     * Reemplaza los módulos opcionales del plan.
     *
     * @param  list<string>  $modulos
     */
    public function sincronizarModulos(array $modulos): void
    {
        $desconocidos = array_diff($modulos, Modulos::opcionales());
        if ($desconocidos !== []) {
            throw new InvalidArgumentException('Módulos que no son opcionales o no existen: '.implode(', ', $desconocidos));
        }

        $antes = $this->modulos();
        DB::transaction(function () use ($modulos) {
            DB::table('plan_modulo')->where('plan_id', $this->id)->delete();
            DB::table('plan_modulo')->insert(array_map(fn ($m) => ['plan_id' => $this->id, 'modulo' => $m], array_values(array_unique($modulos))));
        });

        activity('empresas')->performedOn($this)->event('plan_modulos')
            ->withProperties(['antes' => $antes, 'despues' => array_values(array_unique($modulos))])
            ->log('cambió los módulos del plan '.$this->nombre);

        // Cambia lo que ven todas las empresas del plan
        Feature::flushCache();
        Feature::purge();
    }
}
