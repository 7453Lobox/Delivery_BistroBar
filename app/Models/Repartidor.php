<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Avatar;
use App\Support\LimitesPlan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Calculados en el reporte de repartidores (ReporteController):
 *
 * @property float|null $tiempo_promedio
 * @property float|null $calificacion_prom
 */
class Repartidor extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'repartidores';

    protected static array $bitacoraSilenciar = ['lat_actual', 'lng_actual', 'ultima_ubicacion_at'];

    use HasFactory, SoftDeletes;

    protected $table = 'repartidores';

    protected $fillable = [
        'user_id', 'nombre', 'apellido', 'dni', 'telefono', 'telefono_alt',
        'email', 'foto', 'licencia', 'tipo_vehiculo', 'placa', 'zona_asignada',
        'estado', 'calificacion', 'total_entregas', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'calificacion' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        // F2-10: un repartidor activo más (nuevo o reactivado) cuenta para el límite del plan.
        static::saving(function (Repartidor $repartidor) {
            if (LimitesPlan::empiezaAContar($repartidor)) {
                LimitesPlan::verificar('repartidores', $repartidor->empresa_id);
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** @return HasMany<Entrega, $this> */
    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return $this->nombre.' '.$this->apellido;
    }

    public function getFotoUrlAttribute(): string
    {
        // F2-06: la foto es privada; se entrega por una ruta que revisa la empresa.
        if ($this->foto) {
            return route('archivos.repartidor.foto', ['repartidor' => $this, 'v' => substr(md5($this->foto), 0, 8)]);
        }

        return Avatar::url($this->nombre.' '.$this->apellido, Avatar::VERDE);
    }

    /** Vehículos que exigen licencia de conducción. */
    public const VEHICULOS_CON_LICENCIA = ['moto', 'auto'];

    public function necesitaLicencia(): bool
    {
        return in_array($this->tipo_vehiculo, self::VEHICULOS_CON_LICENCIA, true);
    }

    /** Enlace a la licencia (archivo privado), o null si no tiene. */
    public function getLicenciaUrlAttribute(): ?string
    {
        return $this->licencia
            ? route('archivos.repartidor.licencia', ['repartidor' => $this, 'v' => substr(md5($this->licencia), 0, 8)])
            : null;
    }

    public function licenciaEsPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->licencia), '.pdf');
    }

    public function getVehiculoIconoAttribute(): string
    {
        return match ($this->tipo_vehiculo) {
            'moto' => 'bi-bicycle',
            'bicicleta' => 'bi-bicycle',
            'auto' => 'bi-car-front',
            'pie' => 'bi-person-walking',
            default => 'bi-truck',
        };
    }

    public function scopeDisponibles($query)
    {
        return $query->where('estado', 'disponible')->where('activo', true);
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
