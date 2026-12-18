<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id', 'user_id', 'pedido_id', 'tipo',
        'cantidad', 'stock_anterior', 'stock_nuevo',
        'costo_unitario', 'motivo',
    ];

    protected $casts = [
        'cantidad'        => 'integer',
        'stock_anterior'  => 'integer',
        'stock_nuevo'     => 'integer',
        'costo_unitario'  => 'decimal:2',
    ];

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function tipoTexto(): string
    {
        // F4-02: una entrada ligada a un pedido es la devolución por cancelación
        if ($this->tipo === 'entrada' && $this->pedido_id) {
            return 'Devolución (pedido)';
        }

        return [
            'entrada' => 'Entrada',
            'salida'  => 'Salida (venta)',
            'ajuste'  => 'Ajuste manual',
            'merma'   => 'Merma',
        ][$this->tipo] ?? $this->tipo;
    }

    public function tipoBadge(): string
    {
        return [
            'entrada' => 'success',
            'salida'  => 'primary',
            'ajuste'  => 'warning',
            'merma'   => 'danger',
        ][$this->tipo] ?? 'secondary';
    }
}
