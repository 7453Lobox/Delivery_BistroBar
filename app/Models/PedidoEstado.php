<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una fila del historial de estados de un pedido (F4-01).
 * Solo se crea desde App\Services\PedidoEstadoService.
 */
class PedidoEstado extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pedido_estados';

    protected $fillable = ['pedido_id', 'estado_anterior', 'estado_nuevo', 'user_id', 'origen', 'motivo'];

    protected $casts = [
        'estado_anterior' => EstadoPedido::class,
        'estado_nuevo' => EstadoPedido::class,
        'created_at' => 'datetime',
    ];

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
    }

    public function getOrigenTextoAttribute(): string
    {
        return match ($this->origen) {
            'web' => 'Panel',
            'repartidor' => 'Panel del repartidor',
            'api' => 'App / API',
            'sistema' => 'Sistema',
            default => ucfirst((string) $this->origen),
        };
    }
}
