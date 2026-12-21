<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entrega extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    protected static string $bitacoraModulo = 'entregas';

    protected static array $bitacoraIgnorar = ['firma_cliente'];

    use HasFactory;

    protected $fillable = [
        'pedido_id', 'repartidor_id', 'asignado_por', 'estado',
        'fecha_asignacion', 'fecha_recogida', 'fecha_entrega_estimada',
        'fecha_entrega_real', 'distancia_km', 'tiempo_minutos',
        'observaciones', 'firma_cliente', 'foto_evidencia',
        'calificacion', 'comentario_cliente',
    ];

    protected $casts = [
        'fecha_asignacion' => 'datetime',
        'fecha_recogida' => 'datetime',
        'fecha_entrega_estimada' => 'datetime',
        'fecha_entrega_real' => 'datetime',
        'distancia_km' => 'decimal:2',
        'calificacion' => 'decimal:2',
    ];

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<Repartidor, $this> */
    public function repartidor(): BelongsTo
    {
        return $this->belongsTo(Repartidor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function asignadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_por')->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado) {
            'asignado' => 'warning',
            'recogido' => 'info',
            'en_camino' => 'primary',
            'entregado' => 'success',
            'fallido' => 'danger',
            'devuelto' => 'dark',
            default => 'secondary',
        };
    }
}
