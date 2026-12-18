<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Models\Concerns\RegistraActividad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pedido extends Model
{
    use RegistraActividad;

    protected static string $bitacoraModulo = 'pedidos';

    use HasFactory, SoftDeletes;

    protected $fillable = [
        'numero', 'cliente_id', 'user_id', 'repartidor_id',
        'direccion_entrega', 'referencia_entrega', 'distrito_entrega', 'zona_id',
        'estado', 'tipo_pago', 'estado_pago',
        'subtotal', 'costo_delivery', 'descuento', 'cupon_id', 'codigo_cupon', 'total',
        'notas', 'motivo_cancelacion', 'fecha_programada', 'fecha_entrega',
    ];

    protected $casts = [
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
        return 'PED-' . date('Ymd') . '-' . str_pad($numero, 4, '0', STR_PAD_LEFT);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }

    public function cupon()
    {
        return $this->belongsTo(Cupon::class);
    }

    public function operador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function repartidor()
    {
        return $this->belongsTo(Repartidor::class);
    }

    public function items()
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    /** Historial de cambios de estado (F4-01), del más antiguo al más reciente. */
    public function historialEstados()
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
