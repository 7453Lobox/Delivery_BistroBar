<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zona extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'zonas';

    use HasFactory;

    protected $fillable = [
        'nombre', 'distrito', 'costo_delivery', 'tiempo_estimado_min',
        'monto_minimo_pedido', 'descripcion', 'activo',
    ];

    protected $casts = [
        'costo_delivery' => 'decimal:2',
        'monto_minimo_pedido' => 'decimal:2',
        'activo' => 'boolean',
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
