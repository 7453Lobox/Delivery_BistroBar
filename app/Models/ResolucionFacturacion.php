<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Secuencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * F3-09: rango de numeración autorizado por la DIAN (u otra autoridad).
 *
 * @property int $id
 * @property string $prefijo
 * @property string $numero_resolucion
 * @property int $desde
 * @property int $hasta
 * @property Carbon $vigente_desde
 * @property Carbon $vigente_hasta
 * @property bool $activa
 */
class ResolucionFacturacion extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'facturacion';

    protected $table = 'resoluciones_facturacion';

    protected $fillable = ['prefijo', 'numero_resolucion', 'desde', 'hasta', 'vigente_desde', 'vigente_hasta', 'activa'];

    protected $casts = [
        'desde' => 'integer',
        'hasta' => 'integer',
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
        'activa' => 'boolean',
    ];

    protected static function booted(): void
    {
        // La numeración arranca en "desde" (la secuencia guarda el último usado)
        static::created(fn (ResolucionFacturacion $r) => Secuencia::crear($r->claveSecuencia(), $r->empresa_id, $r->desde - 1));
    }

    /** Clave de su secuencia (cada resolución numera por su cuenta). */
    public function claveSecuencia(): string
    {
        return 'factura-'.$this->id;
    }

    public function vigente(): bool
    {
        $hoy = now()->toDateString();

        return $this->activa && $this->vigente_desde->toDateString() <= $hoy && $this->vigente_hasta->toDateString() >= $hoy;
    }
}
