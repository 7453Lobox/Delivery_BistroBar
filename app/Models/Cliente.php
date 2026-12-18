<?php

namespace App\Models;

use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'clientes';

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nombre', 'apellido', 'email', 'telefono', 'telefono_alt',
        'direccion', 'referencia', 'ciudad', 'distrito',
        'latitud', 'longitud', 'tipo', 'notas', 'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
    ];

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
