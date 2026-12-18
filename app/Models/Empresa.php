<?php

namespace App\Models;

use App\Enums\EstadoEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use App\Support\Paises;
use App\Support\Secuencia;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Empresa cliente de la plataforma (F2-01). Cada negocio de delivery es una
 * empresa; en F2-02 todos los datos (clientes, pedidos, productos...) pasan
 * a tener `empresa_id`.
 *
 * @property string $nombre
 * @property string $subdominio
 * @property string $pais
 * @property string $moneda
 * @property string $zona_horaria
 * @property string $idioma
 * @property string|null $logo
 * @property EstadoEmpresa $estado
 * @property string $plan
 */
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'empresas';

    protected $table = 'empresas';

    protected $fillable = [
        'nombre', 'subdominio', 'pais', 'moneda', 'zona_horaria', 'idioma', 'logo', 'estado', 'plan',
    ];

    protected $attributes = [
        'pais' => Paises::POR_DEFECTO,
        'moneda' => 'COP',
        'zona_horaria' => 'America/Bogota',
        'idioma' => 'es-CO',
        'estado' => 'activa',
        'plan' => 'basico',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoEmpresa::class,
        ];
    }

    protected static function booted(): void
    {
        // F2-05: la secuencia de pedidos nace con la empresa (evita la carrera del primer pedido).
        static::created(fn (Empresa $empresa) => Secuencia::crear('pedidos', $empresa->id));

        static::saving(function (Empresa $empresa) {
            $empresa->subdominio = strtolower(trim($empresa->subdominio));
            $empresa->pais = strtoupper($empresa->pais);
            $empresa->moneda = strtoupper($empresa->moneda);
        });
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @param Builder<Empresa> $query */
    public function scopeOperativas(Builder $query): void
    {
        $query->whereIn('estado', [EstadoEmpresa::Activa->value, EstadoEmpresa::Prueba->value]);
    }

    public function puedeOperar(): bool
    {
        return $this->estado->permiteOperar();
    }

    public function nombrePais(): string
    {
        return Paises::LISTA[$this->pais]['nombre'] ?? $this->pais;
    }

    /** URL pública del logo, o null si no tiene. */
    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }
}
