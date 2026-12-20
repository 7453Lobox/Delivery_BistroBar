<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'productos';

    protected static array $bitacoraSilenciar = ['stock'];

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'categoria_id', 'codigo', 'nombre', 'descripcion',
        'precio', 'precio_delivery', 'impuesto_tasa', 'imagen', 'unidad',
        'stock', 'controla_stock', 'disponible', 'activo',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_delivery' => 'decimal:2',
        'stock' => 'integer',
        'controla_stock' => 'boolean',
        'disponible' => 'boolean',
        'activo' => 'boolean',
    ];

    /** @return BelongsTo<Categoria, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /** @return HasMany<PedidoItem, $this> */
    public function pedidoItems(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function getImagenUrlAttribute(): string
    {
        if ($this->imagen) {
            return asset('storage/'.$this->imagen);
        }

        return asset('img/producto-default.png');
    }

    public function getPrecioFinalAttribute(): float
    {
        // Las columnas decimal llegan como texto: el precio se devuelve como número
        return (float) ($this->precio_delivery ?? $this->precio);
    }

    public function scopeDisponibles($query)
    {
        return $query->where('disponible', true)->where('activo', true);
    }
}
