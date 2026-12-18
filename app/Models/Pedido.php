<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pedido extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'pedidos';

    /** F1-20: la bitácora anota que cambiaron, pero no guarda su valor. */
    protected static array $bitacoraProtegidos = ['direccion_entrega', 'referencia_entrega'];

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'numero', 'cliente_id', 'user_id', 'repartidor_id',
        'direccion_entrega', 'referencia_entrega', 'distrito_entrega', 'zona_id',
        'estado', 'tipo_pago', 'estado_pago',
        'subtotal', 'costo_delivery', 'descuento', 'cupon_id', 'codigo_cupon', 'total',
        'notas', 'motivo_cancelacion', 'fecha_programada', 'fecha_entrega',
    ];

    /** F1-20: la dirección de entrega (copiada del cliente) también va cifrada. */
    protected $casts = [
        'direccion_entrega' => 'encrypted',
        'referencia_entrega' => 'encrypted',
        'subtotal' => 'decimal:2',
        'costo_delivery' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
        'fecha_programada' => 'datetime',
        'fecha_entrega' => 'datetime',
    ];

    public static function generarNumero(): string
    {
        $ultimo = static::withTrashed()->latest('id')->first();
        $numero = $ultimo ? ($ultimo->id + 1) : 1;

        return 'PED-'.date('Ymd').'-'.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<Zona, $this> */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    /** @return BelongsTo<Cupon, $this> */
    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }

    /** @return BelongsTo<User, $this> */
    public function operador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Repartidor, $this> */
    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(Repartidor::class);
    }

    /** @return HasMany<PedidoItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    /** @return HasMany<Entrega, $this> */
    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class);
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    /** Historial de cambios de estado (F4-01), del más antiguo al más reciente. */
    /** @return HasMany<PedidoEstado, $this> */
    public function historialEstados(): HasMany
    {
        return $this->hasMany(PedidoEstado::class)->orderBy('id');
    }

    /**
     * Estado como enum. La columna sigue siendo texto para no romper las
     * comparaciones existentes; para cambiarlo usa PedidoEstadoService.
     */
    public function getEstadoEnumAttribute(): ?EstadoPedido
    {
        return EstadoPedido::tryFrom((string) $this->estado);
    }

    public function getEstadoBadgeAttribute(): string
    {
        return $this->estado_enum?->color() ?? 'secondary';
    }

    public function getEstadoTextoAttribute(): string
    {
        return $this->estado_enum?->texto() ?? ucfirst((string) $this->estado);
    }

    public function scopePorEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeHoy($query)
    {
        return $query->whereDate('created_at', today());
    }
}
