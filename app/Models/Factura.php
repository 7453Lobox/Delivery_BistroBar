<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAEmpresa;
use App\Models\Concerns\RegistraActividad;
use App\Models\Concerns\TieneUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F3-09: factura electrónica de un pedido. Guarda los datos del momento (cliente,
 * montos) y lo que respondió el proveedor.
 *
 * Estados: pendiente (creada, sin enviar), emitida (aceptada por el proveedor),
 * simulada ("Orden de compra": proveedor de prueba, no se envía a la DIAN), rechazada, error (no se pudo enviar).
 */
class Factura extends Model
{
    use PerteneceAEmpresa;
    use RegistraActividad;
    use TieneUlid;

    public const ESTADOS = [
        'pendiente' => ['Pendiente', 'secondary'],
        'emitida' => ['Emitida', 'success'],
        'simulada' => ['Orden de compra', 'info'], // sin proveedor real: no se envía a la DIAN
        'rechazada' => ['Rechazada', 'danger'],
        'error' => ['Error al enviar', 'warning'],
    ];

    protected static string $bitacoraModulo = 'facturacion';

    protected static array $bitacoraIgnorar = ['respuesta'];

    protected $fillable = [
        'pedido_id', 'resolucion_id', 'prefijo', 'numero', 'numero_completo', 'emitida_at',
        'cliente_nombre', 'cliente_tipo_documento', 'cliente_documento', 'cliente_email',
        'subtotal', 'descuento', 'costo_envio', 'impuesto', 'total', 'moneda',
        'estado', 'proveedor', 'cufe', 'respuesta', 'error', 'intentos', 'user_id',
    ];

    protected $casts = [
        'numero' => 'integer',
        'emitida_at' => 'datetime',
        'respuesta' => 'array',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'costo_envio' => 'decimal:2',
        'impuesto' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function resolucion(): BelongsTo
    {
        return $this->belongsTo(ResolucionFacturacion::class, 'resolucion_id');
    }

    public function estadoTexto(): string
    {
        return __(self::ESTADOS[$this->estado][0] ?? $this->estado);
    }

    public function estadoColor(): string
    {
        return self::ESTADOS[$this->estado][1] ?? 'secondary';
    }

    /** Se puede volver a enviar (falló o la rechazaron). */
    public function reintentable(): bool
    {
        return in_array($this->estado, ['pendiente', 'error', 'rechazada'], true);
    }
}
