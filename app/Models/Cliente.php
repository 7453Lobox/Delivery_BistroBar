<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\IndiceBusqueda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'clientes';

    /** El índice de búsqueda no aporta nada en la bitácora. */
    protected static array $bitacoraIgnorar = ['telefono_hash', 'telefono_alt_hash'];

    /** F1-20: la bitácora anota que cambiaron, pero no guarda su valor. */
    protected static array $bitacoraProtegidos = ['telefono', 'telefono_alt', 'direccion', 'referencia'];

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nombre', 'apellido', 'email', 'telefono', 'telefono_alt',
        'direccion', 'referencia', 'ciudad', 'distrito', 'codigo_postal',
        'latitud', 'longitud', 'tipo', 'notas', 'activo',
        'autoriza_datos_at', 'autoriza_datos_medio', 'acepta_publicidad', // F3-10
        'tipo_documento', 'numero_documento', // F3-09
    ];

    /** F1-20: teléfono y dirección cifrados en la base (AES-256 con APP_KEY). */
    protected $casts = [
        'telefono' => 'encrypted',
        'telefono_alt' => 'encrypted',
        'direccion' => 'encrypted',
        'referencia' => 'encrypted',
        'activo' => 'boolean',
        'autoriza_datos_at' => 'datetime',
        'acepta_publicidad' => 'boolean',
        'anonimizado_at' => 'datetime',
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
    ];

    protected $hidden = ['telefono_hash', 'telefono_alt_hash'];

    protected static function booted(): void
    {
        // Mantiene el índice de búsqueda al día cada vez que cambia el teléfono.
        static::saving(function (Cliente $cliente) {
            if ($cliente->isDirty('telefono')) {
                $cliente->telefono_hash = IndiceBusqueda::telefono($cliente->telefono);
            }
            if ($cliente->isDirty('telefono_alt')) {
                $cliente->telefono_alt_hash = IndiceBusqueda::telefono($cliente->telefono_alt);
            }
        });
    }

    /**
     * Búsqueda por nombre, apellido o correo (texto) y por teléfono (índice ciego:
     * número completo, con o sin prefijo de país, espacios o guiones).
     *
     * @param  Builder<Cliente>  $query
     */
    public function scopeBuscar(Builder $query, mixed $texto): void
    {
        $hash = IndiceBusqueda::telefono($texto);

        $query->where(function (Builder $q) use ($texto, $hash) {
            $q->whereBuscar(['nombre', 'apellido', 'email'], $texto);
            if ($hash !== null) {
                $q->orWhere('telefono_hash', $hash)->orWhere('telefono_alt_hash', $hash);
            }
        });
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }

    public function getTotalPedidosAttribute(): int
    {
        return $this->pedidos()->count();
    }

    public function getTotalGastadoAttribute(): float
    {
        return $this->pedidos()
            ->where('estado', 'entregado')
            ->sum('total');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
