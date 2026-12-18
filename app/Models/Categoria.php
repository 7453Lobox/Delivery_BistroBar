<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Categoria extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'productos';

    use HasFactory;

    protected $fillable = [
        'nombre', 'slug', 'descripcion', 'icono', 'color', 'activo', 'orden',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /** @return HasMany<Producto, $this> */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($categoria) {
            if (empty($categoria->slug)) {
                $categoria->slug = Str::slug($categoria->nombre);
            }
        });
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true)->orderBy('orden');
    }
}
