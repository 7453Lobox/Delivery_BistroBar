<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\RegistraActividad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Zona extends Model
{
    use RegistraActividad;

    protected static string $bitacoraModulo = 'zonas';

    use HasFactory;

    protected $fillable = [
        'nombre', 'distrito', 'costo_delivery', 'tiempo_estimado_min',
        'monto_minimo_pedido', 'descripcion', 'activo',
    ];

    protected $casts = [
        'costo_delivery'      => 'decimal:2',
        'monto_minimo_pedido' => 'decimal:2',
        'activo'              => 'boolean',
    ];

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function scopeActivas($q)
    {
        return $q->where('activo', true)->orderBy('distrito')->orderBy('nombre');
    }
}
