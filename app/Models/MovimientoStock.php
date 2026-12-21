<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoStock extends Model
{
    use PerteneceAEmpresa;

    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id', 'user_id', 'pedido_id', 'tipo',
        'cantidad', 'stock_anterior', 'stock_nuevo',
        'costo_unitario', 'motivo',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'stock_anterior' => 'integer',
        'stock_nuevo' => 'integer',
        'costo_unitario' => 'decimal:2',
    ];

    /** @return BelongsTo<Producto, $this> */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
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
            return __('Devolución (pedido)');
        }

        return match ($this->tipo) {
            'entrada' => __('Entrada'),
            'salida' => __('Salida (venta)'),
            'ajuste' => __('Ajuste manual'),
            'merma' => __('Merma'),
        };
    }

    public function tipoBadge(): string
    {
        return [
            'entrada' => 'success',
            'salida' => 'primary',
            'ajuste' => 'warning',
            'merma' => 'danger',
        ][$this->tipo] ?? 'secondary';
    }
}
