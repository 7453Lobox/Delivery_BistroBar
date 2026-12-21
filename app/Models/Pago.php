<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Support\MetodosPago;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;

    protected static string $bitacoraModulo = 'pagos';

    use HasFactory;

    protected $fillable = [
        'pedido_id', 'registrado_por', 'referencia', 'metodo',
        'monto', 'vuelto', 'estado', 'comprobante_tipo',
        'comprobante_numero', 'notas', 'fecha_pago',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'vuelto' => 'decimal:2',
        'fecha_pago' => 'datetime',
    ];

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<User, $this> */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por')->withTrashed(); // usuarios eliminados: el historial sigue mostrando quién fue
    }

    public function getMetodoIconoAttribute(): string
    {
        return MetodosPago::icono($this->metodo); // F3-08
    }
}
